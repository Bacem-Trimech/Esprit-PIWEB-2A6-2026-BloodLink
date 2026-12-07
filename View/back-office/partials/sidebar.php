<aside class="sidebar" id="backoffice-sidebar">
  <div class="sidebar-brand-row">
    <a class="brand" href="index.php?page=<?= ($current['role'] ?? '') === 'ADMIN' ? 'tableau-bord' : 'admin-pharmacies' ?>">
      <span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M12 20.6c-2.2-2.2-9-7.1-9-12.2C3 4.8 7.5 2.7 12 6.8c4.5-4.1 9-2 9 1.6 0 5.1-6.8 10-9 12.2Z"/></svg></span>
      <span><strong>BloodLink</strong><small><?= ($current['role'] ?? '') === 'ADMIN' ? 'Portail Administrateur' : 'Gestion Pharmacies' ?></small></span>
    </a>
    <button type="button" class="sidebar-collapse-mini" data-toggle-sidebar aria-label="Replier le menu latéral" title="Replier le menu">«</button>
  </div>

  <?php if (($current['role'] ?? '') === 'ADMIN'): ?>
    <div class="sidebar-label">SUPERVISION & PHARMACIES</div>
    <nav class="side-nav">
      <a href="index.php?page=tableau-bord" <?= $page === 'tableau-bord' ? 'aria-current="page"' : '' ?>>
        <span class="nav-icon">◈</span><span>Tableau de bord & Bilans</span>
      </a>
      <a href="index.php?page=admin-pharmacies" <?= $page === 'admin-pharmacies' ? 'aria-current="page"' : '' ?>>
        <span class="nav-icon">▦</span><span>Pharmacies, Gardes & Stocks</span>
      </a>
      <a href="index.php?page=mon-profil" <?= $page === 'mon-profil' ? 'aria-current="page"' : '' ?>>
        <span class="nav-icon">⚙</span><span>Mon profil</span>
      </a>
      <a class="public-preview" href="index.php?page=pharmacies">↗ Voir le site public</a>
    </nav>
  <?php else: ?>
    <div class="sidebar-label">GESTION PHARMACIES</div>
    <nav class="side-nav">
      <a href="index.php?page=admin-pharmacies" <?= $page === 'admin-pharmacies' ? 'aria-current="page"' : '' ?>>
        <span class="nav-icon">▦</span><span>Pharmacies, Gardes & Stocks</span>
      </a>
      <a href="index.php?page=mon-profil" <?= $page === 'mon-profil' ? 'aria-current="page"' : '' ?>>
        <span class="nav-icon">⚙</span><span>Mon profil</span>
      </a>
      <a class="public-preview" href="index.php?page=pharmacies">↗ Voir le site public</a>
    </nav>
  <?php endif; ?>

  <div class="sidebar-note">
    <div><span class="status-dot"></span><strong><?= e($current['nom'] ?? '') ?></strong></div>
    <small><?= e($current['email'] ?? '') ?></small>
  </div>
</aside>
