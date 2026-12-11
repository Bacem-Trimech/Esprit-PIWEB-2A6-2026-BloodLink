<?php
$g = $moduleData['gamification'] ?? [];
$mon = $g['mon_bilan'] ?? ['nb_dons' => 0, 'total_ml' => 0, 'vies_sauvees' => 0, 'badges' => [], 'equipe' => ''];
$topDonneurs = $g['top_donneurs'] ?? [];
$topEquipes = $g['top_equipes'] ?? [];
?>
<div class="page-wrap">
  <div class="page-intro">
    <div>
      <span class="eyebrow">IMPACT SOLIDAIRE & DÉFIS CAMPUS</span>
      <h1>Classement des donneurs & Équipes</h1>
      <p>Chaque don de sang peut sauver jusqu’à <strong>3 vies</strong>. Rejoignez votre classe, club ou entreprise et partagez votre impact.</p>
    </div>
    <div class="banner-stat-cluster">
      <div class="banner-metric-pill">
        <strong><?= (int)($g['vies_globales'] ?? 0) ?></strong>
        <span>Vies potentiellement sauvées</span>
      </div>
      <div class="banner-metric-pill">
        <strong><?= (int)($g['dons_globaux'] ?? 0) ?></strong>
        <span>Dons validés</span>
      </div>
    </div>
  </div>

  <?php if ($current): ?>
  <section class="panel impact-hero-card">
    <div class="impact-hero-left">
      <span class="eyebrow">MON IMPACT PERSONNEL</span>
      <h2><?= e($current['nom']) ?> · <?= (int)$mon['vies_sauvees'] ?> vie(s) sauvée(s)</h2>
      <p class="muted"><?= (int)$mon['nb_dons'] ?> don(s) validé(s) · <?= number_format((int)$mon['total_ml'], 0, ',', ' ') ?> ml offerts</p>
      <div class="badge-showcase">
        <?php if (!empty($mon['badges'])): foreach ($mon['badges'] as $b): ?>
          <span class="impact-badge"><strong><?= e($b['icon']) ?> <?= e($b['titre']) ?></strong> <small><?= e($b['desc']) ?></small></span>
        <?php endforeach; else: ?>
          <span class="muted">Réalisez votre premier don pour débloquer vos badges solidaires !</span>
        <?php endif; ?>
      </div>
      <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:14px">
        <button type="button" class="button button-primary button-small"
                data-share-flyer="impact"
                data-flyer-name="<?= e($current['nom']) ?>"
                data-flyer-lives="<?= (int)$mon['vies_sauvees'] ?>"
                data-flyer-dons="<?= (int)$mon['nb_dons'] ?>">
          ✨ Générer & partager mon affiche (PNG)
        </button>
        <a class="button button-outline button-small" href="index.php?page=pdf-carte-donneur" target="_blank">📄 Carte Donneur PDF</a>
      </div>
    </div>
    <form method="post" action="index.php?page=equipe-sauver" class="compact-form impact-team-form">
      <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
      <div class="field">
        <label for="equipe-input">Mon équipe / Classe / Club (ex. ESPRIT 2A6)</label>
        <input id="equipe-input" name="equipe" maxlength="80" placeholder="Ex. ESPRIT 2A6, Croix-Rouge…" value="<?= e($mon['equipe']) ?>">
      </div>
      <button class="button button-outline button-small">Rejoindre cette équipe</button>
    </form>
  </section>
  <?php endif; ?>

  <div class="leaderboard-grid">
    <section class="panel">
      <h2>🏆 Top Équipes & Communautés</h2>
      <?php if ($topEquipes): ?>
      <div class="table-wrap">
        <table class="data-table">
          <thead><tr><th>#</th><th>Équipe / Ville</th><th>Membres</th><th>Dons</th><th>Vies sauvées</th></tr></thead>
          <tbody>
            <?php foreach ($topEquipes as $i => $eq): ?>
            <tr>
              <td><strong>#<?= $i + 1 ?></strong></td>
              <td><strong><?= e($eq['nom_equipe']) ?></strong></td>
              <td><?= (int)$eq['membres'] ?></td>
              <td><?= (int)$eq['nb_dons'] ?></td>
              <td><span class="badge-inline badge-ok"><?= (int)$eq['nb_dons'] * 3 ?> vies</span></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php else: ?><p class="muted">Les premiers dons enregistrés apparaîtront ici.</p><?php endif; ?>
    </section>

    <section class="panel">
      <h2>🩸 Héros du Don</h2>
      <?php if ($topDonneurs): ?>
      <div class="table-wrap">
        <table class="data-table">
          <thead><tr><th>#</th><th>Donneur</th><th>Équipe</th><th>Dons</th><th>Volume</th></tr></thead>
          <tbody>
            <?php foreach ($topDonneurs as $i => $dn): ?>
            <tr>
              <td><strong>#<?= $i + 1 ?></strong></td>
              <td><strong><?= e($dn['nom']) ?></strong><small class="muted"><?= e($dn['ville'] ?: 'Tunisie') ?></small></td>
              <td><?= e($dn['equipe'] ?: 'Indépendant') ?></td>
              <td><span class="pill"><?= (int)$dn['nb_dons'] ?> don(s)</span></td>
              <td><?= number_format((int)$dn['total_ml'], 0, ',', ' ') ?> ml</td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php else: ?><p class="muted">Aucun don validé pour le moment.</p><?php endif; ?>
    </section>
  </div>
</div>
