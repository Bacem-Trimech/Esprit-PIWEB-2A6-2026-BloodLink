<?php
declare(strict_types=1);

final class CompteRenduAnalyse
{
    public const INTERPRETATIONS = ['Normal', 'Anormal'];

    public function __construct(
        public readonly int $id,
        public readonly int $analyseId,
        public readonly string $analyse,
        public readonly ?int $demandeId,
        public readonly ?int $utilisateurId,
        public readonly string $nomPatient,
        public readonly string $datePrelevement,
        public readonly string $resultat,
        public readonly string $interpretation,
        public readonly ?string $commentaire,
        public readonly string $dateCreation,
    ) {}

    public static function fromArray(array $row): self
    {
        return new self(
            (int)$row['id'],
            (int)$row['id_analyse'],
            $row['analyse'],
            isset($row['demande_id']) ? (int)$row['demande_id'] : null,
            isset($row['utilisateur_id']) ? (int)$row['utilisateur_id'] : null,
            $row['nom_patient'],
            $row['date_prelevement'],
            $row['resultat'],
            $row['interpretation'],
            $row['commentaire'],
            $row['date_creation'],
        );
    }
}
