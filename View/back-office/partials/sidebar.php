<aside class="sidebar" id="backoffice-sidebar">
  <div class="sidebar-brand-row">
    <div class="brand">
      <span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M12 20.6c-2.2-2.2-9-7.1-9-12.2C3 4.8 7.5 2.7 12 6.8c4.5-4.1 9-2 9 1.6 0 5.1-6.8 10-9 12.2Z"/></svg></span>
      <span><strong>BloodLink</strong><small>Laboratoires & Analyses</small></span>
    </div>
    <button type="button" class="sidebar-collapse-mini" data-toggle-sidebar aria-label="Replier le menu latéral" title="Replier le menu">«</button>
  </div>
  <nav class="side-nav" aria-label="Navigation de gestion">
    <?php if ($current['role'] === 'ADMIN'): ?>
      <a href="index.php?page=tableau-bord" <?= $page === 'tableau-bord' ? 'aria-current="page"' : '' ?>>
        <span class="nav-icon" aria-hidden="true">◈</span><span>Tableau de bord</span>
      </a>
      <a href="index.php?page=inviter-responsable" <?= $page === 'inviter-responsable' ? 'aria-current="page"' : '' ?>>
        <span class="nav-icon" aria-hidden="true">⊕</span><span>Accès & Invitations Staff</span>
      </a>
    <?php endif; ?>
    <a href="index.php?page=admin-laboratoires" <?= $page === 'admin-laboratoires' ? 'aria-current="page"' : '' ?>>
      <span class="nav-icon" aria-hidden="true">▦</span><span>Laboratoire (Demandes, Analyses, CR)</span>
    </a>
    <a class="public-preview" href="index.php?page=accueil">↗ Voir le site public</a>
  </nav>
  <div class="sidebar-note">
    <div><span class="status-dot"></span><strong><?= e($current['nom']) ?></strong></div>
    <small><?= e($current['email']) ?></small>
  </div>
</aside>
