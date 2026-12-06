<?php
declare(strict_types=1);

final class PraticienController
{
    public function listerPraticiens(?string $specialite = null, ?string $recherche = null): array
    {
        $sql = 'SELECT p.*, e.nom AS etablissement_nom, e.ville AS etablissement_ville,
                       (SELECT COUNT(*) FROM rendez_vous r WHERE r.id_praticien = p.id_praticien AND r.statut IN (\'En attente\', \'Confirmé\')) AS nb_rendezvous
                FROM praticiens p
                LEFT JOIN etablissements_sante e ON e.id = p.etablissement_id
                WHERE 1=1';
        $params = [];

        if ($specialite !== null && trim($specialite) !== '') {
            $sql .= ' AND p.specialite = ?';
            $params[] = trim($specialite);
        }
        if ($recherche !== null && trim($recherche) !== '') {
            $like = '%' . trim($recherche) . '%';
            $sql .= ' AND (p.nom LIKE ? OR p.prenom LIKE ? OR p.specialite LIKE ? OR COALESCE(e.nom, p.adresse, \'\') LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }

        $sql .= ' ORDER BY p.specialite ASC, p.nom ASC, p.prenom ASC';
        $q = connexion()->prepare($sql);
        $q->execute($params);

        return array_map(static fn(array $r): array => Praticien::fromArray($r)->toArray(), $q->fetchAll());
    }

    public function listerSpecialites(): array
    {
        return connexion()->query('SELECT DISTINCT specialite FROM praticiens ORDER BY specialite ASC')->fetchAll(PDO::FETCH_COLUMN);
    }

    public function listerEtablissements(): array
    {
        try {
            return connexion()->query('SELECT id, nom, ville, type FROM etablissements_sante ORDER BY nom ASC')->fetchAll();
        } catch (PDOException) {
            return [];
        }
    }

    public function trouver(int $id): ?array
    {
        $q = connexion()->prepare(
            'SELECT p.*, e.nom AS etablissement_nom, e.ville AS etablissement_ville
             FROM praticiens p
             LEFT JOIN etablissements_sante e ON e.id = p.etablissement_id
             WHERE p.id_praticien = ?'
        );
        $q->execute([$id]);
        $row = $q->fetch();
        return $row ? Praticien::fromArray($row)->toArray() : null;
    }

    public function enregistrer(array $post, ?int $id = null): array
    {
        exigerRole(['ADMIN', 'RESPONSABLE_RDV']);
        verifierCsrf();

        $nom = trim((string)($post['nom'] ?? ''));
        $prenom = trim((string)($post['prenom'] ?? ''));
        $specialite = trim((string)($post['specialite'] ?? ''));
        $telephone = trim((string)($post['telephone'] ?? ''));
        $email = mb_strtolower(trim((string)($post['email'] ?? '')));
        $adresse = trim((string)($post['adresse'] ?? ''));
        $joursPostes = $post['jours_travail'] ?? [1, 2, 3, 4, 5];
        if (!is_array($joursPostes)) $joursPostes = [];
        $jours = array_values(array_unique(array_filter(array_map('intval', $joursPostes), static fn(int $jour): bool => $jour >= 1 && $jour <= 7)));
        sort($jours);
        $joursTravail = implode(',', $jours);
        $etabRaw = trim((string)($post['etablissement_id'] ?? ''));
        $etabId = ($etabRaw !== '' && ctype_digit($etabRaw) && (int)$etabRaw > 0) ? (int)$etabRaw : null;

        $errors = [];
        if (mb_strlen($nom) < 2 || mb_strlen($nom) > 100) $errors[] = 'Le nom du praticien doit contenir entre 2 et 100 caractères.';
        if (mb_strlen($prenom) < 2 || mb_strlen($prenom) > 100) $errors[] = 'Le prénom du praticien doit contenir entre 2 et 100 caractères.';
        if (mb_strlen($specialite) < 2 || mb_strlen($specialite) > 100) $errors[] = 'La spécialité doit contenir entre 2 et 100 caractères.';
        if ($telephone !== '' && !preg_match('/^[+0-9\s\-().]{8,30}$/', $telephone)) $errors[] = 'Numéro de téléphone invalide (8 à 30 caractères).';
        if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150)) $errors[] = 'Adresse e-mail du praticien invalide.';
        if (mb_strlen($adresse) > 255) $errors[] = 'L’adresse ne doit pas dépasser 255 caractères.';
        if (!$jours) $errors[] = 'Sélectionnez au moins un jour de travail.';

        if ($etabId !== null) {
            $chk = connexion()->prepare('SELECT id, adresse, ville FROM etablissements_sante WHERE id = ?');
            $chk->execute([$etabId]);
            $etabRow = $chk->fetch();
            if (!$etabRow) {
                $errors[] = 'L’établissement sélectionné est introuvable.';
            } elseif ($adresse === '') {
                $adresse = trim((string)$etabRow['adresse'] . ', ' . (string)$etabRow['ville'], ', ');
            }
        }

        if ($errors) return $errors;

        $praticien = new Praticien(
            $id,
            $nom,
            $prenom,
            $specialite,
            $telephone !== '' ? $telephone : null,
            $email !== '' ? $email : null,
            $adresse !== '' ? $adresse : null,
            $etabId,
            null,
            null,
            0,
            $joursTravail
        );

        try {
            if ($id !== null && $id > 0) {
                $q = connexion()->prepare(
                    'UPDATE praticiens
                     SET nom = ?, prenom = ?, specialite = ?, jours_travail = ?, telephone = ?, email = ?, adresse = ?, etablissement_id = ?
                     WHERE id_praticien = ?'
                );
                $q->execute([
                    $praticien->getNom(),
                    $praticien->getPrenom(),
                    $praticien->getSpecialite(),
                    $praticien->getJoursTravail(),
                    $praticien->getTelephone(),
                    $praticien->getEmail(),
                    $praticien->getAdresse(),
                    $praticien->getEtablissementId(),
                    $id,
                ]);
            } else {
                $q = connexion()->prepare(
                    'INSERT INTO praticiens (nom, prenom, specialite, jours_travail, telephone, email, adresse, etablissement_id)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $q->execute([
                    $praticien->getNom(),
                    $praticien->getPrenom(),
                    $praticien->getSpecialite(),
                    $praticien->getJoursTravail(),
                    $praticien->getTelephone(),
                    $praticien->getEmail(),
                    $praticien->getAdresse(),
                    $praticien->getEtablissementId(),
                ]);
            }
        } catch (PDOException) {
            return ['Impossible d’enregistrer ce praticien pour le moment. Vérifiez les informations saisies.'];
        }

        return [];
    }

    public function supprimer(int $id): array
    {
        exigerRole(['ADMIN', 'RESPONSABLE_RDV']);
        verifierCsrf();

        $chk = connexion()->prepare('SELECT COUNT(*) FROM rendez_vous WHERE id_praticien = ? AND statut IN (\'En attente\', \'Confirmé\')');
        $chk->execute([$id]);
        $activeCount = (int)$chk->fetchColumn();
        if ($activeCount > 0) {
            return ["Suppression refusée : ce praticien possède encore {$activeCount} rendez-vous actif(s) (En attente ou Confirmé). Annulez-les ou terminez-les d’abord."];
        }

        try {
            $q = connexion()->prepare('DELETE FROM praticiens WHERE id_praticien = ?');
            $q->execute([$id]);
            if ($q->rowCount() === 0) {
                return ['Praticien introuvable ou déjà supprimé.'];
            }
        } catch (PDOException) {
            return ['Impossible de supprimer ce praticien car des dossiers y sont encore liés.'];
        }

        return [];
    }
}
