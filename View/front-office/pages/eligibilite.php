<div class="page-wrap">
  <div class="page-intro">
    <div>
      <span class="eyebrow">RAPIDPASS® · PRÉ-CONTRÔLE INTERACTIF (30 SECONDES)</span>
      <h1>Puis-je donner mon sang aujourd’hui ?</h1>
      <p>Répondez à 5 questions rapides, une par une, pour obtenir votre badge <strong>RapidPass Prêt</strong> avant votre arrivée en collecte.</p>
    </div>
  </div>

  <section class="rapidpass-card" id="rapidpass-wizard" data-csrf="<?= e(jetonCsrf()) ?>">
    <div class="rp-progress-track"><div class="rp-progress-bar" id="rp-progress-bar" style="width:20%"></div></div>
    <div class="rp-step-meta"><span id="rp-step-count">Question 1 sur 5</span><span class="muted">Confidentiel · Aucun stockage médical public</span></div>

    <div id="rp-stage" class="rp-stage"></div>

    <!-- Animation de vérification en 3 étapes (Trust-building) -->
    <div id="rp-verifying" class="rp-verifying" hidden>
      <div class="rp-spinner" aria-hidden="true"></div>
      <strong id="rp-verify-text">Analyse de vos réponses médicales…</strong>
      <ul class="rp-verify-steps" id="rp-verify-steps">
        <li data-vs="1">Vérification des critères d’âge & poids</li>
        <li data-vs="2">Contrôle des contre-indications récentes</li>
        <li data-vs="3">Génération de votre statut RapidPass</li>
      </ul>
    </div>

    <div id="rp-result" class="rp-result" hidden></div>
  </section>
</div>
