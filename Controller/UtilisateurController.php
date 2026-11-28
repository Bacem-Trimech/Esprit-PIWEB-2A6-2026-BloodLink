<?php
declare(strict_types=1);

/**
 * Module Gestion des Utilisateurs (CRUD complet & Rôles) — Hedia Ben Nacer (Membre 2)
 * Protégé par Service/Securite.php (RBAC ADMIN, CSRF, PDO préparé, password_hash).
 */
final class UtilisateurController
{
    public function liste(?string $role = null): array
    {
        exigerRole(['ADMIN']);
        $sql = 'SELECT u.id, u.nom, u.email, u.role, u.actif, u.telephone, u.ville, u.cree_le,
                       (SELECT COUNT(*) FROM rendez_vous r WHERE r.utilisateur_id = u.id) AS nb_rdv
                FROM utilisateurs u
                WHERE 1=1';
        $params = [];

        if ($role !== null && array_key_exists($role, Utilisateur::ROLES)) {
            $sql .= ' AND u.role = ?';
            $params[] = $role;
        }

        $sql .= ' ORDER BY u.id DESC';
        $q = connexion()->prepare($sql);
        $q->execute($params);

        $rows = [];
        foreach ($q->fetchAll() as $r) {
            $item = Utilisateur::fromArray($r)->toArray();
            $item['nb_rdv'] = (int)($r['nb_rdv'] ?? 0);
            $rows[] = $item;
        }
        return $rows;
    }

    public function listePatients(): array
    {
        exigerRole(['ADMIN', 'RESPONSABLE_RDV']);
        return connexion()->query('SELECT id, nom, email, telephone FROM utilisateurs WHERE actif = 1 ORDER BY nom ASC')->fetchAll();
    }

    public function enregistrer(array $post, ?int $id = null): array
    {
        $admin = exigerRole(['ADMIN']);
        verifierCsrf();

        $role = trim((string)($post['role'] ?? 'DONNEUR'));

        // Modification d'un compte existant : modification du rôle uniquement (jamais nom/e-mail/mot de passe)
        if ($id !== null && $id > 0) {
            if (!array_key_exists($role, Utilisateur::ROLES)) {
                return ['Rôle utilisateur invalide.'];
            }
            if ($id === (int)$admin['id'] && $role !== 'ADMIN') {
                return ['Vous ne pouvez pas retirer votre propre rôle administrateur.'];
            }
            try {
                $q = connexion()->prepare('UPDATE utilisateurs SET role = ? WHERE id = ?');
                $q->execute([$role, $id]);
            } catch (PDOException) {
                return ['Impossible de mettre à jour le rôle de cet utilisateur.'];
            }
            return [];
        }

        // Création d'un nouveau compte utilisateur
        $nom = trim((string)($post['nom'] ?? ''));
        $email = mb_strtolower(trim((string)($post['email'] ?? '')));
        $telephone = trim((string)($post['telephone'] ?? ''));
        $ville = trim((string)($post['ville'] ?? ''));
        $actif = isset($post['actif']);
        $pass = (string)($post['mot_de_passe'] ?? '');

        $errors = [];
        if (mb_strlen($nom) < 2 || mb_strlen($nom) > 100) $errors[] = 'Le nom doit contenir entre 2 et 100 caractères.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) $errors[] = 'Adresse e-mail invalide.';
        if (!array_key_exists($role, Utilisateur::ROLES)) $errors[] = 'Rôle sélectionné invalide.';
        if (strlen($pass) < 12) $errors[] = 'Le mot de passe doit contenir au moins 12 caractères.';
        if ($telephone !== '' && !preg_match('/^[+0-9\s\-().]{8,30}$/', $telephone)) $errors[] = 'Numéro de téléphone invalide.';
        if (mb_strlen($ville) > 100) $errors[] = 'Nom de ville trop long (100 caractères maximum).';
        if ($errors) return $errors;

        $utilisateur = new Utilisateur(
            null,
            $nom,
            $email,
            password_hash($pass, PASSWORD_DEFAULT),
            $role,
            $actif,
            $telephone !== '' ? $telephone : null,
            $ville !== '' ? $ville : null
        );

        try {
            $q = connexion()->prepare(
                'INSERT INTO utilisateurs (nom, email, mot_de_passe, role, actif, telephone, ville)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $q->execute([
                $utilisateur->getNom(),
                $utilisateur->getEmail(),
                $utilisateur->getMotDePasse(),
                $utilisateur->getRole(),
                $utilisateur->estActif() ? 1 : 0,
                $utilisateur->getTelephone(),
                $utilisateur->getVille(),
            ]);
        } catch (PDOException $error) {
            if ($error->getCode() === '23000') {
                return ['Cette adresse e-mail est déjà utilisée par un autre compte.'];
            }
            return ['Impossible de créer ce compte pour le moment.'];
        }

        return [];
    }

    public function basculerActif(int $id): array
    {
        $admin = exigerRole(['ADMIN']);
        verifierCsrf();
        if ($id === (int)$admin['id']) {
            return ['Vous ne pouvez pas désactiver votre propre compte administrateur.'];
        }
        try {
            $q = connexion()->prepare('UPDATE utilisateurs SET actif = IF(actif = 1, 0, 1) WHERE id = ?');
            $q->execute([$id]);
            if ($q->rowCount() === 0) return ['Utilisateur introuvable.'];
        } catch (PDOException) {
            return ['Impossible de modifier l’état de ce compte.'];
        }
        return [];
    }

    public function supprimerDefinitif(int $id): array
    {
        $admin = exigerRole(['ADMIN']);
        verifierCsrf();

        if ($id === (int)$admin['id']) {
            return ['Vous ne pouvez pas supprimer votre propre compte administrateur.'];
        }

        $chk = connexion()->prepare('SELECT role FROM utilisateurs WHERE id = ?');
        $chk->execute([$id]);
        $target = $chk->fetch();
        if (!$target) {
            return ['Utilisateur introuvable ou déjà supprimé.'];
        }

        if ($target['role'] === 'ADMIN') {
            $adminCount = (int)connexion()->query("SELECT COUNT(*) FROM utilisateurs WHERE role = 'ADMIN' AND actif = 1")->fetchColumn();
            if ($adminCount <= 1) {
                return ['Suppression refusée : au moins un administrateur actif doit rester dans le système.'];
            }
        }

        try {
            $q = connexion()->prepare('DELETE FROM utilisateurs WHERE id = ?');
            $q->execute([$id]);
        } catch (PDOException) {
            return ['Ce compte est rattaché à des dossiers existants. Utilisez « Désactiver » pour bloquer son accès sans perdre l’historique.'];
        }

        return [];
    }
}
