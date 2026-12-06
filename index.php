<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/Service/Securite.php';
require_once __DIR__ . '/Model/Utilisateur.php';
require_once __DIR__ . '/Model/Praticien.php';
require_once __DIR__ . '/Model/RendezVous.php';
require_once __DIR__ . '/Controller/AuthController.php';
require_once __DIR__ . '/Controller/UtilisateurController.php';
require_once __DIR__ . '/Controller/PraticienController.php';
require_once __DIR__ . '/Controller/RendezVousController.php';

demarrerSession();

$page = (string)($_GET['page'] ?? 'accueil');
$current = utilisateur();
$errors = [];
$notice = (string)($_SESSION['flash'] ?? '');
unset($_SESSION['flash']);

$authC = new AuthController();
$userC = new UtilisateurController();
$praticienC = new PraticienController();
$rdvC = new RendezVousController();

if ($page === 'creneaux-disponibles' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    header('Content-Type: application/json; charset=utf-8');
    try {
        $result = $rdvC->creneauxDisponibles(
            (int)($_GET['id_praticien'] ?? 0),
            trim((string)($_GET['date'] ?? ''))
        );
        echo json_encode($result, JSON_UNESCAPED_UNICODE);
    } catch (Throwable) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'message' => 'Impossible de charger les créneaux.', 'creneaux' => []], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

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
                    $role = $logged['role'] ?? 'DONNEUR';
                    if ($role === 'ADMIN') rediriger('tableau-bord');
                    if ($role === 'RESPONSABLE_RDV') rediriger('admin-rendez-vous');
                    rediriger('mes-rendez-vous');
                }
                break;

            case 'inscription-post':
                $fallbackPage = 'inscription';
                $errors = $authC->inscription($_POST);
                if (!$errors) {
                    $_SESSION['flash'] = 'Compte créé avec succès. Connectez-vous pour réserver vos rendez-vous.';
                    rediriger('connexion');
                }
                break;

            case 'deconnexion':
                $fallbackPage = 'accueil';
                $authC->deconnexion();

            case 'rdv-reserver':
                $fallbackPage = 'rendez-vous';
                $user = exigerConnexion();
                $errors = $rdvC->reserver($_POST, $user);
                if (!$errors) {
                    $_SESSION['flash'] = 'Votre demande de rendez-vous a été enregistrée avec succès.';
                    rediriger('mes-rendez-vous');
                }
                break;

            case 'rdv-annuler':
                $fallbackPage = 'mes-rendez-vous';
                $user = exigerConnexion();
                $errors = $rdvC->annulerParPatient((int)($_POST['id'] ?? 0), (int)$user['id']);
                if (!$errors) {
                    $_SESSION['flash'] = 'Rendez-vous annulé.';
                    rediriger('mes-rendez-vous');
                }
                break;

            case 'admin-rdv-sauver':
                $fallbackPage = 'admin-rendez-vous';
                $id = isset($_POST['id']) && (int)$_POST['id'] > 0 ? (int)$_POST['id'] : null;
                $errors = $rdvC->enregistrerBackOffice($_POST, $id);
                if (!$errors) {
                    $_SESSION['flash'] = $id ? 'Rendez-vous modifié avec succès.' : 'Rendez-vous ajouté avec succès.';
                    rediriger('admin-rendez-vous');
                }
                break;

            case 'admin-rdv-statut':
                $fallbackPage = 'admin-rendez-vous';
                $errors = $rdvC->changerStatut((int)($_POST['id'] ?? 0), (string)($_POST['statut'] ?? ''));
                if (!$errors) {
                    $_SESSION['flash'] = 'Statut du rendez-vous mis à jour.';
                    rediriger('admin-rendez-vous');
                }
                break;

            case 'admin-rdv-supprimer':
                $fallbackPage = 'admin-rendez-vous';
                $errors = $rdvC->supprimer((int)($_POST['id'] ?? 0));
                if (!$errors) {
                    $_SESSION['flash'] = 'Rendez-vous supprimé.';
                    rediriger('admin-rendez-vous');
                }
                break;

            case 'admin-praticien-sauver':
                $fallbackPage = 'admin-rendez-vous';
                $id = isset($_POST['id']) && (int)$_POST['id'] > 0 ? (int)$_POST['id'] : null;
                $errors = $praticienC->enregistrer($_POST, $id);
                if (!$errors) {
                    $_SESSION['flash'] = $id ? 'Praticien modifié avec succès.' : 'Praticien ajouté avec succès.';
                    rediriger('admin-rendez-vous');
                }
                break;

            case 'admin-praticien-supprimer':
                $fallbackPage = 'admin-rendez-vous';
                $errors = $praticienC->supprimer((int)($_POST['id'] ?? 0));
                if (!$errors) {
                    $_SESSION['flash'] = 'Praticien supprimé.';
                    rediriger('admin-rendez-vous');
                }
                break;

            case 'admin-utilisateur-sauver':
                $fallbackPage = 'utilisateurs';
                $id = isset($_POST['id']) && (int)$_POST['id'] > 0 ? (int)$_POST['id'] : null;
                $errors = $userC->enregistrer($_POST, $id);
                if (!$errors) {
                    $_SESSION['flash'] = $id ? 'Rôle utilisateur mis à jour.' : 'Utilisateur créé avec succès.';
                    rediriger('utilisateurs');
                }
                break;

            case 'admin-utilisateur-actif':
                $fallbackPage = 'utilisateurs';
                $errors = $userC->basculerActif((int)($_POST['id'] ?? 0));
                if (!$errors) {
                    $_SESSION['flash'] = 'Statut du compte utilisateur mis à jour.';
                    rediriger('utilisateurs');
                }
                break;

            case 'admin-utilisateur-supprimer':
                $fallbackPage = 'utilisateurs';
                $errors = $userC->supprimerDefinitif((int)($_POST['id'] ?? 0));
                if (!$errors) {
                    $_SESSION['flash'] = 'Compte utilisateur supprimé.';
                    rediriger('utilisateurs');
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

// Chargement des données de vue (strictement via les contrôleurs, zéro SQL ici)
$backOfficePages = ['tableau-bord', 'utilisateurs', 'admin-rendez-vous'];
$isBackOffice = in_array($page, $backOfficePages, true);
$viewData = [];
$pageTitle = 'BloodLink · Praticiens & Rendez-vous médicaux';

try {
    switch ($page) {
        case 'accueil':
        case 'rendez-vous':
            $specFilter = trim((string)($_GET['specialite'] ?? ''));
            $searchFilter = trim((string)($_GET['q'] ?? ''));
            $viewData['praticiens'] = $praticienC->listerPraticiens($specFilter !== '' ? $specFilter : null, $searchFilter !== '' ? $searchFilter : null);
            $viewData['specialites'] = $praticienC->listerSpecialites();
            $viewData['tousPraticiens'] = $praticienC->listerPraticiens();
            $pageTitle = $page === 'accueil'
                ? 'BloodLink · Rendez-vous médicaux'
                : 'Prendre un rendez-vous · BloodLink';
            break;

        case 'mes-rendez-vous':
            $user = exigerConnexion();
            $viewData['mesRdv'] = $rdvC->listerParUtilisateur((int)$user['id']);
            $pageTitle = 'Mes rendez-vous · BloodLink';
            break;

        case 'connexion':
            if ($current) {
                if ($current['role'] === 'ADMIN') rediriger('tableau-bord');
                if ($current['role'] === 'RESPONSABLE_RDV') rediriger('admin-rendez-vous');
                rediriger('mes-rendez-vous');
            }
            $pageTitle = 'Connexion · BloodLink';
            break;

        case 'inscription':
            if ($current) rediriger('mes-rendez-vous');
            $pageTitle = 'Créer un compte · BloodLink';
            break;

        case 'tableau-bord':
            exigerRole(['ADMIN']);
            $viewData['stats'] = $rdvC->statistiques();
            $pageTitle = 'Tableau de bord · Administration RDV';
            break;

        case 'utilisateurs':
            exigerRole(['ADMIN']);
            $roleFilter = trim((string)($_GET['role'] ?? ''));
            $viewData['utilisateurs'] = $userC->liste($roleFilter !== '' ? $roleFilter : null);
            $viewData['roleFilter'] = $roleFilter;
            $pageTitle = 'Utilisateurs & Rôles · Administration';
            break;

        case 'admin-rendez-vous':
            exigerRole(['ADMIN', 'RESPONSABLE_RDV']);
            $statutFilter = trim((string)($_GET['statut'] ?? ''));
            $viewData['rendezVous'] = $rdvC->listerTous($statutFilter !== '' ? $statutFilter : null);
            $viewData['praticiens'] = $praticienC->listerPraticiens();
            $viewData['etablissements'] = $praticienC->listerEtablissements();
            $viewData['patients'] = $userC->listePatients();
            $viewData['stats'] = $rdvC->statistiques();
            $viewData['statutFilter'] = $statutFilter;
            $pageTitle = 'Gestion Praticiens & Rendez-vous · Back-Office';
            break;

        default:
            $page = 'accueil';
            $isBackOffice = false;
            $viewData['praticiens'] = $praticienC->listerPraticiens();
            $viewData['specialites'] = $praticienC->listerSpecialites();
            $viewData['tousPraticiens'] = $viewData['praticiens'];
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
