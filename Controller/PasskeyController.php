<?php
declare(strict_types=1);

spl_autoload_register(static function (string $class): void {
    $prefix = 'lbuchs\\WebAuthn\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $rel = str_replace('\\', DIRECTORY_SEPARATOR, substr($class, strlen($prefix)));
    $file = __DIR__ . '/../Service/vendor/lbuchs-webauthn/' . $rel . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

use lbuchs\WebAuthn\Binary\ByteBuffer;
use lbuchs\WebAuthn\WebAuthn;

final class PasskeyController
{
    public static function ensureTable(): void
    {
        static $done = false;
        if ($done) return;
        $done = true;
        connexion()->exec(
            "CREATE TABLE IF NOT EXISTS utilisateurs_passkeys (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                utilisateur_id BIGINT UNSIGNED NOT NULL,
                credential_id VARCHAR(512) NOT NULL UNIQUE,
                public_key_pem TEXT NOT NULL,
                sign_count INT UNSIGNED NOT NULL DEFAULT 0,
                device_label VARCHAR(120) NOT NULL DEFAULT 'Appareil biométrique',
                transports VARCHAR(120) DEFAULT NULL,
                cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                dernier_usage_le DATETIME DEFAULT NULL,
                INDEX idx_passkey_user (utilisateur_id),
                CONSTRAINT fk_passkey_user FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
    }

    private function rpId(): string
    {
        $host = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
        $host = preg_replace('/:\d+$/', '', $host) ?: 'localhost';
        return strtolower($host);
    }

    private function webAuthn(): WebAuthn
    {
        return new WebAuthn(
            'BloodLink',
            $this->rpId(),
            ['none', 'packed', 'apple', 'android-key', 'android-safetynet', 'fido-u2f', 'tpm'],
            true
        );
    }

    private static function b64urlEncode(string $bin): string
    {
        return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
    }

    private static function b64urlDecode(string $str): string
    {
        $str = strtr($str, '-_', '+/');
        $pad = strlen($str) % 4;
        if ($pad > 0) {
            $str .= str_repeat('=', 4 - $pad);
        }
        return base64_decode($str, true) ?: '';
    }

    private static function detectDeviceLabel(): string
    {
        $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
        if (stripos($ua, 'iPhone') !== false) return 'iPhone · Face ID / Touch ID';
        if (stripos($ua, 'iPad') !== false) return 'iPad · Face ID / Touch ID';
        if (stripos($ua, 'Android') !== false) return 'Android · Empreinte / Visage';
        if (stripos($ua, 'Windows') !== false) return 'PC Windows · Windows Hello';
        if (stripos($ua, 'Mac') !== false) return 'Mac · Touch ID';
        return 'Appareil biométrique';
    }

    public function listerPourUtilisateur(int $userId): array
    {
        self::ensureTable();
        $q = connexion()->prepare(
            'SELECT id, device_label, cree_le, dernier_usage_le
             FROM utilisateurs_passkeys
             WHERE utilisateur_id = ?
             ORDER BY cree_le DESC'
        );
        $q->execute([$userId]);
        return $q->fetchAll();
    }

    public function registerStart(): array
    {
        self::ensureTable();
        $user = exigerConnexion();
        $wa = $this->webAuthn();

        $q = connexion()->prepare('SELECT credential_id FROM utilisateurs_passkeys WHERE utilisateur_id = ?');
        $q->execute([(int)$user['id']]);
        $exclude = [];
        foreach ($q->fetchAll() as $row) {
            $bin = self::b64urlDecode((string)$row['credential_id']);
            if ($bin !== '') {
                $exclude[] = $bin;
            }
        }

        $userHandle = 'bl_user_' . (int)$user['id'];
        // false = authenticatorAttachment: "platform" -> capteur intégré uniquement (Touch ID / Empreinte / Windows Hello), sans popup clé USB / QR
        $args = $wa->getCreateArgs(
            $userHandle,
            (string)$user['email'],
            (string)$user['nom'],
            60,
            'preferred',
            true,
            false,
            $exclude
        );

        $_SESSION['webauthn_reg_challenge'] = $wa->getChallenge()->getBinaryString();
        return ['ok' => true, 'publicKey' => $args->publicKey];
    }

    public function registerFinish(array $payload): array
    {
        self::ensureTable();
        $user = exigerConnexion();
        $csrf = (string)($payload['csrf'] ?? '');
        if (!hash_equals(jetonCsrf(), $csrf)) {
            throw new RuntimeException('Jeton de sécurité expiré. Rechargez la page.');
        }

        $challenge = $_SESSION['webauthn_reg_challenge'] ?? null;
        unset($_SESSION['webauthn_reg_challenge']);
        if (!is_string($challenge) || $challenge === '') {
            throw new RuntimeException('Défi biométrique expiré. Réessayez.');
        }

        $clientDataJSON = self::b64urlDecode((string)($payload['clientDataJSON'] ?? ''));
        $attestationObject = self::b64urlDecode((string)($payload['attestationObject'] ?? ''));
        if ($clientDataJSON === '' || $attestationObject === '') {
            throw new RuntimeException('Réponse biométrique incomplète.');
        }

        $wa = $this->webAuthn();
        $data = $wa->processCreate(
            $clientDataJSON,
            $attestationObject,
            new ByteBuffer($challenge),
            false,
            true,
            false,
            false
        );

        $credIdB64 = self::b64urlEncode((string)$data->credentialId);
        $label = trim((string)($payload['label'] ?? ''));
        if ($label === '' || mb_strlen($label) > 120) {
            $label = self::detectDeviceLabel();
        }
        $transports = is_array($payload['transports'] ?? null)
            ? mb_substr(implode(',', array_map('strval', $payload['transports'])), 0, 120)
            : null;

        $q = connexion()->prepare(
            'INSERT INTO utilisateurs_passkeys (utilisateur_id, credential_id, public_key_pem, sign_count, device_label, transports)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $q->execute([
            (int)$user['id'],
            $credIdB64,
            (string)$data->credentialPublicKey,
            (int)($data->signatureCounter ?? 0),
            $label,
            $transports,
        ]);

        return ['ok' => true, 'label' => $label];
    }

    public function loginStart(array $payload): array
    {
        self::ensureTable();
        $email = mb_strtolower(trim((string)($payload['email'] ?? '')));
        $allowed = [];

        if ($email !== '') {
            // JOIN: utilisateurs_passkeys.utilisateur_id -> utilisateurs.id
            $q = connexion()->prepare(
                'SELECT p.credential_id
                 FROM utilisateurs_passkeys p
                 JOIN utilisateurs u ON u.id = p.utilisateur_id
                 WHERE u.email = ? AND u.actif = 1'
            );
            $q->execute([$email]);
            foreach ($q->fetchAll() as $row) {
                $bin = self::b64urlDecode((string)$row['credential_id']);
                if ($bin !== '') {
                    $allowed[] = $bin;
                }
            }
            if (!$allowed) {
                throw new RuntimeException('Aucune clé biométrique enregistrée pour cet e-mail. Connectez-vous d’abord par mot de passe puis activez Face ID / Empreinte dans votre Profil.');
            }
        }

        $wa = $this->webAuthn();
        // allowInternal = true uniquement : déclenche le capteur biométrique de l'appareil sans proposer clé USB externe
        $args = $wa->getGetArgs($allowed, 60, false, false, false, false, true, true);
        $_SESSION['webauthn_login_challenge'] = $wa->getChallenge()->getBinaryString();
        return ['ok' => true, 'publicKey' => $args->publicKey];
    }

    public function loginFinish(array $payload): array
    {
        self::ensureTable();
        $challenge = $_SESSION['webauthn_login_challenge'] ?? null;
        unset($_SESSION['webauthn_login_challenge']);
        if (!is_string($challenge) || $challenge === '') {
            throw new RuntimeException('Défi biométrique expiré. Réessayez.');
        }

        $credIdB64 = (string)($payload['id'] ?? '');
        if ($credIdB64 === '') {
            throw new RuntimeException('Identifiant biométrique manquant.');
        }

        // JOIN: utilisateurs_passkeys.utilisateur_id -> utilisateurs.id
        $q = connexion()->prepare(
            'SELECT p.id AS passkey_id, p.utilisateur_id, p.public_key_pem, p.sign_count,
                    u.id, u.role, u.actif, u.profil_complet
             FROM utilisateurs_passkeys p
             JOIN utilisateurs u ON u.id = p.utilisateur_id
             WHERE p.credential_id = ?'
        );
        $q->execute([$credIdB64]);
        $row = $q->fetch();
        if (!$row || !(int)$row['actif']) {
            throw new RuntimeException('Clé biométrique inconnue ou compte désactivé.');
        }

        $clientDataJSON = self::b64urlDecode((string)($payload['clientDataJSON'] ?? ''));
        $authenticatorData = self::b64urlDecode((string)($payload['authenticatorData'] ?? ''));
        $signature = self::b64urlDecode((string)($payload['signature'] ?? ''));

        $wa = $this->webAuthn();
        $wa->processGet(
            $clientDataJSON,
            $authenticatorData,
            $signature,
            (string)$row['public_key_pem'],
            new ByteBuffer($challenge),
            (int)$row['sign_count'],
            false,
            true
        );

        $newCount = (int)$wa->getSignatureCounter();
        $upd = connexion()->prepare('UPDATE utilisateurs_passkeys SET sign_count = ?, dernier_usage_le = NOW() WHERE id = ?');
        $upd->execute([$newCount, (int)$row['passkey_id']]);

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$row['utilisateur_id'];
        $_SESSION['role'] = (string)$row['role'];
        $_SESSION['last_activity'] = time();
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        if (class_exists('SecuriteCentreController')) {
            SecuriteCentreController::enregistrerSession((int)$row['utilisateur_id']);
        }

        $dest = Utilisateur::homePageForRole((string)$row['role'], (bool)$row['profil_complet']);
        return ['ok' => true, 'redirect' => 'index.php?page=' . $dest];
    }

    public function supprimer(int $passkeyId): void
    {
        self::ensureTable();
        $user = exigerConnexion();
        verifierCsrf();
        $q = connexion()->prepare('DELETE FROM utilisateurs_passkeys WHERE id = ? AND utilisateur_id = ?');
        $q->execute([$passkeyId, (int)$user['id']]);
    }
}
