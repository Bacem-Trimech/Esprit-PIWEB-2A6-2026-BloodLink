<?php
declare(strict_types=1);
require_once __DIR__.'/config/config.php';
require_once __DIR__.'/Service/Securite.php';
require_once __DIR__.'/Service/PharmacieService.php';
require_once __DIR__.'/Service/TempsReel.php';
require_once __DIR__.'/Service/Moderation.php';
require_once __DIR__.'/Service/Messagerie.php';
foreach (['Utilisateur','CollecteSang','CreneauCollecte','ParticipationCollecte','DonSang','ExamenPreDon','ResultatLaboratoire','AlerteSos','ParametreResponsable','EtablissementSante','ServiceMedical','Praticien','RendezVous','Medicament','GardePharmacie','Disponibilite','AnalyseMedicale','DemandeAnalyse','CompteRenduAnalyse'] as $modelClass) {
    require_once __DIR__.'/Model/'.$modelClass.'.php';
}
foreach (['AuthController','UtilisateurController','CollecteController','InvitationController','CompteController','SosController','TableauBordController','ParametreController','MedicalController','AnnuaireController','RendezVousController','PharmacieController','LaboratoireController','PasskeyController','FaceIdController','CarteController','AiController','SecuriteCentreController','DocumentsController'] as $class) {
    require_once __DIR__.'/Controller/'.$class.'.php';
}
demarrerSession();
$auth=new AuthController(); $users=new UtilisateurController(); $collectes=new CollecteController();
$invitations=new InvitationController(); $comptes=new CompteController();
$sos=new SosController(); $tableau=new TableauBordController(); $parametres=new ParametreController(); $medical=new MedicalController();
$annuaire=new AnnuaireController(); $rdvCtrl=new RendezVousController(); $pharmacieCtrl=null; $laboCtrl=new LaboratoireController();
$passkeyCtrl=new PasskeyController(); $faceIdCtrl=new FaceIdController(); $carteCtrl=new CarteController();
$aiCtrl=new AiController(); $secCtrl=new SecuriteCentreController(); $docsCtrl=new DocumentsController();
$page=(string)($_GET['page']??'accueil');
$id=filter_var($_GET['id']??null,FILTER_VALIDATE_INT)?:0;
$errors=[]; $message=''; $items=[]; $detail=null; $slots=[]; $participations=[];
$profile=null; $examens=[]; $medicalMap=[]; $stats=[]; $settings=[]; $scan=null; $current=null; $eligibilite=null; $moduleData=[];
try {
    $pharmacieCtrl=new PharmacieController();
    $current=utilisateur();
    if ($current && !SecuriteCentreController::verifierSessionNonRevoquee((int)$current['id'])) {
        unset($_SESSION['user_id']);
        $current = null;
    }
    if ($page === 'api-search') {
        header('Content-Type: application/json; charset=utf-8');
        $qSearch = (string)($_GET['q'] ?? $_POST['q'] ?? '');
        try {
            echo json_encode($aiCtrl->rechercheRapide($qSearch), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (Throwable) {
            echo json_encode(['ok' => false, 'results' => []], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }
    if ($_SERVER['REQUEST_METHOD']==='POST') {
        try {
            switch($page) {
                case 'inscription':
                    $errors=$auth->inscription($_POST);
                    if (!$errors) { $_SESSION['inscription_reussie']=true; rediriger('connexion'); }
                    http_response_code(422);
                    break;
                case 'connexion':
                    $message=$auth->connexion($_POST);
                    if ($message==='2FA_REQUIRED') {
                        rediriger('connexion-2fa');
                    }
                    if ($message==='') {
                        $current=utilisateur();
                        if (!$current['profil_complet']) { $_SESSION['bienvenue']=true; rediriger('profil'); }
                        rediriger(Utilisateur::homePageForRole((string)$current['role']));
                    }
                    http_response_code(422);
                    break;
                case 'connexion-2fa':
                    if (!empty($_POST['cancel_2fa'])) {
                        unset($_SESSION['pending_2fa_user_id'], $_SESSION['pending_2fa_email'], $_SESSION['pending_2fa_time']);
                        rediriger('connexion');
                    }
                    $message=$auth->verifierConnexion2fa($_POST);
                    if ($message==='') {
                        $current=utilisateur();
                        if (!$current['profil_complet']) { $_SESSION['bienvenue']=true; rediriger('profil'); }
                        rediriger(Utilisateur::homePageForRole((string)$current['role']));
                    }
                    http_response_code(422);
                    break;
                case 'faceid-enregistrer':
                case 'faceid-login':
                    header('Content-Type: application/json; charset=utf-8');
                    $rawBody = json_decode((string)file_get_contents('php://input'), true);
                    $payload = is_array($rawBody) ? $rawBody : $_POST;
                    try {
                        $res = $page === 'faceid-enregistrer'
                            ? $faceIdCtrl->enregistrer($payload)
                            : $faceIdCtrl->connecter($payload);
                        echo json_encode($res, JSON_UNESCAPED_UNICODE);
                    } catch (Throwable $fidErr) {
                        http_response_code(400);
                        echo json_encode(['ok' => false, 'error' => $fidErr->getMessage()], JSON_UNESCAPED_UNICODE);
                    }
                    exit;
                case 'faceid-supprimer':
                    $page='profil';
                    $faceIdCtrl->supprimer();
                    rediriger('profil');
                case 'passkey-register-start':
                case 'passkey-register-finish':
                case 'passkey-login-start':
                case 'passkey-login-finish':
                    header('Content-Type: application/json; charset=utf-8');
                    $rawBody = json_decode((string)file_get_contents('php://input'), true);
                    $payload = is_array($rawBody) ? $rawBody : $_POST;
                    try {
                        $res = match ($page) {
                            'passkey-register-start' => $passkeyCtrl->registerStart(),
                            'passkey-register-finish' => $passkeyCtrl->registerFinish($payload),
                            'passkey-login-start' => $passkeyCtrl->loginStart($payload),
                            'passkey-login-finish' => $passkeyCtrl->loginFinish($payload),
                        };
                        echo json_encode($res, JSON_UNESCAPED_UNICODE);
                    } catch (Throwable $pkErr) {
                        http_response_code(400);
                        echo json_encode(['ok' => false, 'error' => $pkErr->getMessage()], JSON_UNESCAPED_UNICODE);
                    }
                    exit;
                case 'passkey-supprimer':
                    $page='profil';
                    $passkeyCtrl->supprimer((int)($_POST['id']??0));
                    rediriger('profil');
                case 'api-ai-chat':
                    header('Content-Type: application/json; charset=utf-8');
                    $rawBody = json_decode((string)file_get_contents('php://input'), true);
                    $qText = is_array($rawBody) ? (string)($rawBody['question'] ?? '') : (string)($_POST['question'] ?? '');
                    echo json_encode($aiCtrl->repondre($qText, $current), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    exit;
                case 'sos-engager':
                    header('Content-Type: application/json; charset=utf-8');
                    $rawBody = json_decode((string)file_get_contents('php://input'), true);
                    if (is_array($rawBody) && isset($rawBody['csrf'])) $_POST['csrf'] = $rawBody['csrf'];
                    $aid = is_array($rawBody) ? (int)($rawBody['id'] ?? 0) : (int)($_POST['id'] ?? 0);
                    echo json_encode($sos->engager($aid), JSON_UNESCAPED_UNICODE);
                    exit;
                case 'rapidpass-valider':
                    header('Content-Type: application/json; charset=utf-8');
                    $rawBody = json_decode((string)file_get_contents('php://input'), true);
                    if (is_array($rawBody) && isset($rawBody['csrf'])) $_POST['csrf'] = $rawBody['csrf'];
                    verifierCsrf();
                    $_SESSION['rapidpass_valide_le'] = date('Y-m-d H:i:s');
                    echo json_encode(['ok' => true, 'valide_le' => $_SESSION['rapidpass_valide_le']]);
                    exit;
                case 'waitlist-rejoindre':
                    $colId = (int)($_POST['collecte_id'] ?? 0);
                    $errors = $docsCtrl->rejoindreListeAttente((int)($_POST['creneau_id'] ?? 0));
                    if (!$errors) { header('Location: index.php?page=collecte&id=' . $colId); exit; }
                    $page = 'collecte'; $id = $colId; http_response_code(422); break;
                case 'equipe-sauver':
                    $docsCtrl->sauverEquipe($_POST);
                    rediriger('classement');
                case '2fa-activer':
                    $page = 'profil';
                    $errors = $secCtrl->activer2fa($_POST);
                    if (!$errors) rediriger('profil');
                    http_response_code(422); break;
                case '2fa-desactiver':
                    $secCtrl->desactiver2fa();
                    rediriger('profil');
                case 'sessions-revoquer':
                    $secCtrl->deconnecterAutres();
                    rediriger('profil');
                case 'reset-sms-demander':
                    $page = 'mot-de-passe-oublie';
                    $smsRes = $secCtrl->demanderResetSms($_POST);
                    $errors = $smsRes['errors'] ?? [];
                    if (!$errors) {
                        if (!empty($smsRes['demo_otp'])) $_SESSION['sms_reset_demo_otp'] = $smsRes['demo_otp'];
                        rediriger('mot-de-passe-oublie');
                    }
                    http_response_code(422); break;
                case 'reset-sms-valider':
                    $page = 'mot-de-passe-oublie';
                    $errors = $secCtrl->reinitialiserParSms($_POST);
                    if (!$errors) { $_SESSION['reset_reussi'] = true; rediriger('connexion'); }
                    http_response_code(422); break;
                case 'demo-seed':
                    $docsCtrl->rafraichirDonneesDemo();
                    rediriger('tableau-bord');
                case 'deconnexion':
                    $auth->deconnexion();
                case 'mot-de-passe-oublie':
                    $errors=$auth->demanderReinitialisation($_POST);
                    if (!$errors) rediriger('mot-de-passe-oublie');
                    http_response_code(422);
                    break;
                case 'reinitialiser-mot-de-passe':
                    $errors=$auth->reinitialiserMotDePasse($_POST);
                    if (!$errors) { $_SESSION['reset_reussi']=true; rediriger('connexion'); }
                    http_response_code(422);
                    break;
                case 'profil-sauver':
                    $page='profil';
                    $errors=$comptes->sauverProfil($_POST);
                    if (!$errors) rediriger('profil');
                    http_response_code(422);
                    break;
                case 'mot-de-passe':
                    $page='profil';
                    $errors=$comptes->changerMotDePasse($_POST);
                    if (!$errors) { $_SESSION['mot_de_passe_change']=true; rediriger('profil'); }
                    http_response_code(422);
                    break;
                case 'qr-renouveler':
                    $page='mon-qr';
                    $comptes->qr();
                    rediriger('mon-qr');
                case 'inviter-responsable':
                    $invitations->inviterResponsable($_POST);
                    rediriger('inviter-responsable');
                case 'invitation-revoquer':
                    $page='inviter-responsable';
                    $invitations->revoquer((int)($_POST['id']??0));
                    rediriger('inviter-responsable');
                case 'inviter-donneur':
                    $id=(int)($_POST['collecte_id']??0);
                    $page='collecte-gestion';
                    $invitations->inviterDonneur($_POST);
                    header('Location: index.php?page=collecte-gestion&id='.$id); exit;
                case 'activer':
                    $invitations->activer($_POST);
                    $_SESSION['activation_reussie']=true; rediriger('connexion');
                case 'utilisateur-sauver':
                    $id=filter_var($_POST['id']??null,FILTER_VALIDATE_INT)?:0;
                    $page='utilisateur-formulaire';
                    $errors=$users->enregistrer($_POST,$id?:null);
                    if (!$errors) rediriger('utilisateurs');
                    http_response_code(422);
                    break;
                case 'utilisateur-supprimer':
                    $page='utilisateurs';
                    $users->supprimer((int)($_POST['id']??0));
                    rediriger('utilisateurs');
                case 'collecte-sauver':
                    $id=filter_var($_POST['id']??null,FILTER_VALIDATE_INT)?:0;
                    $page='collecte-formulaire';
                    $errors=$collectes->sauverCollecte($_POST,$id?:null);
                    if (!$errors) rediriger('gestion-collectes');
                    http_response_code(422);
                    break;
                case 'creneau-sauver':
                    $id=(int)($_POST['collecte_id']??0);
                    $page='collecte-gestion';
                    $errors=$collectes->sauverCreneau($_POST);
                    if (!$errors) { header('Location: index.php?page=collecte-gestion&id='.$id); exit; }
                    http_response_code(422);
                    break;
                case 'creneau-modifier':
                    $id=(int)($_POST['collecte_id']??0);
                    $page='collecte-gestion';
                    $errors=$collectes->modifierCreneau((int)($_POST['id']??0), $_POST);
                    if (!$errors) { header('Location: index.php?page=collecte-gestion&id='.$id); exit; }
                    http_response_code(422);
                    break;
                case 'creneau-supprimer':
                    $id=(int)($_POST['collecte_id']??0);
                    $page='collecte-gestion';
                    $errors=$collectes->supprimerCreneau((int)($_POST['id']??0));
                    if (!$errors) { header('Location: index.php?page=collecte-gestion&id='.$id); exit; }
                    http_response_code(422);
                    break;
                case 'reserver':
                    $creneauId=(int)($_POST['creneau_id']??0);
                    $id=$collectes->collecteIdPourCreneau($creneauId);
                    $page=$id?'collecte':'collectes';
                    $collectes->reserver($creneauId);
                    rediriger('mes-participations');
                case 'annuler':
                    $page='mes-participations';
                    $collectes->annuler((int)($_POST['id']??0));
                    rediriger('mes-participations');
                case 'sur-place':
                    $id=(int)($_POST['collecte_id']??0);
                    $page='collecte-gestion';
                    $collectes->enregistrerSurPlace($id,(string)($_POST['donneur_id']??''),isset($_POST['arrivee_le'])?(string)$_POST['arrivee_le']:null);
                    header('Location: index.php?page=collecte-gestion&id='.$id); exit;
                case 'arriver':
                    $id=(int)($_POST['collecte_id']??0);
                    $page='collecte-gestion';
                    $collectes->arriver((int)($_POST['participation_id']??0),isset($_POST['arrivee_le'])?(string)$_POST['arrivee_le']:null);
                    header('Location: index.php?page=collecte-gestion&id='.$id); exit;
                case 'participation-retirer':
                    $id=(int)($_POST['collecte_id']??0);
                    $page='collecte-gestion';
                    $collectes->retirerParticipation((int)($_POST['participation_id']??0));
                    header('Location: index.php?page=collecte-gestion&id='.$id); exit;
                case 'examen-sauver':
                    $id=(int)($_POST['collecte_id']??0);
                    $page='collecte-gestion';
                    $medical->examen((int)($_POST['participation_id']??0),$_POST);
                    header('Location: index.php?page=collecte-gestion&id='.$id); exit;
                case 'resultat-sauver':
                    $id=(int)($_POST['collecte_id']??0);
                    $page='collecte-gestion';
                    $medical->resultat((int)($_POST['participation_id']??0),$_POST);
                    header('Location: index.php?page=collecte-gestion&id='.$id); exit;
                case 'confirmer-don':
                    $id=(int)($_POST['collecte_id']??0);
                    $page='collecte-gestion';
                    $collectes->confirmerDon((int)($_POST['participation_id']??0),(int)($_POST['volume_ml']??0),isset($_POST['effectue_le'])?(string)$_POST['effectue_le']:null);
                    header('Location: index.php?page=collecte-gestion&id='.$id); exit;
                case 'sos-creer':
                    $page='sos-nouveau';
                    $errors=$sos->creer($_POST);
                    if (!$errors) rediriger('sos');
                    http_response_code(422);
                    break;
                case 'sos-modifier':
                    $page='gestion-sos';
                    $errors=$sos->modifier((int)($_POST['id']??0), $_POST);
                    if (!$errors) rediriger('gestion-sos');
                    http_response_code(422);
                    break;
                case 'sos-supprimer':
                    $page='gestion-sos';
                    $sos->supprimer((int)($_POST['id']??0));
                    rediriger('gestion-sos');
                case 'parametres-sauver':
                    $page='parametres';
                    $errors=$parametres->sauver($_POST);
                    if (!$errors) rediriger('parametres');
                    http_response_code(422);
                    break;
                case 'rdv-reserver':
                    $page='rendez-vous';
                    $errors=$rdvCtrl->reserverRendezVous($_POST);
                    if (!$errors) rediriger('rendez-vous');
                    http_response_code(422);
                    break;
                case 'rdv-annuler':
                    $page='rendez-vous';
                    $rdvCtrl->annulerParUtilisateur((int)($_POST['id']??0));
                    rediriger('rendez-vous');
                case 'admin-etab-sauver':
                    $page='admin-annuaire';
                    $errors=$annuaire->sauverEtablissement($_POST,filter_var($_POST['id']??null,FILTER_VALIDATE_INT)?:null);
                    if (!$errors) rediriger('admin-annuaire');
                    http_response_code(422);
                    break;
                case 'admin-etab-supprimer':
                    $page='admin-annuaire';
                    $annuaire->supprimerEtablissement((int)($_POST['id']??0));
                    rediriger('admin-annuaire');
                case 'admin-service-sauver':
                    $page='admin-annuaire';
                    $errors=$annuaire->sauverService($_POST,filter_var($_POST['id']??null,FILTER_VALIDATE_INT)?:null);
                    if (!$errors) rediriger('admin-annuaire');
                    http_response_code(422);
                    break;
                case 'admin-service-supprimer':
                    $page='admin-annuaire';
                    $annuaire->supprimerService((int)($_POST['id']??0));
                    rediriger('admin-annuaire');
                case 'admin-praticien-sauver':
                    $page='admin-rendez-vous';
                    $errors=$rdvCtrl->sauverPraticien($_POST,filter_var($_POST['id']??null,FILTER_VALIDATE_INT)?:null);
                    if (!$errors) rediriger('admin-rendez-vous');
                    http_response_code(422);
                    break;
                case 'admin-praticien-supprimer':
                    $page='admin-rendez-vous';
                    $rdvCtrl->supprimerPraticien((int)($_POST['id']??0));
                    rediriger('admin-rendez-vous');
                case 'admin-rdv-sauver':
                    $page='admin-rendez-vous';
                    $errors=$rdvCtrl->sauverRendezVousBackOffice($_POST,(int)($_POST['id']??0));
                    if (!$errors) rediriger('admin-rendez-vous');
                    http_response_code(422);
                    break;
                case 'admin-rdv-statut':
                    $page='admin-rendez-vous';
                    $rdvCtrl->changerStatut((int)($_POST['id']??0),(string)($_POST['statut']??''));
                    rediriger('admin-rendez-vous');
                case 'admin-rdv-supprimer':
                    $page='admin-rendez-vous';
                    $rdvCtrl->supprimerRendezVous((int)($_POST['id']??0));
                    rediriger('admin-rendez-vous');
                case 'admin-med-sauver':
                    $page='admin-pharmacies';
                    $errors=$pharmacieCtrl->sauverMedicament($_POST,(int)($_POST['id']??0));
                    if (!$errors) rediriger('admin-pharmacies');
                    http_response_code(422);
                    break;
                case 'admin-med-supprimer':
                    $page='admin-pharmacies';
                    $pharmacieCtrl->supprimerMedicament((int)($_POST['id']??0));
                    rediriger('admin-pharmacies');
                case 'admin-garde-sauver':
                    $page='admin-pharmacies';
                    $errors=$pharmacieCtrl->sauverGarde($_POST,(int)($_POST['id']??0));
                    if (!$errors) rediriger('admin-pharmacies');
                    http_response_code(422);
                    break;
                case 'admin-garde-supprimer':
                    $page='admin-pharmacies';
                    $pharmacieCtrl->supprimerGarde((int)($_POST['id']??0));
                    rediriger('admin-pharmacies');
                case 'admin-stock-sauver':
                    $page='admin-pharmacies';
                    $errors=$pharmacieCtrl->sauverStock($_POST);
                    if (!$errors) rediriger('admin-pharmacies');
                    http_response_code(422);
                    break;
                case 'admin-stock-supprimer':
                    $page='admin-pharmacies';
                    $pharmacieCtrl->supprimerStock((int)($_POST['id']??0));
                    rediriger('admin-pharmacies');
                case 'labo-reserver':
                    $page='laboratoires';
                    $errors=$laboCtrl->reserverDemande($_POST);
                    if (!$errors) rediriger('laboratoires');
                    http_response_code(422);
                    break;
                case 'labo-annuler':
                    $page='laboratoires';
                    $laboCtrl->annulerDemande((int)($_POST['id']??0));
                    rediriger('laboratoires');
                case 'admin-demande-statut':
                    $page='admin-laboratoires';
                    $laboCtrl->changerStatutDemande((int)($_POST['id']??0),(string)($_POST['statut']??''));
                    rediriger('admin-laboratoires');
                case 'admin-demande-supprimer':
                    $page='admin-laboratoires';
                    $laboCtrl->supprimerDemande((int)($_POST['id']??0));
                    rediriger('admin-laboratoires');
                case 'admin-analyse-sauver':
                    $page='admin-laboratoires';
                    $errors=$laboCtrl->sauverAnalyse($_POST,filter_var($_POST['id']??null,FILTER_VALIDATE_INT)?:null);
                    if (!$errors) rediriger('admin-laboratoires');
                    http_response_code(422);
                    break;
                case 'admin-analyse-supprimer':
                    $page='admin-laboratoires';
                    $laboCtrl->supprimerAnalyse((int)($_POST['id']??0));
                    rediriger('admin-laboratoires');
                case 'admin-cr-sauver':
                    $page='admin-laboratoires';
                    $errors=$laboCtrl->sauverCompteRendu($_POST,filter_var($_POST['id']??null,FILTER_VALIDATE_INT)?:null);
                    if (!$errors) rediriger('admin-laboratoires');
                    http_response_code(422);
                    break;
                case 'admin-cr-supprimer':
                    $page='admin-laboratoires';
                    $laboCtrl->supprimerCompteRendu((int)($_POST['id']??0));
                    rediriger('admin-laboratoires');
                default:
                    http_response_code(404); $page='introuvable';
            }
        } catch (Throwable $postError) {
            if ($postError instanceof PDOException) {
                throw $postError;
            }
            if (http_response_code()<400) http_response_code(422);
            $message=$postError->getMessage();
        }
    } elseif ($_SERVER['REQUEST_METHOD']!=='GET') {
        http_response_code(405); throw new RuntimeException('Méthode non autorisée.');
    }
    if ($page==='accueil' && $current) {
        if (!$current['profil_complet']) rediriger('profil');
        if ($current['role']!=='DONNEUR') rediriger(Utilisateur::homePageForRole((string)$current['role']));
    }
    if ($current && $current['role']==='DONNEUR') {
        $eligibilite=$collectes->etatEligibiliteDonneur((int)$current['id']);
    }
    switch($page) {
        case 'accueil': case 'collectes':
            $items=$collectes->publiques();
            if ($page==='accueil') {
                $dbHub = connexion();
                $sosList = $sos->liste();
                $pratsPreview = $dbHub->query(
                    "SELECT p.id_praticien, p.prenom, p.nom, p.specialite, COALESCE(e.nom, 'Cabinet partenaire') AS etab_nom, COALESCE(e.ville, 'Tunisie') AS ville
                     FROM praticiens p
                     LEFT JOIN etablissements_sante e ON e.id = p.etablissement_id
                     ORDER BY p.id_praticien ASC
                     LIMIT 3"
                )->fetchAll();
                $pharmaPreview = $dbHub->query(
                    "SELECT e.id, e.nom, e.ville, e.adresse, e.telephone,
                            (SELECT COUNT(*) FROM gardes_pharmacie g WHERE g.etablissement_id = e.id AND g.end_date >= CURDATE()) AS en_garde
                     FROM etablissements_sante e
                     WHERE e.type = 'pharmacie'
                     ORDER BY en_garde DESC, e.nom ASC
                     LIMIT 3"
                )->fetchAll();
                $moduleData['hub'] = [
                    'collectes' => count($items),
                    'sos' => count($sosList),
                    'sos_preview' => array_slice($sosList, 0, 2),
                    'etablissements' => (int)$dbHub->query('SELECT COUNT(*) FROM etablissements_sante')->fetchColumn(),
                    'praticiens' => (int)$dbHub->query('SELECT COUNT(*) FROM praticiens')->fetchColumn(),
                    'pharmacies' => (int)$dbHub->query("SELECT COUNT(*) FROM etablissements_sante WHERE type='pharmacie'")->fetchColumn(),
                    'analyses' => (int)$dbHub->query('SELECT COUNT(*) FROM analyse_medicale')->fetchColumn(),
                    'vies_sauvees' => max(12, ((int)$dbHub->query('SELECT COUNT(*) FROM dons_sang')->fetchColumn()) * 3),
                    'praticiens_preview' => $pratsPreview,
                    'pharmacies_preview' => $pharmaPreview,
                ];
            }
            $tableau->compterVue(); break;
        case 'collecte':
            $detail=$collectes->detail($id);
            if (!$detail) { http_response_code(404); $page='introuvable'; }
            else {
                $slots=$collectes->creneaux($id);
                $moduleData['waitlist'] = $current ? $docsCtrl->creneauxEnAttentePourUtilisateur((int)$current['id'], $id) : [];
            }
            $tableau->compterVue(); break;
        case 'mes-participations':
            $current=exigerConnexion();
            $participations=$collectes->mesParticipations((int)$current['id']); break;
        case 'profil': case 'mon-qr':
            $current=exigerConnexion();
            $profile=$comptes->profil();
            if ($page==='mon-qr') $profile['qr_identifiant']=$comptes->assurerQr();
            if ($page==='profil') {
                $moduleData['passkeys']=$passkeyCtrl->listerPourUtilisateur((int)$current['id']);
                $moduleData['faceid']=$faceIdCtrl->etatPourUtilisateur((int)$current['id']);
                $moduleData['twofa']=$secCtrl->etat2fa((int)$current['id'], (string)$current['email']);
                $moduleData['sessions']=$secCtrl->listerSessions((int)$current['id']);
            }
            break;
        case 'carte':
            $moduleData=['points'=>$carteCtrl->points()];
            $tableau->compterVue();
            break;
        case 'eligibilite':
            $tableau->compterVue();
            break;
        case 'classement':
            $moduleData=['gamification'=>$docsCtrl->classementEtGamification($current)];
            $tableau->compterVue();
            break;
        case 'pdf-carte-donneur':
            $docsCtrl->renderDocumentPdf('carte');
        case 'pdf-attestation':
            $docsCtrl->renderDocumentPdf('attestation', $id);
        case 'export-csv':
            $docsCtrl->exportCsvAdmin();
        case 'export-ics':
            $docsCtrl->exportIcsCollecte($id);
        case 'oauth-google':
            $gUrl = SecuriteCentreController::googleOAuthUrl();
            if ($gUrl) { header('Location: ' . $gUrl); exit; }
            $page = 'connexion';
            $message = 'Pour activer « Continuer avec Google », ajoutez google_client_id et google_redirect_uri dans config/config.local.json.';
            break;
        case 'mes-examens':
            $current=exigerConnexion();
            $examens=$medical->pourDonneur((int)$current['id']); break;
        case 'scan-donneur':
            exigerRole(['RESPONSABLE']);
            $scan=$comptes->identifierParQr((string)($_GET['code']??''));
            if ($scan) $eligibilite=$collectes->etatEligibiliteDonneur((int)$scan['id']);
            break;
        case 'sos': $items=$sos->liste(); $tableau->compterVue(); break;
        case 'sos-nouveau':
            $sosEtablissements=$sos->listerEtablissements();
            $moduleData=['etablissements'=>$sosEtablissements];
            $tableau->compterVue(); break;
        case 'annuaire':
            $moduleData=[
                'etablissements'=>$annuaire->listerEtablissements((string)($_GET['type']??''),(string)($_GET['ville']??''),(string)($_GET['q']??'')),
                'villes'=>$annuaire->villes(),
            ];
            $tableau->compterVue(); break;
        case 'annuaire-detail':
            $detail=$annuaire->detailComplet($id);
            if (!$detail) { http_response_code(404); $page='introuvable'; }
            $tableau->compterVue(); break;
        case 'rendez-vous':
            $moduleData=[
                'praticiens'=>$rdvCtrl->listerPraticiens((string)($_GET['specialite']??'')),
                'specialites'=>$rdvCtrl->specialites(),
                'mesRdv'=>$current ? $rdvCtrl->listerRendezVous((int)$current['id']) : [],
            ];
            $tableau->compterVue(); break;
        case 'pharmacies':
            $moduleData=$pharmacieCtrl->donneesPubliques((string)($_GET['city']??''),!empty($_GET['on_duty']),trim((string)($_GET['q']??'')));
            $tableau->compterVue(); break;
        case 'laboratoires':
            $moduleData=[
                'analyses'=>$laboCtrl->listerAnalyses((string)($_GET['type']??'')),
                'mesDemandes'=>$current ? $laboCtrl->listerDemandes((int)$current['id']) : [],
                'mesComptesRendus'=>$current ? $laboCtrl->listerComptesRendus((int)$current['id']) : [],
            ];
            $tableau->compterVue(); break;
        case 'admin-annuaire':
            exigerRole(['ADMIN','RESPONSABLE_ANNUAIRE']);
            $moduleData=[
                'etablissements'=>$annuaire->listerEtablissements(),
                'services'=>$annuaire->listerServices(),
            ];
            break;
        case 'admin-rendez-vous':
            exigerRole(['ADMIN','RESPONSABLE_RDV']);
            $moduleData=[
                'rendezVous'=>$rdvCtrl->listerRendezVous(),
                'praticiens'=>$rdvCtrl->listerPraticiens(),
                'etablissements'=>$annuaire->listerEtablissements(),
            ];
            break;
        case 'admin-pharmacies':
            exigerRole(['ADMIN','RESPONSABLE_PHARMACIE']);
            $moduleData=$pharmacieCtrl->donneesAdmin();
            break;
        case 'admin-laboratoires':
            exigerRole(['ADMIN','RESPONSABLE_LABO']);
            $moduleData=[
                'demandes'=>$laboCtrl->listerDemandes(),
                'analyses'=>$laboCtrl->listerAnalyses(),
                'laboratoires'=>$laboCtrl->laboratoires(),
                'comptesRendus'=>$laboCtrl->listerComptesRendus(),
                'utilisateurs'=>$laboCtrl->listerPatientsPourLabo(),
            ];
            break;
        case 'tableau-bord':
            $stats=$tableau->chiffres();
            $moduleData['previsions']=$aiCtrl->previsionsStock();
            $moduleData['audit_logs']=$secCtrl->listerAudit(20);
            break;
        case 'gestion-sos': exigerRole(['ADMIN']); $items=$sos->liste(true); $moduleData=['etablissements'=>$sos->listerEtablissements()]; break;
        case 'parametres': $settings=$parametres->tous(); break;
        case 'inviter-responsable':
            exigerRole(['ADMIN']);
            $moduleData=['invitations'=>$invitations->listerInvitations()];
            break;
        case 'utilisateurs': $items=$users->liste(); break;
        case 'utilisateur-formulaire':
            exigerRole(['ADMIN']); if ($id) $detail=$users->trouver($id); break;
        case 'gestion-collectes':
            $current=exigerRole(['RESPONSABLE']);
            $items=$collectes->administrables($current); break;
        case 'collecte-formulaire':
            $current=exigerRole(['RESPONSABLE']);
            if ($id) { $collectes->autoriserCollecte($id,$current); $detail=$collectes->detail($id); }
            break;
        case 'collecte-gestion':
            $current=exigerRole(['RESPONSABLE']);
            $collectes->autoriserCollecte($id,$current);
            $detail=$collectes->detail($id);
            $slots=$collectes->creneaux($id);
            $participations=$collectes->participationsCollecte($id,$current);
            $medicalMap=$medical->pourCollecte($id);
            $settings=['capacite_defaut'=>$collectes->capaciteDefautOrganisateur((int)$detail['organisateur_id'])];
            break;
        case 'mot-de-passe-oublie':
            header('Referrer-Policy: no-referrer');
            break;
        case 'reinitialiser-mot-de-passe':
            header('Referrer-Policy: no-referrer');
            $resetToken=(string)($_GET['jeton'] ?? $_POST['jeton'] ?? '');
            $resetTokenValid=$auth->verifierJetonReinitialisation($resetToken);
            break;
        case 'connexion-2fa':
            if (empty($_SESSION['pending_2fa_user_id'])) rediriger('connexion');
            break;
        case 'connexion': case 'inscription': case 'activer': case 'introuvable': break;
        default: http_response_code(404); $page='introuvable';
    }
} catch(Throwable $error) {
    if ($error instanceof PDOException) {
        http_response_code(503);
        $message='Une erreur de base de données est survenue. Vérifiez la configuration et la base de données.';
    } else {
        if (http_response_code()<400) http_response_code(400);
        $message=$error->getMessage();
    }
    if (!in_array($page,['connexion','connexion-2fa','inscription','activer','mot-de-passe-oublie','reinitialiser-mot-de-passe','profil','utilisateur-formulaire','collecte-formulaire','collecte-gestion','sos-nouveau','parametres','inviter-responsable','rendez-vous','laboratoires','admin-annuaire','admin-rendez-vous','admin-pharmacies','admin-laboratoires'],true)) $page='erreur';
}
$staffProfil=($page==='profil' && $current && in_array($current['role'],Utilisateur::ROLES_STAFF,true));
$adminPage=$staffProfil || in_array($page,['tableau-bord','gestion-sos','parametres','inviter-responsable','utilisateurs','utilisateur-formulaire','gestion-collectes','collecte-formulaire','collecte-gestion','scan-donneur','admin-annuaire','admin-rendez-vous','admin-pharmacies','admin-laboratoires'],true);
ob_start();
require __DIR__.($adminPage?'/View/back-office/page.php':'/View/front-office/page.php');
$content=ob_get_clean();
require __DIR__.($adminPage?'/View/back-office/layout.php':'/View/front-office/layout.php');
