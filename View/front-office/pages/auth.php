<?php $is2faStep = ($page === 'connexion-2fa' && !empty($_SESSION['pending_2fa_user_id'])); ?>
<section class="clinical-login-layout">
  <div class="clinical-login-main" data-reveal>
    <header>
      <h1><?= $is2faStep ? 'Vérification en deux étapes' : ($page === 'connexion' ? 'Connexion' : 'Créer un compte') ?></h1>
      <p>
        <?php if ($is2faStep): ?>
          Saisissez le code à 6 chiffres généré par votre application Authenticator pour <strong><?= e((string)($_SESSION['pending_2fa_email'] ?? 'votre compte')) ?></strong>.
        <?php elseif ($page === 'connexion'): ?>
          Accédez à vos dons, rendez-vous, analyses et espaces de gestion.
        <?php else: ?>
          Créez votre profil donneur et patient en quelques secondes.
        <?php endif; ?>
      </p>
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

    <?php if ($is2faStep): ?>
      <form class="clinical-login-form" method="post" action="index.php?page=connexion-2fa">
        <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
        <div class="field">
          <label for="totp_code">Code Authenticator (6 chiffres)</label>
          <input id="totp_code" name="totp_code" inputmode="numeric" pattern="[0-9]*" maxlength="6" autocomplete="one-time-code" placeholder="123456" autofocus>
        </div>
        <button class="button button-primary clinical-login-submit">
          Vérifier et continuer <span class="clinical-arrow" aria-hidden="true">→</span>
        </button>
        <button class="button button-quiet passkey-login-btn" style="margin-top:8px" name="cancel_2fa" value="1" formnovalidate>
          Retour à la connexion
        </button>
      </form>
    <?php else: ?>
      <form class="clinical-login-form" method="post" action="index.php?page=<?= e($page) ?>" data-validate="auth">
        <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
        <?php if ($page === 'inscription'): ?>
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
          <label for="mot_de_passe">Mot de passe<?= $page === 'inscription' ? ' (12 caractères min.)' : '' ?></label>
          <input id="mot_de_passe" name="mot_de_passe" type="password" placeholder="••••••••••••">
          <?php if ($page === 'connexion'): ?>
            <div style="text-align:right;margin-top:4px"><a class="text-link" href="index.php?page=mot-de-passe-oublie">Mot de passe oublié ?</a></div>
          <?php endif; ?>
        </div>
        <?php if ($page === 'inscription'): ?>
          <div class="field">
            <label for="confirmation">Confirmer le mot de passe</label>
            <input id="confirmation" name="confirmation" type="password" placeholder="••••••••••••">
          </div>
        <?php endif; ?>
        <button class="button button-primary clinical-login-submit">
          <?= $page === 'connexion' ? 'Se connecter' : 'Créer mon compte' ?> <span class="clinical-arrow" aria-hidden="true">→</span>
        </button>
      </form>
      <?php if ($page === 'connexion'): ?>
        <div class="passkey-divider"><span>ou connexion biométrique</span></div>
        <div class="biometric-login-grid">
          <button type="button" class="button button-outline passkey-login-btn" data-faceid-login>
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 3H5a2 2 0 0 0-2 2v3"/><path d="M21 8V5a2 2 0 0 0-2-2h-3"/><path d="M3 16v3a2 2 0 0 0 2 2h3"/><path d="M16 21h3a2 2 0 0 0 2-2v-3"/><path d="M9 10h.01"/><path d="M15 10h.01"/><path d="M9.5 15a3.5 3.5 0 0 0 5 0"/></svg>
            <span>Face ID (Caméra)</span>
          </button>
          <button type="button" class="button button-outline passkey-login-btn" data-passkey-login>
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 10a2 2 0 0 0-2 2c0 1.02-.1 2.51-.26 4"/><path d="M14 13.12c0 2.38 0 6.38-1 8.88"/><path d="M17.29 21.02c.12-.6.43-2.3.5-3.02"/><path d="M2 12a10 10 0 0 1 18-6"/><path d="M2 16h.01"/><path d="M21.8 16c.2-2 .131-5.354 0-6"/><path d="M5 19.5C5.5 18 6 15 6 12a6 6 0 0 1 .34-2"/><path d="M8.65 22c.21-.66.45-1.32.57-2"/><path d="M9 6.8a6 6 0 0 1 9 5.2v2"/></svg>
            <span>Empreinte / Touch ID / Windows Hello</span>
          </button>
        </div>
        <?php $googleOAuth = SecuriteCentreController::googleOAuthUrl(); ?>
        <a class="button button-quiet passkey-login-btn" style="margin-top:8px" href="<?= e($googleOAuth ?: 'index.php?page=oauth-google') ?>">
          <svg viewBox="0 0 24 24" width="17" height="17" aria-hidden="true"><path fill="#EA4335" d="M12 5.4c1.6 0 3 .6 4.1 1.6l3.1-3.1C17.3 2.1 14.8 1 12 1 7.4 1 3.5 3.6 1.6 7.4l3.7 2.8C6.2 7.4 8.9 5.4 12 5.4z"/><path fill="#4285F4" d="M23.5 12.3c0-.8-.1-1.6-.2-2.3H12v4.5h6.5c-.3 1.5-1.1 2.8-2.4 3.6l3.7 2.9c2.2-2 3.7-5 3.7-8.7z"/><path fill="#FBBC05" d="M5.3 14.8c-.2-.7-.4-1.5-.4-2.3s.1-1.6.4-2.3L1.6 7.4C.6 9.3 0 11.4 0 13.5s.6 4.2 1.6 6.1l3.7-2.8z"/><path fill="#34A853" d="M12 24c3.2 0 6-1.1 8-3l-3.7-2.9c-1.1.7-2.5 1.2-4.3 1.2-3.1 0-5.8-2.1-6.7-4.9l-3.7 2.8C3.5 21.4 7.4 24 12 24z"/></svg>
          <span>Continuer avec Google</span>
        </a>
        <p class="notice" data-passkey-login-status hidden role="status"></p>
      <?php endif; ?>
      <p class="clinical-login-switch">
        <?= $page === 'connexion'
          ? 'Pas encore de compte ? <a href="index.php?page=inscription">Créer un compte donneur</a>'
          : 'Déjà inscrit ? <a href="index.php?page=connexion">Se connecter</a>' ?>
      </p>
    <?php endif; ?>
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
