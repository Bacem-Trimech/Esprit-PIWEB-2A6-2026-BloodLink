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
        public readonly int $id,
        public readonly int $analyseId,
        public readonly string $analyse,
        public readonly ?string $laboratoire,
        public readonly ?int $utilisateurId,
        public readonly string $nomPatient,
        public readonly string $dateSouhaitee,
        public readonly string $heureSouhaitee,
        public readonly bool $aDomicile,
        public readonly ?string $adresseDomicile,
        public readonly string $statut,
    ) {}

    public static function fromArray(array $row): self
    {
        return new self(
            (int)$row['id'],
            (int)$row['id_analyse'],
            $row['analyse'],
            $row['laboratoire'],
            isset($row['utilisateur_id']) ? (int)$row['utilisateur_id'] : null,
            $row['nom_patient'],
            $row['date_souhaitee'],
            substr($row['heure_souhaitee'], 0, 5),
            (bool)$row['a_domicile'],
            $row['adresse_domicile'],
            $row['statut'],
        );
    }
}
