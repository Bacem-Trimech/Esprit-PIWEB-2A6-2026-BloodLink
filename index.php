<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/Service/Securite.php';
require_once __DIR__ . '/Model/Utilisateur.php';
require_once __DIR__ . '/Model/EtablissementSante.php';
require_once __DIR__ . '/Model/ServiceMedical.php';
require_once __DIR__ . '/Controller/AuthController.php';
require_once __DIR__ . '/Controller/AnnuaireController.php';

demarrerSession();

$page = (string)($_GET['page'] ?? 'accueil');
$current = utilisateur();
$errors = [];
$notice = (string)($_SESSION['flash'] ?? '');
unset($_SESSION['flash']);

$authC = new AuthController();
$annuaireC = new AnnuaireController();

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

            case 'admin-etab-sauver':
                $fallbackPage = 'admin-annuaire';
                $id = isset($_POST['id']) && (int)$_POST['id'] > 0 ? (int)$_POST['id'] : null;
                $errors = $annuaireC->sauverEtablissement($_POST, $id);
                if (!$errors) {
                    $_SESSION['flash'] = $id ? 'Établissement modifié avec succès.' : 'Établissement ajouté à l’annuaire.';
                    rediriger('admin-annuaire');
                }
                break;

            case 'admin-etab-supprimer':
                $fallbackPage = 'admin-annuaire';
                $errors = $annuaireC->supprimerEtablissement((int)($_POST['id'] ?? 0));
                if (!$errors) {
                    $_SESSION['flash'] = 'Établissement supprimé.';
                    rediriger('admin-annuaire');
                }
                break;

            case 'admin-service-sauver':
                $fallbackPage = 'admin-annuaire';
                $id = isset($_POST['id']) && (int)$_POST['id'] > 0 ? (int)$_POST['id'] : null;
                $errors = $annuaireC->sauverService($_POST, $id);
                if (!$errors) {
                    $_SESSION['flash'] = $id ? 'Service médical modifié avec succès.' : 'Service médical ajouté.';
                    rediriger('admin-annuaire');
                }
                break;

            case 'admin-service-supprimer':
                $fallbackPage = 'admin-annuaire';
                $errors = $annuaireC->supprimerService((int)($_POST['id'] ?? 0));
                if (!$errors) {
                    $_SESSION['flash'] = 'Service médical supprimé.';
                    rediriger('admin-annuaire');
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

$backOfficePages = ['tableau-bord', 'admin-annuaire'];
$isBackOffice = in_array($page, $backOfficePages, true);
$viewData = [];
$pageTitle = 'BloodLink · Annuaire Médical & Services de Santé';

try {
    switch ($page) {
        case 'accueil':
            $viewData['etablissements'] = $annuaireC->listerEtablissements();
            $viewData['urgences'] = $annuaireC->listerEtablissements(null, null, null, true);
            $viewData['villes'] = $annuaireC->listerVilles();
            $pageTitle = 'BloodLink · Annuaire Médical';
            break;

        case 'annuaire':
            $typeF = trim((string)($_GET['type'] ?? ''));
            $villeF = trim((string)($_GET['ville'] ?? ''));
            $qF = trim((string)($_GET['q'] ?? ''));
            $urgF = !empty($_GET['urgences']);
            $viewData['etablissements'] = $annuaireC->listerEtablissements(
                $typeF !== '' ? $typeF : null,
                $villeF !== '' ? $villeF : null,
                $qF !== '' ? $qF : null,
                $urgF
            );
            $viewData['villes'] = $annuaireC->listerVilles();
            $pageTitle = 'Répertoire des établissements · BloodLink';
            break;

        case 'annuaire-detail':
            $detail = $annuaireC->detailComplet((int)($_GET['id'] ?? 0));
            if (!$detail) {
                http_response_code(404);
                $errors[] = 'Établissement introuvable dans l’annuaire.';
                $page = 'erreur';
            } else {
                $viewData['detail'] = $detail;
                $pageTitle = $detail['nom'] . ' · Annuaire BloodLink';
            }
            break;

        case 'connexion':
            if ($current) rediriger($authC->destinationPourRole((string)$current['role']));
            $pageTitle = 'Connexion sécurisée · BloodLink';
            break;

        case 'inscription':
            if ($current) rediriger($authC->destinationPourRole((string)$current['role']));
            $pageTitle = 'Créer un compte · BloodLink';
            break;

        case 'tableau-bord':
            exigerRole(['ADMIN']);
            $viewData['stats'] = $annuaireC->statistiques();
            $pageTitle = 'Tableau de bord · Annuaire Médical';
            break;

        case 'admin-annuaire':
            exigerRole(['ADMIN', 'RESPONSABLE_ANNUAIRE']);
            $typeF = trim((string)($_GET['type'] ?? ''));
            $etabF = (int)($_GET['etablissement_id'] ?? 0);
            $viewData['etablissements'] = $annuaireC->listerEtablissements($typeF !== '' ? $typeF : null);
            $viewData['tousEtablissements'] = $annuaireC->listerEtablissements();
            $viewData['services'] = $annuaireC->listerServices($etabF > 0 ? $etabF : null);
            $viewData['stats'] = $annuaireC->statistiques();
            $viewData['typeFilter'] = $typeF;
            $viewData['etabFilter'] = $etabF;
            $pageTitle = 'Gestion Établissements & Services · Back-Office';
            break;

        default:
            $page = 'accueil';
            $isBackOffice = false;
            $viewData['etablissements'] = $annuaireC->listerEtablissements();
            $viewData['urgences'] = $annuaireC->listerEtablissements(null, null, null, true);
            $viewData['villes'] = $annuaireC->listerVilles();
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
