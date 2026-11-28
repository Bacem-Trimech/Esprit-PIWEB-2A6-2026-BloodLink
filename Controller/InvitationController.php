<?php
declare(strict_types=1);

final class InvitationController
{
    public function lister(): array
    {
        exigerRole(['ADMIN']);
        $q = connexion()->prepare(
            'SELECT id, nom, email, role, invitation_expire, invitation_expire > NOW() AS valide
             FROM utilisateurs WHERE actif = 0 AND invitation_hash IS NOT NULL AND role <> ?
             ORDER BY invitation_expire DESC, id DESC'
        );
        $q->execute(['DONNEUR']);
        return $q->fetchAll();
    }

    public function creer(array $post): void
    {
        exigerRole(['ADMIN']);
        verifierCsrf();
        $nom = champ($post, 'nom');
        $email = mb_strtolower(champ($post, 'email'));
        $role = champ($post, 'role');
        if (mb_strlen($nom) < 2 || mb_strlen($nom) > 100 || strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('Indiquez un nom de 2 à 100 caractères et une adresse e-mail valide.');
        }
        if (!in_array($role, Utilisateur::ROLES_STAFF, true)) {
            throw new DomainException('Sélectionnez un rôle du personnel.');
        }

        $token = bin2hex(random_bytes(32));
        $q = connexion()->prepare(
            'INSERT INTO utilisateurs (nom, email, mot_de_passe, role, actif, invitation_hash, invitation_expire)
             VALUES (?, ?, ?, ?, 0, ?, DATE_ADD(NOW(), INTERVAL 48 HOUR))'
        );
        try {
            $q->execute([$nom, $email, password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT), $role, hash('sha256', $token)]);
        } catch (PDOException $error) {
            if ((int)($error->errorInfo[1] ?? 0) === 1062) {
                throw new DomainException('Cette adresse e-mail est déjà associée à un compte ou à une invitation.');
            }
            throw $error;
        }
        $_SESSION['invitation_lien'] = 'index.php?page=invitation&token=' . $token;
    }

    public function consulter(string $token): array
    {
        $hash = $this->hashJeton($token);
        $q = connexion()->prepare(
            'SELECT nom, email, role FROM utilisateurs WHERE invitation_hash = ? AND invitation_expire > NOW() AND actif = 0 AND role <> ?'
        );
        $q->execute([$hash, 'DONNEUR']);
        $invite = $q->fetch();
        if (!$invite) {
            throw new DomainException('Ce lien d’invitation est invalide, expiré ou déjà utilisé.');
        }
        return $invite;
    }

    public function activer(array $post): void
    {
        verifierCsrf();
        $hash = $this->hashJeton(champ($post, 'token'));
        $pass = champ($post, 'mot_de_passe', false);
        $telephone = champ($post, 'telephone');
        $ville = champ($post, 'ville');
        $date = champ($post, 'date_naissance');
        if (mb_strlen($pass) < 12 || strlen($pass) > 72 || str_contains($pass, "\0") || $pass !== champ($post, 'confirmation', false)) {
            throw new DomainException('Saisissez et confirmez un mot de passe d’au moins 12 caractères (72 octets maximum).');
        }
        if (!preg_match('/^[+0-9 ()-]{8,30}$/D', $telephone) || strlen(preg_replace('/\D/', '', $telephone)) < 8
            || mb_strlen($ville) < 2 || mb_strlen($ville) > 100) {
            throw new DomainException('Indiquez un numéro de téléphone et une ville valides.');
        }
        $today = new DateTimeImmutable('today');
        if (!dateValide($date) || $date < $today->modify('-100 years')->format('Y-m-d')
            || $date > $today->modify('-18 years')->format('Y-m-d')) {
            throw new DomainException('Indiquez une date de naissance correspondant à un âge de 18 à 100 ans.');
        }

        $q = connexion()->prepare(
            'UPDATE utilisateurs SET mot_de_passe = ?, telephone = ?, ville = ?, date_naissance = ?, actif = 1,
             profil_complet = 1, invitation_hash = NULL, invitation_expire = NULL
             WHERE invitation_hash = ? AND invitation_expire > NOW() AND actif = 0 AND role <> ?'
        );
        $q->execute([password_hash($pass, PASSWORD_DEFAULT), $telephone, $ville, $date, $hash, 'DONNEUR']);
        if ($q->rowCount() === 0) {
            throw new DomainException('Ce lien d’invitation est invalide, expiré ou déjà utilisé.');
        }
    }

    public function revoquer(array $post): void
    {
        exigerRole(['ADMIN']);
        verifierCsrf();
        $q = connexion()->prepare(
            'DELETE FROM utilisateurs WHERE id = ? AND actif = 0 AND invitation_hash IS NOT NULL AND role <> ?'
        );
        $q->execute([identifiant($post, 'id'), 'DONNEUR']);
        if ($q->rowCount() === 0) {
            throw new DomainException('Cette invitation a déjà été utilisée ou révoquée.');
        }
    }

    private function hashJeton(string $token): string
    {
        if (!preg_match('/^[a-f0-9]{64}$/D', $token)) {
            throw new DomainException('Ce lien d’invitation est invalide, expiré ou déjà utilisé.');
        }
        return hash('sha256', $token);
    }
}
