<?php
declare(strict_types=1);

final class FaceIdController
{
    private const MATCH_THRESHOLD = 0.48;

    public static function ensureTable(): void
    {
        static $done = false;
        if ($done) return;
        $done = true;
        connexion()->exec(
            "CREATE TABLE IF NOT EXISTS utilisateurs_face_id (
                utilisateur_id BIGINT UNSIGNED PRIMARY KEY,
                descriptor_json TEXT NOT NULL,
                cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                dernier_usage_le DATETIME DEFAULT NULL,
                CONSTRAINT fk_faceid_user FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
    }

    /** @return list<float> */
    private static function parseDescriptor(mixed $raw): array
    {
        if (!is_array($raw) || count($raw) !== 128) {
            throw new RuntimeException('Empreinte faciale invalide (128 dimensions attendues).');
        }
        $vec = [];
        foreach ($raw as $v) {
            if (!is_numeric($v)) {
                throw new RuntimeException('Coordonnée faciale invalide.');
            }
            $f = (float)$v;
            if (!is_finite($f) || abs($f) > 5.0) {
                throw new RuntimeException('Valeur faciale hors bornes.');
            }
            $vec[] = round($f, 6);
        }
        return $vec;
    }

    private static function euclideanDistance(array $a, array $b): float
    {
        $sum = 0.0;
        for ($i = 0; $i < 128; $i++) {
            $d = ((float)$a[$i]) - ((float)$b[$i]);
            $sum += $d * $d;
        }
        return sqrt($sum);
    }

    public function etatPourUtilisateur(int $userId): ?array
    {
        self::ensureTable();
        $q = connexion()->prepare('SELECT cree_le, dernier_usage_le FROM utilisateurs_face_id WHERE utilisateur_id = ?');
        $q->execute([$userId]);
        $row = $q->fetch();
        return $row ?: null;
    }

    public function enregistrer(array $payload): array
    {
        self::ensureTable();
        $user = exigerConnexion();
        $csrf = (string)($payload['csrf'] ?? '');
        if (!hash_equals(jetonCsrf(), $csrf)) {
            throw new RuntimeException('Jeton de sécurité expiré. Rechargez la page.');
        }
        $vec = self::parseDescriptor($payload['descriptor'] ?? null);
        $json = json_encode($vec);
        $q = connexion()->prepare(
            'INSERT INTO utilisateurs_face_id (utilisateur_id, descriptor_json, cree_le)
             VALUES (?, ?, NOW())
             ON DUPLICATE KEY UPDATE descriptor_json = VALUES(descriptor_json), cree_le = NOW()'
        );
        $q->execute([(int)$user['id'], $json]);
        if (class_exists('SecuriteCentreController')) {
            SecuriteCentreController::journaliser('FACEID_ENROLL', 'Compte #' . $user['id'], 'Reconnaissance faciale caméra enregistrée');
        }
        return ['ok' => true];
    }

    public function connecter(array $payload): array
    {
        self::ensureTable();
        $probe = self::parseDescriptor($payload['descriptor'] ?? null);
        $email = mb_strtolower(trim((string)($payload['email'] ?? '')));

        if ($email !== '') {
            $q = connexion()->prepare(
                'SELECT f.utilisateur_id, f.descriptor_json, u.nom, u.role, u.actif, u.profil_complet
                 FROM utilisateurs_face_id f
                 JOIN utilisateurs u ON u.id = f.utilisateur_id
                 WHERE u.email = ? AND u.actif = 1'
            );
            $q->execute([$email]);
        } else {
            $q = connexion()->query(
                'SELECT f.utilisateur_id, f.descriptor_json, u.nom, u.role, u.actif, u.profil_complet
                 FROM utilisateurs_face_id f
                 JOIN utilisateurs u ON u.id = f.utilisateur_id
                 WHERE u.actif = 1'
            );
        }

        $rows = $q->fetchAll();
        if (!$rows) {
            throw new RuntimeException($email !== ''
                ? 'Aucun Face ID enregistré pour cet e-mail. Connectez-vous d’abord par mot de passe puis activez Face ID dans votre Profil.'
                : 'Aucun visage enregistré. Activez d’abord Face ID Caméra dans votre Profil.');
        }

        $bestRow = null;
        $bestDist = 999.0;
        foreach ($rows as $r) {
            $stored = json_decode((string)$r['descriptor_json'], true);
            if (!is_array($stored) || count($stored) !== 128) continue;
            $dist = self::euclideanDistance($probe, $stored);
            if ($dist < $bestDist) {
                $bestDist = $dist;
                $bestRow = $r;
            }
        }

        if (!$bestRow || $bestDist > self::MATCH_THRESHOLD) {
            throw new RuntimeException('Visage non reconnu. Assurez-vous d’être bien éclairé face à la caméra.');
        }

        $uid = (int)$bestRow['utilisateur_id'];
        connexion()->prepare('UPDATE utilisateurs_face_id SET dernier_usage_le = NOW() WHERE utilisateur_id = ?')->execute([$uid]);

        session_regenerate_id(true);
        $_SESSION['user_id'] = $uid;
        $_SESSION['username'] = (string)$bestRow['nom'];
        $_SESSION['role'] = (string)$bestRow['role'];
        $_SESSION['last_activity'] = time();
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        if (class_exists('SecuriteCentreController')) {
            SecuriteCentreController::enregistrerSession($uid);
        }

        $dest = Utilisateur::homePageForRole((string)$bestRow['role'], (bool)$bestRow['profil_complet']);
        return ['ok' => true, 'redirect' => 'index.php?page=' . $dest, 'nom' => (string)$bestRow['nom']];
    }

    public function supprimer(): void
    {
        self::ensureTable();
        $user = exigerConnexion();
        verifierCsrf();
        connexion()->prepare('DELETE FROM utilisateurs_face_id WHERE utilisateur_id = ?')->execute([(int)$user['id']]);
    }
}
