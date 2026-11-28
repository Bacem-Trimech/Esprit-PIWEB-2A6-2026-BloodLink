<?php
declare(strict_types=1);

final class AnnuaireController
{
    public function listerEtablissements(
        ?string $type = null,
        ?string $ville = null,
        ?string $recherche = null,
        bool $urgencesSeulement = false
    ): array {
        $sql = 'SELECT e.*,
                       (SELECT COUNT(*) FROM services_medicaux s WHERE s.etablissement_id = e.id) AS nb_services,
                       (SELECT COUNT(*) FROM services_medicaux s WHERE s.etablissement_id = e.id AND s.est_urgence = 1) AS nb_urgences,
                       (SELECT COUNT(*) FROM praticiens p WHERE p.etablissement_id = e.id) AS nb_praticiens,
                       (SELECT COUNT(*) FROM analyse_medicale a WHERE a.etablissement_id = e.id) AS nb_analyses
                FROM etablissements_sante e
                WHERE 1=1';
        $params = [];

        if ($type !== null && array_key_exists($type, EtablissementSante::TYPES)) {
            $sql .= ' AND e.type = ?';
            $params[] = $type;
        }
        if ($ville !== null && trim($ville) !== '') {
            $sql .= ' AND e.ville = ?';
            $params[] = trim($ville);
        }
        if ($recherche !== null && trim($recherche) !== '') {
            $like = '%' . trim($recherche) . '%';
            $sql .= ' AND (e.nom LIKE ? OR e.ville LIKE ? OR e.adresse LIKE ? OR COALESCE(e.description, \'\') LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }
        if ($urgencesSeulement) {
            $sql .= ' AND EXISTS (SELECT 1 FROM services_medicaux s2 WHERE s2.etablissement_id = e.id AND s2.est_urgence = 1)';
        }

        $sql .= ' ORDER BY e.type ASC, e.nom ASC';
        $q = connexion()->prepare($sql);
        $q->execute($params);

        return array_map(static fn(array $r): array => EtablissementSante::fromArray($r)->toArray(), $q->fetchAll());
    }

    public function listerVilles(): array
    {
        return connexion()->query('SELECT DISTINCT ville FROM etablissements_sante ORDER BY ville ASC')->fetchAll(PDO::FETCH_COLUMN);
    }

    public function detailComplet(int $id): ?array
    {
        $pdo = connexion();
        $q = $pdo->prepare('SELECT * FROM etablissements_sante WHERE id = ?');
        $q->execute([$id]);
        $row = $q->fetch();
        if (!$row) return null;

        $etab = EtablissementSante::fromArray($row)->toArray();

        $qs = $pdo->prepare('SELECT * FROM services_medicaux WHERE etablissement_id = ? ORDER BY est_urgence DESC, nom ASC');
        $qs->execute([$id]);
        $etab['services'] = array_map(static fn(array $s): array => ServiceMedical::fromArray($s)->toArray(), $qs->fetchAll());

        $qp = $pdo->prepare('SELECT id_praticien, nom, prenom, specialite, telephone FROM praticiens WHERE etablissement_id = ? ORDER BY nom ASC');
        $qp->execute([$id]);
        $etab['praticiens'] = $qp->fetchAll();

        $qa = $pdo->prepare('SELECT id, nom, type_echantillon, prix, delai_heures FROM analyse_medicale WHERE etablissement_id = ? ORDER BY nom ASC');
        $qa->execute([$id]);
        $etab['analyses'] = $qa->fetchAll();

        try {
            $qsos = $pdo->prepare("SELECT id, groupe_receveur, lieu, telephone, expire_le FROM alertes_sos WHERE etablissement_id = ? AND statut = 'ACTIVE' AND expire_le > NOW() ORDER BY expire_le ASC");
            $qsos->execute([$id]);
            $etab['sos_actives'] = $qsos->fetchAll();
        } catch (PDOException) {
            $etab['sos_actives'] = [];
        }

        return $etab;
    }

    public function listerServices(?int $etablissementId = null): array
    {
        $sql = 'SELECT s.*, e.nom AS etablissement_nom, e.ville AS etablissement_ville, e.type AS etablissement_type
                FROM services_medicaux s
                INNER JOIN etablissements_sante e ON e.id = s.etablissement_id
                WHERE 1=1';
        $params = [];
        if ($etablissementId !== null && $etablissementId > 0) {
            $sql .= ' AND s.etablissement_id = ?';
            $params[] = $etablissementId;
        }
        $sql .= ' ORDER BY s.est_urgence DESC, e.nom ASC, s.nom ASC';
        $q = connexion()->prepare($sql);
        $q->execute($params);

        return array_map(static fn(array $r): array => ServiceMedical::fromArray($r)->toArray(), $q->fetchAll());
    }

    public function statistiques(): array
    {
        exigerRole(['ADMIN', 'RESPONSABLE_ANNUAIRE']);
        $pdo = connexion();

        $totaux = [
            'etablissements' => (int)$pdo->query('SELECT COUNT(*) FROM etablissements_sante')->fetchColumn(),
            'services' => (int)$pdo->query('SELECT COUNT(*) FROM services_medicaux')->fetchColumn(),
            'urgences' => (int)$pdo->query('SELECT COUNT(*) FROM services_medicaux WHERE est_urgence = 1')->fetchColumn(),
            'villes' => (int)$pdo->query('SELECT COUNT(DISTINCT ville) FROM etablissements_sante')->fetchColumn(),
            'utilisateurs_actifs' => (int)$pdo->query('SELECT COUNT(*) FROM utilisateurs WHERE actif = 1')->fetchColumn(),
        ];

        $parType = $pdo->query(
            'SELECT e.type, COUNT(DISTINCT e.id) AS nb_etabs, COUNT(s.id) AS nb_services,
                    SUM(CASE WHEN s.est_urgence = 1 THEN 1 ELSE 0 END) AS nb_urgences
             FROM etablissements_sante e
             LEFT JOIN services_medicaux s ON s.etablissement_id = e.id
             GROUP BY e.type
             ORDER BY nb_etabs DESC'
        )->fetchAll();

        $parVille = $pdo->query(
            'SELECT e.ville, COUNT(DISTINCT e.id) AS nb_etabs, COUNT(s.id) AS nb_services,
                    SUM(CASE WHEN s.est_urgence = 1 THEN 1 ELSE 0 END) AS nb_urgences
             FROM etablissements_sante e
             LEFT JOIN services_medicaux s ON s.etablissement_id = e.id
             GROUP BY e.ville
             ORDER BY nb_etabs DESC, e.ville ASC'
        )->fetchAll();

        $parRole = $pdo->query('SELECT role, COUNT(*) AS total, SUM(CASE WHEN actif = 1 THEN 1 ELSE 0 END) AS actifs FROM utilisateurs GROUP BY role ORDER BY total DESC')->fetchAll();

        return [
            'totaux' => $totaux,
            'parType' => $parType,
            'parVille' => $parVille,
            'parRole' => $parRole,
        ];
    }

    public function sauverEtablissement(array $post, ?int $id = null): array
    {
        exigerRole(['ADMIN', 'RESPONSABLE_ANNUAIRE']);
        verifierCsrf();

        $nom = trim((string)($post['nom'] ?? ''));
        $type = trim((string)($post['type'] ?? 'hopital'));
        $ville = trim((string)($post['ville'] ?? ''));
        $adresse = trim((string)($post['adresse'] ?? ''));
        $telephone = trim((string)($post['telephone'] ?? ''));
        $email = mb_strtolower(trim((string)($post['email'] ?? '')));
        $description = trim((string)($post['description'] ?? ''));

        $errors = [];
        if (mb_strlen($nom) < 3 || mb_strlen($nom) > 160) $errors[] = 'Le nom de l’établissement doit contenir entre 3 et 160 caractères.';
        if (!array_key_exists($type, EtablissementSante::TYPES)) $errors[] = 'Type d’établissement invalide.';
        if (mb_strlen($ville) < 2 || mb_strlen($ville) > 100) $errors[] = 'La ville doit contenir entre 2 et 100 caractères.';
        if (mb_strlen($adresse) < 5 || mb_strlen($adresse) > 255) $errors[] = 'L’adresse doit contenir entre 5 et 255 caractères.';
        if ($telephone !== '' && !preg_match('/^[+0-9\s\-().]{8,30}$/', $telephone)) $errors[] = 'Numéro de téléphone invalide (8 à 30 caractères).';
        if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 160)) $errors[] = 'Adresse e-mail invalide.';
        if (mb_strlen($description) > 2000) $errors[] = 'La description ne doit pas dépasser 2000 caractères.';
        if ($errors) return $errors;

        $etab = new EtablissementSante(
            $id,
            $nom,
            $type,
            $ville,
            $adresse,
            $telephone !== '' ? $telephone : null,
            $email !== '' ? $email : null,
            $description !== '' ? $description : null
        );

        try {
            if ($id !== null && $id > 0) {
                $q = connexion()->prepare(
                    'UPDATE etablissements_sante
                     SET nom = ?, type = ?, ville = ?, adresse = ?, telephone = ?, email = ?, description = ?
                     WHERE id = ?'
                );
                $q->execute([
                    $etab->getNom(),
                    $etab->getType(),
                    $etab->getVille(),
                    $etab->getAdresse(),
                    $etab->getTelephone(),
                    $etab->getEmail(),
                    $etab->getDescription(),
                    $id,
                ]);
            } else {
                $q = connexion()->prepare(
                    'INSERT INTO etablissements_sante (nom, type, ville, adresse, telephone, email, description)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $q->execute([
                    $etab->getNom(),
                    $etab->getType(),
                    $etab->getVille(),
                    $etab->getAdresse(),
                    $etab->getTelephone(),
                    $etab->getEmail(),
                    $etab->getDescription(),
                ]);
            }
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                return ['Un établissement portant exactement ce nom existe déjà dans l’annuaire.'];
            }
            return ['Impossible d’enregistrer cet établissement pour le moment.'];
        }

        return [];
    }

    public function supprimerEtablissement(int $id): array
    {
        exigerRole(['ADMIN', 'RESPONSABLE_ANNUAIRE']);
        verifierCsrf();

        $chk = connexion()->prepare('SELECT COUNT(*) FROM services_medicaux WHERE etablissement_id = ?');
        $chk->execute([$id]);
        $nbServices = (int)$chk->fetchColumn();
        if ($nbServices > 0) {
            return ["Suppression refusée : cet établissement contient encore {$nbServices} service(s) médical(aux). Supprimez d’abord ses services internes."];
        }

        try {
            $q = connexion()->prepare('DELETE FROM etablissements_sante WHERE id = ?');
            $q->execute([$id]);
            if ($q->rowCount() === 0) return ['Établissement introuvable ou déjà supprimé.'];
        } catch (PDOException) {
            return ['Impossible de supprimer cet établissement car des dossiers y sont encore liés.'];
        }

        return [];
    }

    public function sauverService(array $post, ?int $id = null): array
    {
        exigerRole(['ADMIN', 'RESPONSABLE_ANNUAIRE']);
        verifierCsrf();

        $etabId = (int)($post['etablissement_id'] ?? 0);
        $nom = trim((string)($post['nom'] ?? ''));
        $specialite = trim((string)($post['specialite'] ?? ''));
        $horaires = trim((string)($post['horaires'] ?? ''));
        $telephone = trim((string)($post['telephone'] ?? ''));
        $estUrgence = isset($post['est_urgence']);
        $description = trim((string)($post['description'] ?? ''));

        $errors = [];
        if ($etabId <= 0) {
            $errors[] = 'Sélectionnez un établissement de santé.';
        } else {
            $chk = connexion()->prepare('SELECT id FROM etablissements_sante WHERE id = ?');
            $chk->execute([$etabId]);
            if (!$chk->fetch()) $errors[] = 'L’établissement sélectionné est introuvable.';
        }
        if (mb_strlen($nom) < 3 || mb_strlen($nom) > 120) $errors[] = 'Le nom du service doit contenir entre 3 et 120 caractères.';
        if (mb_strlen($specialite) < 2 || mb_strlen($specialite) > 120) $errors[] = 'La spécialité doit contenir entre 2 et 120 caractères.';
        if (mb_strlen($horaires) > 120) $errors[] = 'Les horaires ne doivent pas dépasser 120 caractères.';
        if ($telephone !== '' && !preg_match('/^[+0-9\s\-().]{8,30}$/', $telephone)) $errors[] = 'Téléphone direct invalide.';
        if (mb_strlen($description) > 1000) $errors[] = 'La description ne doit pas dépasser 1000 caractères.';

        if (!$errors) {
            $dupSql = 'SELECT id FROM services_medicaux WHERE etablissement_id = ? AND LOWER(nom) = LOWER(?)';
            $dupParams = [$etabId, $nom];
            if ($id !== null && $id > 0) {
                $dupSql .= ' AND id <> ?';
                $dupParams[] = $id;
            }
            $dup = connexion()->prepare($dupSql);
            $dup->execute($dupParams);
            if ($dup->fetch()) {
                $errors[] = 'Ce service existe déjà dans cet établissement.';
            }
        }

        if ($errors) return $errors;

        $service = new ServiceMedical(
            $id,
            $etabId,
            $nom,
            $specialite,
            $horaires !== '' ? $horaires : null,
            $telephone !== '' ? $telephone : null,
            $estUrgence,
            $description !== '' ? $description : null
        );

        try {
            if ($id !== null && $id > 0) {
                $q = connexion()->prepare(
                    'UPDATE services_medicaux
                     SET etablissement_id = ?, nom = ?, specialite = ?, horaires = ?, telephone = ?, est_urgence = ?, description = ?
                     WHERE id = ?'
                );
                $q->execute([
                    $service->getEtablissementId(),
                    $service->getNom(),
                    $service->getSpecialite(),
                    $service->getHoraires(),
                    $service->getTelephone(),
                    $service->estUrgence() ? 1 : 0,
                    $service->getDescription(),
                    $id,
                ]);
            } else {
                $q = connexion()->prepare(
                    'INSERT INTO services_medicaux (etablissement_id, nom, specialite, horaires, telephone, est_urgence, description)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $q->execute([
                    $service->getEtablissementId(),
                    $service->getNom(),
                    $service->getSpecialite(),
                    $service->getHoraires(),
                    $service->getTelephone(),
                    $service->estUrgence() ? 1 : 0,
                    $service->getDescription(),
                ]);
            }
        } catch (PDOException) {
            return ['Impossible d’enregistrer ce service médical pour le moment.'];
        }

        return [];
    }

    public function supprimerService(int $id): array
    {
        exigerRole(['ADMIN', 'RESPONSABLE_ANNUAIRE']);
        verifierCsrf();

        try {
            $q = connexion()->prepare('DELETE FROM services_medicaux WHERE id = ?');
            $q->execute([$id]);
            if ($q->rowCount() === 0) return ['Service médical introuvable ou déjà supprimé.'];
        } catch (PDOException) {
            return ['Impossible de supprimer ce service médical pour le moment.'];
        }

        return [];
    }
}
