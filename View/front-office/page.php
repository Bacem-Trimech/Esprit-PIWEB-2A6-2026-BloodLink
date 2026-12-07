<?php
$flashNotice = $notice ?? '';
$pageErrors = $errors ?? [];
?>

<?php if ($flashNotice !== ''): ?>
  <div class="notice notice-success" role="status"><?= e($flashNotice) ?></div>
<?php endif; ?>

<?php if ($pageErrors): ?>
  <div class="notice notice-error" role="alert">
    <?php foreach ($pageErrors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
  </div>
<?php endif; ?>

<?php if ($page === 'accueil'):
  $gardesJour = $viewData['gardesJour'] ?? [];
  $pharmacies = $viewData['pharmacies'] ?? [];
  $villes = $viewData['villes'] ?? [];
?>
  <section class="hero-card panel" style="margin-top:0">
    <span class="eyebrow">BLOODLINK · PHARMACIES DE GARDE & MÉDICAMENTS</span>
    <h1>Trouvez une pharmacie de garde ou vérifiez un médicament en stock</h1>
    <p class="muted"><?= count($gardesJour) ?> pharmacie(s) de garde aujourd’hui · <?= count($pharmacies) ?> pharmacie(s) référencée(s) dans <?= count($villes) ?> ville(s).</p>
    <form method="get" action="index.php" class="inline-role-form" style="margin-top:16px;flex-wrap:wrap">
      <input type="hidden" name="page" value="pharmacies">
      <input type="search" name="q" placeholder="Nom d’une pharmacie ou d’un médicament…" style="min-width:240px">
      <select name="ville">
        <option value="">Toutes les villes</option>
        <?php foreach ($villes as $v): ?><option value="<?= e($v) ?>"><?= e($v) ?></option><?php endforeach; ?>
      </select>
      <label class="checkbox-line"><input type="checkbox" name="garde" value="1"><span>De garde aujourd’hui</span></label>
      <button class="button button-primary" type="submit">Rechercher</button>
    </form>
  </section>

  <section class="panel">
    <div class="panel-heading"><h2>Pharmacies de garde aujourd’hui (<?= date('d/m/Y') ?>)</h2><a class="text-link" href="index.php?page=pharmacies&garde=1">Tout voir →</a></div>
    <?php if ($gardesJour): ?>
      <div class="clinical-list">
        <?php foreach ($gardesJour as $ph): ?>
          <article class="clinical-row-card">
            <div class="clinical-row-info" style="flex:1">
              <div class="clinical-row-title">
                <strong>💊 <?= e($ph['nom']) ?></strong>
                <span class="badge-inline badge-ok">De garde aujourd’hui</span>
              </div>
              <p class="muted" style="margin:6px 0 0">
                📍 <?= e($ph['ville']) ?> · <?= e($ph['adresse']) ?>
                <?= $ph['telephone'] ? ' · 📞 ' . e($ph['telephone']) : '' ?>
                <?= $ph['garde_fin'] ? ' · Jusqu’au ' . e(date('d/m/Y', strtotime($ph['garde_fin']))) : '' ?>
              </p>
              <?php if (!empty($ph['garde_notes'])): ?><p class="muted" style="margin:4px 0 0"><?= e($ph['garde_notes']) ?></p><?php endif; ?>
            </div>
            <span class="pill"><?= (int)$ph['nb_stock'] ?> réf. en stock</span>
          </article>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <p class="muted">Aucune pharmacie de garde planifiée pour aujourd’hui.</p>
    <?php endif; ?>
  </section>

<?php elseif ($page === 'pharmacies'):
  $pharmacies = $viewData['pharmacies'] ?? [];
  $dispos = $viewData['disponibilites'] ?? [];
  $villes = $viewData['villes'] ?? [];
?>
  <div class="page-intro">
    <div>
      <span class="eyebrow">PHARMACIES DE GARDE & DISPONIBILITÉ EN TEMPS RÉEL</span>
      <h1>Pharmacies & Stocks de médicaments</h1>
      <p>Filtrez les pharmacies par ville ou garde active, et vérifiez la disponibilité des médicaments boîte par boîte.</p>
    </div>
    <?php if ($current && in_array($current['role'], ['ADMIN', 'RESPONSABLE_PHARMACIE'], true)): ?>
      <a class="button button-primary" href="index.php?page=admin-pharmacies">Gérer les pharmacies</a>
    <?php endif; ?>
  </div>

  <section class="panel" style="margin-top:0">
    <form method="get" action="index.php" class="inline-role-form" style="flex-wrap:wrap;margin-bottom:16px">
      <input type="hidden" name="page" value="pharmacies">
      <input type="search" name="q" value="<?= e((string)($_GET['q'] ?? '')) ?>" placeholder="Pharmacie, médicament, DCI…" style="min-width:230px">
      <select name="ville">
        <option value="">Toutes les villes</option>
        <?php foreach ($villes as $v): ?><option value="<?= e($v) ?>" <?= ($_GET['ville'] ?? '') === $v ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
      </select>
      <label class="checkbox-line"><input type="checkbox" name="garde" value="1" <?= !empty($_GET['garde']) ? 'checked' : '' ?>><span>De garde aujourd’hui uniquement</span></label>
      <button class="button button-primary button-small" type="submit">Filtrer</button>
    </form>

    <?php if ($pharmacies): ?>
      <div class="clinical-list">
        <?php foreach ($pharmacies as $ph): ?>
          <article class="clinical-row-card">
            <div class="clinical-row-info" style="flex:1">
              <div class="clinical-row-title">
                <strong>💊 <?= e($ph['nom']) ?></strong>
                <?php if ((int)$ph['est_de_garde'] > 0): ?><span class="badge-inline badge-ok">De garde aujourd’hui</span><?php endif; ?>
                <span class="pill"><?= e($ph['ville']) ?></span>
              </div>
              <p class="muted" style="margin:6px 0 0">📍 <?= e($ph['adresse']) ?><?= $ph['telephone'] ? ' · 📞 ' . e($ph['telephone']) : '' ?></p>
            </div>
            <span class="badge-inline badge-neutral"><?= (int)$ph['nb_stock'] ?> médicament(s) dispo</span>
          </article>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="empty-state"><h3>Aucune pharmacie trouvée</h3><p>Modifiez vos filtres pour élargir la recherche.</p></div>
    <?php endif; ?>
  </section>

  <section class="panel">
    <div class="panel-heading"><h2>Disponibilités en stock (<?= count($dispos) ?>)</h2><a class="text-link" href="index.php?page=medicaments">Catalogue complet →</a></div>
    <?php if ($dispos): ?>
      <div class="table-wrap"><table class="data-table">
        <thead><tr><th>Médicament</th><th>Pharmacie</th><th>Ordonnance</th><th>Stock</th></tr></thead>
        <tbody>
          <?php foreach ($dispos as $d): ?>
            <tr>
              <td><strong><?= e($d['medicament_name']) ?></strong><small><?= e(trim(($d['medicament_form'] ?? '') . ' ' . ($d['medicament_dosage'] ?? ''))) ?></small></td>
              <td><strong><?= e($d['etablissement_nom']) ?></strong><small><?= e($d['etablissement_ville']) ?></small></td>
              <td><?= (int)$d['requires_prescription'] ? '<span class="badge-inline badge-warn">Ordonnance</span>' : '<span class="badge-inline badge-ok">Libre</span>' ?></td>
              <td><span class="badge-inline badge-ok"><?= (int)$d['quantity'] ?> boîte(s)</span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table></div>
    <?php else: ?>
      <p class="muted">Aucun stock disponible ne correspond à votre recherche.</p>
    <?php endif; ?>
  </section>

<?php elseif ($page === 'medicaments'):
  $meds = $viewData['medicaments'] ?? [];
?>
  <div class="page-intro">
    <div>
      <span class="eyebrow">CATALOGUE DES MÉDICAMENTS</span>
      <h1>Rechercher un médicament</h1>
      <p><?= count($meds) ?> médicament(s) référencé(s) avec DCI, forme, dosage et disponibilité globale.</p>
    </div>
  </div>
  <section class="panel" style="margin-top:0">
    <form method="get" action="index.php" class="inline-role-form" style="flex-wrap:wrap;margin-bottom:14px">
      <input type="hidden" name="page" value="medicaments">
      <input type="search" name="q" value="<?= e((string)($_GET['q'] ?? '')) ?>" placeholder="Nom commercial, DCI, dosage…" style="min-width:230px">
      <select name="ordonnance">
        <option value="">Tous (avec ou sans ordonnance)</option>
        <option value="0" <?= ($_GET['ordonnance'] ?? '') === '0' ? 'selected' : '' ?>>Vente libre</option>
        <option value="1" <?= ($_GET['ordonnance'] ?? '') === '1' ? 'selected' : '' ?>>Ordonnance requise</option>
      </select>
      <button class="button button-primary button-small" type="submit">Filtrer</button>
    </form>
    <div class="table-wrap"><table class="data-table">
      <thead><tr><th>Médicament</th><th>DCI</th><th>Forme & Dosage</th><th>Ordonnance</th><th>Disponibilité</th></tr></thead>
      <tbody>
        <?php foreach ($meds as $m): ?>
          <tr>
            <td><strong><?= e($m['name']) ?></strong></td>
            <td><?= e($m['dci'] ?? '—') ?></td>
            <td><?= e(trim($m['form'] . ' ' . ($m['dosage'] ?? ''))) ?></td>
            <td><?= (int)$m['requires_prescription'] ? '<span class="badge-inline badge-warn">Ordonnance</span>' : '<span class="badge-inline badge-ok">Libre</span>' ?></td>
            <td><?= (int)$m['total_stock'] > 0 ? '<span class="badge-inline badge-ok">' . (int)$m['total_stock'] . ' boîte(s) · ' . (int)$m['nb_pharmacies'] . ' pharm.</span>' : '<span class="badge-inline badge-danger">Rupture</span>' ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table></div>
  </section>

<?php elseif ($page === 'mon-profil'):
  $p = $viewData['profil'] ?? [];
?>
  <div class="page-intro">
    <div>
      <span class="eyebrow">MON COMPTE & SÉCURITÉ (MEMBRE 4)</span>
      <h1>Mon profil utilisateur</h1>
      <p>Mettez à jour vos informations personnelles, votre mot de passe ou gérez l’activation de votre compte.</p>
    </div>
  </div>

  <div class="detail-grid">
    <section class="panel" style="margin-top:0">
      <div class="panel-heading"><h2>Informations générales</h2></div>
      <form method="post" action="index.php?page=profil-sauver" data-validate="profil" class="compact-form">
        <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
        <div class="form-grid">
          <div class="field full"><label for="pf-nom">Nom complet</label><input id="pf-nom" name="nom" value="<?= e((string)($p['nom'] ?? '')) ?>"></div>
          <div class="field full"><label>Adresse e-mail</label><input value="<?= e((string)($p['email'] ?? '')) ?>" disabled></div>
          <div class="field"><label for="pf-tel">Téléphone</label><input id="pf-tel" name="telephone" placeholder="+216 98 000 000" value="<?= e((string)($p['telephone'] ?? '')) ?>"></div>
          <div class="field"><label for="pf-ville">Ville</label><input id="pf-ville" name="ville" placeholder="Tunis" value="<?= e((string)($p['ville'] ?? '')) ?>"></div>
          <div class="field"><label for="pf-dob">Date de naissance (18+ ans)</label><input id="pf-dob" name="date_naissance" type="date" value="<?= e((string)($p['date_naissance'] ?? '')) ?>"></div>
          <div class="field">
            <label for="pf-gs">Groupe sanguin (facultatif)</label>
            <select id="pf-gs" name="groupe_sanguin">
              <option value="">— Non renseigné —</option>
              <?php foreach (CompteController::GROUPES as $g): ?><option value="<?= e($g) ?>" <?= ($p['groupe_sanguin'] ?? '') === $g ? 'selected' : '' ?>><?= e($g) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="field full">
            <label for="pf-col">Couleur de l’avatar</label>
            <select id="pf-col" name="avatar_couleur">
              <?php foreach (CompteController::COULEURS as $col): ?><option value="<?= e($col) ?>" <?= ($p['avatar_couleur'] ?? '#D92735') === $col ? 'selected' : '' ?>><?= e($col) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="field full"><label class="checkbox-line"><input type="checkbox" name="preferences_contact" value="1" <?= !empty($p['preferences_contact']) ? 'checked' : '' ?>><span>Recevoir les notifications importantes par contact direct</span></label></div>
        </div>
        <div class="form-actions"><button class="button button-primary" type="submit">Enregistrer mon profil</button></div>
      </form>
    </section>

    <section class="panel" style="margin-top:0">
      <div class="panel-heading"><h2>Modifier mon mot de passe</h2></div>
      <form method="post" action="index.php?page=profil-password" data-validate="password" class="compact-form">
        <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
        <div class="form-grid">
          <div class="field full"><label for="pw-old">Mot de passe actuel</label><input id="pw-old" name="ancien" type="password" autocomplete="current-password"></div>
          <div class="field full"><label for="pw-new">Nouveau mot de passe (12 car. min.)</label><input id="pw-new" name="nouveau" type="password" autocomplete="new-password"></div>
          <div class="field full"><label for="pw-conf">Confirmer le nouveau mot de passe</label><input id="pw-conf" name="confirmation" type="password" autocomplete="new-password"></div>
        </div>
        <div class="form-actions"><button class="button button-primary" type="submit">Mettre à jour le mot de passe</button></div>
      </form>
    </section>
  </div>

  <section class="panel" style="border-color:rgba(185,28,28,.35)">
    <div class="panel-heading"><div><h2 style="color:#b91c1c">Désactiver mon compte</h2><p class="muted">Votre compte sera immédiatement désactivé et vous serez déconnecté. Un administrateur pourra le réactiver si besoin.</p></div></div>
    <form method="post" action="index.php?page=profil-desactiver" data-validate="desactiver-compte" data-confirm="Confirmez-vous la désactivation immédiate de votre compte ?" class="inline-fields">
      <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
      <div class="field" style="flex:1;min-width:240px">
        <label for="deact-pass">Saisissez votre mot de passe actuel pour confirmer</label>
        <input id="deact-pass" name="mot_de_passe_confirm" type="password" autocomplete="current-password">
      </div>
      <button class="button button-danger" type="submit">Désactiver mon compte</button>
    </form>
  </section>

<?php elseif ($page === 'connexion'): ?>
  <div class="form-panel" style="max-width:520px;margin:24px auto">
    <span class="eyebrow">ACCÈS SÉCURISÉ</span>
    <h1>Connexion à BloodLink</h1>
    <p class="muted">Connectez-vous en tant que patient, responsable pharmacie ou administrateur.</p>
    <form method="post" action="index.php?page=connexion-post" data-validate="connexion">
      <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
      <div class="form-grid">
        <div class="field full"><label for="login-email">Adresse e-mail</label><input id="login-email" name="email" type="email" autocomplete="email" placeholder="exemple@bloodlink.test" value="<?= e((string)($_POST['email'] ?? '')) ?>"></div>
        <div class="field full"><label for="login-pass">Mot de passe</label><input id="login-pass" name="mot_de_passe" type="password" autocomplete="current-password" placeholder="Votre mot de passe"></div>
      </div>
      <div class="form-actions" style="margin-top:16px">
        <button class="button button-primary" type="submit">Se connecter</button>
        <a class="button button-quiet" href="index.php?page=inscription">Créer un compte</a>
      </div>
    </form>
  </div>

<?php elseif ($page === 'inscription'): ?>
  <div class="form-panel" style="max-width:560px;margin:24px auto">
    <span class="eyebrow">NOUVEAU COMPTE</span>
    <h1>Créer un compte</h1>
    <p class="muted">Inscrivez-vous gratuitement (mot de passe de 12 caractères minimum).</p>
    <form method="post" action="index.php?page=inscription-post" data-validate="inscription">
      <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
      <div class="form-grid">
        <div class="field full"><label for="reg-nom">Nom complet</label><input id="reg-nom" name="nom" placeholder="Ex. Amine Ben Ali" value="<?= e((string)($_POST['nom'] ?? '')) ?>"></div>
        <div class="field full"><label for="reg-email">Adresse e-mail</label><input id="reg-email" name="email" type="email" placeholder="amine@exemple.tn" value="<?= e((string)($_POST['email'] ?? '')) ?>"></div>
        <div class="field"><label for="reg-pass">Mot de passe</label><input id="reg-pass" name="mot_de_passe" type="password" autocomplete="new-password"></div>
        <div class="field"><label for="reg-conf">Confirmation</label><input id="reg-conf" name="confirmation" type="password" autocomplete="new-password"></div>
      </div>
      <div class="form-actions" style="margin-top:16px">
        <button class="button button-primary" type="submit">Créer mon compte</button>
        <a class="button button-quiet" href="index.php?page=connexion">Déjà inscrit ? Connexion</a>
      </div>
    </form>
  </div>

<?php else: ?>
  <div class="empty-state"><h2>Page indisponible</h2><p>Retournez à l’accueil des pharmacies.</p><a class="button button-primary" href="index.php?page=accueil">Retour à l’accueil</a></div>
<?php endif; ?>
