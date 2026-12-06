<?php
$flashNotice = $notice ?? '';
$pageErrors = $errors ?? [];
$rdvDans24h = static function (array $rdv): bool {
    if (!in_array($rdv['statut'] ?? '', ['En attente', 'Confirmé'], true)) return false;
    try {
        $debut = new DateTimeImmutable((string)$rdv['date_rendezvous'] . ' ' . (string)$rdv['heure_rendezvous']);
        $maintenant = new DateTimeImmutable();
        return $debut > $maintenant && $debut <= $maintenant->modify('+24 hours');
    } catch (Throwable) {
        return false;
    }
};
$horaires24h = [];
for ($h = 7; $h <= 20; $h++) {
    $horaires24h[] = sprintf('%02d:00', $h);
    $horaires24h[] = sprintf('%02d:30', $h);
}
$horaires24h[] = '21:00';
?>

<?php if ($flashNotice !== ''): ?>
  <div class="notice notice-success" role="status"><?= e($flashNotice) ?></div>
<?php endif; ?>

<?php if ($pageErrors): ?>
  <div class="notice notice-error" role="alert">
    <?php foreach ($pageErrors as $err): ?>
      <div><?= e($err) ?></div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php if ($page === 'accueil'):
  $praticiens = $viewData['praticiens'] ?? [];
  $specialites = $viewData['specialites'] ?? [];
?>
  <section class="hero-card panel" style="margin-top:0">
    <span class="eyebrow">BLOODLINK · MODULE RENDEZ-VOUS MÉDICAUX</span>
    <h1>Trouvez un praticien et réservez votre consultation en ligne</h1>
    <p class="muted">Consultez les médecins rattachés aux établissements partenaires, filtrez par spécialité et réservez un horaire exact avec vérification instantanée de disponibilité.</p>
    <div class="hero-actions" style="display:flex;gap:10px;flex-wrap:wrap;margin-top:18px">
      <a class="button button-primary" href="index.php?page=rendez-vous">Prendre un rendez-vous</a>
      <?php if ($current): ?>
        <a class="button button-outline" href="index.php?page=mes-rendez-vous">Voir mes rendez-vous</a>
      <?php else: ?>
        <a class="button button-outline" href="index.php?page=connexion">Se connecter</a>
      <?php endif; ?>
    </div>
  </section>

  <section class="panel">
    <div class="panel-heading">
      <div>
        <h2>Praticiens disponibles</h2>
        <p class="muted"><?= count($praticiens) ?> praticien(s) référencé(s) dans <?= count($specialites) ?> spécialité(s).</p>
      </div>
      <a class="text-link" href="index.php?page=rendez-vous">Voir tout & réserver →</a>
    </div>
    <?php if ($praticiens): ?>
      <div class="clinical-list">
        <?php foreach (array_slice($praticiens, 0, 6) as $p): ?>
          <article class="clinical-row-card">
            <div class="clinical-row-info" style="flex:1">
              <div class="clinical-row-title">
                <strong>Dr <?= e($p['prenom'] . ' ' . $p['nom']) ?></strong>
                <span class="pill"><?= e($p['specialite']) ?></span>
              </div>
              <p class="muted" style="margin:6px 0 0">
                <?= e($p['etablissement_nom'] ?: ($p['adresse'] ?: 'Cabinet indépendant')) ?>
                <?php if (!empty($p['etablissement_ville'])): ?> · <?= e($p['etablissement_ville']) ?><?php endif; ?>
                <?php if (!empty($p['telephone'])): ?> · 📞 <?= e($p['telephone']) ?><?php endif; ?>
              </p>
            </div>
            <a class="button button-primary button-small" href="index.php?page=rendez-vous&praticien=<?= (int)$p['id_praticien'] ?>">Réserver →</a>
          </article>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="empty-state"><h3>Aucun praticien disponible</h3><p>Les praticiens ajoutés depuis l’espace d’administration apparaîtront ici.</p></div>
    <?php endif; ?>
  </section>

<?php elseif ($page === 'rendez-vous'):
  $praticiens = $viewData['praticiens'] ?? [];
  $tousPraticiens = $viewData['tousPraticiens'] ?? $praticiens;
  $specialites = $viewData['specialites'] ?? [];
  $preselectPrat = (int)($_GET['praticien'] ?? $_POST['id_praticien'] ?? 0);
  $selectedHeure = substr((string)($_POST['heure_rendezvous'] ?? '09:00'), 0, 5);
?>
  <div class="page-intro">
    <div>
      <span class="eyebrow">PRATICIENS & RENDEZ-VOUS MÉDICAUX</span>
      <h1>Prendre un rendez-vous médical</h1>
      <p>Filtrez les praticiens par spécialité ou par nom, puis choisissez un créneau (07:00 – 21:00).</p>
    </div>
    <?php if ($current && in_array($current['role'], ['ADMIN', 'RESPONSABLE_RDV'], true)): ?>
      <a class="button button-primary" href="index.php?page=admin-rendez-vous">Gérer les RDV</a>
    <?php endif; ?>
  </div>

  <div class="detail-grid">
    <section class="panel" style="margin-top:0">
      <div class="panel-heading">
        <h2>Praticiens disponibles</h2>
        <form method="get" action="index.php" class="inline-role-form" style="flex-wrap:wrap">
          <input type="hidden" name="page" value="rendez-vous">
          <input type="search" name="q" value="<?= e((string)($_GET['q'] ?? '')) ?>" placeholder="Nom, spécialité, clinique…" style="min-width:170px">
          <select name="specialite">
            <option value="">Toutes les spécialités</option>
            <?php foreach ($specialites as $sp): ?>
              <option value="<?= e($sp) ?>" <?= ($_GET['specialite'] ?? '') === $sp ? 'selected' : '' ?>><?= e($sp) ?></option>
            <?php endforeach; ?>
          </select>
          <button class="button button-outline button-small" type="submit">Filtrer</button>
        </form>
      </div>
      <?php if ($praticiens): ?>
        <div class="clinical-list">
          <?php foreach ($praticiens as $p): ?>
            <article class="clinical-row-card">
              <div class="clinical-row-info" style="flex:1">
                <div class="clinical-row-title">
                  <strong>Dr <?= e($p['prenom'] . ' ' . $p['nom']) ?></strong>
                  <span class="pill"><?= e($p['specialite']) ?></span>
                </div>
                <p class="muted" style="margin:6px 0 0">
                  <?= e($p['etablissement_nom'] ?: ($p['adresse'] ?: 'Cabinet indépendant')) ?>
                  <?php if (!empty($p['etablissement_ville'])): ?> · <?= e($p['etablissement_ville']) ?><?php endif; ?>
                  <?php if (!empty($p['telephone'])): ?> · 📞 <?= e($p['telephone']) ?><?php endif; ?>
                </p>
              </div>
              <a class="button <?= $preselectPrat === (int)$p['id_praticien'] ? 'button-primary' : 'button-outline' ?> button-small" href="index.php?page=rendez-vous&praticien=<?= (int)$p['id_praticien'] ?>">Sélectionner</a>
            </article>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="empty-state"><h3>Aucun praticien trouvé</h3><p>Essayez un autre mot-clé ou réinitialisez le filtre de spécialité.</p></div>
      <?php endif; ?>
    </section>

    <section class="panel" style="margin-top:0">
      <div class="panel-heading"><h2>Formulaire de réservation</h2></div>
      <?php if (!$current): ?>
        <p class="muted">Connectez-vous à votre compte patient pour réserver un créneau et suivre la confirmation de votre rendez-vous.</p>
        <div style="display:flex;gap:10px;margin-top:14px">
          <a class="button button-primary" href="index.php?page=connexion">Se connecter</a>
          <a class="button button-outline" href="index.php?page=inscription">Créer un compte</a>
        </div>
      <?php else: ?>
        <form method="post" action="index.php?page=rdv-reserver" data-validate="rendez-vous" class="compact-form">
          <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
          <div class="form-grid">
            <div class="field full">
              <label for="rdv-praticien">Praticien choisi</label>
              <select id="rdv-praticien" name="id_praticien">
                <option value="">— Choisir un praticien —</option>
                <?php foreach ($tousPraticiens as $p): ?>
                  <option value="<?= (int)$p['id_praticien'] ?>" <?= $preselectPrat === (int)$p['id_praticien'] ? 'selected' : '' ?>>
                    Dr <?= e($p['prenom'] . ' ' . $p['nom']) ?> — <?= e($p['specialite']) ?><?= !empty($p['etablissement_nom']) ? ' (' . e($p['etablissement_nom']) . ')' : '' ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="field">
              <label for="rdv-date">Date souhaitée</label>
              <input id="rdv-date" name="date_rendezvous" type="date" min="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d', strtotime('+1 year')) ?>" value="<?= e((string)($_POST['date_rendezvous'] ?? date('Y-m-d', strtotime('+1 day')))) ?>">
            </div>
            <div class="field">
              <label for="rdv-heure">Horaire</label>
              <select id="rdv-heure" name="heure_rendezvous" required data-availability-url="index.php?page=creneaux-disponibles" disabled>
                <option value="">— Choisissez d'abord un praticien et une date —</option>
              </select>
              <small id="rdv-disponibilite-message" class="muted" aria-live="polite">Les créneaux seront chargés selon les horaires du praticien.</small>
            </div>
            <div class="field full">
              <label for="rdv-tel">Téléphone de contact (facultatif)</label>
              <input id="rdv-tel" name="patient_telephone" placeholder="Ex. +216 98 000 000" value="<?= e((string)($_POST['patient_telephone'] ?? '')) ?>">
            </div>
            <div class="field full">
              <label for="rdv-motif">Motif de la consultation</label>
              <textarea id="rdv-motif" name="motif" rows="3" placeholder="Ex. Bilan cardiologique annuel, renouvellement d’ordonnance…"><?= e((string)($_POST['motif'] ?? '')) ?></textarea>
            </div>
          </div>
          <div class="form-actions">
            <button class="button button-primary" type="submit">Confirmer ma demande de rendez-vous</button>
          </div>
        </form>
      <?php endif; ?>
    </section>
  </div>

<?php elseif ($page === 'mes-rendez-vous'):
  $mesRdv = $viewData['mesRdv'] ?? [];
?>
  <div class="page-intro">
    <div>
      <span class="eyebrow">ESPACE PATIENT</span>
      <h1>Mes rendez-vous médicaux</h1>
      <p>Retrouvez l’historique de vos consultations et annulez un rendez-vous à venir si nécessaire.</p>
    </div>
    <a class="button button-primary" href="index.php?page=rendez-vous">+ Nouveau rendez-vous</a>
  </div>

  <section class="panel" style="margin-top:0">
    <?php if ($mesRdv): ?>
      <div class="clinical-list">
        <?php foreach ($mesRdv as $r):
          $badgeClass = match ($r['statut']) {
              'Confirmé' => 'badge-ok',
              'Terminé' => 'badge-neutral',
              'Annulé' => 'badge-danger',
              default => 'badge-warn',
          };
        ?>
          <article class="clinical-row-card">
            <div class="clinical-row-info" style="flex:1">
              <div class="clinical-row-title">
                <strong>Dr <?= e($r['praticien_prenom'] . ' ' . $r['praticien_nom']) ?></strong>
                <span class="pill"><?= e($r['specialite']) ?></span>
                <span class="badge-inline <?= $badgeClass ?>"><?= e($r['statut']) ?></span>
                <?php if ($rdvDans24h($r)): ?><span class="badge-inline badge-warn">Rappel · moins de 24h</span><?php endif; ?>
              </div>
              <p style="margin:6px 0 4px">
                📅 <strong><?= e(date('d/m/Y', strtotime($r['date_rendezvous']))) ?></strong> à <strong><?= e(substr((string)$r['heure_rendezvous'], 0, 5)) ?></strong>
                <?php if (!empty($r['etablissement_nom'])): ?> · <?= e($r['etablissement_nom']) ?><?php endif; ?>
              </p>
              <p class="muted" style="margin:0">Motif : <?= e($r['motif']) ?></p>
            </div>
            <?php if (in_array($r['statut'], ['En attente', 'Confirmé'], true)): ?>
              <form method="post" action="index.php?page=rdv-annuler" data-confirm="Annuler ce rendez-vous ?">
                <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
                <input type="hidden" name="id" value="<?= (int)$r['id_rendezvous'] ?>">
                <button class="button button-outline button-small" type="submit">Annuler</button>
              </form>
            <?php endif; ?>
          </article>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="empty-state">
        <h3>Aucun rendez-vous enregistré</h3>
        <p>Choisissez un praticien pour réserver votre première consultation en ligne.</p>
        <a class="button button-primary" href="index.php?page=rendez-vous">Prendre un rendez-vous</a>
      </div>
    <?php endif; ?>
  </section>

<?php elseif ($page === 'connexion'): ?>
  <div class="form-panel" style="max-width:520px;margin:24px auto">
    <span class="eyebrow">ACCÈS SÉCURISÉ</span>
    <h1>Connexion à BloodLink</h1>
    <p class="muted">Connectez-vous en tant que patient, responsable rendez-vous ou administrateur.</p>
    <form method="post" action="index.php?page=connexion-post" data-validate="connexion">
      <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
      <div class="form-grid">
        <div class="field full">
          <label for="login-email">Adresse e-mail</label>
          <input id="login-email" name="email" type="email" autocomplete="email" placeholder="exemple@bloodlink.test" value="<?= e((string)($_POST['email'] ?? '')) ?>">
        </div>
        <div class="field full">
          <label for="login-pass">Mot de passe</label>
          <input id="login-pass" name="mot_de_passe" type="password" autocomplete="current-password" placeholder="Votre mot de passe">
        </div>
      </div>
      <div class="form-actions" style="margin-top:16px">
        <button class="button button-primary" type="submit">Se connecter</button>
        <a class="button button-quiet" href="index.php?page=inscription">Créer un compte</a>
      </div>
    </form>
  </div>

<?php elseif ($page === 'inscription'): ?>
  <div class="form-panel" style="max-width:560px;margin:24px auto">
    <span class="eyebrow">NOUVEAU COMPTE PATIENT</span>
    <h1>Créer un compte</h1>
    <p class="muted">Inscrivez-vous gratuitement pour réserver vos consultations et suivre vos rendez-vous.</p>
    <form method="post" action="index.php?page=inscription-post" data-validate="inscription">
      <input type="hidden" name="csrf" value="<?= e(jetonCsrf()) ?>">
      <div class="form-grid">
        <div class="field full">
          <label for="reg-nom">Nom complet</label>
          <input id="reg-nom" name="nom" placeholder="Ex. Amine Ben Ali" value="<?= e((string)($_POST['nom'] ?? '')) ?>">
        </div>
        <div class="field full">
          <label for="reg-email">Adresse e-mail</label>
          <input id="reg-email" name="email" type="email" placeholder="amine@exemple.tn" value="<?= e((string)($_POST['email'] ?? '')) ?>">
        </div>
        <div class="field">
          <label for="reg-pass">Mot de passe (12 caractères min.)</label>
          <input id="reg-pass" name="mot_de_passe" type="password" autocomplete="new-password">
        </div>
        <div class="field">
          <label for="reg-conf">Confirmation du mot de passe</label>
          <input id="reg-conf" name="confirmation" type="password" autocomplete="new-password">
        </div>
      </div>
      <div class="form-actions" style="margin-top:16px">
        <button class="button button-primary" type="submit">Créer mon compte</button>
        <a class="button button-quiet" href="index.php?page=connexion">Déjà inscrit ? Connexion</a>
      </div>
    </form>
  </div>

<?php else: ?>
  <div class="empty-state">
    <h2>Accès indisponible</h2>
    <p>Retournez à l’accueil ou connectez-vous avec un compte autorisé.</p>
    <a class="button button-primary" href="index.php?page=accueil">Retour à l’accueil</a>
  </div>
<?php endif; ?>
