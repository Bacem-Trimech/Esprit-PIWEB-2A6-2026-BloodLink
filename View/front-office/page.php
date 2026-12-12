<?php
switch ($page) {
    case 'accueil':
        require __DIR__ . '/pages/accueil.php';
        break;
    case 'collectes':
        require __DIR__ . '/pages/collectes.php';
        break;
    case 'collecte':
        if ($detail) {
            require __DIR__ . '/pages/collecte-detail.php';
        } else {
            require __DIR__ . '/pages/erreur.php';
        }
        break;
    case 'mes-participations':
        require __DIR__ . '/pages/mes-participations.php';
        break;
    case 'activer':
        require __DIR__ . '/pages/activer.php';
        break;
    case 'connexion':
    case 'connexion-2fa':
    case 'inscription':
        require __DIR__ . '/pages/auth.php';
        break;
    case 'mot-de-passe-oublie':
        require __DIR__ . '/pages/mot-de-passe-oublie.php';
        break;
    case 'reinitialiser-mot-de-passe':
        require __DIR__ . '/pages/reinitialiser-mot-de-passe.php';
        break;
    case 'profil':
        require __DIR__ . '/pages/profil.php';
        break;
    case 'mon-qr':
        require __DIR__ . '/pages/mon-qr.php';
        break;
    case 'mes-examens':
        require __DIR__ . '/pages/mes-examens.php';
        break;
    case 'sos':
        require __DIR__ . '/pages/sos.php';
        break;
    case 'sos-nouveau':
        require __DIR__ . '/pages/sos-nouveau.php';
        break;
    case 'carte':
        require __DIR__ . '/pages/carte.php';
        break;
    case 'eligibilite':
        require __DIR__ . '/pages/eligibilite.php';
        break;
    case 'classement':
        require __DIR__ . '/pages/classement.php';
        break;
    case 'annuaire':
    case 'annuaire-detail':
    case 'rendez-vous':
    case 'pharmacies':
    case 'laboratoires':
        require __DIR__ . '/modules.php';
        break;
    default:
        require __DIR__ . '/pages/erreur.php';
        break;
}
