<?php
declare(strict_types=1);

final class AnalyseMedicale
{
    public function __construct(
        public readonly int $id,
        public readonly string $nom,
        public readonly string $description,
        public readonly string $typeEchantillon,
        public readonly string $prix,
        public readonly int $delaiHeures,
        public readonly bool $aJeun,
        public readonly ?int $etablissementId,
        public readonly ?string $laboratoire,
        public readonly ?string $ville,
        public readonly string $dateAjout,
    ) {}

    public static function fromArray(array $row): self
    {
        return new self(
            (int)$row['id'],
            $row['nom'],
            $row['description'],
            $row['type_echantillon'],
            (string)$row['prix'],
            (int)$row['delai_heures'],
            (bool)$row['a_jeun'],
            isset($row['etablissement_id']) ? (int)$row['etablissement_id'] : null,
            $row['laboratoire'] ?? null,
            $row['ville'] ?? null,
            $row['date_ajout'],
        );
    }
}
