<?php

declare(strict_types=1);

final class LaboratoireController
{
    public const DEMANDE_STATUTS = [
        'EN_ATTENTE' => ['En attente', 'warn'],
        'PRELEVEMENT_FAIT' => ['Prélèvement fait', 'neutral'],
        'TERMINE' => ['Terminée', 'ok'],
        'ANNULE' => ['Annulée', 'danger'],
    ];

    public function listerAnalyses(?string $type = null, ?int $etabId = null): array
    {
        $sql = 'SELECT a.*, e.nom AS laboratoire_nom, e.ville AS laboratoire_ville,
                       (SELECT COUNT(*) FROM compte_rendu_analyse c WHERE c.id_analyse = a.id) AS nb_comptes_rendus
                FROM analyse_medicale a
                LEFT JOIN etablissements_sante e ON e.id = a.etablissement_id
                WHERE 1=1';
        $params = [];
        if ($type !== null && $type !== '' && in_array($type, AnalyseMedicale::TYPES_ECHANTILLON, true)) {
            $sql .= ' AND a.type_echantillon = :type';
            $params['type'] = $type;
        }
        if ($etabId !== null && $etabId > 0) {
            $sql .= ' AND a.etablissement_id = :etab';
            $params['etab'] = $etabId;
        }
        $sql .= ' ORDER BY a.nom ASC';
        $stmt = connexion()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function laboratoires(): array
    {
        return connexion()->query("SELECT * FROM etablissements_sante WHERE type = 'laboratoire' ORDER BY nom ASC")->fetchAll();
    }

    public function listerPatientsPourLabo(): array
    {
        exigerRole(['ADMIN', 'RESPONSABLE_LABO']);
        return connexion()->query("SELECT id, nom, email FROM utilisateurs WHERE actif = 1 ORDER BY nom ASC")->fetchAll();
    }

    public function listerDemandes(?int $utilisateurId = null): array
    {
        // EXTERNE JOIN: demandes_analyse.utilisateur_id -> utilisateurs.id (BloodLink) & etablissement_id -> etablissements_sante.id (Annuaire)
        $sql = 'SELECT d.*, a.nom AS analyse_nom, a.type_echantillon, a.prix,
                       e.nom AS laboratoire_nom, e.ville AS laboratoire_ville,
                       u.email AS compte_email
                FROM demandes_analyse d
                JOIN analyse_medicale a ON a.id = d.id_analyse
                LEFT JOIN etablissements_sante e ON e.id = COALESCE(d.etablissement_id, a.etablissement_id)
                LEFT JOIN utilisateurs u ON u.id = d.utilisateur_id';
        if ($utilisateurId !== null) {
            $stmt = connexion()->prepare($sql . ' WHERE d.utilisateur_id = ? ORDER BY d.date_souhaitee DESC, d.id DESC');
            $stmt->execute([$utilisateurId]);
            return $stmt->fetchAll();
        }
        return connexion()->query($sql . ' ORDER BY d.date_souhaitee DESC, d.id DESC')->fetchAll();
    }

    public function reserverDemande(array $post): array
    {
        $user = exigerConnexion();
        verifierCsrf();

        $idAnalyse = (int)($post['id_analyse'] ?? 0);
        $date = trim((string)($post['date_souhaitee'] ?? ''));
        $heure = trim((string)($post['heure_souhaitee'] ?? '09:00'));
        $aDomicile = !empty($post['a_domicile']);
        $adresse = trim((string)($post['adresse_domicile'] ?? ''));

        $qA = connexion()->prepare('SELECT id, etablissement_id FROM analyse_medicale WHERE id = ?');
        $qA->execute([$idAnalyse]);
        $analyseRow = $qA->fetch();

        $errors = [];
        if (!$analyseRow) $errors[] = 'Sélectionnez une analyse médicale valide.';
        $dtDem = parseDateReelle($date);
        $todayDem = new DateTimeImmutable('today');
        $maxDem = $todayDem->modify('+1 year');
        if (!$dtDem || $dtDem < $todayDem || $dtDem > $maxDem) $errors[] = 'Choisissez une date de prélèvement réaliste (entre aujourd’hui et le ' . $maxDem->format('d/m/Y') . ').';
        if (!preg_match('/^(?:0[6-9]|1[0-9]|20):[0-5]\d$|^21:00$/', $heure)) $errors[] = 'Saisissez un horaire réaliste entre 06:00 et 21:00.';
        if ($aDomicile && (mb_strlen($adresse) < 5 || mb_strlen($adresse) > 255)) {
            $errors[] = 'Indiquez une adresse de prélèvement à domicile (5 à 255 caractères).';
        }
        if ($errors) return $errors;

        $stmt = connexion()->prepare(
            'INSERT INTO demandes_analyse (id_analyse, etablissement_id, utilisateur_id, nom_patient, date_souhaitee, heure_souhaitee, a_domicile, adresse_domicile, statut)
             VALUES (?,?,?,?,?,?,?,?,?)'
        );
        $stmt->execute([
            $idAnalyse,
            $analyseRow['etablissement_id'] ?: null,
            (int)$user['id'],
            (string)$user['nom'],
            $date,
            $heure . ':00',
            $aDomicile ? 1 : 0,
            $aDomicile ? $adresse : null,
            'EN_ATTENTE',
        ]);
        return [];
    }

    public function annulerDemande(int $id): void
    {
        $user = exigerConnexion();
        verifierCsrf();
        $stmt = connexion()->prepare("UPDATE demandes_analyse SET statut = 'ANNULE' WHERE id = ? AND utilisateur_id = ? AND statut = 'EN_ATTENTE'");
        $stmt->execute([$id, (int)$user['id']]);
    }

    public function changerStatutDemande(int $id, string $statut): void
    {
        exigerRole(['ADMIN', 'RESPONSABLE_LABO']);
        verifierCsrf();
        if (!array_key_exists($statut, self::DEMANDE_STATUTS)) {
            throw new RuntimeException('Statut de demande invalide.');
        }
        connexion()->prepare('UPDATE demandes_analyse SET statut = ? WHERE id = ?')->execute([$statut, $id]);
    }

    public function supprimerDemande(int $id): void
    {
        exigerRole(['ADMIN', 'RESPONSABLE_LABO']);
        verifierCsrf();
        connexion()->prepare('UPDATE compte_rendu_analyse SET demande_id = NULL WHERE demande_id = ?')->execute([$id]);
        connexion()->prepare('DELETE FROM demandes_analyse WHERE id = ?')->execute([$id]);
    }

    public function listerComptesRendus(?int $utilisateurId = null, ?string $recherchePatient = null): array
    {
        // EXTERNE JOIN: compte_rendu_analyse.utilisateur_id -> utilisateurs.id (BloodLink) & etablissement_id -> etablissements_sante.id (Annuaire)
        $sql = 'SELECT c.*, a.nom AS analyse_nom, a.type_echantillon, a.prix,
                       e.nom AS laboratoire_nom, e.ville AS laboratoire_ville,
                       u.nom AS compte_nom, u.email AS compte_email
                FROM compte_rendu_analyse c
                JOIN analyse_medicale a ON a.id = c.id_analyse
                LEFT JOIN etablissements_sante e ON e.id = a.etablissement_id
                LEFT JOIN utilisateurs u ON u.id = c.utilisateur_id
                WHERE 1=1';
        $params = [];
        if ($utilisateurId !== null) {
            $sql .= ' AND c.utilisateur_id = :uid';
            $params['uid'] = $utilisateurId;
        }
        if ($recherchePatient !== null && trim($recherchePatient) !== '') {
            $sql .= ' AND c.nom_patient LIKE :pat';
            $params['pat'] = '%' . trim($recherchePatient) . '%';
        }
        $sql .= ' ORDER BY c.date_prelevement DESC, c.id DESC';
        $stmt = connexion()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function sauverAnalyse(array $post, ?int $id = null): array
    {
        exigerRole(['ADMIN', 'RESPONSABLE_LABO']);
        verifierCsrf();

        $nom = trim((string)($post['nom'] ?? ''));
        $description = trim((string)($post['description'] ?? ''));
        $type = trim((string)($post['type_echantillon'] ?? 'Sang'));
        $prixRaw = str_replace(',', '.', trim((string)($post['prix'] ?? '')));
        $delai = (int)($post['delai_heures'] ?? 0);
        $aJeun = !empty($post['a_jeun']);
        $etabId = (int)($post['etablissement_id'] ?? 0);

        $errors = [];
        if (mb_strlen($nom) < 3 || mb_strlen($nom) > 120) $errors[] = 'Le nom de l’analyse doit contenir entre 3 et 120 caractères.';
        if (mb_strlen($description) < 4 || mb_strlen($description) > 255) $errors[] = 'Description invalide (4 à 255 caractères).';
        if (!in_array($type, AnalyseMedicale::TYPES_ECHANTILLON, true)) $errors[] = 'Type d’échantillon invalide.';
        if (!is_numeric($prixRaw) || (float)$prixRaw < 0.5 || (float)$prixRaw > 10000) $errors[] = 'Le prix doit être compris entre 0,5 et 10 000 DT.';
        if ($delai < 1 || $delai > 720) $errors[] = 'Le délai doit être compris entre 1 et 720 heures.';
        if ($errors) return $errors;

        $analyse = new AnalyseMedicale($id, $nom, $description, $type, (float)$prixRaw, $delai, $aJeun, $etabId > 0 ? $etabId : null, date('Y-m-d'));

        if ($id) {
            $stmt = connexion()->prepare('UPDATE analyse_medicale SET nom=?, description=?, type_echantillon=?, prix=?, delai_heures=?, a_jeun=?, etablissement_id=? WHERE id=?');
            $stmt->execute([$analyse->getNom(), $analyse->getDescription(), $analyse->getTypeEchantillon(), $analyse->getPrix(), $analyse->getDelaiHeures(), $analyse->isAJeun() ? 1 : 0, $analyse->getEtablissementId(), $id]);
        } else {
            $stmt = connexion()->prepare('INSERT INTO analyse_medicale (nom, description, type_echantillon, prix, delai_heures, a_jeun, etablissement_id, date_ajout) VALUES (?,?,?,?,?,?,?,?)');
            $stmt->execute([$analyse->getNom(), $analyse->getDescription(), $analyse->getTypeEchantillon(), $analyse->getPrix(), $analyse->getDelaiHeures(), $analyse->isAJeun() ? 1 : 0, $analyse->getEtablissementId(), $analyse->getDateAjout()]);
        }
        return [];
    }

    public function supprimerAnalyse(int $id): void
    {
        exigerRole(['ADMIN', 'RESPONSABLE_LABO']);
        verifierCsrf();
        $qCr = connexion()->prepare('SELECT COUNT(*) FROM compte_rendu_analyse WHERE id_analyse = ?');
        $qCr->execute([$id]);
        if ((int)$qCr->fetchColumn() > 0) {
            throw new RuntimeException('Suppression refusée : cette analyse est déjà rattachée à des comptes rendus patients.');
        }
        $qDem = connexion()->prepare("SELECT COUNT(*) FROM demandes_analyse WHERE id_analyse = ? AND statut <> 'ANNULE'");
        $qDem->execute([$id]);
        if ((int)$qDem->fetchColumn() > 0) {
            throw new RuntimeException('Suppression refusée : cette analyse possède encore des demandes actives.');
        }
        connexion()->prepare("DELETE FROM demandes_analyse WHERE id_analyse = ? AND statut = 'ANNULE'")->execute([$id]);
        connexion()->prepare('DELETE FROM analyse_medicale WHERE id = ?')->execute([$id]);
    }

    public function sauverCompteRendu(array $post, ?int $id = null): array
    {
        exigerRole(['ADMIN', 'RESPONSABLE_LABO']);
        verifierCsrf();

        $demandeId = (int)($post['demande_id'] ?? 0);
        $idAnalyse = (int)($post['id_analyse'] ?? 0);
        $utilisateurId = (int)($post['utilisateur_id'] ?? 0);
        $nomPatient = trim((string)($post['nom_patient'] ?? ''));
        $datePrel = trim((string)($post['date_prelevement'] ?? ''));
        $resultat = trim((string)($post['resultat'] ?? ''));
        $interpretation = trim((string)($post['interpretation'] ?? 'Normal'));
        $commentaire = trim((string)($post['commentaire'] ?? ''));

        if ($demandeId > 0) {
            $qDem = connexion()->prepare('SELECT id_analyse, utilisateur_id, nom_patient FROM demandes_analyse WHERE id = ?');
            $qDem->execute([$demandeId]);
            $demRow = $qDem->fetch();
            if ($demRow) {
                $idAnalyse = (int)$demRow['id_analyse'];
                $utilisateurId = (int)($demRow['utilisateur_id'] ?? 0);
                $nomPatient = (string)$demRow['nom_patient'];
            } else {
                $demandeId = 0;
            }
        }

        if ($utilisateurId > 0 && $nomPatient === '') {
            $q = connexion()->prepare('SELECT nom FROM utilisateurs WHERE id = ?');
            $q->execute([$utilisateurId]);
            $nomPatient = (string)($q->fetchColumn() ?: '');
        }

        $errors = [];
        if ($idAnalyse <= 0) $errors[] = 'Choisissez une analyse médicale.';
        if (mb_strlen($nomPatient) < 3 || mb_strlen($nomPatient) > 120) $errors[] = 'Le nom du patient doit contenir au moins 3 caractères.';
        $dtPrel = parseDateReelle($datePrel);
        $todayPrel = new DateTimeImmutable('today');
        $minPrel = $todayPrel->modify('-5 years');
        if (!$dtPrel || $dtPrel < $minPrel || $dtPrel > $todayPrel) $errors[] = 'Date de prélèvement invalide (entre ' . $minPrel->format('d/m/Y') . ' et aujourd’hui).';
        if (mb_strlen($resultat) < 3) $errors[] = 'Le résultat de l’analyse est obligatoire.';
        if (!in_array($interpretation, CompteRenduAnalyse::INTERPRETATIONS, true)) $errors[] = 'Interprétation invalide (Normal ou Anormal).';
        if ($errors) return $errors;

        $cr = new CompteRenduAnalyse($id, $idAnalyse, $utilisateurId > 0 ? $utilisateurId : null, $nomPatient, $datePrel, $resultat, $interpretation, $commentaire !== '' ? $commentaire : null, date('Y-m-d'));

        if ($id) {
            $stmt = connexion()->prepare('UPDATE compte_rendu_analyse SET id_analyse=?, demande_id=?, utilisateur_id=?, nom_patient=?, date_prelevement=?, resultat=?, interpretation=?, commentaire=? WHERE id=?');
            $stmt->execute([$cr->getIdAnalyse(), $demandeId > 0 ? $demandeId : null, $cr->getUtilisateurId(), $cr->getNomPatient(), $cr->getDatePrelevement(), $cr->getResultat(), $cr->getInterpretation(), $cr->getCommentaire(), $id]);
        } else {
            $stmt = connexion()->prepare('INSERT INTO compte_rendu_analyse (id_analyse, demande_id, utilisateur_id, nom_patient, date_prelevement, resultat, interpretation, commentaire, date_creation) VALUES (?,?,?,?,?,?,?,?,?)');
            $stmt->execute([$cr->getIdAnalyse(), $demandeId > 0 ? $demandeId : null, $cr->getUtilisateurId(), $cr->getNomPatient(), $cr->getDatePrelevement(), $cr->getResultat(), $cr->getInterpretation(), $cr->getCommentaire(), $cr->getDateCreation()]);
        }
        if ($demandeId > 0) {
            connexion()->prepare("UPDATE demandes_analyse SET statut = 'TERMINE' WHERE id = ?")->execute([$demandeId]);
        }
        return [];
    }

    public function supprimerCompteRendu(int $id): void
    {
        exigerRole(['ADMIN', 'RESPONSABLE_LABO']);
        verifierCsrf();
        connexion()->prepare('DELETE FROM compte_rendu_analyse WHERE id = ?')->execute([$id]);
    }
}
