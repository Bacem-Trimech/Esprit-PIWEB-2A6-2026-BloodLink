<header class="admin-topbar">
  <div class="topbar-left">
    <button type="button" class="sidebar-toggle-btn" data-toggle-sidebar aria-label="Masquer ou afficher le menu latéral">
      <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
        <rect x="3" y="3" width="18" height="18" rx="3"/>
        <line x1="9" y1="3" x2="9" y2="21"/>
      </svg>
    </button>
    <span class="eyebrow">BLOODLINK / <?= e($current['role'] === 'ADMIN' ? 'ADMINISTRATION' : 'GESTION DU LABORATOIRE') ?></span>
  </div>
  <div class="topbar-user">
    <span class="role-badge role-badge-<?= e($current['role'] === 'ADMIN' ? 'admin' : 'responsable') ?>"><?= e(Utilisateur::labelForRole($current['role'])) ?></span>
    <form method="post" action="index.php?page=deconnexion">
      <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
      <button class="button button-quiet button-small" type="submit">Déconnexion</button>
    </form>
  </div>
</header>
