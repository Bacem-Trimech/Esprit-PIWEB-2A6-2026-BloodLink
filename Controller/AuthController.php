<?php
declare(strict_types=1);

/**
 * Authentification & cycle de vie de session (Connexion / Déconnexion / Redirection par rôle)
 * Khalil Talbi (Membre 3) — Conforme au Workshop Sécurité (session_regenerate_id, password_verify, CSRF).
 */
final class AuthController
{
    public function connexion(array $post): string
    {
        verifierCsrf();

        $email = mb_strtolower(trim((string)($post['email'] ?? '')));
        $pass = (string)($post['mot_de_passe'] ?? '');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $pass === '') {
            return 'Saisissez une adresse e-mail valide et votre mot de passe.';
        }

        $q = connexion()->prepare('SELECT id, nom, email, mot_de_passe, role, actif FROM utilisateurs WHERE email = ?');
        $q->execute([$email]);
        $row = $q->fetch();
        if (!$row) {
            return 'Identifiants incorrects ou compte désactivé.';
        }

        $user = Utilisateur::fromArray($row);
        if (!$user->estActif() || !password_verify($pass, $user->getMotDePasse())) {
            return 'Identifiants incorrects ou compte désactivé.';
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user->getId();
        $_SESSION['username'] = $user->getNom();
        $_SESSION['role'] = $user->getRole();
        $_SESSION['last_activity'] = time();
        $_SESSION['login_at'] = date('H:i');
        $_SESSION['csrf'] = bin2hex(random_bytes(32));

        return '';
    }

    public function destinationPourRole(string $role): string
    {
        return match ($role) {
            'ADMIN' => 'tableau-bord',
            'RESPONSABLE_ANNUAIRE' => 'admin-annuaire',
            default => 'annuaire',
        };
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
        demarrerSession();
        $_SESSION['flash'] = 'Vous avez été déconnecté en toute sécurité.';
        rediriger('connexion');
    }

    public function inscription(array $post): array
    {
        verifierCsrf();

        $nom = trim((string)($post['nom'] ?? ''));
        $email = mb_strtolower(trim((string)($post['email'] ?? '')));
        $pass = (string)($post['mot_de_passe'] ?? '');

        $errors = [];
        if (mb_strlen($nom) < 2 || mb_strlen($nom) > 100) $errors[] = 'Le nom doit contenir entre 2 et 100 caractères.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) $errors[] = 'Adresse e-mail invalide.';
        if (strlen($pass) < 12) $errors[] = 'Le mot de passe doit contenir au moins 12 caractères.';
        if ($pass !== (string)($post['confirmation'] ?? '')) $errors[] = 'Les mots de passe ne correspondent pas.';
        if ($errors) return $errors;

        $utilisateur = new Utilisateur(null, $nom, $email, password_hash($pass, PASSWORD_DEFAULT), 'DONNEUR', true);

        try {
            $q = connexion()->prepare('INSERT INTO utilisateurs (nom, email, mot_de_passe, role, actif) VALUES (?, ?, ?, ?, ?)');
            $q->execute([
                $utilisateur->getNom(),
                $utilisateur->getEmail(),
                $utilisateur->getMotDePasse(),
                $utilisateur->getRole(),
                1,
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') return ['Cette adresse e-mail est déjà utilisée.'];
            return ['Impossible de créer votre compte pour le moment.'];
        }

        return [];
    }
}
