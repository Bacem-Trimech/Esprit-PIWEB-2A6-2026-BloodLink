<section class="clinical-login-layout">
  <div class="clinical-login-main" data-reveal>
    <header>
      <span class="clinical-eyebrow clinical-eyebrow-compact"><span class="clinical-pulse-dot" aria-hidden="true"></span>Nouveau mot de passe</span>
      <h1>Réinitialiser mon mot de passe</h1>
      <p>Choisissez un nouveau mot de passe robuste d’au moins 12 caractères.</p>
    </header>
    <?php foreach ($errors as $err): ?><p class="notice"><?= e($err) ?></p><?php endforeach; ?>
    <?php if ($message): ?><p class="notice"><?= e($message) ?></p><?php endif; ?>

    <?php if (!empty($resetTokenValid) || $_SERVER['REQUEST_METHOD'] === 'POST'): ?>
      <form class="clinical-login-form" method="post" action="index.php?page=reinitialiser-mot-de-passe" data-validate="reset">
        <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
        <input type="hidden" name="jeton" value="<?= e((string)($_GET['jeton'] ?? $_POST['jeton'] ?? '')) ?>">
        <div class="field">
          <label for="mot_de_passe">Nouveau mot de passe (12 caractères min.)</label>
          <input id="mot_de_passe" name="mot_de_passe" type="password" placeholder="••••••••••••">
        </div>
        <div class="field">
          <label for="confirmation">Confirmer le nouveau mot de passe</label>
          <input id="confirmation" name="confirmation" type="password" placeholder="••••••••••••">
        </div>
        <button class="button button-primary clinical-login-submit">
          Enregistrer le nouveau mot de passe <span class="clinical-arrow" aria-hidden="true">→</span>
        </button>
      </form>
    <?php else: ?>
      <div class="notice" role="alert">
        Ce lien de réinitialisation est invalide, expiré ou a déjà été utilisé.
      </div>
      <div class="form-actions" style="margin-top:12px">
        <a class="button button-primary" href="index.php?page=mot-de-passe-oublie">Demander un nouveau lien →</a>
      </div>
    <?php endif; ?>

    <p class="clinical-login-switch">
      <a href="index.php?page=connexion">← Retour à la connexion</a>
    </p>
  </div>

  <aside class="clinical-login-support" data-reveal style="--reveal-delay:120ms">
    <h2>Conseils de sécurité</h2>
    <p>Après enregistrement, ce lien est immédiatement invalidé et votre mot de passe est haché avec bcrypt.</p>
    <ul class="clinical-support-list">
      <li>
        <span class="clinical-support-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m20 6-11 11-5-5"/></svg>
        </span>
        <div>
          <strong>Minimum 12 caractères</strong>
          <span>Mélangez lettres, chiffres et symboles pour protéger votre dossier médical.</span>
        </div>
      </li>
    </ul>
  </aside>
</section>
