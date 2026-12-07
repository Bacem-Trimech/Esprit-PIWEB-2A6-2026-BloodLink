<?php
declare(strict_types=1);

/**
 * Module Mon Profil, Sécurité Mot de passe & Auto-désactivation — Aala Werchfani (Membre 4)
 */
final class CompteController
{
    public const COULEURS = ['#D92735', '#3268DC', '#15966A', '#8B5CF6', '#D97706'];
    public const GROUPES = ['O-', 'O+', 'A-', 'A+', 'B-', 'B+', 'AB-', 'AB+'];

    public function profil(): array
    {
        $user = exigerConnexion();
        $q = connexion()->prepare(
            'SELECT id, nom, email, role, actif, telephone, ville, date_naissance,
                    groupe_sanguin, profil_complet, avatar_couleur, preferences_contact, cree_le
             FROM utilisateurs WHERE id = ?'
        );
        $q->execute([$user['id']]);
        $row = $q->fetch();
        return Utilisateur::fromArray($row ?: $user)->toArray();
    }

    public function sauverProfil(array $post): array
    {
        $user = exigerConnexion();
        verifierCsrf();

        $nom = trim((string)($post['nom'] ?? ''));
        $couleur = trim((string)($post['avatar_couleur'] ?? '#D92735'));
        if (!in_array($couleur, self::COULEURS, true)) $couleur = '#D92735';

        $errors = [];
        if (mb_strlen($nom) < 2 || mb_strlen($nom) > 100) {
            $errors[] = 'Le nom doit contenir entre 2 et 100 caractères.';
        }

        // Compte staff (ADMIN / RESPONSABLE_*) : profil épuré (nom + couleur avatar uniquement)
        if ($user['role'] !== 'DONNEUR') {
            if ($errors) return $errors;
            try {
                $q = connexion()->prepare('UPDATE utilisateurs SET nom = ?, avatar_couleur = ?, profil_complet = 1 WHERE id = ?');
                $q->execute([$nom, $couleur, $user['id']]);
                $_SESSION['username'] = $nom;
            } catch (PDOException) {
                return ['Impossible d’enregistrer votre profil pour le moment.'];
            }
            return [];
        }

        $telephone = trim((string)($post['telephone'] ?? ''));
        $ville = trim((string)($post['ville'] ?? ''));
        $date = trim((string)($post['date_naissance'] ?? ''));
        $groupe = trim((string)($post['groupe_sanguin'] ?? ''));
        $prefContact = isset($post['preferences_contact']) ? 1 : 0;

        if (!preg_match('/^[+0-9 ()-]{8,30}$/', $telephone)) $errors[] = 'Numéro de téléphone invalide (8 à 30 caractères).';
        if (mb_strlen($ville) < 2 || mb_strlen($ville) > 100) $errors[] = 'Ville invalide (2 à 100 caractères).';
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $minDate = (new DateTimeImmutable('today'))->modify('-100 years');
        $maxDate = (new DateTimeImmutable('today'))->modify('-18 years');
        if (!$d || $d->format('Y-m-d') !== $date || $d > $maxDate || $d < $minDate) {
            $errors[] = 'Date de naissance invalide (âge requis : entre 18 et 100 ans).';
        }
        if ($groupe !== '' && !in_array($groupe, self::GROUPES, true)) {
            $errors[] = 'Groupe sanguin invalide.';
        }
        if ($errors) return $errors;

        try {
            $q = connexion()->prepare(
                'UPDATE utilisateurs
                 SET nom = ?, telephone = ?, ville = ?, date_naissance = ?, groupe_sanguin = ?,
                     profil_complet = 1, avatar_couleur = ?, preferences_contact = ?
                 WHERE id = ?'
            );
            $q->execute([
                $nom,
                $telephone,
                $ville,
                $date,
                $groupe !== '' ? $groupe : null,
                $couleur,
                $prefContact,
                $user['id'],
            ]);
            $_SESSION['username'] = $nom;
        } catch (PDOException) {
            return ['Impossible de mettre à jour votre profil pour le moment.'];
        }

        return [];
    }

    public function changerMotDePasse(array $post): array
    {
        $user = exigerConnexion();
        verifierCsrf();

        $ancien = (string)($post['ancien'] ?? '');
        $nouveau = (string)($post['nouveau'] ?? '');
        $confirmation = (string)($post['confirmation'] ?? '');

        $q = connexion()->prepare('SELECT mot_de_passe FROM utilisateurs WHERE id = ?');
        $q->execute([$user['id']]);
        $hashActuel = (string)$q->fetchColumn();

        if ($ancien === '' || !password_verify($ancien, $hashActuel)) {
            return ['Mot de passe actuel incorrect.'];
        }
        if (strlen($nouveau) < 12) {
            return ['Le nouveau mot de passe doit contenir au moins 12 caractères.'];
        }
        if ($nouveau !== $confirmation) {
            return ['La confirmation du nouveau mot de passe ne correspond pas.'];
        }
        if ($nouveau === $ancien) {
            return ['Le nouveau mot de passe doit être différent de l’ancien.'];
        }

        try {
            $upd = connexion()->prepare('UPDATE utilisateurs SET mot_de_passe = ? WHERE id = ?');
            $upd->execute([password_hash($nouveau, PASSWORD_DEFAULT), $user['id']]);
            session_regenerate_id(true);
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        } catch (PDOException) {
            return ['Impossible de modifier votre mot de passe pour le moment.'];
        }

        return [];
    }

    public function desactiverMonCompte(array $post): array
    {
        $user = exigerConnexion();
        verifierCsrf();

        $pass = (string)($post['mot_de_passe_confirm'] ?? '');
        $q = connexion()->prepare('SELECT mot_de_passe FROM utilisateurs WHERE id = ?');
        $q->execute([$user['id']]);
        if ($pass === '' || !password_verify($pass, (string)$q->fetchColumn())) {
            return ['Mot de passe de confirmation incorrect.'];
        }

        if ($user['role'] === 'ADMIN') {
            $nbAdmins = (int)connexion()->query("SELECT COUNT(*) FROM utilisateurs WHERE role = 'ADMIN' AND actif = 1")->fetchColumn();
            if ($nbAdmins <= 1) {
                return ['Impossible de désactiver le dernier compte administrateur actif.'];
            }
        }

        try {
            $upd = connexion()->prepare('UPDATE utilisateurs SET actif = 0 WHERE id = ?');
            $upd->execute([$user['id']]);
        } catch (PDOException) {
            return ['Impossible de désactiver votre compte pour le moment.'];
        }

        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        demarrerSession();
        $_SESSION['flash'] = 'Votre compte a été désactivé.';
        rediriger('connexion');
    }
}
