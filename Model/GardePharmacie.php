<?php
declare(strict_types=1);

final class GardePharmacie
{
    public function __construct(
        private ?int $id = null,
        private int $etablissementId = 0,
        private string $startDate = '',
        private string $endDate = '',
        private ?string $notes = null,
        private ?string $etablissementNom = null,
        private ?string $etablissementVille = null,
        private ?string $etablissementAdresse = null,
        private ?string $etablissementTelephone = null
    ) {}

    public static function fromArray(array $row): self
    {
        return new self(
            isset($row['id']) ? (int)$row['id'] : null,
            (int)($row['etablissement_id'] ?? 0),
            (string)($row['start_date'] ?? ''),
            (string)($row['end_date'] ?? ''),
            isset($row['notes']) && $row['notes'] !== '' ? (string)$row['notes'] : null,
            isset($row['etablissement_nom']) ? (string)$row['etablissement_nom'] : null,
            isset($row['etablissement_ville']) ? (string)$row['etablissement_ville'] : null,
            isset($row['etablissement_adresse']) ? (string)$row['etablissement_adresse'] : null,
            isset($row['etablissement_telephone']) ? (string)$row['etablissement_telephone'] : null
        );
    }

    public function toArray(): array
    {
        $today = date('Y-m-d');
        return [
            'id' => $this->id,
            'etablissement_id' => $this->etablissementId,
            'start_date' => $this->startDate,
            'end_date' => $this->endDate,
            'notes' => $this->notes,
            'etablissement_nom' => $this->etablissementNom,
            'etablissement_ville' => $this->etablissementVille,
            'etablissement_adresse' => $this->etablissementAdresse,
            'etablissement_telephone' => $this->etablissementTelephone,
            'est_active' => ($this->startDate !== '' && $this->endDate !== '' && $today >= $this->startDate && $today <= $this->endDate) ? 1 : 0,
        ];
    }

    public function getId(): ?int { return $this->id; }
    public function getEtablissementId(): int { return $this->etablissementId; }
    public function getStartDate(): string { return $this->startDate; }
    public function getEndDate(): string { return $this->endDate; }
    public function getNotes(): ?string { return $this->notes; }
}
