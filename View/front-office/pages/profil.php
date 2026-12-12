<?php
$isStaffProfile = ($current && in_array($current['role'] ?? '', Utilisateur::ROLES_STAFF, true));
$userPasskeys = $moduleData['passkeys'] ?? [];
$userFaceId = $moduleData['faceid'] ?? null;
$twoFa = $moduleData['twofa'] ?? null;
$activeSessions = $moduleData['sessions'] ?? [];
?>
<div class="<?= $isStaffProfile ? 'staff-profile-wrap' : 'page-wrap' ?>">
<?php if (!$isStaffProfile): ?>
  <?php foreach ($errors as $err): ?><p class="notice"><?= e($err) ?></p><?php endforeach; ?>
  <?php if ($message): ?><p class="notice"><?= e($message) ?></p><?php endif; ?>
<?php endif; ?>

  <?php if (!$isStaffProfile): ?>
    <div class="page-intro"><div><h1>Profil et sécurité</h1><p>Gérez vos informations médicales, votre carte QR, votre reconnaissance faciale et vos appareils connectés.</p></div></div>
  <?php endif; ?>
  <?php if (!empty($_SESSION['bienvenue'])): unset($_SESSION['bienvenue']); ?><div class="notice" role="alert">Bienvenue ! Continuez la configuration de votre compte.</div><?php endif; ?>
  <?php if (!empty($_SESSION['mot_de_passe_change'])): unset($_SESSION['mot_de_passe_change']); ?><div class="notice" role="status">Votre mot de passe a été modifié.</div><?php endif; ?>

  <?php if ($isStaffProfile): ?>
    <div class="profile-balanced-grid">
      <section class="form-panel profile-card">
        <h2>Informations générales</h2>
        <p class="muted">Compte <?= ($current['role'] ?? '') === 'ADMIN' ? 'administrateur' : 'responsable' ?>.</p>
        <form method="post" action="index.php?page=profil-sauver" data-validate="profil">
          <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
          <div class="form-grid">
            <div class="field full">
              <label for="nom">Nom complet</label>
              <input id="nom" name="nom" value="<?= e($_POST['nom'] ?? $profile['nom'] ?? '') ?>">
            </div>
            <div class="field full">
              <label>Adresse e-mail de connexion</label>
              <input value="<?= e($profile['email'] ?? '') ?>" readonly>
            </div>
            <div class="field full">
              <label for="avatar_couleur">Couleur de mon badge</label>
              <select id="avatar_couleur" name="avatar_couleur">
                <?php foreach (['#D92735' => 'Rouge', '#3268DC' => 'Bleu', '#15966A' => 'Vert', '#8B5CF6' => 'Violet', '#D97706' => 'Orange'] as $color => $label): ?>
                  <option value="<?= e($color) ?>" <?= ($_POST['avatar_couleur'] ?? $profile['avatar_couleur'] ?? '#D92735') === $color ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="form-actions"><button class="button button-primary">Enregistrer mes informations</button></div>
        </form>
      </section>

      <section class="form-panel profile-card">
        <h2>Mot de passe & biométrie</h2>
        <p class="muted">Choisissez un mot de passe robuste d’au moins 12 caractères ou activez la connexion biométrique.</p>
        <form method="post" action="index.php?page=mot-de-passe" data-validate="password" class="compact-form">
          <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
          <div class="field"><label for="ancien">Mot de passe actuel</label><input id="ancien" name="ancien" type="password"></div>
          <div class="field"><label for="nouveau">Nouveau mot de passe (12 caractères minimum)</label><input id="nouveau" name="nouveau" type="password"></div>
          <div class="field"><label for="confirmation">Confirmer le nouveau mot de passe</label><input id="confirmation" name="confirmation" type="password"></div>
          <div class="form-actions"><button class="button button-outline">Mettre à jour le mot de passe</button></div>
        </form>

        <div class="passkey-box">
          <div class="passkey-box-head">
            <div>
              <strong>Face ID par Caméra (PC & Téléphone) <?= $userFaceId ? '<span class="badge-inline badge-ok">Activé</span>' : '<span class="badge-inline badge-neutral">Inactif</span>' ?></strong>
              <p class="muted">Reconnaissance faciale directe via la caméra de votre ordinateur ou smartphone.</p>
            </div>
          </div>
          <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
            <button type="button" class="button button-primary button-small" data-faceid-enroll data-csrf="<?= e(jetonCsrf()) ?>">
              <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 3H5a2 2 0 0 0-2 2v3"/><path d="M21 8V5a2 2 0 0 0-2-2h-3"/><path d="M3 16v3a2 2 0 0 0 2 2h3"/><path d="M16 21h3a2 2 0 0 0 2-2v-3"/><path d="M9 10h.01"/><path d="M15 10h.01"/><path d="M9.5 15a3.5 3.5 0 0 0 5 0"/></svg>
              <span><?= $userFaceId ? 'Mettre à jour mon visage' : 'Enregistrer mon visage (Caméra)' ?></span>
            </button>
            <?php if ($userFaceId): ?>
              <form method="post" action="index.php?page=faceid-supprimer" data-confirm="Supprimer votre empreinte faciale Face ID ?">
                <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
                <button class="button button-danger button-small">Supprimer Face ID</button>
              </form>
            <?php endif; ?>
          </div>
          <?php if ($userFaceId): ?>
            <small class="muted" style="display:block;margin-top:6px">Configuré le <?= e(date('d/m/Y H:i', strtotime((string)$userFaceId['cree_le']))) ?><?= !empty($userFaceId['dernier_usage_le']) ? ' · Dernier usage : ' . e(date('d/m/Y H:i', strtotime((string)$userFaceId['dernier_usage_le']))) : '' ?></small>
          <?php endif; ?>
          <p class="notice" data-faceid-status hidden role="status"></p>
        </div>

        <div class="passkey-box">
          <div class="passkey-box-head">
            <div>
              <strong>Capteur intégré (Empreinte / Touch ID / Windows Hello)</strong>
              <p class="muted">Utilisez le lecteur d’empreinte digitale ou capteur matériel intégré à cet appareil.</p>
            </div>
          </div>
          <div class="passkey-register-row">
            <input type="text" class="passkey-label-input" data-passkey-label placeholder="Nom de l’appareil (ex. Mon iPhone, PC Bureau)" maxlength="100">
            <button type="button" class="button button-outline button-small" data-passkey-register data-csrf="<?= e(jetonCsrf()) ?>">+ Activer le capteur</button>
          </div>
          <p class="notice" data-passkey-register-status hidden role="status"></p>
          <?php if ($userPasskeys): ?>
            <ul class="passkey-list">
              <?php foreach ($userPasskeys as $pk): ?>
                <li>
                  <div>
                    <strong><?= e($pk['device_label']) ?></strong>
                    <small class="muted">Ajouté le <?= e(date('d/m/Y H:i', strtotime($pk['cree_le']))) ?><?= !empty($pk['dernier_usage_le']) ? ' · Dernier usage : ' . e(date('d/m/Y H:i', strtotime($pk['dernier_usage_le']))) : '' ?></small>
                  </div>
                  <form method="post" action="index.php?page=passkey-supprimer" data-confirm="Supprimer ce capteur biométrique ?">
                    <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
                    <input type="hidden" name="id" value="<?= (int)$pk['id'] ?>">
                    <button class="button button-danger button-small">Retirer</button>
                  </form>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>
      </section>
    </div>
  <?php else: ?>
    <div class="profile-balanced-grid">
      <section class="form-panel profile-card">
        <h2>Mes informations personnelles</h2>
        <form method="post" action="index.php?page=profil-sauver" data-validate="profil" enctype="multipart/form-data">
          <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
          <div class="avatar-upload-row">
            <img class="avatar-preview-lg" src="<?= e(Utilisateur::avatarSrc($profile) ?? '') ?>" alt="Photo de profil" data-avatar-preview>
            <div style="flex:1;min-width:200px">
              <label for="avatar_photo" style="font-weight:700;display:block;margin-bottom:4px">Photo de profil</label>
              <input id="avatar_photo" name="avatar_photo" type="file" accept="image/jpeg,image/png,image/webp,image/gif" data-avatar-input>
              <small class="muted" style="display:block;margin-top:4px">JPG, PNG, WEBP ou GIF · 3 Mo max.</small>
              <?php if (!empty($profile['avatar_url'])): ?>
                <label class="checkbox-line" style="margin-top:6px"><input type="checkbox" name="reset_avatar" value="1"><span>Revenir à l’avatar généré automatiquement</span></label>
              <?php endif; ?>
            </div>
          </div>
          <div class="form-grid">
            <div class="field"><label for="nom">Nom complet</label><input id="nom" name="nom" value="<?= e($_POST['nom'] ?? $profile['nom'] ?? '') ?>"></div>
            <div class="field"><label>E-mail</label><input value="<?= e($profile['email'] ?? '') ?>" readonly></div>
            <div class="field"><label for="telephone">Téléphone</label><input id="telephone" name="telephone" value="<?= e($_POST['telephone'] ?? $profile['telephone'] ?? '') ?>"></div>
            <div class="field"><label for="ville">Ville</label><input id="ville" name="ville" value="<?= e($_POST['ville'] ?? $profile['ville'] ?? '') ?>"></div>
            <div class="field"><label for="date_naissance">Date de naissance (18 ans min.)</label><input id="date_naissance" name="date_naissance" type="date" value="<?= e($_POST['date_naissance'] ?? $profile['date_naissance'] ?? '') ?>"></div>
            <div class="field"><label for="groupe_sanguin">Groupe sanguin déclaré (à confirmer au labo)</label><select id="groupe_sanguin" name="groupe_sanguin"><option value="">Je ne sais pas</option><?php foreach (SosController::GROUPES as $g): ?><option <?= ($_POST['groupe_sanguin'] ?? $profile['groupe_sanguin'] ?? '') === $g ? 'selected' : '' ?>><?= e($g) ?></option><?php endforeach; ?></select></div>
            <div class="field full"><label for="avatar_couleur">Couleur de mon avatar</label><select id="avatar_couleur" name="avatar_couleur"><?php foreach (['#D92735' => 'Rouge', '#3268DC' => 'Bleu', '#15966A' => 'Vert', '#8B5CF6' => 'Violet', '#D97706' => 'Orange'] as $color => $label): ?><option value="<?= e($color) ?>" <?= ($_POST['avatar_couleur'] ?? $profile['avatar_couleur'] ?? '#D92735') === $color ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
            <div class="field full"><label class="checkbox-line"><input type="checkbox" name="preferences_contact" value="1" <?= (int)($profile['preferences_contact'] ?? 0) ? 'checked' : '' ?>> J’accepte de recevoir les informations sur les collectes</label></div>
          </div>
          <div class="form-actions" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
            <button type="button" class="button button-outline button-small" data-ocr-trigger>
              <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/></svg>
              <span>Scanner carte de groupe (OCR)</span>
            </button>
            <button class="button button-primary">Enregistrer mon profil</button>
          </div>
          <p class="notice" data-ocr-status hidden role="status"></p>
        </form>
      </section>

      <section class="form-panel profile-card">
        <h2>Sécurité & connexion sans mot de passe</h2>
        <form method="post" action="index.php?page=mot-de-passe" data-validate="password" class="compact-form">
          <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
          <div class="field"><label for="ancien">Mot de passe actuel</label><input id="ancien" name="ancien" type="password"></div>
          <div class="field"><label for="nouveau">Nouveau mot de passe (12 caractères minimum)</label><input id="nouveau" name="nouveau" type="password"></div>
          <div class="field"><label for="confirmation">Confirmer le nouveau mot de passe</label><input id="confirmation" name="confirmation" type="password"></div>
          <div class="form-actions"><button class="button button-outline">Changer le mot de passe</button></div>
        </form>

        <div class="qr-shortcut-box">
          <strong>Carte QR d’identification donneur</strong>
          <p class="muted">Présentez votre QR au responsable lors de votre arrivée sur un lieu de collecte.</p>
          <a class="button button-quiet button-small" href="index.php?page=mon-qr">
            <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3zM19 19h2v2h-2zM19 14h2v2h-2zM14 19h2v2h-2z"/></svg>
            <span>Afficher ou renouveler mon QR</span>
          </a>
        </div>

        <div class="passkey-box">
          <div class="passkey-box-head">
            <div>
              <strong>Face ID par Caméra (PC & Téléphone) <?= $userFaceId ? '<span class="badge-inline badge-ok">Activé</span>' : '<span class="badge-inline badge-neutral">Inactif</span>' ?></strong>
              <p class="muted">Activez la caméra de votre PC ou téléphone pour vous connecter en regardant l’écran.</p>
            </div>
          </div>
          <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
            <button type="button" class="button button-primary button-small" data-faceid-enroll data-csrf="<?= e(jetonCsrf()) ?>">
              <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 3H5a2 2 0 0 0-2 2v3"/><path d="M21 8V5a2 2 0 0 0-2-2h-3"/><path d="M3 16v3a2 2 0 0 0 2 2h3"/><path d="M16 21h3a2 2 0 0 0 2-2v-3"/><path d="M9 10h.01"/><path d="M15 10h.01"/><path d="M9.5 15a3.5 3.5 0 0 0 5 0"/></svg>
              <span><?= $userFaceId ? 'Mettre à jour mon visage' : 'Enregistrer mon visage (Caméra)' ?></span>
            </button>
            <?php if ($userFaceId): ?>
              <form method="post" action="index.php?page=faceid-supprimer" data-confirm="Supprimer votre empreinte faciale Face ID ?">
                <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
                <button class="button button-danger button-small">Supprimer Face ID</button>
              </form>
            <?php endif; ?>
          </div>
          <?php if ($userFaceId): ?>
            <small class="muted" style="display:block;margin-top:6px">Configuré le <?= e(date('d/m/Y H:i', strtotime((string)$userFaceId['cree_le']))) ?><?= !empty($userFaceId['dernier_usage_le']) ? ' · Dernier usage : ' . e(date('d/m/Y H:i', strtotime((string)$userFaceId['dernier_usage_le']))) : '' ?></small>
          <?php endif; ?>
          <p class="notice" data-faceid-status hidden role="status"></p>
        </div>

        <div class="passkey-box">
          <div class="passkey-box-head">
            <div>
              <strong>Capteur intégré (Empreinte / Touch ID / Windows Hello)</strong>
              <p class="muted">Connectez-vous avec le lecteur d’empreinte digitale ou capteur matériel de cet appareil.</p>
            </div>
          </div>
          <div class="passkey-register-row">
            <input type="text" class="passkey-label-input" data-passkey-label placeholder="Nom de l’appareil (ex. iPhone, PC portable)" maxlength="100">
            <button type="button" class="button button-outline button-small" data-passkey-register data-csrf="<?= e(jetonCsrf()) ?>">+ Activer le capteur</button>
          </div>
          <p class="notice" data-passkey-register-status hidden role="status"></p>
          <?php if ($userPasskeys): ?>
            <ul class="passkey-list">
              <?php foreach ($userPasskeys as $pk): ?>
                <li>
                  <div>
                    <strong><?= e($pk['device_label']) ?></strong>
                    <small class="muted">Ajouté le <?= e(date('d/m/Y H:i', strtotime($pk['cree_le']))) ?><?= !empty($pk['dernier_usage_le']) ? ' · Dernier usage : ' . e(date('d/m/Y H:i', strtotime($pk['dernier_usage_le']))) : '' ?></small>
                  </div>
                  <form method="post" action="index.php?page=passkey-supprimer" data-confirm="Supprimer ce capteur biométrique ?">
                    <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
                    <input type="hidden" name="id" value="<?= (int)$pk['id'] ?>">
                    <button class="button button-danger button-small">Retirer</button>
                  </form>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>
      </section>
    </div>
  <?php endif; ?>

  <div class="profile-balanced-grid" style="margin-top:20px">
    <?php if ($twoFa): ?>
    <section class="form-panel profile-card">
      <h2>Application Authenticator (2FA) <?= !empty($twoFa['actif']) ? '<span class="badge-inline badge-ok">Activée</span>' : '<span class="badge-inline badge-neutral">Inactive</span>' ?></h2>
      <p class="muted">Protégez votre compte avec Google Authenticator, Authy ou Apple Mots de passe (code à 6 chiffres RFC 6238).</p>
      <?php if (empty($twoFa['actif'])): ?>
        <div class="invitation-qr-box" data-raw-qr="<?= e($twoFa['otpauth_uri']) ?>"></div>
        <p class="muted">Clé manuelle : <code><?= e($twoFa['secret']) ?></code></p>
        <form method="post" action="index.php?page=2fa-activer" class="compact-form">
          <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
          <div class="field"><label for="totp_code">Code à 6 chiffres généré par votre application</label><input id="totp_code" name="totp_code" inputmode="numeric" maxlength="6" placeholder="123456" required></div>
          <button class="button button-primary button-small">Activer la 2FA</button>
        </form>
      <?php else: ?>
        <p class="muted">Activée le <?= !empty($twoFa['active_le']) ? e(date('d/m/Y à H:i', strtotime((string)$twoFa['active_le']))) : 'récemment' ?>.</p>
        <form method="post" action="index.php?page=2fa-desactiver" data-confirm="Désactiver la double authentification 2FA ?">
          <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
          <button class="button button-danger button-small">Désactiver la 2FA</button>
        </form>
      <?php endif; ?>
    </section>
    <?php endif; ?>

    <section class="form-panel profile-card">
      <h2>Appareils connectés (<?= count($activeSessions) ?>)</h2>
      <p class="muted">Consultez les navigateurs connectés à votre compte et révoquez à distance les autres sessions.</p>
      <?php if ($activeSessions): ?>
        <ul class="passkey-list">
          <?php foreach ($activeSessions as $sess): ?>
            <li>
              <div>
                <strong><?= e($sess['appareil']) ?> <?= (int)$sess['est_courante'] ? '<span class="badge-inline badge-ok">Cet appareil</span>' : '' ?></strong>
                <small class="muted">IP <?= e($sess['ip_adresse']) ?> · Vu le <?= e(date('d/m/Y H:i', strtotime((string)$sess['vu_le']))) ?></small>
              </div>
            </li>
          <?php endforeach; ?>
        </ul>
        <form method="post" action="index.php?page=sessions-revoquer" data-confirm="Déconnecter tous les autres appareils ?" style="margin-top:12px">
          <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
          <button class="button button-outline button-small">Déconnecter tous les autres appareils</button>
        </form>
      <?php endif; ?>
    </section>
  </div>
</div>
