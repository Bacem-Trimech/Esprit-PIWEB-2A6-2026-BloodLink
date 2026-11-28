<?php
declare(strict_types=1);

final class CompteRenduAnalyse
{
    public const INTERPRETATIONS = ['Normal', 'Anormal'];

    public function __construct(
        private ?int $id = null,
        private int $analyseId = 0,
        private string $analyse = '',
        private ?int $demandeId = null,
        private ?int $utilisateurId = null,
        private string $nomPatient = '',
        private string $datePrelevement = '',
        private string $resultat = '',
        private string $interpretation = 'Normal',
        private ?string $commentaire = null,
        private string $dateCreation = '',
    ) {}

    public static function fromArray(array $row): self
    {
        return new self(
            isset($row['id']) ? (int)$row['id'] : null,
            (int)($row['id_analyse'] ?? 0),
            (string)($row['analyse'] ?? ''),
            isset($row['demande_id']) && $row['demande_id'] !== '' ? (int)$row['demande_id'] : null,
            isset($row['utilisateur_id']) && $row['utilisateur_id'] !== '' ? (int)$row['utilisateur_id'] : null,
            (string)($row['nom_patient'] ?? ''),
            (string)($row['date_prelevement'] ?? ''),
            (string)($row['resultat'] ?? ''),
            (string)($row['interpretation'] ?? 'Normal'),
            isset($row['commentaire']) && $row['commentaire'] !== '' ? (string)$row['commentaire'] : null,
            (string)($row['date_creation'] ?? ''),
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'id_analyse' => $this->analyseId,
            'analyse' => $this->analyse,
            'demande_id' => $this->demandeId,
            'utilisateur_id' => $this->utilisateurId,
            'nom_patient' => $this->nomPatient,
            'date_prelevement' => $this->datePrelevement,
            'resultat' => $this->resultat,
            'interpretation' => $this->interpretation,
            'commentaire' => $this->commentaire,
            'date_creation' => $this->dateCreation,
        ];
    }

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }
    public function getAnalyseId(): int { return $this->analyseId; }
    public function setAnalyseId(int $analyseId): void { $this->analyseId = $analyseId; }
    public function getAnalyse(): string { return $this->analyse; }
    public function getDemandeId(): ?int { return $this->demandeId; }
    public function setDemandeId(?int $demandeId): void { $this->demandeId = $demandeId; }
    public function getUtilisateurId(): ?int { return $this->utilisateurId; }
    public function setUtilisateurId(?int $utilisateurId): void { $this->utilisateurId = $utilisateurId; }
    public function getNomPatient(): string { return $this->nomPatient; }
    public function setNomPatient(string $nomPatient): void { $this->nomPatient = $nomPatient; }
    public function getDatePrelevement(): string { return $this->datePrelevement; }
    public function setDatePrelevement(string $datePrelevement): void { $this->datePrelevement = $datePrelevement; }
    public function getResultat(): string { return $this->resultat; }
    public function setResultat(string $resultat): void { $this->resultat = $resultat; }
    public function getInterpretation(): string { return $this->interpretation; }
    public function setInterpretation(string $interpretation): void { $this->interpretation = $interpretation; }
    public function getCommentaire(): ?string { return $this->commentaire; }
    public function setCommentaire(?string $commentaire): void { $this->commentaire = $commentaire; }
    public function getDateCreation(): string { return $this->dateCreation; }
}
