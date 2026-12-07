<section class="clinical-login-layout">
  <div class="clinical-login-main" data-reveal>
    <header>
      <span class="clinical-eyebrow clinical-eyebrow-compact"><span class="clinical-pulse-dot" aria-hidden="true"></span>Espace sécurisé BloodLink</span>
      <h1><?= $page==='connexion' ? 'Connexion' : 'Créer un compte' ?></h1>
      <p><?= $page==='connexion' ? 'Accédez à vos dons, rendez-vous, analyses et espaces de gestion.' : 'Créez votre profil donneur & patient en quelques secondes.' ?></p>
    </header>
    <?php if (!empty($_SESSION['inscription_reussie'])): unset($_SESSION['inscription_reussie']); ?>
      <p class="notice" role="alert">Compte créé ! Connectez-vous pour continuer la configuration de votre profil.</p>
    <?php endif; ?>
    <?php if (!empty($_SESSION['activation_reussie'])): unset($_SESSION['activation_reussie']); ?>
      <p class="notice" role="status">Compte activé. Vous pouvez vous connecter.</p>
    <?php endif; ?>
    <?php if (!empty($_SESSION['reset_reussi'])): unset($_SESSION['reset_reussi']); ?>
      <p class="notice notice-success" role="status">Mot de passe réinitialisé avec succès. Vous pouvez maintenant vous connecter.</p>
    <?php endif; ?>
    <?php foreach ($errors as $err): ?><p class="notice"><?= e($err) ?></p><?php endforeach; ?>
    <?php if ($message): ?><p class="notice"><?= e($message) ?></p><?php endif; ?>

    <form class="clinical-login-form" method="post" action="index.php?page=<?= e($page) ?>" data-validate="auth">
      <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
      <?php if ($page==='inscription'): ?>
        <div class="field">
          <label for="nom">Nom complet</label>
          <input id="nom" name="nom" placeholder="Ex. Amira Ben Salem" value="<?= e($_POST['nom'] ?? '') ?>">
        </div>
      <?php endif; ?>
      <div class="field">
        <label for="email">Adresse e-mail</label>
        <input id="email" name="email" type="email" placeholder="nom@exemple.tn" value="<?= e($_POST['email'] ?? '') ?>">
      </div>
      <div class="field">
        <label for="mot_de_passe">Mot de passe<?= $page==='inscription' ? ' (12 caractères min.)' : '' ?></label>
        <input id="mot_de_passe" name="mot_de_passe" type="password" placeholder="••••••••••••">
        <?php if ($page==='connexion'): ?>
          <div style="text-align:right;margin-top:4px"><a class="text-link" href="index.php?page=mot-de-passe-oublie">Mot de passe oublié ?</a></div>
        <?php endif; ?>
      </div>
      <?php if ($page==='inscription'): ?>
        <div class="field">
          <label for="confirmation">Confirmer le mot de passe</label>
          <input id="confirmation" name="confirmation" type="password" placeholder="••••••••••••">
        </div>
      <?php endif; ?>
      <button class="button button-primary clinical-login-submit">
        <?= $page==='connexion' ? 'Se connecter' : 'Créer mon compte' ?> <span class="clinical-arrow" aria-hidden="true">→</span>
      </button>
    </form>
    <p class="clinical-login-switch">
      <?= $page==='connexion'
        ? 'Pas encore de compte ? <a href="index.php?page=inscription">Créer un compte donneur</a>'
        : 'Déjà inscrit ? <a href="index.php?page=connexion">Se connecter</a>' ?>
    </p>
  </div>

  <aside class="clinical-login-support" data-reveal style="--reveal-delay:120ms">
    <h2>Vos services santé au même endroit</h2>
    <p>Un seul compte sécurisé pour suivre vos collectes de sang, réserver vos consultations et accéder à vos résultats biologiques.</p>
    <ul class="clinical-support-list">
      <li>
        <span class="clinical-support-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2.7s6 6.7 6 11a6 6 0 1 1-12 0c0-4.3 6-11 6-11Z"/></svg>
        </span>
        <div>
          <strong>Collectes & carte QR donneur</strong>
          <span>Réservez un créneau en ligne et suivez votre délai de récupération de 12 semaines.</span>
        </div>
      </li>
      <li>
        <span class="clinical-support-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
        </span>
        <div>
          <strong>Rendez-vous & prélèvements</strong>
          <span>Prenez rendez-vous avec un praticien ou demandez une analyse au labo / à domicile.</span>
        </div>
      </li>
      <li>
        <span class="clinical-support-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/></svg>
        </span>
        <div>
          <strong>Comptes rendus confidentiels</strong>
          <span>Consultez vos bilans validés par les centres et laboratoires partenaires.</span>
        </div>
      </li>
    </ul>
  </aside>
</section>

