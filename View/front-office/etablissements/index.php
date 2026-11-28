<!doctype html>
<html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>BloodLink - Établissements</title><link rel="stylesheet" href="View/assets/css/style.css"></head>
<body>
<header class="topbar"><a class="brand" href="index.php">BloodLink <small>Services de santé</small></a><a class="btn secondary" href="index.php?action=admin-login">Espace administrateur</a></header>
<main class="container"><div class="actions"><a class="btn secondary" href="index.php?action=dashboard">Mon gestionnaire santé</a><a class="btn secondary" href="index.php?action=submit-public&type=avis">Donner un avis</a><a class="btn secondary" href="index.php?action=submit-public&type=signalements">Signaler une information</a><a class="btn secondary" href="index.php?action=public-module&type=services">Services médicaux</a><a class="btn secondary" href="index.php?action=public-module&type=ressources">Ressources</a><a class="btn secondary" href="index.php?action=public-module&type=avis">Avis publiés</a></div><p class="eyebrow">SERVICES DE SANTÉ</p><h1>Établissements de santé</h1><p class="lead">Consultez les établissements et leurs coordonnées.</p>
<?php if ($message): ?><p class="notice"><?= htmlspecialchars($message) ?></p><?php endif; ?>
<input id="searchInput" class="search" type="search" placeholder="Rechercher par nom, type ou ville" aria-label="Rechercher un établissement">
<section class="cards" id="list"><?php foreach ($etablissements as $e): ?><article class="card establishment-card">
<span class="tag"><?= htmlspecialchars($e['type']) ?> · <?= htmlspecialchars($e['ville']) ?></span><h2><?= htmlspecialchars($e['nom']) ?></h2><p><?= htmlspecialchars($e['description']) ?></p>
<p><b>Adresse :</b> <?= htmlspecialchars($e['adresse']) ?><br><b>Téléphone :</b> <?= htmlspecialchars($e['telephone']) ?></p>
<div class="actions"><a class="btn secondary" href="index.php?action=details&id=<?= (int)$e['id'] ?>">Voir les détails</a></div></article><?php endforeach; ?>
<?php if (!$etablissements): ?><p>Aucun établissement publié pour le moment.</p><?php endif; ?></section></main><script src="View/assets/js/app.js"></script></body></html>