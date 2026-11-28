<?php
declare(strict_types=1);

final class Medicament
{
    public const FORMES = [
        'Comprimé',
        'Gélule',
        'Sirop',
        'Suspension buvable',
        'Solution injectable',
        'Pommade / Crème',
        'Collyre',
        'Sachet',
        'Spray',
    ];

    public function __construct(
        private ?int $id = null,
        private string $name = '',
        private ?string $dci = null,
        private string $form = '',
        private ?string $dosage = null,
        private bool $requiresPrescription = false,
        private ?string $createdAt = null,
        private int $nbPharmacies = 0,
        private int $totalStock = 0
    ) {}

    public static function fromArray(array $row): self
    {
        return new self(
            isset($row['id']) ? (int)$row['id'] : null,
            (string)($row['name'] ?? ''),
            isset($row['dci']) && $row['dci'] !== '' ? (string)$row['dci'] : null,
            (string)($row['form'] ?? ''),
            isset($row['dosage']) && $row['dosage'] !== '' ? (string)$row['dosage'] : null,
            (bool)($row['requires_prescription'] ?? false),
            isset($row['created_at']) ? (string)$row['created_at'] : null,
            (int)($row['nb_pharmacies'] ?? 0),
            (int)($row['total_stock'] ?? 0)
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'dci' => $this->dci,
            'form' => $this->form,
            'dosage' => $this->dosage,
            'requires_prescription' => $this->requiresPrescription ? 1 : 0,
            'created_at' => $this->createdAt,
            'nb_pharmacies' => $this->nbPharmacies,
            'total_stock' => $this->totalStock,
        ];
    }

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }
    public function getName(): string { return $this->name; }
    public function setName(string $name): void { $this->name = $name; }
    public function getDci(): ?string { return $this->dci; }
    public function setDci(?string $dci): void { $this->dci = $dci; }
    public function getForm(): string { return $this->form; }
    public function setForm(string $form): void { $this->form = $form; }
    public function getDosage(): ?string { return $this->dosage; }
    public function setDosage(?string $dosage): void { $this->dosage = $dosage; }
    public function getRequiresPrescription(): bool { return $this->requiresPrescription; }
    public function setRequiresPrescription(bool $requiresPrescription): void { $this->requiresPrescription = $requiresPrescription; }
    public function getCreatedAt(): ?string { return $this->createdAt; }
}
