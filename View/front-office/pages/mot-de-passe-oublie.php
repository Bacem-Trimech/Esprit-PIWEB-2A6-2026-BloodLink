<section class="clinical-login-layout">
  <div class="clinical-login-main" data-reveal>
    <header>
      <span class="clinical-eyebrow clinical-eyebrow-compact"><span class="clinical-pulse-dot" aria-hidden="true"></span>Récupération sécurisée</span>
      <h1>Mot de passe oublié</h1>
      <p>Saisissez l’adresse e-mail de votre compte pour générer un lien de réinitialisation sécurisé (SHA-256, usage unique, valable 30 minutes).</p>
    </header>
    <?php foreach ($errors as $err): ?><p class="notice"><?= e($err) ?></p><?php endforeach; ?>
    <?php if ($message): ?><p class="notice"><?= e($message) ?></p><?php endif; ?>
    <?php if (!empty($_SESSION['reset_demande_ok'])): unset($_SESSION['reset_demande_ok']); ?>
      <div class="notice notice-success" role="status">
        <p style="margin:0">Si un compte actif correspond à cette adresse e-mail, un lien de réinitialisation valable <strong>30 minutes</strong> a été généré.</p>
        <?php if (!empty($_SESSION['reset_demo_link'])): $demoResetUrl = (string)$_SESSION['reset_demo_link']; unset($_SESSION['reset_demo_link']); ?>
          <p style="margin:8px 0 0;word-break:break-all"><strong>Lien d’activation (mode local) :</strong> <a class="text-link" href="<?= e($demoResetUrl) ?>">Réinitialiser mon mot de passe →</a></p>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <form class="clinical-login-form" method="post" action="index.php?page=mot-de-passe-oublie" data-validate="forgot">
      <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
      <div class="field">
        <label for="email">Adresse e-mail du compte</label>
        <input id="email" name="email" type="email" placeholder="nom@exemple.tn" value="<?= e($_POST['email'] ?? '') ?>">
      </div>
      <button class="button button-primary clinical-login-submit">
        Envoyer le lien par e-mail <span class="clinical-arrow" aria-hidden="true">→</span>
      </button>
    </form>

    <div class="passkey-divider"><span>ou récupération par SMS OTP</span></div>
    <?php if (!empty($_SESSION['sms_reset_demo_otp'])): $demoOtp = (string)$_SESSION['sms_reset_demo_otp']; unset($_SESSION['sms_reset_demo_otp']); ?>
      <p class="notice notice-success" role="status">Code SMS OTP envoyé ! <strong>(Mode local démo : code <?= e($demoOtp) ?>)</strong></p>
    <?php endif; ?>
    <form class="clinical-login-form" method="post" action="index.php?page=reset-sms-demander">
      <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
      <div class="field">
        <label for="sms_tel">Numéro de téléphone associé au compte</label>
        <input id="sms_tel" name="telephone" type="tel" placeholder="+216 98 000 000">
      </div>
      <button class="button button-outline clinical-login-submit">Envoyer un code SMS (6 chiffres)</button>
    </form>
    <?php if (!empty($_SESSION['sms_reset_user_id'])): ?>
      <form class="clinical-login-form" method="post" action="index.php?page=reset-sms-valider" style="margin-top:14px">
        <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
        <div class="field"><label for="sms_otp">Code reçu par SMS (6 chiffres)</label><input id="sms_otp" name="otp" inputmode="numeric" maxlength="6" required></div>
        <div class="field"><label for="sms_mdp">Nouveau mot de passe (12 car. min.)</label><input id="sms_mdp" name="mot_de_passe" type="password" required></div>
        <div class="field"><label for="sms_conf">Confirmer le mot de passe</label><input id="sms_conf" name="confirmation" type="password" required></div>
        <button class="button button-primary clinical-login-submit">Valider le nouveau mot de passe</button>
      </form>
    <?php endif; ?>
    <p class="clinical-login-switch">
      Vous retrouvez votre mot de passe ? <a href="index.php?page=connexion">Retour à la connexion</a>
    </p>
  </div>

  <aside class="clinical-login-support" data-reveal style="--reveal-delay:120ms">
    <h2>Sécurité de la réinitialisation</h2>
    <p>Votre compte reste protégé à chaque étape du processus de récupération.</p>
    <ul class="clinical-support-list">
      <li>
        <span class="clinical-support-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/></svg>
        </span>
        <div>
          <strong>Jeton chiffré SHA-256</strong>
          <span>Seule l’empreinte du jeton est enregistrée en base de données, jamais le lien en clair.</span>
        </div>
      </li>
      <li>
        <span class="clinical-support-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
        </span>
        <div>
          <strong>Expiration automatique (30 min)</strong>
          <span>Le lien expire automatiquement après 30 minutes et ne peut être utilisé qu’une seule fois.</span>
        </div>
      </li>
    </ul>
  </aside>
</section>
