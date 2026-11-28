<?php
declare(strict_types=1);

final class Disponibilite
{
    public function __construct(
        private ?int $id = null,
        private int $etablissementId = 0,
        private int $medicamentId = 0,
        private int $quantity = 0,
        private ?string $updatedAt = null,
        private ?string $etablissementNom = null,
        private ?string $etablissementVille = null,
        private ?string $medicamentName = null,
        private ?string $medicamentDosage = null,
        private ?string $medicamentForm = null,
        private bool $requiresPrescription = false
    ) {}

    public static function fromArray(array $row): self
    {
        return new self(
            isset($row['id']) ? (int)$row['id'] : null,
            (int)($row['etablissement_id'] ?? 0),
            (int)($row['medicament_id'] ?? 0),
            (int)($row['quantity'] ?? 0),
            isset($row['updated_at']) ? (string)$row['updated_at'] : null,
            isset($row['etablissement_nom']) ? (string)$row['etablissement_nom'] : null,
            isset($row['etablissement_ville']) ? (string)$row['etablissement_ville'] : null,
            isset($row['medicament_name']) ? (string)$row['medicament_name'] : null,
            isset($row['medicament_dosage']) && $row['medicament_dosage'] !== '' ? (string)$row['medicament_dosage'] : null,
            isset($row['medicament_form']) ? (string)$row['medicament_form'] : null,
            (bool)($row['requires_prescription'] ?? false)
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'etablissement_id' => $this->etablissementId,
            'medicament_id' => $this->medicamentId,
            'quantity' => $this->quantity,
            'updated_at' => $this->updatedAt,
            'etablissement_nom' => $this->etablissementNom,
            'etablissement_ville' => $this->etablissementVille,
            'medicament_name' => $this->medicamentName,
            'medicament_dosage' => $this->medicamentDosage,
            'medicament_form' => $this->medicamentForm,
            'requires_prescription' => $this->requiresPrescription ? 1 : 0,
        ];
    }

    public function getId(): ?int { return $this->id; }
    public function getEtablissementId(): int { return $this->etablissementId; }
    public function getMedicamentId(): int { return $this->medicamentId; }
    public function getQuantity(): int { return $this->quantity; }
    public function getUpdatedAt(): ?string { return $this->updatedAt; }
}
