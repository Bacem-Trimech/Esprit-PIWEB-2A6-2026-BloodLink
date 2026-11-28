<?php
declare(strict_types=1);

final class DemandeAnalyse
{
    public const STATUTS = [
        'EN_ATTENTE' => ['En attente', 'warn'],
        'PRELEVEMENT_FAIT' => ['Prélèvement fait', 'neutral'],
        'TERMINE' => ['Terminée', 'ok'],
        'ANNULE' => ['Annulée', 'danger'],
    ];

    public function __construct(
        private ?int $id = null,
        private int $analyseId = 0,
        private string $analyse = '',
        private ?string $laboratoire = null,
        private ?int $utilisateurId = null,
        private string $nomPatient = '',
        private string $dateSouhaitee = '',
        private string $heureSouhaitee = '09:00',
        private bool $aDomicile = false,
        private ?string $adresseDomicile = null,
        private string $statut = 'EN_ATTENTE',
    ) {}

    public static function fromArray(array $row): self
    {
        return new self(
            isset($row['id']) ? (int)$row['id'] : null,
            (int)($row['id_analyse'] ?? 0),
            (string)($row['analyse'] ?? ''),
            isset($row['laboratoire']) && $row['laboratoire'] !== '' ? (string)$row['laboratoire'] : null,
            isset($row['utilisateur_id']) && $row['utilisateur_id'] !== '' ? (int)$row['utilisateur_id'] : null,
            (string)($row['nom_patient'] ?? ''),
            (string)($row['date_souhaitee'] ?? ''),
            substr((string)($row['heure_souhaitee'] ?? '09:00'), 0, 5),
            (bool)($row['a_domicile'] ?? false),
            isset($row['adresse_domicile']) && $row['adresse_domicile'] !== '' ? (string)$row['adresse_domicile'] : null,
            (string)($row['statut'] ?? 'EN_ATTENTE'),
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'id_analyse' => $this->analyseId,
            'analyse' => $this->analyse,
            'laboratoire' => $this->laboratoire,
            'utilisateur_id' => $this->utilisateurId,
            'nom_patient' => $this->nomPatient,
            'date_souhaitee' => $this->dateSouhaitee,
            'heure_souhaitee' => $this->heureSouhaitee,
            'a_domicile' => $this->aDomicile ? 1 : 0,
            'adresse_domicile' => $this->adresseDomicile,
            'statut' => $this->statut,
        ];
    }

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }
    public function getAnalyseId(): int { return $this->analyseId; }
    public function setAnalyseId(int $analyseId): void { $this->analyseId = $analyseId; }
    public function getAnalyse(): string { return $this->analyse; }
    public function getLaboratoire(): ?string { return $this->laboratoire; }
    public function getUtilisateurId(): ?int { return $this->utilisateurId; }
    public function setUtilisateurId(?int $utilisateurId): void { $this->utilisateurId = $utilisateurId; }
    public function getNomPatient(): string { return $this->nomPatient; }
    public function setNomPatient(string $nomPatient): void { $this->nomPatient = $nomPatient; }
    public function getDateSouhaitee(): string { return $this->dateSouhaitee; }
    public function setDateSouhaitee(string $dateSouhaitee): void { $this->dateSouhaitee = $dateSouhaitee; }
    public function getHeureSouhaitee(): string { return $this->heureSouhaitee; }
    public function setHeureSouhaitee(string $heureSouhaitee): void { $this->heureSouhaitee = $heureSouhaitee; }
    public function isADomicile(): bool { return $this->aDomicile; }
    public function setADomicile(bool $aDomicile): void { $this->aDomicile = $aDomicile; }
    public function getAdresseDomicile(): ?string { return $this->adresseDomicile; }
    public function setAdresseDomicile(?string $adresseDomicile): void { $this->adresseDomicile = $adresseDomicile; }
    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $statut): void { $this->statut = $statut; }
}
