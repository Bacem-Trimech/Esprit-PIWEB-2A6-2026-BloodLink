<?php
declare(strict_types=1);

final class TableauBordController
{
    public function afficher(): array
    {
        exigerRole(['ADMIN']);
        $pdo = connexion();
        $stats = $pdo->prepare(
            "SELECT (SELECT COUNT(*) FROM analyse_medicale) AS analyses,
                    (SELECT COUNT(*) FROM demandes_analyse WHERE statut = 'EN_ATTENTE') AS en_attente,
                    (SELECT COUNT(*) FROM demandes_analyse WHERE statut = 'PRELEVEMENT_FAIT') AS prelevements,
                    (SELECT COUNT(*) FROM compte_rendu_analyse) AS rapports"
        );
        $stats->execute();
        $statuts = $pdo->prepare('SELECT statut, COUNT(*) AS total FROM demandes_analyse GROUP BY statut');
        $statuts->execute();
        $roles = $pdo->prepare(
            'SELECT role, COUNT(*) AS total, SUM(actif = 1) AS actifs,
             SUM(CASE WHEN actif = 0 AND invitation_hash IS NOT NULL AND invitation_expire > NOW() THEN 1 ELSE 0 END) AS invites
             FROM utilisateurs GROUP BY role'
        );
        $roles->execute();
        return [
            'stats' => $stats->fetch(),
            'statuts' => $statuts->fetchAll(PDO::FETCH_KEY_PAIR),
            'roles' => array_column($roles->fetchAll(), null, 'role'),
        ];
    }
}
