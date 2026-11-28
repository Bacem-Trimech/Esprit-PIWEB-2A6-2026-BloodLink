<?php
declare(strict_types=1);

final class AuthController
{
    public static function utilisateurActif(int $id): ?array
    {
        $q = connexion()->prepare(
            'SELECT id, nom, email, role, actif, profil_complet, avatar_couleur FROM utilisateurs WHERE id = ? AND actif = 1'
        );
        $q->execute([$id]);
        return $q->fetch() ?: null;
    }

    public function connexion(array $post): void
    {
        verifierCsrf();
        $email = mb_strtolower(champ($post, 'email'));
        $pass = champ($post, 'mot_de_passe', false);
        if (strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL) || $pass === '') {
            throw new DomainException('Saisissez une adresse e-mail valide et votre mot de passe.');
        }

        $q = connexion()->prepare('SELECT id, nom, mot_de_passe, role, actif FROM utilisateurs WHERE email = ?');
        $q->execute([$email]);
        $row = $q->fetch();
        if (!$row || !$row['actif'] || !password_verify($pass, $row['mot_de_passe'])) {
            throw new DomainException('Identifiants incorrects ou compte désactivé.');
        }

        session_regenerate_id(true);
        $_SESSION = ['user_id' => (int)$row['id'], 'last_activity' => time()];
        rediriger(match ($row['role']) {
            'ADMIN' => 'tableau-bord',
            'RESPONSABLE_LABO' => 'admin-laboratoires',
            default => 'laboratoires',
        });
    }

    public function deconnexion(): never
    {
        exigerConnexion();
        verifierCsrf();
        session_regenerate_id(true);
        $_SESSION = ['flash' => 'Vous avez été déconnecté en toute sécurité.', 'last_activity' => time()];
        rediriger('connexion');
    }
}
