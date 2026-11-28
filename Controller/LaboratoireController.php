<?php
declare(strict_types=1);

final class LaboratoireController
{
    public const ROLES = ['ADMIN', 'RESPONSABLE_LABO'];

    public function catalogue(array $query = []): array
    {
        $filtres = [
            'q' => mb_substr(champ($query, 'q'), 0, 120),
            'type' => mb_substr(champ($query, 'type'), 0, 40),
            'ville' => mb_substr(champ($query, 'ville'), 0, 100),
        ];
        $sql = "SELECT a.*, e.nom AS laboratoire, e.ville
                FROM analyse_medicale a LEFT JOIN etablissements_sante e
                    ON e.id = a.etablissement_id AND e.type = 'laboratoire'
                WHERE 1 = 1";
        $params = [];
        if ($filtres['q'] !== '') {
            $term = '%' . strtr($filtres['q'], ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            $sql .= " AND (a.nom LIKE ? ESCAPE '!' OR a.description LIKE ? ESCAPE '!' OR e.nom LIKE ? ESCAPE '!')";
            $params = [$term, $term, $term];
        }
        if ($filtres['type'] !== '') {
            $sql .= ' AND a.type_echantillon = ?';
            $params[] = $filtres['type'];
        }
        if ($filtres['ville'] !== '') {
            $sql .= ' AND e.ville = ?';
            $params[] = $filtres['ville'];
        }
        $q = $this->requete($sql . ' ORDER BY a.nom, a.id', $params);
        return [
            'analyses' => array_map(AnalyseMedicale::fromArray(...), $q->fetchAll()),
            'filtres' => $filtres,
            'types' => $this->requete('SELECT DISTINCT type_echantillon FROM analyse_medicale ORDER BY type_echantillon')->fetchAll(PDO::FETCH_COLUMN),
            'villes' => $this->requete("SELECT DISTINCT ville FROM etablissements_sante WHERE type = 'laboratoire' ORDER BY ville")->fetchAll(PDO::FETCH_COLUMN),
        ];
    }

    public function espacePatient(): array
    {
        $user = exigerRole(['DONNEUR']);
        return [
            'demandes' => $this->demandes((int)$user['id']),
            'rapports' => $this->rapports((int)$user['id']),
        ];
    }

    public function espaceGestion(): array
    {
        exigerRole(self::ROLES);
        return $this->catalogue() + [
            'demandes' => $this->demandes(),
            'rapports' => $this->rapports(),
            'laboratoires' => $this->requete("SELECT id, nom, ville FROM etablissements_sante WHERE type = 'laboratoire' ORDER BY nom")->fetchAll(),
            'patients' => $this->requete("SELECT id, nom, email FROM utilisateurs WHERE role = 'DONNEUR' ORDER BY nom, id")->fetchAll(),
        ];
    }

    public function reserver(array $post): void
    {
        $user = exigerRole(['DONNEUR']);
        verifierCsrf();
        $analyseId = identifiant($post, 'id_analyse');
        $date = champ($post, 'date_souhaitee');
        $heure = champ($post, 'heure_souhaitee');
        $domicile = isset($post['a_domicile']);
        $adresse = $domicile ? champ($post, 'adresse_domicile') : null;
        if (!dateValide($date) || $date < date('Y-m-d')) {
            throw new DomainException('Choisissez une date à partir d’aujourd’hui.');
        }
        if (!preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $heure)) {
            throw new DomainException('Saisissez une heure au format 24 h (HH:MM).');
        }
        if ($domicile && (mb_strlen($adresse) < 5 || mb_strlen($adresse) > 255)) {
            throw new DomainException('Indiquez une adresse de prélèvement de 5 à 255 caractères.');
        }

        $q = $this->requete(
            'INSERT INTO demandes_analyse (id_analyse, etablissement_id, utilisateur_id, nom_patient, date_souhaitee,
                heure_souhaitee, a_domicile, adresse_domicile)
             SELECT id, etablissement_id, ?, ?, ?, ?, ?, ? FROM analyse_medicale WHERE id = ?',
            [$user['id'], $user['nom'], $date, $heure, (int)$domicile, $adresse, $analyseId],
        );
        if ($q->rowCount() === 0) {
            throw new DomainException('Cette analyse n’est plus disponible.');
        }
    }

    public function annuler(array $post): void
    {
        $user = exigerRole(['DONNEUR']);
        verifierCsrf();
        $q = $this->requete(
            "UPDATE demandes_analyse SET statut = 'ANNULE' WHERE id = ? AND utilisateur_id = ? AND statut = 'EN_ATTENTE'",
            [identifiant($post, 'id'), $user['id']],
        );
        if ($q->rowCount() === 0) {
            throw new DomainException('Cette demande ne peut plus être annulée.');
        }
    }

    public function enregistrerAnalyse(array $post): void
    {
        exigerRole(self::ROLES);
        verifierCsrf();
        $id = identifiant($post, 'id', true);
        $nom = champ($post, 'nom');
        $description = champ($post, 'description');
        $type = champ($post, 'type_echantillon');
        $prix = str_replace(',', '.', champ($post, 'prix'));
        $delai = champ($post, 'delai_heures');
        $etablissement = identifiant($post, 'etablissement_id', true);
        if (mb_strlen($nom) < 2 || mb_strlen($nom) > 120 || $description === '' || mb_strlen($description) > 255) {
            throw new DomainException('Indiquez un nom de 2 à 120 caractères et une description de 1 à 255 caractères.');
        }
        if ($type === '' || mb_strlen($type) > 40) {
            throw new DomainException('Indiquez un type d’échantillon de 1 à 40 caractères.');
        }
        if (!preg_match('/^[0-9]{1,8}(?:\.[0-9]{1,2})?$/D', $prix)
            || !preg_match('/^[0-9]{1,10}$/D', $delai) || (int)$delai < 1 || (int)$delai > 4294967295) {
            throw new DomainException('Indiquez un tarif valide (deux décimales maximum) et un délai entier positif.');
        }
        if ($etablissement !== null && !$this->requete(
            "SELECT id FROM etablissements_sante WHERE id = ? AND type = 'laboratoire'", [$etablissement],
        )->fetchColumn()) {
            throw new DomainException('Sélectionnez un établissement de type laboratoire.');
        }

        $values = [$nom, $description, $type, $prix, (int)$delai, (int)isset($post['a_jeun']), $etablissement];
        if ($id === null) {
            $this->requete(
                'INSERT INTO analyse_medicale (nom, description, type_echantillon, prix, delai_heures, a_jeun, etablissement_id, date_ajout)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [...$values, date('Y-m-d')],
            );
            return;
        }
        $this->transaction(function () use ($id, $values): void {
            $this->verrouillerAnalyse($id);
            $this->requete(
                'UPDATE analyse_medicale SET nom = ?, description = ?, type_echantillon = ?, prix = ?, delai_heures = ?,
                 a_jeun = ?, etablissement_id = ? WHERE id = ?',
                [...$values, $id],
            );
        });
    }

    public function supprimerAnalyse(array $post): void
    {
        exigerRole(self::ROLES);
        verifierCsrf();
        $id = identifiant($post, 'id');
        $this->transaction(function () use ($id): void {
            $this->verrouillerAnalyse($id);
            $demandes = $this->requete('SELECT statut FROM demandes_analyse WHERE id_analyse = ? FOR UPDATE', [$id])->fetchAll(PDO::FETCH_COLUMN);
            $rapport = $this->requete('SELECT id FROM compte_rendu_analyse WHERE id_analyse = ? LIMIT 1 FOR UPDATE', [$id])->fetchColumn();
            if (array_diff($demandes, ['ANNULE']) || $rapport) {
                throw new DomainException('Cette analyse est liée à une demande non annulée ou à un compte rendu. Sa suppression est impossible.');
            }
            $this->requete('DELETE FROM analyse_medicale WHERE id = ?', [$id]);
        });
    }

    public function changerStatut(array $post): void
    {
        exigerRole(self::ROLES);
        verifierCsrf();
        $id = identifiant($post, 'id');
        $statut = champ($post, 'statut');
        if (!isset(DemandeAnalyse::STATUTS[$statut])) {
            throw new DomainException('Sélectionnez un statut valide.');
        }
        $this->transaction(function () use ($id, $statut): void {
            $this->verrouillerDemande($id);
            if ($statut !== 'TERMINE' && $this->requete(
                'SELECT id FROM compte_rendu_analyse WHERE demande_id = ? LIMIT 1 FOR UPDATE', [$id],
            )->fetchColumn()) {
                throw new DomainException('Une demande avec un compte rendu publié doit rester terminée.');
            }
            $this->requete('UPDATE demandes_analyse SET statut = ? WHERE id = ?', [$statut, $id]);
        });
    }

    public function supprimerDemande(array $post): void
    {
        exigerRole(self::ROLES);
        verifierCsrf();
        $id = identifiant($post, 'id');
        $this->transaction(function () use ($id): void {
            $this->verrouillerDemande($id);
            // Le schéma installé peut ne pas avoir la contrainte ON DELETE SET NULL.
            $this->requete('UPDATE compte_rendu_analyse SET demande_id = NULL WHERE demande_id = ?', [$id]);
            $this->requete('DELETE FROM demandes_analyse WHERE id = ?', [$id]);
        });
    }

    public function enregistrerRapport(array $post): void
    {
        exigerRole(self::ROLES);
        verifierCsrf();
        $id = identifiant($post, 'id', true);
        $demandeId = identifiant($post, 'demande_id', true);
        $date = champ($post, 'date_prelevement');
        $resultat = champ($post, 'resultat');
        $interpretation = champ($post, 'interpretation');
        $commentaire = champ($post, 'commentaire');

        if (!dateValide($date) || $date > date('Y-m-d')) {
            throw new DomainException('Indiquez une date de prélèvement au plus tard aujourd’hui.');
        }
        if ($resultat === '' || strlen($resultat) > 65535 || mb_strlen($commentaire) > 255
            || !in_array($interpretation, CompteRenduAnalyse::INTERPRETATIONS, true)) {
            throw new DomainException('Vérifiez le résultat, l’interprétation et le commentaire (255 caractères maximum).');
        }

        $this->transaction(function () use ($post, $id, $demandeId, $date, $resultat, $interpretation, $commentaire): void {
            if ($demandeId !== null) {
                $demande = $this->requete('SELECT id_analyse FROM demandes_analyse WHERE id = ?', [$demandeId])->fetch();
                if (!$demande) {
                    throw new DomainException('Cette demande n’existe plus.');
                }
                $analyseId = (int)$demande['id_analyse'];
                $this->verrouillerAnalyse($analyseId);
                $demande = $this->verrouillerDemande($demandeId);
                $patientId = $demande['utilisateur_id'];
                $nom = $demande['nom_patient'];
            } else {
                $analyseId = identifiant($post, 'id_analyse');
                $this->verrouillerAnalyse($analyseId);
                $patientId = identifiant($post, 'utilisateur_id', true);
                $nom = champ($post, 'nom_patient');
                if ($patientId !== null) {
                    $nom = $this->requete("SELECT nom FROM utilisateurs WHERE id = ? AND role = 'DONNEUR' FOR UPDATE", [$patientId])->fetchColumn();
                    if ($nom === false) {
                        throw new DomainException('Sélectionnez un compte patient valide.');
                    }
                }
                if (mb_strlen($nom) < 2 || mb_strlen($nom) > 120) {
                    throw new DomainException('Sélectionnez un compte patient ou indiquez un nom de 2 à 120 caractères.');
                }
            }

            $values = [$analyseId, $demandeId, $patientId, $nom, $date, $resultat, $interpretation, $commentaire !== '' ? $commentaire : null];
            if ($id === null) {
                $this->requete(
                    'INSERT INTO compte_rendu_analyse (id_analyse, demande_id, utilisateur_id, nom_patient, date_prelevement,
                     resultat, interpretation, commentaire, date_creation) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    [...$values, date('Y-m-d')],
                );
            } else {
                if (!$this->requete('SELECT id FROM compte_rendu_analyse WHERE id = ? FOR UPDATE', [$id])->fetchColumn()) {
                    throw new DomainException('Ce compte rendu n’existe plus.');
                }
                $this->requete(
                    'UPDATE compte_rendu_analyse SET id_analyse = ?, demande_id = ?, utilisateur_id = ?, nom_patient = ?,
                     date_prelevement = ?, resultat = ?, interpretation = ?, commentaire = ? WHERE id = ?',
                    [...$values, $id],
                );
            }
            if ($demandeId !== null) {
                $this->requete("UPDATE demandes_analyse SET statut = 'TERMINE' WHERE id = ?", [$demandeId]);
            }
        });
    }

    public function supprimerRapport(array $post): void
    {
        exigerRole(self::ROLES);
        verifierCsrf();
        $id = identifiant($post, 'id');
        $this->transaction(function () use ($id): void {
            if (!$this->requete('SELECT id FROM compte_rendu_analyse WHERE id = ? FOR UPDATE', [$id])->fetchColumn()) {
                throw new DomainException('Ce compte rendu n’existe plus.');
            }
            $this->requete('DELETE FROM compte_rendu_analyse WHERE id = ?', [$id]);
        });
    }

    private function demandes(?int $patient = null): array
    {
        $where = $patient === null ? '' : ' WHERE d.utilisateur_id = ?';
        $q = $this->requete(
            'SELECT d.*, a.nom AS analyse, e.nom AS laboratoire FROM demandes_analyse d
             JOIN analyse_medicale a ON a.id = d.id_analyse
             LEFT JOIN etablissements_sante e ON e.id = d.etablissement_id'
             . $where . ' ORDER BY d.date_souhaitee DESC, d.heure_souhaitee DESC, d.id DESC',
            $patient === null ? [] : [$patient],
        );
        return array_map(DemandeAnalyse::fromArray(...), $q->fetchAll());
    }

    private function rapports(?int $patient = null): array
    {
        $where = $patient === null ? '' : ' WHERE r.utilisateur_id = ?';
        $q = $this->requete(
            'SELECT r.*, a.nom AS analyse FROM compte_rendu_analyse r JOIN analyse_medicale a ON a.id = r.id_analyse'
            . $where . ' ORDER BY r.date_prelevement DESC, r.id DESC',
            $patient === null ? [] : [$patient],
        );
        return array_map(CompteRenduAnalyse::fromArray(...), $q->fetchAll());
    }

    private function verrouillerAnalyse(int $id): void
    {
        if (!$this->requete('SELECT id FROM analyse_medicale WHERE id = ? FOR UPDATE', [$id])->fetchColumn()) {
            throw new DomainException('Cette analyse n’existe plus.');
        }
    }

    private function verrouillerDemande(int $id): array
    {
        $demande = $this->requete(
            'SELECT utilisateur_id, nom_patient FROM demandes_analyse WHERE id = ? FOR UPDATE', [$id],
        )->fetch();
        if (!$demande) {
            throw new DomainException('Cette demande n’existe plus.');
        }
        return $demande;
    }

    private function requete(string $sql, array $params = []): PDOStatement
    {
        $q = connexion()->prepare($sql);
        $q->execute($params);
        return $q;
    }

    private function transaction(callable $operation): void
    {
        $pdo = connexion();
        $pdo->beginTransaction();
        try {
            $operation();
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $error;
        }
    }
}
