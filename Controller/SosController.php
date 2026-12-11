<?php

declare(strict_types=1);

final class SosController
{
    public const GROUPES = ['O-', 'O+', 'A-', 'A+', 'B-', 'B+', 'AB-', 'AB+'];

    public static function compatibles(string $receveur): array
    {
        return match ($receveur) {
            'O-' => ['O-'],
            'O+' => ['O-', 'O+'],
            'A-' => ['O-', 'A-'],
            'A+' => ['O-', 'O+', 'A-', 'A+'],
            'B-' => ['O-', 'B-'],
            'B+' => ['O-', 'O+', 'B-', 'B+'],
            'AB-' => ['O-', 'A-', 'B-', 'AB-'],
            'AB+' => self::GROUPES,
            default => [],
        };
    }

    public function listerEtablissements(): array
    {
        try {
            return connexion()->query("SELECT id, nom, ville, type FROM etablissements_sante WHERE type IN ('hopital','clinique','polyclinique') ORDER BY nom ASC")->fetchAll();
        } catch (PDOException) {
            return [];
        }
    }

    public static function ensureEngagementsTable(): void
    {
        static $done = false;
        if ($done) return;
        $done = true;
        connexion()->exec(
            "CREATE TABLE IF NOT EXISTS sos_engagements (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                alerte_id BIGINT UNSIGNED NOT NULL,
                utilisateur_id BIGINT UNSIGNED NULL,
                ip_hash CHAR(64) NOT NULL,
                cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uq_sos_engage (alerte_id, ip_hash),
                INDEX idx_sos_eng_alerte (alerte_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
    }

    public function engager(int $alerteId): array
    {
        self::ensureEngagementsTable();
        verifierCsrf();
        if ($alerteId <= 0) return ['ok' => false, 'error' => 'Alerte invalide.'];
        $user = utilisateur();
        $ipHash = hash('sha256', (string)($user['id'] ?? ($_SERVER['REMOTE_ADDR'] ?? 'local')));
        $q = connexion()->prepare('INSERT IGNORE INTO sos_engagements (alerte_id, utilisateur_id, ip_hash) VALUES (?, ?, ?)');
        $q->execute([$alerteId, $user ? (int)$user['id'] : null, $ipHash]);
        $cnt = connexion()->prepare('SELECT COUNT(*) FROM sos_engagements WHERE alerte_id = ?');
        $cnt->execute([$alerteId]);
        $total = (int)$cnt->fetchColumn();
        if (class_exists('TempsReel')) {
            TempsReel::publier('sos', 'Donneur en route !', "{$total} donneur(s) se sont engagés pour l’alerte SOS #{$alerteId}.", 'index.php?page=sos');
        }
        return ['ok' => true, 'total' => $total];
    }

    public function compterDonneursCompatibles(string $groupeReceveur, string $ville): int
    {
        $compat = self::compatibles($groupeReceveur);
        if (!$compat) return 0;
        $placeholders = implode(',', array_fill(0, count($compat), '?'));
        $sql = "SELECT COUNT(*) FROM utilisateurs u
                WHERE u.role = 'DONNEUR' AND u.actif = 1
                  AND u.groupe_sanguin IN ($placeholders)
                  AND (? = '' OR LOWER(COALESCE(u.ville, '')) LIKE CONCAT('%', LOWER(?), '%'))";
        $q = connexion()->prepare($sql);
        $q->execute([...$compat, $ville, $ville]);
        return (int)$q->fetchColumn();
    }

    public function liste(bool $admin = false): array
    {
        self::ensureEngagementsTable();
        // EXTERNE JOIN: alertes_sos.etablissement_id -> etablissements_sante.id (Annuaire Médical)
        $sql = 'SELECT a.id, a.etablissement_id, a.lieu, a.ville, a.groupe_receveur, a.telephone, a.message, a.cree_le, a.expire_le,
                       e.nom AS etablissement_nom, e.adresse AS etablissement_adresse,
                       (SELECT COUNT(*) FROM sos_engagements se WHERE se.alerte_id = a.id) AS nb_en_route
                FROM alertes_sos a
                LEFT JOIN etablissements_sante e ON e.id = a.etablissement_id
                WHERE a.supprime_le IS NULL AND a.expire_le > NOW()
                ORDER BY a.cree_le DESC';
        $rows = connexion()->query($sql)->fetchAll();
        return array_map(static function (array $row): array {
            $arr = AlerteSos::fromArray($row)->toArray();
            $arr['nb_en_route'] = (int)($row['nb_en_route'] ?? 0);
            return $arr;
        }, $rows);
    }

    public function creer(array $post): array
    {
        verifierCsrf();
        $etabRaw = trim((string)($post['etablissement_id'] ?? ''));
        $etabId = null;
        $lieu = trim((string)($post['lieu'] ?? ''));
        $ville = trim((string)($post['ville'] ?? ''));
        $groupe = (string)($post['groupe_receveur'] ?? '');
        $tel = trim((string)($post['telephone'] ?? ''));
        $message = trim((string)($post['message'] ?? ''));
        $errors = [];

        if ($etabRaw === '') {
            $errors[] = 'Sélectionnez un établissement dans l’Annuaire ou choisissez la saisie manuelle.';
        } elseif ($etabRaw !== 'autre') {
            if (!ctype_digit($etabRaw) || (int)$etabRaw <= 0) {
                $errors[] = 'Établissement sélectionné invalide.';
            } else {
                $chk = connexion()->prepare('SELECT id, nom, ville FROM etablissements_sante WHERE id = ?');
                $chk->execute([(int)$etabRaw]);
                $etabRow = $chk->fetch();
                if (!$etabRow) {
                    $errors[] = 'Établissement introuvable dans l’Annuaire.';
                } else {
                    $etabId = (int)$etabRow['id'];
                    $lieu = (string)$etabRow['nom'];
                    $ville = (string)$etabRow['ville'];
                }
            }
        }

        if ($etabId === null && $etabRaw === 'autre') {
            if (mb_strlen($lieu) < 5 || mb_strlen($lieu) > 200) $errors[] = 'Lieu invalide (5 à 200 caractères).';
            if (mb_strlen($ville) < 2 || mb_strlen($ville) > 100) $errors[] = 'Ville invalide (2 à 100 caractères).';
        }
        if (!in_array($groupe, self::GROUPES, true)) $errors[] = 'Groupe sanguin invalide.';
        if (!preg_match('/^[+0-9 ()-]{8,30}$/D', $tel)) $errors[] = 'Téléphone invalide.';
        if (mb_strlen($message) > 500) $errors[] = 'Message trop long (500 caractères maximum).';
        if (class_exists('Moderation')) {
            if ($modErr = Moderation::verifierTexte($lieu . ' ' . $message)) $errors[] = $modErr;
        }
        if (class_exists('SecuriteCentreController')) {
            if ($capErr = SecuriteCentreController::verifierCaptcha($post)) $errors[] = $capErr;
        }
        if (!isset($post['consentement'])) $errors[] = 'Acceptez la publication du numéro de contact pendant deux heures.';
        if ($errors) return $errors;

        $ipHash = hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? 'local'));
        $q = connexion()->prepare('SELECT COUNT(*) FROM alertes_sos WHERE ip_hash=? AND cree_le>DATE_SUB(NOW(),INTERVAL 10 MINUTE)');
        $q->execute([$ipHash]);
        if ($q->fetchColumn()) return ['Veuillez patienter avant de publier une autre alerte.'];

        $alerte = new AlerteSos(
            null,
            $etabId,
            $lieu,
            $ville,
            $groupe,
            $tel,
            $message !== '' ? $message : null,
            $ipHash
        );

        $q = connexion()->prepare('INSERT INTO alertes_sos (etablissement_id,lieu,ville,groupe_receveur,telephone,message,ip_hash,expire_le) VALUES (?,?,?,?,?,?,?,DATE_ADD(NOW(),INTERVAL 2 HOUR))');
        $q->execute([
            $alerte->getEtablissementId(),
            $alerte->getLieu(),
            $alerte->getVille(),
            $alerte->getGroupeReceveur(),
            $alerte->getTelephone(),
            $alerte->getMessage(),
            $alerte->getIpHash(),
        ]);
        $sosId = (int)connexion()->lastInsertId();
        $compatCount = $this->compterDonneursCompatibles($alerte->getGroupeReceveur(), $alerte->getVille());
        $_SESSION['sos_match_info'] = "Alerte SOS publiée ! {$compatCount} donneur(s) compatible(s) identifié(s) dans la zone {$alerte->getVille()}.";
        if (class_exists('TempsReel')) {
            TempsReel::publier(
                'sos',
                'Alerte SOS · Groupe ' . $alerte->getGroupeReceveur(),
                $alerte->getLieu() . ' (' . $alerte->getVille() . ") — {$compatCount} donneur(s) compatibles alertés",
                'index.php?page=carte&focus=sos-' . $sosId
            );
        }
        return [];
    }

    public function modifier(int $id, array $post): array
    {
        exigerRole(['ADMIN']);
        verifierCsrf();
        if ($id <= 0) return ['Alerte SOS introuvable.'];

        $check = connexion()->prepare('SELECT id FROM alertes_sos WHERE id=? AND supprime_le IS NULL');
        $check->execute([$id]);
        if (!$check->fetch()) return ['Alerte SOS introuvable ou déjà retirée.'];

        $etabRaw = trim((string)($post['etablissement_id'] ?? ''));
        $etabId = null;
        $lieu = trim((string)($post['lieu'] ?? ''));
        $ville = trim((string)($post['ville'] ?? ''));
        $groupe = (string)($post['groupe_receveur'] ?? '');
        $tel = trim((string)($post['telephone'] ?? ''));
        $message = trim((string)($post['message'] ?? ''));
        $expireRaw = str_replace('T', ' ', trim((string)($post['expire_le'] ?? '')));
        $errors = [];

        if ($etabRaw !== '' && $etabRaw !== 'autre') {
            if (!ctype_digit($etabRaw) || (int)$etabRaw <= 0) {
                $errors[] = 'Établissement sélectionné invalide.';
            } else {
                try {
                    $chk = connexion()->prepare('SELECT id, nom, ville FROM etablissements_sante WHERE id = ?');
                    $chk->execute([(int)$etabRaw]);
                    $etabRow = $chk->fetch();
                    if (!$etabRow) {
                        $errors[] = 'Établissement introuvable dans l’Annuaire.';
                    } else {
                        $etabId = (int)$etabRow['id'];
                        if ($lieu === '') $lieu = (string)$etabRow['nom'];
                        if ($ville === '') $ville = (string)$etabRow['ville'];
                    }
                } catch (PDOException) {
                    $etabId = null;
                }
            }
        }

        if (mb_strlen($lieu) < 5 || mb_strlen($lieu) > 200) $errors[] = 'Lieu invalide (5 à 200 caractères).';
        if (mb_strlen($ville) < 2 || mb_strlen($ville) > 100) $errors[] = 'Ville invalide (2 à 100 caractères).';
        if (!in_array($groupe, self::GROUPES, true)) $errors[] = 'Groupe sanguin invalide.';
        if (!preg_match('/^[+0-9 ()-]{8,30}$/D', $tel)) $errors[] = 'Téléphone invalide.';
        if (mb_strlen($message) > 500) $errors[] = 'Message trop long (500 caractères maximum).';

        $dtExpire = parseDateHeureReelle($expireRaw);
        $minExpire = new DateTimeImmutable('now');
        $maxExpire = (new DateTimeImmutable('today 23:59:59'))->modify('+30 days');
        if (!$dtExpire) {
            $errors[] = 'Date et heure d’expiration invalides.';
        } elseif ($dtExpire <= $minExpire) {
            $errors[] = 'La date d’expiration doit être dans le futur.';
        } elseif ($dtExpire > $maxExpire) {
            $errors[] = 'L’expiration d’une alerte SOS ne peut pas dépasser 30 jours.';
        }

        if ($errors) return $errors;

        $q = connexion()->prepare(
            'UPDATE alertes_sos
             SET etablissement_id=?, lieu=?, ville=?, groupe_receveur=?, telephone=?, message=?, expire_le=?
             WHERE id=? AND supprime_le IS NULL'
        );
        $q->execute([
            $etabId,
            $lieu,
            $ville,
            $groupe,
            $tel,
            $message !== '' ? $message : null,
            $dtExpire->format('Y-m-d H:i:s'),
            $id,
        ]);
        return [];
    }

    public function supprimer(int $id): void
    {
        exigerRole(['ADMIN']);
        verifierCsrf();
        $q = connexion()->prepare('UPDATE alertes_sos SET supprime_le=NOW() WHERE id=? AND supprime_le IS NULL');
        $q->execute([$id]);
    }
}
