<?php
declare(strict_types=1);

final class TempsReel
{
    public static function ensureTable(): void
    {
        static $done = false;
        if ($done) return;
        $done = true;
        connexion()->exec(
            "CREATE TABLE IF NOT EXISTS evenements_temps_reel (
                id INT AUTO_INCREMENT PRIMARY KEY,
                type VARCHAR(40) NOT NULL,
                titre VARCHAR(160) NOT NULL,
                message VARCHAR(300) NOT NULL,
                lien VARCHAR(255) NOT NULL DEFAULT 'index.php',
                cible_role VARCHAR(40) DEFAULT NULL,
                cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_rt_cree (cree_le)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
    }

    public static function publier(string $type, string $titre, string $message, string $lien = 'index.php', ?string $cibleRole = null): void
    {
        try {
            self::ensureTable();
            $q = connexion()->prepare(
                'INSERT INTO evenements_temps_reel (type, titre, message, lien, cible_role) VALUES (?, ?, ?, ?, ?)'
            );
            $q->execute([
                mb_substr($type, 0, 40),
                mb_substr($titre, 0, 160),
                mb_substr($message, 0, 300),
                mb_substr($lien, 0, 255),
                $cibleRole,
            ]);
            // Garde la table légère (purge des événements > 24h)
            connexion()->exec('DELETE FROM evenements_temps_reel WHERE cree_le < DATE_SUB(NOW(), INTERVAL 24 HOUR)');
        } catch (Throwable) {
            // Ne bloque jamais le flux métier
        }
    }

    public static function dernierId(): int
    {
        self::ensureTable();
        return (int)connexion()->query('SELECT COALESCE(MAX(id), 0) FROM evenements_temps_reel')->fetchColumn();
    }

    public static function depuis(int $lastId, ?string $role = null): array
    {
        self::ensureTable();
        if ($role !== null && $role !== '') {
            $q = connexion()->prepare(
                'SELECT id, type, titre, message, lien, cree_le
                 FROM evenements_temps_reel
                 WHERE id > ? AND (cible_role IS NULL OR cible_role = ?)
                 ORDER BY id ASC
                 LIMIT 10'
            );
            $q->execute([$lastId, $role]);
        } else {
            $q = connexion()->prepare(
                'SELECT id, type, titre, message, lien, cree_le
                 FROM evenements_temps_reel
                 WHERE id > ? AND cible_role IS NULL
                 ORDER BY id ASC
                 LIMIT 10'
            );
            $q->execute([$lastId]);
        }
        return $q->fetchAll();
    }
}
