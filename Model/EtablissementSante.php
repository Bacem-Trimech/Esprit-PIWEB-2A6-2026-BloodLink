<?php
declare(strict_types=1);

final class EtablissementSante
{
    public function __construct(
        private ?int $id = null,
        private string $nom = '',
        private string $type = 'pharmacie',
        private string $ville = '',
        private string $adresse = '',
        private ?string $telephone = null,
        private ?string $email = null,
        private ?string $description = null,
        private int $nbStock = 0,
        private bool $estDeGarde = false,
        private ?string $gardeFin = null,
        private ?string $gardeNotes = null
    ) {}

    public static function fromArray(array $row): self
    {
        return new self(
            isset($row['id']) ? (int)$row['id'] : null,
            (string)($row['nom'] ?? ''),
            (string)($row['type'] ?? 'pharmacie'),
            (string)($row['ville'] ?? ''),
            (string)($row['adresse'] ?? ''),
            isset($row['telephone']) && $row['telephone'] !== '' ? (string)$row['telephone'] : null,
            isset($row['email']) && $row['email'] !== '' ? (string)$row['email'] : null,
            isset($row['description']) && $row['description'] !== '' ? (string)$row['description'] : null,
            (int)($row['nb_stock'] ?? 0),
            (bool)($row['est_de_garde'] ?? false),
            isset($row['garde_fin']) && $row['garde_fin'] !== '' ? (string)$row['garde_fin'] : null,
            isset($row['garde_notes']) && $row['garde_notes'] !== '' ? (string)$row['garde_notes'] : null
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'nom' => $this->nom,
            'type' => $this->type,
            'ville' => $this->ville,
            'adresse' => $this->adresse,
            'telephone' => $this->telephone,
            'email' => $this->email,
            'description' => $this->description,
            'nb_stock' => $this->nbStock,
            'est_de_garde' => $this->estDeGarde ? 1 : 0,
            'garde_fin' => $this->gardeFin,
            'garde_notes' => $this->gardeNotes,
        ];
    }

    public function getId(): ?int { return $this->id; }
    public function getNom(): string { return $this->nom; }
    public function getType(): string { return $this->type; }
    public function getVille(): string { return $this->ville; }
    public function getAdresse(): string { return $this->adresse; }
    public function getTelephone(): ?string { return $this->telephone; }
    public function getEmail(): ?string { return $this->email; }
    public function getDescription(): ?string { return $this->description; }
    public function getNbStock(): int { return $this->nbStock; }
    public function estDeGarde(): bool { return $this->estDeGarde; }
    public function getGardeFin(): ?string { return $this->gardeFin; }
    public function getGardeNotes(): ?string { return $this->gardeNotes; }
}
