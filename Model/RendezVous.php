<?php
declare(strict_types=1);

final class RendezVous
{
    public const STATUTS = ['En attente', 'Confirmé', 'Annulé', 'Terminé'];

    public function __construct(
        private ?int $idRendezvous = null,
        private string $dateRendezvous = '',
        private string $heureRendezvous = '',
        private string $motif = '',
        private string $statut = 'En attente',
        private int $idPraticien = 0,
        private ?int $utilisateurId = null,
        private ?string $patientNom = null,
        private ?string $patientTelephone = null,
        private ?string $creeLe = null,
        private ?string $praticienNom = null,
        private ?string $praticienPrenom = null,
        private ?string $specialite = null,
        private ?string $etablissementNom = null,
        private ?string $compteNom = null,
        private ?string $compteEmail = null
    ) {}

    public static function fromArray(array $row): self
    {
        return new self(
            isset($row['id_rendezvous']) ? (int)$row['id_rendezvous'] : (isset($row['id']) ? (int)$row['id'] : null),
            (string)($row['date_rendezvous'] ?? ''),
            (string)($row['heure_rendezvous'] ?? ''),
            (string)($row['motif'] ?? ''),
            (string)($row['statut'] ?? 'En attente'),
            (int)($row['id_praticien'] ?? 0),
            isset($row['utilisateur_id']) && $row['utilisateur_id'] !== '' ? (int)$row['utilisateur_id'] : null,
            isset($row['patient_nom']) && $row['patient_nom'] !== '' ? (string)$row['patient_nom'] : null,
            isset($row['patient_telephone']) && $row['patient_telephone'] !== '' ? (string)$row['patient_telephone'] : null,
            isset($row['cree_le']) ? (string)$row['cree_le'] : null,
            isset($row['praticien_nom']) ? (string)$row['praticien_nom'] : null,
            isset($row['praticien_prenom']) ? (string)$row['praticien_prenom'] : null,
            isset($row['specialite']) ? (string)$row['specialite'] : null,
            isset($row['etablissement_nom']) ? (string)$row['etablissement_nom'] : null,
            isset($row['compte_nom']) ? (string)$row['compte_nom'] : null,
            isset($row['compte_email']) ? (string)$row['compte_email'] : null
        );
    }

    public function toArray(): array
    {
        return [
            'id_rendezvous' => $this->idRendezvous,
            'date_rendezvous' => $this->dateRendezvous,
            'heure_rendezvous' => $this->heureRendezvous,
            'motif' => $this->motif,
            'statut' => $this->statut,
            'id_praticien' => $this->idPraticien,
            'utilisateur_id' => $this->utilisateurId,
            'patient_nom' => $this->patientNom,
            'patient_telephone' => $this->patientTelephone,
            'cree_le' => $this->creeLe,
            'praticien_nom' => $this->praticienNom,
            'praticien_prenom' => $this->praticienPrenom,
            'specialite' => $this->specialite,
            'etablissement_nom' => $this->etablissementNom,
            'compte_nom' => $this->compteNom,
            'compte_email' => $this->compteEmail,
        ];
    }

    public function getId(): ?int { return $this->idRendezvous; }
    public function setId(?int $id): void { $this->idRendezvous = $id; }
    public function getDateRendezVous(): string { return $this->dateRendezvous; }
    public function setDateRendezVous(string $date): void { $this->dateRendezvous = $date; }
    public function getHeureRendezVous(): string { return $this->heureRendezvous; }
    public function setHeureRendezVous(string $heure): void { $this->heureRendezvous = $heure; }
    public function getMotif(): string { return $this->motif; }
    public function setMotif(string $motif): void { $this->motif = $motif; }
    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $statut): void { $this->statut = $statut; }
    public function getIdPraticien(): int { return $this->idPraticien; }
    public function setIdPraticien(int $idPraticien): void { $this->idPraticien = $idPraticien; }
    public function getUtilisateurId(): ?int { return $this->utilisateurId; }
    public function setUtilisateurId(?int $utilisateurId): void { $this->utilisateurId = $utilisateurId; }
    public function getPatientNom(): ?string { return $this->patientNom; }
    public function setPatientNom(?string $patientNom): void { $this->patientNom = $patientNom; }
    public function getPatientTelephone(): ?string { return $this->patientTelephone; }
    public function setPatientTelephone(?string $patientTelephone): void { $this->patientTelephone = $patientTelephone; }
    public function getCreeLe(): ?string { return $this->creeLe; }
}
