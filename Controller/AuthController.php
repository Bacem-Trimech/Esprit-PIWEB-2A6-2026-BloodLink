<?php

declare(strict_types=1);

final class AuthController
{
    public function inscription(array $post): array
    {
        verifierCsrf();
        $nom = trim((string)($post['nom'] ?? ''));
        $email = mb_strtolower(trim((string)($post['email'] ?? '')));
        $pass = (string)($post['mot_de_passe'] ?? '');
        $errors = [];
        if (mb_strlen($nom) < 2 || mb_strlen($nom) > 100) $errors[] = 'Le nom doit contenir 2 à 100 caractères.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) $errors[] = 'Adresse e-mail invalide.';
        if (strlen($pass) < 12) $errors[] = 'Le mot de passe doit contenir au moins 12 caractères.';
        if ($pass !== (string)($post['confirmation'] ?? '')) $errors[] = 'Les mots de passe ne correspondent pas.';
        if ($errors) return $errors;

        $utilisateur = new Utilisateur(
            null,
            $nom,
            $email,
            password_hash($pass, PASSWORD_DEFAULT),
            'DONNEUR',
            true
        );

        try {
            $q = connexion()->prepare('INSERT INTO utilisateurs (nom,email,mot_de_passe,role,actif) VALUES (?,?,?,?,?)');
            $q->execute([
                $utilisateur->getNom(),
                $utilisateur->getEmail(),
                $utilisateur->getMotDePasse(),
                $utilisateur->getRole(),
                $utilisateur->estActif() ? 1 : 0,
            ]);
        } catch (PDOException $error) {
            if ($error->getCode() === '23000') return ['Cette adresse e-mail est déjà utilisée.'];
            throw $error;
        }
        return [];
    }

    public function connexion(array $post): string
    {
        verifierCsrf();
        $email = mb_strtolower(trim((string)($post['email'] ?? '')));
        $pass = (string)($post['mot_de_passe'] ?? '');
        $q = connexion()->prepare('SELECT id,nom,email,mot_de_passe,role,actif FROM utilisateurs WHERE email = ?');
        $q->execute([$email]);
        $row = $q->fetch();
        if (!$row) {
            return 'Identifiants incorrects ou compte désactivé.';
        }
        $user = Utilisateur::fromArray($row);
        if (!$user->estActif() || !password_verify($pass, $user->getMotDePasse())) {
            return 'Identifiants incorrects ou compte désactivé.';
        }
        if (class_exists('SecuriteCentreController')) {
            SecuriteCentreController::ensureTables();
            $q2fa = connexion()->prepare('SELECT actif FROM utilisateurs_2fa WHERE utilisateur_id = ? AND actif = 1');
            $q2fa->execute([(int)$user->getId()]);
            if ($q2fa->fetchColumn()) {
                $_SESSION['pending_2fa_user_id'] = (int)$user->getId();
                $_SESSION['pending_2fa_email'] = $user->getEmail();
                $_SESSION['pending_2fa_time'] = time();
                return '2FA_REQUIRED';
            }
        }
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user->getId();
        $_SESSION['username'] = $user->getNom();
        $_SESSION['role'] = $user->getRole();
        $_SESSION['last_activity'] = time();
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        if (class_exists('SecuriteCentreController')) {
            SecuriteCentreController::enregistrerSession((int)$user->getId());
        }
        return '';
    }

    public function verifierConnexion2fa(array $post): string
    {
        verifierCsrf();
        $uid = (int)($_SESSION['pending_2fa_user_id'] ?? 0);
        $ts = (int)($_SESSION['pending_2fa_time'] ?? 0);
        if ($uid <= 0 || (time() - $ts) > 600) {
            unset($_SESSION['pending_2fa_user_id'], $_SESSION['pending_2fa_email'], $_SESSION['pending_2fa_time']);
            return 'Session de vérification expirée. Veuillez vous reconnecter.';
        }
        $code = trim((string)($post['totp_code'] ?? ''));
        $q = connexion()->prepare(
            'SELECT u.id, u.nom, u.role, u.actif, t.secret_base32
             FROM utilisateurs u
             JOIN utilisateurs_2fa t ON t.utilisateur_id = u.id
             WHERE u.id = ? AND u.actif = 1 AND t.actif = 1'
        );
        $q->execute([$uid]);
        $row = $q->fetch();
        if (!$row || !SecuriteCentreController::verifierTotp((string)$row['secret_base32'], $code)) {
            return 'Code à 6 chiffres invalide. Vérifiez votre application Authenticator.';
        }
        unset($_SESSION['pending_2fa_user_id'], $_SESSION['pending_2fa_email'], $_SESSION['pending_2fa_time']);
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$row['id'];
        $_SESSION['username'] = (string)$row['nom'];
        $_SESSION['role'] = (string)$row['role'];
        $_SESSION['last_activity'] = time();
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        SecuriteCentreController::enregistrerSession((int)$row['id']);
        return '';
    }

    public function deconnexion(): never
    {
        verifierCsrf();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        rediriger('accueil');
    }

    public function demanderReinitialisation(array $post): array
    {
        verifierCsrf();
        $email = mb_strtolower(trim((string)($post['email'] ?? '')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
            return ['Saisissez une adresse e-mail valide.'];
        }

        $q = connexion()->prepare('SELECT id FROM utilisateurs WHERE email = ? AND actif = 1 LIMIT 1');
        $q->execute([$email]);
        $uid = $q->fetchColumn();

        unset($_SESSION['reset_demo_link']);
        if ($uid) {
            $token = bin2hex(random_bytes(32));
            $hash = hash('sha256', $token);
            $upd = connexion()->prepare('UPDATE utilisateurs SET reset_hash = ?, reset_expire = DATE_ADD(NOW(), INTERVAL 30 MINUTE) WHERE id = ?');
            $upd->execute([$hash, (int)$uid]);
            $_SESSION['reset_demo_link'] = 'index.php?page=reinitialiser-mot-de-passe&jeton=' . $token;
        }
        $_SESSION['reset_demande_ok'] = true;
        return [];
    }

    public function verifierJetonReinitialisation(string $token): bool
    {
        $token = trim($token);
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return false;
        }
        $q = connexion()->prepare('SELECT id FROM utilisateurs WHERE reset_hash = ? AND reset_expire > NOW() AND actif = 1 LIMIT 1');
        $q->execute([hash('sha256', $token)]);
        return (bool)$q->fetchColumn();
    }

    public function reinitialiserMotDePasse(array $post): array
    {
        verifierCsrf();
        $token = trim((string)($post['jeton'] ?? ''));
        $pass = (string)($post['mot_de_passe'] ?? '');
        $confirm = (string)($post['confirmation'] ?? '');
        $errors = [];

        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            $errors[] = 'Lien de réinitialisation invalide ou expiré.';
        }
        if (strlen($pass) < 12) {
            $errors[] = 'Le nouveau mot de passe doit contenir au moins 12 caractères.';
        }
        if ($pass !== $confirm) {
            $errors[] = 'Les mots de passe ne correspondent pas.';
        }
        if ($errors) {
            return $errors;
        }

        $hash = hash('sha256', $token);
        $upd = connexion()->prepare('UPDATE utilisateurs SET mot_de_passe = ?, reset_hash = NULL, reset_expire = NULL WHERE reset_hash = ? AND reset_expire > NOW() AND actif = 1');
        $upd->execute([password_hash($pass, PASSWORD_DEFAULT), $hash]);
        if ($upd->rowCount() !== 1) {
            return ['Ce lien de réinitialisation est invalide, expiré ou a déjà été utilisé.'];
        }
        return [];
    }
}
