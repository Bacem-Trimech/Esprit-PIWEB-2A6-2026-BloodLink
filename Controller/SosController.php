<?php
declare(strict_types=1);

final class SosController
{
    public const GROUPES = ['O-','O+','A-','A+','B-','B+','AB-','AB+'];

    public static function compatibles(string $receveur): array
    {
        return match($receveur) {
            'O-' => ['O-'],
            'O+' => ['O-','O+'],
            'A-' => ['O-','A-'],
            'A+' => ['O-','O+','A-','A+'],
            'B-' => ['O-','B-'],
            'B+' => ['O-','O+','B-','B+'],
            'AB-' => ['O-','A-','B-','AB-'],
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

    public function liste(bool $admin = false): array
    {
        // JOIN (externe) : alertes_sos.etablissement_id -> etablissements_sante.id (Annuaire Médical)
        $sql = 'SELECT a.id, a.etablissement_id, a.lieu, a.ville, a.groupe_receveur, a.telephone, a.message, a.cree_le, a.expire_le,
                       e.nom AS etablissement_nom, e.adresse AS etablissement_adresse
                FROM alertes_sos a
                LEFT JOIN etablissements_sante e ON e.id = a.etablissement_id
                WHERE a.supprime_le IS NULL AND a.expire_le > NOW()
                ORDER BY a.cree_le DESC';
        $rows = connexion()->query($sql)->fetchAll();
        return array_map(static fn(array $row): array => AlerteSos::fromArray($row)->toArray(), $rows);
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
