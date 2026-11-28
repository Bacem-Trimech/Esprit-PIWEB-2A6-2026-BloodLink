<aside class="sidebar" id="backoffice-sidebar">
  <div class="sidebar-brand-row">
    <a class="brand" href="index.php?page=<?= ($current['role'] ?? '') === 'ADMIN' ? 'tableau-bord' : 'admin-annuaire' ?>">
      <span class="brand-mark">♥</span>
      <span><strong>BloodLink</strong><small><?= ($current['role'] ?? '') === 'ADMIN' ? 'Portail Administrateur' : 'Gestion Annuaire' ?></small></span>
    </a>
    <button type="button" class="sidebar-collapse-mini" data-toggle-sidebar aria-label="Replier le menu latéral" title="Replier le menu">«</button>
  </div>

  <?php if (($current['role'] ?? '') === 'ADMIN'): ?>
    <div class="sidebar-label">SUPERVISION & ANNUAIRE</div>
    <nav class="side-nav">
      <a href="index.php?page=tableau-bord" <?= $page === 'tableau-bord' ? 'aria-current="page"' : '' ?>>
        <span class="nav-icon">◈</span><span>Tableau de bord & Bilans</span>
      </a>
      <a href="index.php?page=admin-annuaire" <?= $page === 'admin-annuaire' ? 'aria-current="page"' : '' ?>>
        <span class="nav-icon">▦</span><span>Établissements & Services</span>
      </a>
      <a class="public-preview" href="index.php?page=annuaire">↗ Voir le site public</a>
    </nav>
  <?php else: ?>
    <div class="sidebar-label">GESTION ANNUAIRE</div>
    <nav class="side-nav">
      <a href="index.php?page=admin-annuaire" <?= $page === 'admin-annuaire' ? 'aria-current="page"' : '' ?>>
        <span class="nav-icon">▦</span><span>Établissements & Services</span>
      </a>
      <a class="public-preview" href="index.php?page=annuaire">↗ Voir le site public</a>
    </nav>
  <?php endif; ?>

  <div class="sidebar-note">
    <div><span class="status-dot"></span><strong><?= e($current['nom'] ?? '') ?></strong></div>
    <small><?= e($current['email'] ?? '') ?></small>
  </div>
</aside>
