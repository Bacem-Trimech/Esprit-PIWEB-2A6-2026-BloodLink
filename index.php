<?php
declare(strict_types=1);

ini_set('display_errors', '0');
date_default_timezone_set('Africa/Tunis');

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/Service/Securite.php';
require_once __DIR__ . '/Service/Validation.php';
require_once __DIR__ . '/Model/Utilisateur.php';
require_once __DIR__ . '/Model/AnalyseMedicale.php';
require_once __DIR__ . '/Model/DemandeAnalyse.php';
require_once __DIR__ . '/Model/CompteRenduAnalyse.php';
require_once __DIR__ . '/Controller/AuthController.php';
require_once __DIR__ . '/Controller/LaboratoireController.php';
require_once __DIR__ . '/Controller/InvitationController.php';
require_once __DIR__ . '/Controller/TableauBordController.php';

demarrerSession();

$auth = new AuthController();
$labo = new LaboratoireController();
$invitation = new InvitationController();
$tableauBord = new TableauBordController();
$titres = [
    'accueil' => 'Accueil',
    'laboratoires' => 'Catalogue des analyses',
    'connexion' => 'Connexion',
    'reserver-analyse' => 'Demander un prélèvement',
    'mes-analyses' => 'Mon espace patient',
    'admin-laboratoires' => 'Gestion du laboratoire',
    'tableau-bord' => 'Tableau de bord',
    'inviter-responsable' => 'Accès & Invitations Staff',
    'invitation' => 'Activer mon compte',
    'erreur' => 'Une erreur est survenue',
];
$roles = [
    'reserver-analyse' => ['DONNEUR'],
    'mes-analyses' => ['DONNEUR'],
    'admin-laboratoires' => LaboratoireController::ROLES,
    'tableau-bord' => ['ADMIN'],
    'inviter-responsable' => ['ADMIN'],
];
$actions = [
    'connexion' => [$auth->connexion(...), 'connexion', 'connexion', ''],
    'deconnexion' => [$auth->deconnexion(...), 'connexion', 'connexion', ''],
    'reserver-analyse' => [$labo->reserver(...), 'reserver-analyse', 'mes-analyses', 'Votre demande a été enregistrée.'],
    'annuler-demande' => [$labo->annuler(...), 'mes-analyses', 'mes-analyses', 'Votre demande a été annulée.'],
    'enregistrer-analyse' => [$labo->enregistrerAnalyse(...), 'admin-laboratoires', 'admin-laboratoires', 'L’analyse a été enregistrée.'],
    'supprimer-analyse' => [$labo->supprimerAnalyse(...), 'admin-laboratoires', 'admin-laboratoires', 'L’analyse a été supprimée.'],
    'statut-demande' => [$labo->changerStatut(...), 'admin-laboratoires', 'admin-laboratoires', 'Le statut a été mis à jour.'],
    'supprimer-demande' => [$labo->supprimerDemande(...), 'admin-laboratoires', 'admin-laboratoires', 'La demande a été supprimée.'],
    'enregistrer-rapport' => [$labo->enregistrerRapport(...), 'admin-laboratoires', 'admin-laboratoires', 'Le compte rendu a été enregistré.'],
    'supprimer-rapport' => [$labo->supprimerRapport(...), 'admin-laboratoires', 'admin-laboratoires', 'Le compte rendu a été supprimé.'],
    'inviter-responsable' => [$invitation->creer(...), 'inviter-responsable', 'inviter-responsable', 'L’invitation a été créée.'],
    'revoquer-invitation' => [$invitation->revoquer(...), 'inviter-responsable', 'inviter-responsable', 'L’invitation a été révoquée.'],
    'invitation' => [$invitation->activer(...), 'invitation', 'connexion', 'Votre compte est actif. Vous pouvez vous connecter.'],
];

$page = is_string($_GET['page'] ?? null) ? $_GET['page'] : 'accueil';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$current = null;
$message = '';
$notice = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);
$viewData = [];
$token = '';

if ($page === 'invitation') {
    header('Referrer-Policy: no-referrer');
}
if ($method === 'POST') {
    if (!isset($actions[$page])) {
        http_response_code(405);
        $page = 'erreur';
        $message = 'Cette action n’est pas disponible.';
    } else {
        [$executer, $fallbackPage, $destination, $confirmation] = $actions[$page];
        try {
            if (isset($roles[$fallbackPage])) {
                exigerRole($roles[$fallbackPage]);
            }
            if ($page === 'deconnexion') {
                exigerConnexion();
            }
            if ($page === 'invitation') {
                $token = champ($_POST, 'token');
            }
            $executer($_POST);
            $_SESSION['flash'] = $confirmation;
            rediriger($destination);
        } catch (DomainException $error) {
            $interdit = http_response_code() === 403;
            http_response_code($interdit ? 403 : 422);
            $page = $interdit ? 'erreur' : $fallbackPage;
            $message = $error->getMessage(); // Les exceptions métier contiennent uniquement des messages destinés à l’interface.
        } catch (Throwable $error) {
            error_log('BloodLink POST : ' . $error::class . ' (' . $error->getCode() . ')');
            http_response_code(422);
            $page = $fallbackPage;
            $message = 'L’action n’a pas pu être enregistrée. Réessayez dans un instant.';
        }
    }
}

$current = utilisateur();
try {
    if (isset($roles[$page])) {
        $current = exigerRole($roles[$page]);
    }
    if (!isset($titres[$page]) || ($page === 'erreur' && $message === '')) {
        http_response_code(404);
        $page = 'erreur';
        $message = 'Cette page est introuvable.';
    }
    if ($page === 'invitation' && $method !== 'POST') {
        $token = champ($_GET, 'token');
    }
    $viewData = match ($page) {
        'accueil' => $labo->catalogue(),
        'laboratoires' => $labo->catalogue($_GET),
        'reserver-analyse' => $labo->catalogue(),
        'mes-analyses' => $labo->espacePatient(),
        'admin-laboratoires' => $labo->espaceGestion(),
        'tableau-bord' => $tableauBord->afficher(),
        'inviter-responsable' => ['invitations' => $invitation->lister(), 'lien' => $_SESSION['invitation_lien'] ?? null],
        'invitation' => ['invite' => $invitation->consulter($token)],
        default => [],
    };
    if ($page === 'inviter-responsable') {
        unset($_SESSION['invitation_lien']);
    }
} catch (DomainException $error) {
    if (http_response_code() !== 403 && http_response_code() !== 422) {
        http_response_code($page === 'invitation' ? 404 : 400);
    }
    $message = $error->getMessage();
    $page = 'erreur';
} catch (Throwable $error) {
    error_log('BloodLink page : ' . $error::class . ' (' . $error->getCode() . ')');
    http_response_code($method === 'POST' ? 422 : 503);
    $message = 'Le service est momentanément indisponible. Réessayez dans un instant.';
    $page = 'erreur';
}

$pageTitle = $titres[$page] . ' · BloodLink';
$estAdministration = in_array($page, ['admin-laboratoires', 'tableau-bord', 'inviter-responsable'], true);
require __DIR__ . ($estAdministration ? '/View/back-office/layout.php' : '/View/front-office/layout.php');
