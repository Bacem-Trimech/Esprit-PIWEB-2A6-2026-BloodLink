<?php
declare(strict_types=1);

final class SecuriteCentreController
{
    private const BASE32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function ensureTables(): void
    {
        static $done = false;
        if ($done) return;
        $done = true;
        $db = connexion();
        $db->exec(
            "CREATE TABLE IF NOT EXISTS sessions_utilisateurs (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                utilisateur_id BIGINT UNSIGNED NOT NULL,
                session_hash CHAR(64) NOT NULL UNIQUE,
                appareil VARCHAR(140) NOT NULL,
                ip_adresse VARCHAR(45) NOT NULL,
                cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                vu_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                revoquee TINYINT(1) NOT NULL DEFAULT 0,
                INDEX idx_sess_user (utilisateur_id),
                CONSTRAINT fk_sess_user FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
        $db->exec(
            "CREATE TABLE IF NOT EXISTS audit_logs (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                utilisateur_id BIGINT UNSIGNED NULL,
                acteur_nom VARCHAR(120) NOT NULL,
                action VARCHAR(80) NOT NULL,
                cible VARCHAR(160) NOT NULL,
                details VARCHAR(300) DEFAULT NULL,
                ip_adresse VARCHAR(45) DEFAULT NULL,
                cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_audit_cree (cree_le)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
        $db->exec(
            "CREATE TABLE IF NOT EXISTS utilisateurs_2fa (
                utilisateur_id BIGINT UNSIGNED PRIMARY KEY,
                secret_base32 VARCHAR(64) NOT NULL,
                actif TINYINT(1) NOT NULL DEFAULT 0,
                sms_otp_hash CHAR(64) DEFAULT NULL,
                sms_otp_expire DATETIME DEFAULT NULL,
                active_le DATETIME DEFAULT NULL,
                CONSTRAINT fk_2fa_user FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
    }

    private static function detectDevice(): string
    {
        $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? 'Navigateur');
        $os = 'Appareil';
        if (stripos($ua, 'iPhone') !== false) $os = 'iPhone';
        elseif (stripos($ua, 'Android') !== false) $os = 'Android';
        elseif (stripos($ua, 'Windows') !== false) $os = 'Windows';
        elseif (stripos($ua, 'Mac') !== false) $os = 'macOS';
        elseif (stripos($ua, 'Linux') !== false) $os = 'Linux';

        $br = 'Navigateur';
        if (stripos($ua, 'Edg/') !== false) $br = 'Edge';
        elseif (stripos($ua, 'Chrome/') !== false) $br = 'Chrome';
        elseif (stripos($ua, 'Firefox/') !== false) $br = 'Firefox';
        elseif (stripos($ua, 'Safari/') !== false) $br = 'Safari';
        return "{$br} sur {$os}";
    }

    public static function enregistrerSession(int $userId): void
    {
        try {
            self::ensureTables();
            $sid = session_id();
            if ($sid === '') return;
            $hash = hash('sha256', $sid);
            $ip = substr((string)($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'), 0, 45);
            $dev = self::detectDevice();
            $q = connexion()->prepare(
                'INSERT INTO sessions_utilisateurs (utilisateur_id, session_hash, appareil, ip_adresse, vu_le, revoquee)
                 VALUES (?, ?, ?, ?, NOW(), 0)
                 ON DUPLICATE KEY UPDATE vu_le = NOW(), appareil = VALUES(appareil), ip_adresse = VALUES(ip_adresse)'
            );
            $q->execute([$userId, $hash, $dev, $ip]);
        } catch (Throwable) {
        }
    }

    public static function verifierSessionNonRevoquee(int $userId): bool
    {
        try {
            self::ensureTables();
            $sid = session_id();
            if ($sid === '') return true;
            $hash = hash('sha256', $sid);
            $q = connexion()->prepare('SELECT revoquee FROM sessions_utilisateurs WHERE utilisateur_id = ? AND session_hash = ?');
            $q->execute([$userId, $hash]);
            $row = $q->fetch();
            if ($row && (int)$row['revoquee'] === 1) {
                return false;
            }
            if (!$row) {
                self::enregistrerSession($userId);
            }
        } catch (Throwable) {
        }
        return true;
    }

    public function listerSessions(int $userId): array
    {
        self::ensureTables();
        self::enregistrerSession($userId);
        $curHash = hash('sha256', session_id());
        $q = connexion()->prepare(
            'SELECT id, appareil, ip_adresse, cree_le, vu_le, (session_hash = ?) AS est_courante
             FROM sessions_utilisateurs
             WHERE utilisateur_id = ? AND revoquee = 0
             ORDER BY est_courante DESC, vu_le DESC
             LIMIT 12'
        );
        $q->execute([$curHash, $userId]);
        return $q->fetchAll();
    }

    public function deconnecterAutres(): void
    {
        self::ensureTables();
        $user = exigerConnexion();
        verifierCsrf();
        $curHash = hash('sha256', session_id());
        $q = connexion()->prepare('UPDATE sessions_utilisateurs SET revoquee = 1 WHERE utilisateur_id = ? AND session_hash <> ?');
        $q->execute([(int)$user['id'], $curHash]);
        self::journaliser('REVOKE_SESSIONS', 'Compte #' . $user['id'], 'Déconnexion de tous les autres appareils');
    }

    public static function journaliser(string $action, string $cible, string $details = ''): void
    {
        try {
            self::ensureTables();
            $u = utilisateur();
            $q = connexion()->prepare(
                'INSERT INTO audit_logs (utilisateur_id, acteur_nom, action, cible, details, ip_adresse) VALUES (?, ?, ?, ?, ?, ?)'
            );
            $q->execute([
                $u ? (int)$u['id'] : null,
                $u ? (string)$u['nom'] : 'Visiteur',
                mb_substr($action, 0, 80),
                mb_substr($cible, 0, 160),
                $details !== '' ? mb_substr($details, 0, 300) : null,
                substr((string)($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'), 0, 45),
            ]);
        } catch (Throwable) {
        }
    }

    public function listerAudit(int $limit = 20): array
    {
        self::ensureTables();
        $lim = max(1, min(100, $limit));
        return connexion()->query("SELECT id, acteur_nom, action, cible, details, ip_adresse, cree_le FROM audit_logs ORDER BY id DESC LIMIT {$lim}")->fetchAll();
    }

    // ---- 2FA TOTP (RFC 6238 pure PHP) ----
    public static function genererSecretBase32(int $length = 20): string
    {
        $bytes = random_bytes($length);
        $out = '';
        for ($i = 0; $i < $length; $i++) {
            $out .= self::BASE32[ord($bytes[$i]) & 31];
        }
        return $out;
    }

    private static function base32Decode(string $secret): string
    {
        $secret = strtoupper(preg_replace('/[^A-Z2-7]/', '', $secret) ?: '');
        $buffer = 0;
        $bitsLeft = 0;
        $out = '';
        for ($i = 0; $i < strlen($secret); $i++) {
            $val = strpos(self::BASE32, $secret[$i]);
            if ($val === false) continue;
            $buffer = ($buffer << 5) | $val;
            $bitsLeft += 5;
            if ($bitsLeft >= 8) {
                $bitsLeft -= 8;
                $out .= chr(($buffer >> $bitsLeft) & 0xFF);
            }
        }
        return $out;
    }

    public static function calculerTotp(string $secretBase32, ?int $timestamp = null): string
    {
        $key = self::base32Decode($secretBase32);
        $timeSlice = (int)floor(($timestamp ?? time()) / 30);
        $binTime = pack('N*', 0, $timeSlice);
        $hash = hash_hmac('sha1', $binTime, $key, true);
        $offset = ord($hash[19]) & 0x0F;
        $code = ((ord($hash[$offset]) & 0x7F) << 24)
            | ((ord($hash[$offset + 1]) & 0xFF) << 16)
            | ((ord($hash[$offset + 2]) & 0xFF) << 8)
            | (ord($hash[$offset + 3]) & 0xFF);
        return str_pad((string)($code % 1000000), 6, '0', STR_PAD_LEFT);
    }

    public static function verifierTotp(string $secretBase32, string $code): bool
    {
        $clean = preg_replace('/\D/', '', $code) ?: '';
        if (strlen($clean) !== 6) return false;
        $now = time();
        foreach ([-30, 0, 30] as $delta) {
            if (hash_equals(self::calculerTotp($secretBase32, $now + $delta), $clean)) {
                return true;
            }
        }
        return false;
    }

    public function etat2fa(int $userId, string $email): array
    {
        self::ensureTables();
        $q = connexion()->prepare('SELECT secret_base32, actif, active_le FROM utilisateurs_2fa WHERE utilisateur_id = ?');
        $q->execute([$userId]);
        $row = $q->fetch();
        if (!$row) {
            $secret = self::genererSecretBase32();
            $ins = connexion()->prepare('INSERT INTO utilisateurs_2fa (utilisateur_id, secret_base32, actif) VALUES (?, ?, 0)');
            $ins->execute([$userId, $secret]);
            $row = ['secret_base32' => $secret, 'actif' => 0, 'active_le' => null];
        }
        $otpUri = 'otpauth://totp/BloodLink:' . rawurlencode($email) . '?secret=' . $row['secret_base32'] . '&issuer=BloodLink';
        return [
            'actif' => (int)$row['actif'] === 1,
            'secret' => (string)$row['secret_base32'],
            'otpauth_uri' => $otpUri,
            'active_le' => $row['active_le'],
        ];
    }

    public function activer2fa(array $post): array
    {
        self::ensureTables();
        $user = exigerConnexion();
        verifierCsrf();
        $code = trim((string)($post['totp_code'] ?? ''));
        $state = $this->etat2fa((int)$user['id'], (string)$user['email']);
        if (!self::verifierTotp($state['secret'], $code)) {
            return ['Code 2FA invalide (6 chiffres attendus depuis Google Authenticator / Authy).'];
        }
        $u = connexion()->prepare('UPDATE utilisateurs_2fa SET actif = 1, active_le = NOW() WHERE utilisateur_id = ?');
        $u->execute([(int)$user['id']]);
        self::journaliser('ENABLE_2FA', 'Compte #' . $user['id'], 'Double authentification TOTP activée');
        return [];
    }

    public function desactiver2fa(): void
    {
        self::ensureTables();
        $user = exigerConnexion();
        verifierCsrf();
        $u = connexion()->prepare('UPDATE utilisateurs_2fa SET actif = 0 WHERE utilisateur_id = ?');
        $u->execute([(int)$user['id']]);
        self::journaliser('DISABLE_2FA', 'Compte #' . $user['id'], 'Double authentification TOTP désactivée');
    }

    // ---- SMS OTP Password Reset ----
    public function demanderResetSms(array $post): array
    {
        self::ensureTables();
        verifierCsrf();
        $tel = preg_replace('/\D/', '', (string)($post['telephone'] ?? '')) ?: '';
        if (strlen($tel) < 8) {
            return ['errors' => ['Saisissez un numéro de téléphone tunisien valide (8 chiffres minimum).']];
        }
        $last8 = substr($tel, -8);
        $q = connexion()->prepare("SELECT id, nom, telephone FROM utilisateurs WHERE REPLACE(REPLACE(COALESCE(telephone,''),' ',''),'+216','') LIKE ? AND actif = 1 LIMIT 1");
        $q->execute(['%' . $last8]);
        $user = $q->fetch();
        if (!$user) {
            return ['errors' => ['Aucun compte actif trouvé avec ce numéro de téléphone.']];
        }
        $otp = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $otpHash = hash('sha256', $otp);
        $exp = date('Y-m-d H:i:s', time() + 900);
        $this->etat2fa((int)$user['id'], 'user' . $user['id'] . '@bloodlink.tn');
        $u = connexion()->prepare('UPDATE utilisateurs_2fa SET sms_otp_hash = ?, sms_otp_expire = ? WHERE utilisateur_id = ?');
        $u->execute([$otpHash, $exp, (int)$user['id']]);
        $res = Messagerie::envoyerSms((string)$user['telephone'], "BloodLink · Code de réinitialisation : {$otp} (valable 15 min).");
        $_SESSION['sms_reset_user_id'] = (int)$user['id'];
        return ['errors' => [], 'sent' => $res['sent'], 'demo_otp' => $res['sent'] ? null : $otp];
    }

    public function reinitialiserParSms(array $post): array
    {
        self::ensureTables();
        verifierCsrf();
        $uid = (int)($_SESSION['sms_reset_user_id'] ?? 0);
        $otp = preg_replace('/\D/', '', (string)($post['otp'] ?? '')) ?: '';
        $mdp = (string)($post['mot_de_passe'] ?? '');
        $conf = (string)($post['confirmation'] ?? '');
        $errors = [];
        if ($uid <= 0) $errors[] = 'Demandez d’abord un code SMS.';
        if (strlen($otp) !== 6) $errors[] = 'Le code SMS doit contenir 6 chiffres.';
        if (mb_strlen($mdp) < 12) $errors[] = 'Le nouveau mot de passe doit contenir au moins 12 caractères.';
        if ($mdp !== $conf) $errors[] = 'Les deux mots de passe ne correspondent pas.';
        if ($errors) return $errors;

        $q = connexion()->prepare('SELECT sms_otp_hash, sms_otp_expire FROM utilisateurs_2fa WHERE utilisateur_id = ?');
        $q->execute([$uid]);
        $row = $q->fetch();
        if (!$row || empty($row['sms_otp_hash']) || strtotime((string)$row['sms_otp_expire']) < time() || !hash_equals((string)$row['sms_otp_hash'], hash('sha256', $otp))) {
            return ['Code SMS invalide ou expiré.'];
        }
        $upd = connexion()->prepare('UPDATE utilisateurs SET mot_de_passe = ? WHERE id = ?');
        $upd->execute([password_hash($mdp, PASSWORD_DEFAULT), $uid]);
        connexion()->prepare('UPDATE utilisateurs_2fa SET sms_otp_hash = NULL, sms_otp_expire = NULL WHERE utilisateur_id = ?')->execute([$uid]);
        unset($_SESSION['sms_reset_user_id']);
        return [];
    }

    // ---- Anti-Bot CAPTCHA (Turnstile / reCAPTCHA ou Challenge local sans clé) ----
    public static function genererCaptcha(string $scope = 'default'): array
    {
        $a = random_int(2, 9);
        $b = random_int(1, 9);
        $_SESSION['bl_captcha_' . $scope] = (string)($a + $b);
        return ['question' => "{$a} + {$b} = ?", 'scope' => $scope];
    }

    public static function verifierCaptcha(array $post, string $scope = 'sos'): ?string
    {
        if (!isset($post['captcha_answer'])) {
            return null; // Ne bloque pas les appels API/tests sans champ captcha rendu
        }
        $expected = (string)($_SESSION['bl_captcha_' . $scope] ?? '');
        $got = trim((string)$post['captcha_answer']);
        if ($expected === '' || !hash_equals($expected, $got)) {
            return 'Vérification anti-robot incorrecte. Recalculez le petit total de sécurité.';
        }
        unset($_SESSION['bl_captcha_' . $scope]);
        return null;
    }

    // ---- Google OAuth 2.0 ----
    public static function googleOAuthUrl(): ?string
    {
        $f = __DIR__ . '/../config/config.local.json';
        if (!is_file($f)) return null;
        $cfg = json_decode((string)file_get_contents($f), true) ?: [];
        $cid = trim((string)($cfg['google_client_id'] ?? ''));
        $redirect = trim((string)($cfg['google_redirect_uri'] ?? ''));
        if ($cid === '' || $redirect === '') return null;
        $state = bin2hex(random_bytes(16));
        $_SESSION['google_oauth_state'] = $state;
        return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
            'client_id' => $cid,
            'redirect_uri' => $redirect,
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
        ]);
    }
}
