<?php
declare(strict_types=1);

final class RendezVousController
{
    public function listerTous(?string $statut = null): array
    {
        exigerRole(['ADMIN', 'RESPONSABLE_RDV']);
        $sql = 'SELECT r.*, p.nom AS praticien_nom, p.prenom AS praticien_prenom, p.specialite,
                       e.nom AS etablissement_nom, u.nom AS compte_nom, u.email AS compte_email
                FROM rendez_vous r
                INNER JOIN praticiens p ON p.id_praticien = r.id_praticien
                LEFT JOIN etablissements_sante e ON e.id = p.etablissement_id
                LEFT JOIN utilisateurs u ON u.id = r.utilisateur_id
                WHERE 1=1';
        $params = [];

        if ($statut !== null && in_array($statut, RendezVous::STATUTS, true)) {
            $sql .= ' AND r.statut = ?';
            $params[] = $statut;
        }

        $sql .= ' ORDER BY r.date_rendezvous DESC, r.heure_rendezvous DESC';
        $q = connexion()->prepare($sql);
        $q->execute($params);

        return array_map(static fn(array $r): array => RendezVous::fromArray($r)->toArray(), $q->fetchAll());
    }

    public function listerParUtilisateur(int $userId): array
    {
        $q = connexion()->prepare(
            'SELECT r.*, p.nom AS praticien_nom, p.prenom AS praticien_prenom, p.specialite,
                    e.nom AS etablissement_nom
             FROM rendez_vous r
             INNER JOIN praticiens p ON p.id_praticien = r.id_praticien
             LEFT JOIN etablissements_sante e ON e.id = p.etablissement_id
             WHERE r.utilisateur_id = ?
             ORDER BY r.date_rendezvous DESC, r.heure_rendezvous DESC'
        );
        $q->execute([$userId]);

        return array_map(static fn(array $r): array => RendezVous::fromArray($r)->toArray(), $q->fetchAll());
    }

    public function statistiques(): array
    {
        exigerRole(['ADMIN', 'RESPONSABLE_RDV']);
        $pdo = connexion();

        $totaux = [
            'praticiens' => (int)$pdo->query('SELECT COUNT(*) FROM praticiens')->fetchColumn(),
            'rdv_total' => (int)$pdo->query('SELECT COUNT(*) FROM rendez_vous')->fetchColumn(),
            'en_attente' => (int)$pdo->query("SELECT COUNT(*) FROM rendez_vous WHERE statut = 'En attente'")->fetchColumn(),
            'confirmes' => (int)$pdo->query("SELECT COUNT(*) FROM rendez_vous WHERE statut = 'Confirmé'")->fetchColumn(),
            'termines' => (int)$pdo->query("SELECT COUNT(*) FROM rendez_vous WHERE statut = 'Terminé'")->fetchColumn(),
            'annules' => (int)$pdo->query("SELECT COUNT(*) FROM rendez_vous WHERE statut = 'Annulé'")->fetchColumn(),
            'a_venir' => (int)$pdo->query("SELECT COUNT(*) FROM rendez_vous WHERE date_rendezvous >= CURDATE() AND statut IN ('En attente','Confirmé')")->fetchColumn(),
            'utilisateurs' => (int)$pdo->query('SELECT COUNT(*) FROM utilisateurs')->fetchColumn(),
            'utilisateurs_actifs' => (int)$pdo->query('SELECT COUNT(*) FROM utilisateurs WHERE actif = 1')->fetchColumn(),
        ];

        $parSpecialite = $pdo->query(
            'SELECT p.specialite,
                    COUNT(DISTINCT p.id_praticien) AS nb_praticiens,
                    COUNT(r.id_rendezvous) AS nb_rdv,
                    SUM(CASE WHEN r.statut = \'Confirmé\' THEN 1 ELSE 0 END) AS nb_confirmes,
                    SUM(CASE WHEN r.statut = \'En attente\' THEN 1 ELSE 0 END) AS nb_attente
             FROM praticiens p
             LEFT JOIN rendez_vous r ON r.id_praticien = p.id_praticien
             GROUP BY p.specialite
             ORDER BY nb_rdv DESC, p.specialite ASC'
        )->fetchAll();

        $parPraticien = $pdo->query(
            'SELECT p.id_praticien, p.nom, p.prenom, p.specialite, e.nom AS etablissement_nom,
                    COUNT(r.id_rendezvous) AS total_rdv,
                    SUM(CASE WHEN r.statut = \'Confirmé\' THEN 1 ELSE 0 END) AS confirmes,
                    SUM(CASE WHEN r.statut = \'En attente\' THEN 1 ELSE 0 END) AS en_attente,
                    SUM(CASE WHEN r.statut = \'Terminé\' THEN 1 ELSE 0 END) AS termines
             FROM praticiens p
             LEFT JOIN etablissements_sante e ON e.id = p.etablissement_id
             LEFT JOIN rendez_vous r ON r.id_praticien = p.id_praticien
             GROUP BY p.id_praticien, p.nom, p.prenom, p.specialite, e.nom
             ORDER BY total_rdv DESC, p.nom ASC'
        )->fetchAll();

        $parRole = $pdo->query('SELECT role, COUNT(*) AS total, SUM(CASE WHEN actif = 1 THEN 1 ELSE 0 END) AS actifs FROM utilisateurs GROUP BY role ORDER BY total DESC')->fetchAll();

        return [
            'totaux' => $totaux,
            'parSpecialite' => $parSpecialite,
            'parPraticien' => $parPraticien,
            'parRole' => $parRole,
        ];
    }

    public function reserver(array $post, array $user): array
    {
        verifierCsrf();

        $idPraticien = (int)($post['id_praticien'] ?? 0);
        $date = trim((string)($post['date_rendezvous'] ?? ''));
        $heure = trim((string)($post['heure_rendezvous'] ?? ''));
        $motif = trim((string)($post['motif'] ?? ''));
        $telephone = trim((string)($post['patient_telephone'] ?? ''));

        $errors = $this->validerCreneau($idPraticien, $date, $heure, $motif, $telephone, true);
        if ($errors) return $errors;

        $heureSql = strlen($heure) === 5 ? $heure . ':00' : $heure;

        if ($this->creneauDejaPrisPraticien($idPraticien, $date, $heureSql)) {
            return ['Ce praticien a déjà un rendez-vous réservé à cette date et cet horaire. Choisissez un autre créneau.'];
        }

        if ($this->creneauDejaPrisPatient((int)$user['id'], $date, $heureSql)) {
            return ['Vous avez déjà un rendez-vous prévu à cette même date et heure.'];
        }

        $rdv = new RendezVous(
            null,
            $date,
            $heureSql,
            $motif,
            'En attente',
            $idPraticien,
            (int)$user['id'],
            (string)$user['nom'],
            $telephone !== '' ? $telephone : null
        );

        try {
            $q = connexion()->prepare(
                'INSERT INTO rendez_vous (date_rendezvous, heure_rendezvous, motif, statut, id_praticien, utilisateur_id, patient_nom, patient_telephone)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $q->execute([
                $rdv->getDateRendezVous(),
                $rdv->getHeureRendezVous(),
                $rdv->getMotif(),
                $rdv->getStatut(),
                $rdv->getIdPraticien(),
                $rdv->getUtilisateurId(),
                $rdv->getPatientNom(),
                $rdv->getPatientTelephone(),
            ]);
        } catch (PDOException) {
            return ['Impossible d’enregistrer votre rendez-vous pour le moment. Réessayez dans un instant.'];
        }

        return [];
    }

    public function enregistrerBackOffice(array $post, ?int $id = null): array
    {
        exigerRole(['ADMIN', 'RESPONSABLE_RDV']);
        verifierCsrf();

        $idPraticien = (int)($post['id_praticien'] ?? 0);
        $date = trim((string)($post['date_rendezvous'] ?? ''));
        $heure = trim((string)($post['heure_rendezvous'] ?? ''));
        $motif = trim((string)($post['motif'] ?? ''));
        $statut = trim((string)($post['statut'] ?? 'Confirmé'));
        $patientNom = trim((string)($post['patient_nom'] ?? ''));
        $telephone = trim((string)($post['patient_telephone'] ?? ''));
        $userRaw = trim((string)($post['utilisateur_id'] ?? ''));
        $userId = ($userRaw !== '' && ctype_digit($userRaw) && (int)$userRaw > 0) ? (int)$userRaw : null;

        $dateHeureModifiee = true;
        if ($id !== null && $id > 0) {
            $ancien = connexion()->prepare('SELECT date_rendezvous, heure_rendezvous FROM rendez_vous WHERE id_rendezvous = ?');
            $ancien->execute([$id]);
            $ancienneLigne = $ancien->fetch();
            if (!$ancienneLigne) return ['Rendez-vous introuvable.'];
            $dateHeureModifiee = (string)$ancienneLigne['date_rendezvous'] !== $date
                || substr((string)$ancienneLigne['heure_rendezvous'], 0, 5) !== substr($heure, 0, 5);
        }

        $errors = $this->validerCreneau(
            $idPraticien,
            $date,
            $heure,
            $motif,
            $telephone,
            $id === null || $id <= 0 || $dateHeureModifiee
        );
        if (!in_array($statut, RendezVous::STATUTS, true)) {
            $errors[] = 'Statut de rendez-vous invalide.';
        }
        if ($userId !== null) {
            $uq = connexion()->prepare('SELECT nom FROM utilisateurs WHERE id = ?');
            $uq->execute([$userId]);
            $uRow = $uq->fetch();
            if (!$uRow) {
                $errors[] = 'Compte patient introuvable.';
            } elseif ($patientNom === '') {
                $patientNom = (string)$uRow['nom'];
            }
        }
        if (mb_strlen($patientNom) < 2 || mb_strlen($patientNom) > 120) {
            $errors[] = 'Le nom du patient doit contenir entre 2 et 120 caractères.';
        }

        if ($errors) return $errors;

        $heureSql = strlen($heure) === 5 ? $heure . ':00' : $heure;
        if ($statut !== 'Annulé') {
            if ($this->creneauDejaPrisPraticien($idPraticien, $date, $heureSql, $id)) {
                return ['Ce praticien a déjà un autre rendez-vous actif à cette date et cet horaire.'];
            }
            if ($userId !== null && $this->creneauDejaPrisPatient($userId, $date, $heureSql, $id)) {
                return ['Ce patient a déjà un autre rendez-vous actif à cette date et cet horaire.'];
            }
        }

        try {
            if ($id !== null && $id > 0) {
                $q = connexion()->prepare(
                    'UPDATE rendez_vous
                     SET id_praticien = ?, utilisateur_id = ?, patient_nom = ?, patient_telephone = ?,
                         date_rendezvous = ?, heure_rendezvous = ?, motif = ?, statut = ?
                     WHERE id_rendezvous = ?'
                );
                $q->execute([
                    $idPraticien,
                    $userId,
                    $patientNom,
                    $telephone !== '' ? $telephone : null,
                    $date,
                    $heureSql,
                    $motif,
                    $statut,
                    $id,
                ]);
            } else {
                $q = connexion()->prepare(
                    'INSERT INTO rendez_vous (date_rendezvous, heure_rendezvous, motif, statut, id_praticien, utilisateur_id, patient_nom, patient_telephone)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $q->execute([
                    $date,
                    $heureSql,
                    $motif,
                    $statut,
                    $idPraticien,
                    $userId,
                    $patientNom,
                    $telephone !== '' ? $telephone : null,
                ]);
            }
        } catch (PDOException) {
            return ['Impossible d’enregistrer ce rendez-vous. Vérifiez les champs saisis.'];
        }

        return [];
    }

    public function changerStatut(int $id, string $statut): array
    {
        exigerRole(['ADMIN', 'RESPONSABLE_RDV']);
        verifierCsrf();

        if (!in_array($statut, RendezVous::STATUTS, true)) {
            return ['Statut de rendez-vous invalide.'];
        }

        $q = connexion()->prepare('UPDATE rendez_vous SET statut = ? WHERE id_rendezvous = ?');
        $q->execute([$statut, $id]);
        if ($q->rowCount() === 0) {
            $chk = connexion()->prepare('SELECT id_rendezvous FROM rendez_vous WHERE id_rendezvous = ?');
            $chk->execute([$id]);
            if (!$chk->fetch()) return ['Rendez-vous introuvable.'];
        }
        return [];
    }

    public function annulerParPatient(int $id, int $userId): array
    {
        verifierCsrf();
        $chk = connexion()->prepare('SELECT statut FROM rendez_vous WHERE id_rendezvous = ? AND utilisateur_id = ?');
        $chk->execute([$id, $userId]);
        $row = $chk->fetch();
        if (!$row) return ['Rendez-vous introuvable dans votre espace.'];
        if ($row['statut'] === 'Terminé') return ['Un rendez-vous déjà terminé ne peut pas être annulé.'];

        $q = connexion()->prepare("UPDATE rendez_vous SET statut = 'Annulé' WHERE id_rendezvous = ? AND utilisateur_id = ?");
        $q->execute([$id, $userId]);
        return [];
    }

    public function supprimer(int $id): array
    {
        exigerRole(['ADMIN', 'RESPONSABLE_RDV']);
        verifierCsrf();

        try {
            $q = connexion()->prepare('DELETE FROM rendez_vous WHERE id_rendezvous = ?');
            $q->execute([$id]);
            if ($q->rowCount() === 0) return ['Rendez-vous introuvable ou déjà supprimé.'];
        } catch (PDOException) {
            return ['Impossible de supprimer ce rendez-vous pour le moment.'];
        }
        return [];
    }

    public function creneauxDisponibles(int $idPraticien, string $date): array
    {
        if ($idPraticien <= 0) {
            return ['ok' => false, 'message' => 'Sélectionnez un praticien.', 'creneaux' => []];
        }

        $dateObj = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if (!$dateObj || $dateObj->format('Y-m-d') !== $date || $dateObj < new DateTimeImmutable('today')) {
            return ['ok' => false, 'message' => 'Choisissez une date valide dans le futur.', 'creneaux' => []];
        }

        $q = connexion()->prepare('SELECT jours_travail FROM praticiens WHERE id_praticien = ?');
        $q->execute([$idPraticien]);
        $praticien = $q->fetch();
        if (!$praticien) {
            return ['ok' => false, 'message' => 'Praticien introuvable.', 'creneaux' => []];
        }

        $jours = array_filter(array_map('intval', explode(',', (string)$praticien['jours_travail'])));
        if (!in_array((int)$dateObj->format('N'), $jours, true)) {
            return ['ok' => true, 'message' => 'Ce praticien ne travaille pas ce jour-là.', 'creneaux' => []];
        }

        $q = connexion()->prepare(
            "SELECT heure_rendezvous FROM rendez_vous
             WHERE id_praticien = ? AND date_rendezvous = ? AND statut <> 'Annulé'"
        );
        $q->execute([$idPraticien, $date]);
        $pris = array_map(static fn(array $row): string => substr((string)$row['heure_rendezvous'], 0, 5), $q->fetchAll());

        $creneaux = [];
        for ($minutes = 7 * 60; $minutes <= 21 * 60; $minutes += 30) {
            $heure = sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
            if ($date === date('Y-m-d') && $heure <= date('H:i')) {
                continue;
            }
            if (!in_array($heure, $pris, true)) {
                $creneaux[] = $heure;
            }
        }

        return [
            'ok' => true,
            'message' => $creneaux ? 'Créneaux disponibles.' : 'Aucun créneau disponible pour cette date.',
            'creneaux' => $creneaux,
        ];
    }

    private function praticienTravailleLe(int $idPraticien, DateTimeImmutable $date): bool
    {
        $q = connexion()->prepare('SELECT jours_travail FROM praticiens WHERE id_praticien = ?');
        $q->execute([$idPraticien]);
        $jours = $q->fetchColumn();
        if ($jours === false) return false;

        $joursAutorises = array_filter(array_map('intval', explode(',', (string)$jours)));
        return in_array((int)$date->format('N'), $joursAutorises, true);
    }

    private function validerCreneau(int $idPraticien, string $date, string $heure, string $motif, string $telephone, bool $exigerFutur): array
    {
        $errors = [];

        if ($idPraticien <= 0) {
            $errors[] = 'Sélectionnez un praticien.';
        } else {
            $chk = connexion()->prepare('SELECT id_praticien FROM praticiens WHERE id_praticien = ?');
            $chk->execute([$idPraticien]);
            if (!$chk->fetch()) $errors[] = 'Le praticien sélectionné est introuvable.';
        }

        $dateObj = DateTimeImmutable::createFromFormat('Y-m-d', $date);
        if (!$dateObj || $dateObj->format('Y-m-d') !== $date) {
            $errors[] = 'Date de rendez-vous invalide (format AAAA-MM-JJ).';
        } else {
            if ($idPraticien > 0 && !$this->praticienTravailleLe($idPraticien, $dateObj)) {
                $errors[] = 'Ce praticien ne travaille pas le jour sélectionné. Choisissez une autre date.';
            }
            if ($exigerFutur) {
            $today = new DateTimeImmutable('today');
            $maxDate = $today->modify('+1 year');
            if ($dateObj < $today) {
                $errors[] = 'La date du rendez-vous ne peut pas être dans le passé.';
            } elseif ($dateObj > $maxDate) {
                $errors[] = 'La réservation est limitée à 12 mois à l’avance.';
            }
            }
        }

        if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $heure)) {
            $errors[] = 'Horaire invalide (format 24h HH:MM attendu).';
        } else {
            $hm = substr($heure, 0, 5);
            $minutes = (int)substr($hm, 3, 2);
            if ($hm < '07:00' || $hm > '21:00') {
                $errors[] = 'Les consultations sont ouvertes entre 07:00 et 21:00 (format 24h).';
            } elseif (!in_array($minutes, [0, 30], true) || ($hm === '21:00' && $minutes !== 0)) {
                $errors[] = 'Choisissez un créneau proposé, toutes les 30 minutes.';
            } elseif ($exigerFutur && $dateObj && $dateObj->format('Y-m-d') === date('Y-m-d') && $hm <= date('H:i')) {
                $errors[] = 'Cet horaire est déjà passé pour aujourd’hui.';
            }
        }

        if (mb_strlen($motif) < 4 || mb_strlen($motif) > 500) {
            $errors[] = 'Précisez le motif de la consultation (4 à 500 caractères).';
        }

        if ($telephone !== '' && !preg_match('/^[+0-9\s\-().]{8,30}$/', $telephone)) {
            $errors[] = 'Numéro de téléphone patient invalide.';
        }

        return $errors;
    }

    private function creneauDejaPrisPraticien(int $idPraticien, string $date, string $heureSql, ?int $excludeId = null): bool
    {
        $sql = "SELECT id_rendezvous FROM rendez_vous
                WHERE id_praticien = ? AND date_rendezvous = ? AND heure_rendezvous = ? AND statut <> 'Annulé'";
        $params = [$idPraticien, $date, $heureSql];
        if ($excludeId !== null && $excludeId > 0) {
            $sql .= ' AND id_rendezvous <> ?';
            $params[] = $excludeId;
        }
        $q = connexion()->prepare($sql);
        $q->execute($params);
        return (bool)$q->fetch();
    }

    private function creneauDejaPrisPatient(int $userId, string $date, string $heureSql, ?int $excludeId = null): bool
    {
        $sql = "SELECT id_rendezvous FROM rendez_vous
                WHERE utilisateur_id = ? AND date_rendezvous = ? AND heure_rendezvous = ? AND statut <> 'Annulé'";
        $params = [$userId, $date, $heureSql];
        if ($excludeId !== null && $excludeId > 0) {
            $sql .= ' AND id_rendezvous <> ?';
            $params[] = $excludeId;
        }
        $q = connexion()->prepare($sql);
        $q->execute($params);
        return (bool)$q->fetch();
    }
}
