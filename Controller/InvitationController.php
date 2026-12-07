<?php

declare(strict_types=1);

final class InvitationController
{
    public function inviterDonneur(array $post): void
    {
        exigerRole(['RESPONSABLE', 'ADMIN']);
        verifierCsrf();
        if (!isset($post['consentement'])) throw new RuntimeException('Le consentement du donneur est nécessaire.');
        $this->creer($post, 'DONNEUR');
    }

    public function inviterResponsable(array $post): void
    {
        exigerRole(['ADMIN']);
        verifierCsrf();
        $allowed = ['RESPONSABLE', 'RESPONSABLE_ANNUAIRE', 'RESPONSABLE_RDV', 'RESPONSABLE_PHARMACIE', 'RESPONSABLE_LABO'];
        $role = trim((string)($post['role'] ?? 'RESPONSABLE'));
        if (!in_array($role, $allowed, true)) {
            throw new RuntimeException('Rôle responsable invalide.');
        }
        $this->creer($post, $role);
    }

    public function listerInvitations(): array
    {
        exigerRole(['ADMIN']);
        return connexion()->query(
            "SELECT id, nom, email, role, invitation_expire, (invitation_expire > NOW()) AS valide
             FROM utilisateurs
             WHERE actif = 0 AND invitation_hash IS NOT NULL
             ORDER BY id DESC"
        )->fetchAll();
    }

    public function revoquer(int $id): void
    {
        exigerRole(['ADMIN']);
        verifierCsrf();
        connexion()->prepare('DELETE FROM utilisateurs WHERE id = ? AND actif = 0 AND invitation_hash IS NOT NULL')->execute([$id]);
    }

    private function creer(array $post, string $role): void
    {
        $nom = trim((string)($post['nom'] ?? ''));
        $email = mb_strtolower(trim((string)($post['email'] ?? '')));
        $telephone = trim((string)($post['telephone'] ?? ''));
        $ville = trim((string)($post['ville'] ?? ''));
        $date = trim((string)($post['date_naissance'] ?? ''));
        if (mb_strlen($nom) < 2 || mb_strlen($nom) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            throw new RuntimeException('Nom ou adresse e-mail invalide.');
        }
        $birthday = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $minDate = (new DateTimeImmutable('today'))->modify('-100 years');
        $maxDate = (new DateTimeImmutable('today'))->modify('-18 years');
        if ($role === 'DONNEUR') {
            if (!preg_match('/^[+0-9 ()-]{8,30}$/D', $telephone) || mb_strlen($ville) < 2 || mb_strlen($ville) > 100 || !$birthday || $birthday->format('Y-m-d') !== $date) {
                throw new RuntimeException('Téléphone, ville ou date de naissance invalide.');
            }
            if ($birthday > $maxDate || $birthday < $minDate) {
                throw new RuntimeException('Le donneur doit être âgé d’au moins 18 ans (date de naissance réaliste).');
            }
        }
        $token = bin2hex(random_bytes(32));
        $hash = hash('sha256', $token);

        $invite = new Utilisateur(
            null,
            $nom,
            $email,
            password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT),
            $role,
            false,
            $telephone !== '' ? $telephone : null,
            $ville !== '' ? $ville : null,
            $date !== '' ? $date : null,
            null,
            false,
            null,
            null,
            false,
            $hash
        );

        $q = connexion()->prepare('SELECT id,actif,role FROM utilisateurs WHERE email=?');
        $q->execute([$invite->getEmail()]);
        $existing = $q->fetch();
        if ($existing) {
            if ($existing['actif']) throw new RuntimeException('Un compte actif existe déjà. Demandez à l’administrateur de modifier son rôle si nécessaire.');
            if ($existing['role'] !== $role) throw new RuntimeException('Cette adresse possède une invitation pour un autre rôle.');
            $q = connexion()->prepare('UPDATE utilisateurs SET nom=?,telephone=?,ville=?,date_naissance=?,invitation_hash=?,invitation_expire=DATE_ADD(NOW(),INTERVAL 30 DAY) WHERE id=?');
            $q->execute([
                $invite->getNom(),
                $invite->getTelephone(),
                $invite->getVille(),
                $invite->getDateNaissance(),
                $invite->getInvitationHash(),
                $existing['id'],
            ]);
            $id = (int)$existing['id'];
        } else {
            $q = connexion()->prepare('INSERT INTO utilisateurs (nom,email,mot_de_passe,role,actif,telephone,ville,date_naissance,invitation_hash,invitation_expire) VALUES (?,?,?,?,0,?,?,?,?,DATE_ADD(NOW(),INTERVAL 30 DAY))');
            $q->execute([
                $invite->getNom(),
                $invite->getEmail(),
                $invite->getMotDePasse(),
                $invite->getRole(),
                $invite->getTelephone(),
                $invite->getVille(),
                $invite->getDateNaissance(),
                $invite->getInvitationHash(),
            ]);
            $id = (int)connexion()->lastInsertId();
        }
        $_SESSION['invitation_lien'] = 'index.php?page=activer&jeton=' . $token;
        $_SESSION['invitation_id'] = $id;
    }

    public function activer(array $post): void
    {
        verifierCsrf();
        $token = trim((string)($post['jeton'] ?? ''));
        $pass = (string)($post['mot_de_passe'] ?? '');
        $telephone = trim((string)($post['telephone'] ?? ''));
        $ville = trim((string)($post['ville'] ?? ''));
        $date = trim((string)($post['date_naissance'] ?? ''));
        if (!preg_match('/^[a-f0-9]{64}$/D', $token) || strlen($pass) < 12 || $pass !== (string)($post['confirmation'] ?? '')) {
            throw new RuntimeException('Lien ou mot de passe invalide.');
        }
        $birthday = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $minDate = (new DateTimeImmutable('today'))->modify('-100 years');
        $maxDate = (new DateTimeImmutable('today'))->modify('-18 years');
        if (!preg_match('/^[+0-9 ()-]{8,30}$/D', $telephone) || mb_strlen($ville) < 2 || mb_strlen($ville) > 100 || !$birthday || $birthday->format('Y-m-d') !== $date) {
            throw new RuntimeException('Complétez le téléphone, la ville et la date de naissance.');
        }
        if ($birthday > $maxDate || $birthday < $minDate) {
            throw new RuntimeException('Vous devez avoir au moins 18 ans pour activer ce compte.');
        }
        $q = connexion()->prepare('UPDATE utilisateurs SET mot_de_passe=?,telephone=?,ville=?,date_naissance=?,actif=1,profil_complet=1,invitation_hash=NULL,invitation_expire=NULL WHERE invitation_hash=? AND invitation_expire>NOW() AND actif=0');
        $q->execute([password_hash($pass, PASSWORD_DEFAULT), $telephone, $ville, $date, hash('sha256', $token)]);
        if (!$q->rowCount()) throw new RuntimeException('Ce lien a expiré ou a déjà été utilisé.');
    }
}
