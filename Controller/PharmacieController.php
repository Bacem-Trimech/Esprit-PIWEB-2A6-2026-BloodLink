<?php
declare(strict_types=1);

final class PharmacieController
{
    public function listerPharmacies(?string $ville = null, bool $deGardeSeulement = false, ?string $recherche = null): array
    {
        $sql = "SELECT e.*,
                       (SELECT COUNT(*) FROM disponibilites d WHERE d.etablissement_id = e.id AND d.quantity > 0) AS nb_stock,
                       (SELECT COUNT(*) FROM gardes_pharmacie g WHERE g.etablissement_id = e.id AND CURDATE() BETWEEN g.start_date AND g.end_date) AS est_de_garde,
                       (SELECT g2.end_date FROM gardes_pharmacie g2 WHERE g2.etablissement_id = e.id AND CURDATE() BETWEEN g2.start_date AND g2.end_date ORDER BY g2.end_date DESC LIMIT 1) AS garde_fin,
                       (SELECT g3.notes FROM gardes_pharmacie g3 WHERE g3.etablissement_id = e.id AND CURDATE() BETWEEN g3.start_date AND g3.end_date ORDER BY g3.end_date DESC LIMIT 1) AS garde_notes
                FROM etablissements_sante e
                WHERE e.type = 'pharmacie'";
        $params = [];

        if ($ville !== null && trim($ville) !== '') {
            $sql .= ' AND e.ville = ?';
            $params[] = trim($ville);
        }
        if ($recherche !== null && trim($recherche) !== '') {
            $like = '%' . trim($recherche) . '%';
            $sql .= ' AND (e.nom LIKE ? OR e.ville LIKE ? OR e.adresse LIKE ?)';
            array_push($params, $like, $like, $like);
        }
        if ($deGardeSeulement) {
            $sql .= ' AND EXISTS (SELECT 1 FROM gardes_pharmacie g4 WHERE g4.etablissement_id = e.id AND CURDATE() BETWEEN g4.start_date AND g4.end_date)';
        }

        $sql .= ' ORDER BY est_de_garde DESC, e.ville ASC, e.nom ASC';
        $q = connexion()->prepare($sql);
        $q->execute($params);

        return array_map(static fn(array $r): array => EtablissementSante::fromArray($r)->toArray(), $q->fetchAll());
    }

    public function listerVilles(): array
    {
        return connexion()->query("SELECT DISTINCT ville FROM etablissements_sante WHERE type = 'pharmacie' ORDER BY ville ASC")->fetchAll(PDO::FETCH_COLUMN);
    }

    public function listerMedicaments(?string $recherche = null, ?string $ordonnance = null): array
    {
        $sql = 'SELECT m.*,
                       (SELECT COUNT(*) FROM disponibilites d WHERE d.medicament_id = m.id AND d.quantity > 0) AS nb_pharmacies,
                       (SELECT COALESCE(SUM(d.quantity), 0) FROM disponibilites d WHERE d.medicament_id = m.id) AS total_stock
                FROM medicaments m
                WHERE 1=1';
        $params = [];

        if ($recherche !== null && trim($recherche) !== '') {
            $like = '%' . trim($recherche) . '%';
            $sql .= ' AND (m.name LIKE ? OR COALESCE(m.dci, \'\') LIKE ? OR m.form LIKE ? OR COALESCE(m.dosage, \'\') LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }
        if ($ordonnance === '1' || $ordonnance === '0') {
            $sql .= ' AND m.requires_prescription = ?';
            $params[] = (int)$ordonnance;
        }

        $sql .= ' ORDER BY m.name ASC, m.dosage ASC';
        $q = connexion()->prepare($sql);
        $q->execute($params);

        return array_map(static fn(array $r): array => Medicament::fromArray($r)->toArray(), $q->fetchAll());
    }

    public function listerGardes(?int $etabId = null): array
    {
        $sql = "SELECT g.*, e.nom AS etablissement_nom, e.ville AS etablissement_ville,
                       e.adresse AS etablissement_adresse, e.telephone AS etablissement_telephone
                FROM gardes_pharmacie g
                INNER JOIN etablissements_sante e ON e.id = g.etablissement_id
                WHERE e.type = 'pharmacie'";
        $params = [];
        if ($etabId !== null && $etabId > 0) {
            $sql .= ' AND g.etablissement_id = ?';
            $params[] = $etabId;
        }
        $sql .= ' ORDER BY g.start_date DESC, e.nom ASC';
        $q = connexion()->prepare($sql);
        $q->execute($params);

        return array_map(static fn(array $r): array => GardePharmacie::fromArray($r)->toArray(), $q->fetchAll());
    }

    public function listerDisponibilites(?string $recherche = null, ?string $ville = null, bool $enStockSeulement = false): array
    {
        $sql = "SELECT d.*, e.nom AS etablissement_nom, e.ville AS etablissement_ville,
                       m.name AS medicament_name, m.dosage AS medicament_dosage,
                       m.form AS medicament_form, m.requires_prescription
                FROM disponibilites d
                INNER JOIN etablissements_sante e ON e.id = d.etablissement_id
                INNER JOIN medicaments m ON m.id = d.medicament_id
                WHERE e.type = 'pharmacie'";
        $params = [];

        if ($recherche !== null && trim($recherche) !== '') {
            $like = '%' . trim($recherche) . '%';
            $sql .= ' AND (m.name LIKE ? OR COALESCE(m.dci, \'\') LIKE ? OR e.nom LIKE ? OR e.ville LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }
        if ($ville !== null && trim($ville) !== '') {
            $sql .= ' AND e.ville = ?';
            $params[] = trim($ville);
        }
        if ($enStockSeulement) {
            $sql .= ' AND d.quantity > 0';
        }

        $sql .= ' ORDER BY d.quantity DESC, e.nom ASC, m.name ASC';
        $q = connexion()->prepare($sql);
        $q->execute($params);

        return array_map(static fn(array $r): array => Disponibilite::fromArray($r)->toArray(), $q->fetchAll());
    }

    public function statistiques(): array
    {
        exigerRole(['ADMIN', 'RESPONSABLE_PHARMACIE']);
        $pdo = connexion();

        $totaux = [
            'pharmacies' => (int)$pdo->query("SELECT COUNT(*) FROM etablissements_sante WHERE type = 'pharmacie'")->fetchColumn(),
            'gardes_actives' => (int)$pdo->query('SELECT COUNT(DISTINCT etablissement_id) FROM gardes_pharmacie WHERE CURDATE() BETWEEN start_date AND end_date')->fetchColumn(),
            'medicaments' => (int)$pdo->query('SELECT COUNT(*) FROM medicaments')->fetchColumn(),
            'stocks_en_stock' => (int)$pdo->query('SELECT COUNT(*) FROM disponibilites WHERE quantity > 0')->fetchColumn(),
            'stocks_rupture' => (int)$pdo->query('SELECT COUNT(*) FROM disponibilites WHERE quantity = 0')->fetchColumn(),
            'boites_total' => (int)$pdo->query('SELECT COALESCE(SUM(quantity), 0) FROM disponibilites')->fetchColumn(),
        ];

        $parVille = $pdo->query(
            "SELECT e.ville,
                    COUNT(DISTINCT e.id) AS nb_pharmacies,
                    COUNT(DISTINCT CASE WHEN CURDATE() BETWEEN g.start_date AND g.end_date THEN e.id END) AS nb_garde,
                    COALESCE(SUM(d.quantity), 0) AS total_boites
             FROM etablissements_sante e
             LEFT JOIN gardes_pharmacie g ON g.etablissement_id = e.id
             LEFT JOIN disponibilites d ON d.etablissement_id = e.id
             WHERE e.type = 'pharmacie'
             GROUP BY e.ville
             ORDER BY nb_pharmacies DESC, e.ville ASC"
        )->fetchAll();

        $parRole = $pdo->query('SELECT role, COUNT(*) AS total, SUM(CASE WHEN actif = 1 THEN 1 ELSE 0 END) AS actifs FROM utilisateurs GROUP BY role ORDER BY total DESC')->fetchAll();

        return [
            'totaux' => $totaux,
            'parVille' => $parVille,
            'parRole' => $parRole,
        ];
    }

    public function sauverMedicament(array $post, ?int $id = null): array
    {
        exigerRole(['ADMIN', 'RESPONSABLE_PHARMACIE']);
        verifierCsrf();

        $name = trim((string)($post['name'] ?? ''));
        $dci = trim((string)($post['dci'] ?? ''));
        $form = trim((string)($post['form'] ?? ''));
        $dosage = trim((string)($post['dosage'] ?? ''));
        $requiresRx = isset($post['requires_prescription']) ? 1 : 0;

        $errors = [];
        if (mb_strlen($name) < 2 || mb_strlen($name) > 120) $errors[] = 'Le nom du médicament doit contenir entre 2 et 120 caractères.';
        if (mb_strlen($dci) > 120) $errors[] = 'La DCI ne doit pas dépasser 120 caractères.';
        if (mb_strlen($form) < 2 || mb_strlen($form) > 60) $errors[] = 'La forme galénique doit contenir entre 2 et 60 caractères.';
        if (mb_strlen($dosage) > 60) $errors[] = 'Le dosage ne doit pas dépasser 60 caractères.';
        if ($errors) return $errors;

        try {
            if ($id !== null && $id > 0) {
                $q = connexion()->prepare(
                    'UPDATE medicaments SET name = ?, dci = ?, form = ?, dosage = ?, requires_prescription = ? WHERE id = ?'
                );
                $q->execute([$name, $dci !== '' ? $dci : null, $form, $dosage !== '' ? $dosage : null, $requiresRx, $id]);
            } else {
                $q = connexion()->prepare(
                    'INSERT INTO medicaments (name, dci, form, dosage, requires_prescription) VALUES (?, ?, ?, ?, ?)'
                );
                $q->execute([$name, $dci !== '' ? $dci : null, $form, $dosage !== '' ? $dosage : null, $requiresRx]);
            }
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                return ['Ce médicament (même nom, forme et dosage) existe déjà dans le catalogue.'];
            }
            return ['Impossible d’enregistrer ce médicament pour le moment.'];
        }

        return [];
    }

    public function supprimerMedicament(int $id): array
    {
        exigerRole(['ADMIN', 'RESPONSABLE_PHARMACIE']);
        verifierCsrf();

        $chk = connexion()->prepare('SELECT COUNT(*) FROM disponibilites WHERE medicament_id = ? AND quantity > 0');
        $chk->execute([$id]);
        $inStock = (int)$chk->fetchColumn();
        if ($inStock > 0) {
            return ["Suppression refusée : ce médicament est encore en stock dans {$inStock} pharmacie(s). Remettez le stock à 0 ou retirez ces lignes d’abord."];
        }

        try {
            $q = connexion()->prepare('DELETE FROM medicaments WHERE id = ?');
            $q->execute([$id]);
            if ($q->rowCount() === 0) return ['Médicament introuvable ou déjà supprimé.'];
        } catch (PDOException) {
            return ['Impossible de supprimer ce médicament pour le moment.'];
        }

        return [];
    }

    public function sauverGarde(array $post, ?int $id = null): array
    {
        exigerRole(['ADMIN', 'RESPONSABLE_PHARMACIE']);
        verifierCsrf();

        $etabId = (int)($post['etablissement_id'] ?? 0);
        $startDate = trim((string)($post['start_date'] ?? ''));
        $endDate = trim((string)($post['end_date'] ?? ''));
        $notes = trim((string)($post['notes'] ?? ''));

        $errors = [];
        if ($etabId <= 0) {
            $errors[] = 'Sélectionnez une pharmacie.';
        } else {
            $chk = connexion()->prepare("SELECT id FROM etablissements_sante WHERE id = ? AND type = 'pharmacie'");
            $chk->execute([$etabId]);
            if (!$chk->fetch()) $errors[] = 'La pharmacie sélectionnée est introuvable.';
        }

        $dStart = DateTimeImmutable::createFromFormat('!Y-m-d', $startDate);
        $dEnd = DateTimeImmutable::createFromFormat('!Y-m-d', $endDate);
        if (!$dStart || $dStart->format('Y-m-d') !== $startDate) $errors[] = 'Date de début invalide.';
        if (!$dEnd || $dEnd->format('Y-m-d') !== $endDate) $errors[] = 'Date de fin invalide.';
        if ($dStart && $dEnd && $dEnd < $dStart) $errors[] = 'La date de fin doit être postérieure ou égale à la date de début.';
        if (mb_strlen($notes) > 200) $errors[] = 'Les notes ne doivent pas dépasser 200 caractères.';

        if (!$errors) {
            $ovSql = 'SELECT id FROM gardes_pharmacie WHERE etablissement_id = ? AND start_date <= ? AND end_date >= ?';
            $ovParams = [$etabId, $endDate, $startDate];
            if ($id !== null && $id > 0) {
                $ovSql .= ' AND id <> ?';
                $ovParams[] = $id;
            }
            $ov = connexion()->prepare($ovSql);
            $ov->execute($ovParams);
            if ($ov->fetch()) {
                $errors[] = 'Cette pharmacie a déjà une garde qui chevauche cette période.';
            }
        }

        if ($errors) return $errors;

        try {
            if ($id !== null && $id > 0) {
                $q = connexion()->prepare('UPDATE gardes_pharmacie SET etablissement_id = ?, start_date = ?, end_date = ?, notes = ? WHERE id = ?');
                $q->execute([$etabId, $startDate, $endDate, $notes !== '' ? $notes : null, $id]);
            } else {
                $q = connexion()->prepare('INSERT INTO gardes_pharmacie (etablissement_id, start_date, end_date, notes) VALUES (?, ?, ?, ?)');
                $q->execute([$etabId, $startDate, $endDate, $notes !== '' ? $notes : null]);
            }
        } catch (PDOException) {
            return ['Impossible d’enregistrer cette période de garde pour le moment.'];
        }

        return [];
    }

    public function supprimerGarde(int $id): array
    {
        exigerRole(['ADMIN', 'RESPONSABLE_PHARMACIE']);
        verifierCsrf();

        try {
            $q = connexion()->prepare('DELETE FROM gardes_pharmacie WHERE id = ?');
            $q->execute([$id]);
            if ($q->rowCount() === 0) return ['Période de garde introuvable ou déjà supprimée.'];
        } catch (PDOException) {
            return ['Impossible de supprimer cette garde pour le moment.'];
        }

        return [];
    }

    public function sauverStock(array $post): array
    {
        exigerRole(['ADMIN', 'RESPONSABLE_PHARMACIE']);
        verifierCsrf();

        $etabId = (int)($post['etablissement_id'] ?? 0);
        $medId = (int)($post['medicament_id'] ?? 0);
        $qtyRaw = trim((string)($post['quantity'] ?? ''));

        $errors = [];
        if ($etabId <= 0) {
            $errors[] = 'Sélectionnez une pharmacie.';
        } else {
            $chk = connexion()->prepare("SELECT id FROM etablissements_sante WHERE id = ? AND type = 'pharmacie'");
            $chk->execute([$etabId]);
            if (!$chk->fetch()) $errors[] = 'Pharmacie introuvable.';
        }
        if ($medId <= 0) {
            $errors[] = 'Sélectionnez un médicament.';
        } else {
            $chkM = connexion()->prepare('SELECT id FROM medicaments WHERE id = ?');
            $chkM->execute([$medId]);
            if (!$chkM->fetch()) $errors[] = 'Médicament introuvable.';
        }
        if ($qtyRaw === '' || !ctype_digit($qtyRaw) || (int)$qtyRaw > 10000) {
            $errors[] = 'Quantité invalide (entier entre 0 et 10 000).';
        }
        if ($errors) return $errors;

        try {
            $q = connexion()->prepare(
                'INSERT INTO disponibilites (etablissement_id, medicament_id, quantity)
                 VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE quantity = VALUES(quantity)'
            );
            $q->execute([$etabId, $medId, (int)$qtyRaw]);
        } catch (PDOException) {
            return ['Impossible de mettre à jour ce stock pour le moment.'];
        }

        return [];
    }

    public function supprimerStock(int $id): array
    {
        exigerRole(['ADMIN', 'RESPONSABLE_PHARMACIE']);
        verifierCsrf();

        try {
            $q = connexion()->prepare('DELETE FROM disponibilites WHERE id = ?');
            $q->execute([$id]);
            if ($q->rowCount() === 0) return ['Ligne de stock introuvable ou déjà supprimée.'];
        } catch (PDOException) {
            return ['Impossible de retirer cette ligne de stock.'];
        }

        return [];
    }
}
