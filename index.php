<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/Service/Securite.php';
require_once __DIR__ . '/Model/Utilisateur.php';
require_once __DIR__ . '/Model/EtablissementSante.php';
require_once __DIR__ . '/Model/Medicament.php';
require_once __DIR__ . '/Model/GardePharmacie.php';
require_once __DIR__ . '/Model/Disponibilite.php';
require_once __DIR__ . '/Controller/AuthController.php';
require_once __DIR__ . '/Controller/CompteController.php';
require_once __DIR__ . '/Controller/PharmacieController.php';

demarrerSession();

$page = (string)($_GET['page'] ?? 'accueil');
$current = utilisateur();
$errors = [];
$notice = (string)($_SESSION['flash'] ?? '');
unset($_SESSION['flash']);

$authC = new AuthController();
$compteC = new CompteController();
$pharmaC = new PharmacieController();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fallbackPage = 'accueil';
    try {
        switch ($page) {
            case 'connexion-post':
                $fallbackPage = 'connexion';
                $err = $authC->connexion($_POST);
                if ($err !== '') {
                    $errors[] = $err;
                } else {
                    $logged = utilisateur();
                    $_SESSION['flash'] = 'Connexion réussie. Bienvenue, ' . ($logged['nom'] ?? '') . '.';
                    rediriger($authC->destinationPourRole((string)($logged['role'] ?? 'DONNEUR')));
                }
                break;

            case 'inscription-post':
                $fallbackPage = 'inscription';
                $errors = $authC->inscription($_POST);
                if (!$errors) {
                    $_SESSION['flash'] = 'Compte créé avec succès. Connectez-vous maintenant.';
                    rediriger('connexion');
                }
                break;

            case 'deconnexion':
                $fallbackPage = 'accueil';
                $authC->deconnexion();

            case 'profil-sauver':
                $fallbackPage = 'mon-profil';
                $errors = $compteC->sauverProfil($_POST);
                if (!$errors) {
                    $_SESSION['flash'] = 'Profil mis à jour avec succès.';
                    rediriger('mon-profil');
                }
                break;

            case 'profil-password':
                $fallbackPage = 'mon-profil';
                $errors = $compteC->changerMotDePasse($_POST);
                if (!$errors) {
                    $_SESSION['flash'] = 'Mot de passe modifié avec succès.';
                    rediriger('mon-profil');
                }
                break;

            case 'profil-desactiver':
                $fallbackPage = 'mon-profil';
                $errors = $compteC->desactiverMonCompte($_POST);
                break;

            case 'admin-med-sauver':
                $fallbackPage = 'admin-pharmacies';
                $id = isset($_POST['id']) && (int)$_POST['id'] > 0 ? (int)$_POST['id'] : null;
                $errors = $pharmaC->sauverMedicament($_POST, $id);
                if (!$errors) {
                    $_SESSION['flash'] = $id ? 'Médicament modifié avec succès.' : 'Médicament ajouté au catalogue.';
                    rediriger('admin-pharmacies');
                }
                break;

            case 'admin-med-supprimer':
                $fallbackPage = 'admin-pharmacies';
                $errors = $pharmaC->supprimerMedicament((int)($_POST['id'] ?? 0));
                if (!$errors) {
                    $_SESSION['flash'] = 'Médicament supprimé.';
                    rediriger('admin-pharmacies');
                }
                break;

            case 'admin-garde-sauver':
                $fallbackPage = 'admin-pharmacies';
                $id = isset($_POST['id']) && (int)$_POST['id'] > 0 ? (int)$_POST['id'] : null;
                $errors = $pharmaC->sauverGarde($_POST, $id);
                if (!$errors) {
                    $_SESSION['flash'] = $id ? 'Période de garde modifiée avec succès.' : 'Période de garde enregistrée.';
                    rediriger('admin-pharmacies');
                }
                break;

            case 'admin-garde-supprimer':
                $fallbackPage = 'admin-pharmacies';
                $errors = $pharmaC->supprimerGarde((int)($_POST['id'] ?? 0));
                if (!$errors) {
                    $_SESSION['flash'] = 'Période de garde supprimée.';
                    rediriger('admin-pharmacies');
                }
                break;

            case 'admin-stock-sauver':
                $fallbackPage = 'admin-pharmacies';
                $errors = $pharmaC->sauverStock($_POST);
                if (!$errors) {
                    $_SESSION['flash'] = 'Stock mis à jour avec succès.';
                    rediriger('admin-pharmacies');
                }
                break;

            case 'admin-stock-supprimer':
                $fallbackPage = 'admin-pharmacies';
                $errors = $pharmaC->supprimerStock((int)($_POST['id'] ?? 0));
                if (!$errors) {
                    $_SESSION['flash'] = 'Ligne de stock supprimée.';
                    rediriger('admin-pharmacies');
                }
                break;

            default:
                http_response_code(404);
                $errors[] = 'Action introuvable.';
                break;
        }
    } catch (PDOException) {
        http_response_code(500);
        $errors[] = 'Une erreur technique est survenue lors de l’opération. Veuillez réessayer.';
    } catch (RuntimeException $e) {
        if (http_response_code() === 200) http_response_code(403);
        $errors[] = $e->getMessage();
    } catch (Throwable) {
        http_response_code(500);
        $errors[] = 'Une erreur inattendue est survenue.';
    }

    if ($errors) {
        if (http_response_code() === 200) http_response_code(422);
        $page = $fallbackPage;
    }
}

$current = utilisateur();
$isStaff = $current && in_array($current['role'], ['ADMIN', 'RESPONSABLE_PHARMACIE'], true);
$isBackOffice = in_array($page, ['tableau-bord', 'admin-pharmacies'], true) || ($page === 'mon-profil' && $isStaff);
$viewData = [];
$pageTitle = 'BloodLink · Pharmacies de garde & Médicaments';

try {
    switch ($page) {
        case 'accueil':
            $viewData['gardesJour'] = $pharmaC->listerPharmacies(null, true);
            $viewData['pharmacies'] = $pharmaC->listerPharmacies();
            $viewData['villes'] = $pharmaC->listerVilles();
            $pageTitle = 'BloodLink · Pharmacies de garde';
            break;

        case 'pharmacies':
            $villeF = trim((string)($_GET['ville'] ?? ''));
            $qF = trim((string)($_GET['q'] ?? ''));
            $gardeF = !empty($_GET['garde']);
            $viewData['pharmacies'] = $pharmaC->listerPharmacies($villeF !== '' ? $villeF : null, $gardeF, $qF !== '' ? $qF : null);
            $viewData['disponibilites'] = $pharmaC->listerDisponibilites($qF !== '' ? $qF : null, $villeF !== '' ? $villeF : null, true);
            $viewData['villes'] = $pharmaC->listerVilles();
            $pageTitle = 'Pharmacies de garde & Stocks · BloodLink';
            break;

        case 'medicaments':
            $qF = trim((string)($_GET['q'] ?? ''));
            $rxF = trim((string)($_GET['ordonnance'] ?? ''));
            $viewData['medicaments'] = $pharmaC->listerMedicaments($qF !== '' ? $qF : null, $rxF !== '' ? $rxF : null);
            $pageTitle = 'Catalogue des médicaments · BloodLink';
            break;

        case 'mon-profil':
            $viewData['profil'] = $compteC->profil();
            $pageTitle = 'Mon profil · BloodLink';
            break;

        case 'connexion':
            if ($current) rediriger($authC->destinationPourRole((string)$current['role']));
            $pageTitle = 'Connexion · BloodLink';
            break;

        case 'inscription':
            if ($current) rediriger($authC->destinationPourRole((string)$current['role']));
            $pageTitle = 'Créer un compte · BloodLink';
            break;

        case 'tableau-bord':
            exigerRole(['ADMIN']);
            $viewData['stats'] = $pharmaC->statistiques();
            $pageTitle = 'Tableau de bord · Pharmacies';
            break;

        case 'admin-pharmacies':
            exigerRole(['ADMIN', 'RESPONSABLE_PHARMACIE']);
            $viewData['pharmacies'] = $pharmaC->listerPharmacies();
            $viewData['medicaments'] = $pharmaC->listerMedicaments();
            $viewData['gardes'] = $pharmaC->listerGardes();
            $viewData['disponibilites'] = $pharmaC->listerDisponibilites();
            $viewData['stats'] = $pharmaC->statistiques();
            $pageTitle = 'Gestion Pharmacies, Gardes & Stocks · Back-Office';
            break;

        default:
            $page = 'accueil';
            $isBackOffice = false;
            $viewData['gardesJour'] = $pharmaC->listerPharmacies(null, true);
            $viewData['pharmacies'] = $pharmaC->listerPharmacies();
            $viewData['villes'] = $pharmaC->listerVilles();
            break;
    }
} catch (PDOException) {
    http_response_code(500);
    $errors[] = 'Base de données indisponible. Vérifiez que MySQL est démarré et que database/database.sql est importé.';
    $isBackOffice = false;
    $page = 'erreur';
} catch (RuntimeException $e) {
    if (http_response_code() === 200) http_response_code(403);
    $errors[] = $e->getMessage();
    $isBackOffice = false;
    $page = 'erreur';
}

if ($isBackOffice) {
    require __DIR__ . '/View/back-office/layout.php';
} else {
    require __DIR__ . '/View/front-office/layout.php';
}
