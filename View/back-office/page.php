<div class="page-intro"><div><span class="eyebrow"><?= ($current['role']??'')==='ADMIN'?'PORTAIL D’ADMINISTRATION':'ESPACE ' . e(mb_strtoupper(Utilisateur::labelForRole((string)($current['role']??'RESPONSABLE')))) ?></span><h1><?php
echo match($page) {
    'utilisateurs'=>'Utilisateurs et rôles',
    'utilisateur-formulaire'=>'Ajouter un compte donneur',
    'gestion-collectes'=>'Mes collectes de sang',
    'collecte-formulaire'=>'Configuration de la collecte',
    'collecte-gestion'=>'Poste de suivi de collecte',
    'tableau-bord'=>'Tableau de bord & Bilans des collectes',
    'gestion-sos'=>'Modération des alertes SOS',
    'parametres'=>'Configuration de mon centre',
    'inviter-responsable'=>'Inviter un responsable de collecte',
    'scan-donneur'=>'Vérification QR Donneur',
    'admin-annuaire'=>'Annuaire Médical & Services de santé',
    'admin-rendez-vous'=>'Praticiens & Rendez-vous médicaux',
    'admin-pharmacies'=>'Pharmacies, Médicaments, Gardes & Stocks',
    'admin-laboratoires'=>'Laboratoires, Analyses & Comptes rendus',
    'profil'=>'Mon compte et sécurité',
    default=>'Gestion'
}; ?></h1></div></div>
<?php foreach ($errors as $err): ?><p class="notice"><?= e($err) ?></p><?php endforeach; ?>
<?php if ($message): ?><p class="notice"><?= e($message) ?></p><?php endif; ?>

<?php
switch ($page) {
    case 'utilisateurs':
        require __DIR__ . '/pages/utilisateurs.php';
        break;
    case 'utilisateur-formulaire':
        require __DIR__ . '/pages/utilisateur-formulaire.php';
        break;
    case 'gestion-collectes':
        require __DIR__ . '/pages/gestion-collectes.php';
        break;
    case 'collecte-formulaire':
        require __DIR__ . '/pages/collecte-formulaire.php';
        break;
    case 'collecte-gestion':
        if ($detail) {
            require __DIR__ . '/pages/collecte-gestion.php';
        }
        break;
    case 'profil':
        require __DIR__ . '/../front-office/pages/profil.php';
        break;
    case 'tableau-bord':
        require __DIR__ . '/pages/tableau-bord.php';
        break;
    case 'inviter-responsable':
        require __DIR__ . '/pages/inviter-responsable.php';
        break;
    case 'gestion-sos':
        require __DIR__ . '/pages/gestion-sos.php';
        break;
    case 'parametres':
        require __DIR__ . '/pages/parametres.php';
        break;
    case 'scan-donneur':
        require __DIR__ . '/pages/scan-donneur.php';
        break;
    case 'admin-annuaire':
    case 'admin-rendez-vous':
    case 'admin-pharmacies':
    case 'admin-laboratoires':
        require __DIR__ . '/modules.php';
        break;
}
