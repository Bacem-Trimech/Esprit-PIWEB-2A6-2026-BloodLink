window.bloodlinkInitValidation = () => {
  for (const form of document.querySelectorAll("form[data-validate]")) {
    if (form.dataset.validationBound) continue;
    form.dataset.validationBound = "1";
    const clearLiveErrors = (e) => {
      const target = e.target;
      if (!(target instanceof HTMLElement)) return;
      const fieldBox = target.closest(".field") || target.parentElement;
      fieldBox?.querySelectorAll(".field-error").forEach((el) => el.remove());
      form.querySelectorAll(".notice").forEach((el) => el.remove());
    };
    form.addEventListener("input", clearLiveErrors);
    form.addEventListener("change", clearLiveErrors);
    form.addEventListener("submit", (event) => {
      for (const old of form.querySelectorAll(".field-error")) old.remove();
      const errors = [];
      const field = (name) => form.elements.namedItem(name);
      const value = (name) => String(field(name)?.value ?? "").trim();
      const add = (name, message) => {
        const input = field(name);
        if (input) errors.push([input, message]);
      };
      const kind = form.dataset.validate;
      const now = new Date();
      const isoDay = (d) =>
        `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, "0")}-${String(d.getDate()).padStart(2, "0")}`;
      const todayIso = isoDay(now);
      const addYears = (n) =>
        isoDay(new Date(now.getFullYear() + n, now.getMonth(), now.getDate()));
      const parseRealDate = (s) => {
        const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(s);
        if (!m) return null;
        const y = +m[1],
          mo = +m[2],
          da = +m[3];
        if (y < 1900 || y > 2100 || mo < 1 || mo > 12 || da < 1 || da > 31)
          return null;
        const dt = new Date(y, mo - 1, da);
        return dt.getFullYear() === y &&
          dt.getMonth() === mo - 1 &&
          dt.getDate() === da
          ? dt
          : null;
      };
      const parseRealDT = (s) => {
        const m =
          /^(\d{4})-(\d{2})-(\d{2})[T ](\d{2}):(\d{2})(?::(\d{2}))?$/.exec(s);
        if (!m) return null;
        const y = +m[1],
          mo = +m[2],
          da = +m[3],
          h = +m[4],
          mi = +m[5];
        if (y < 1900 || y > 2100 || h > 23 || mi > 59) return null;
        const dt = new Date(y, mo - 1, da, h, mi, 0);
        return dt.getFullYear() === y &&
          dt.getMonth() === mo - 1 &&
          dt.getDate() === da
          ? dt
          : null;
      };
      if (kind === "auth" || kind === "user") {
        if (
          (kind === "user" || field("nom")) &&
          (value("nom").length < 2 || value("nom").length > 100)
        )
          add("nom", "Saisissez un nom de 2 à 100 caractères.");
        if (
          !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value("email")) ||
          value("email").length > 190
        )
          add("email", "Saisissez une adresse e-mail valide.");
        if (kind === "auth") {
          if (field("confirmation")) {
            if (value("mot_de_passe").length < 12)
              add("mot_de_passe", "Utilisez au moins 12 caractères.");
            if (value("confirmation") !== value("mot_de_passe"))
              add("confirmation", "Les mots de passe ne correspondent pas.");
          } else if (!value("mot_de_passe")) {
            add("mot_de_passe", "Saisissez votre mot de passe.");
          }
        }
        if (kind === "user") {
          const isNew = !value("id") || Number(value("id")) === 0;
          if (
            (isNew || value("mot_de_passe").length > 0) &&
            value("mot_de_passe").length < 12
          ) {
            add("mot_de_passe", "Utilisez au moins 12 caractères.");
          }
        }
      }
      if (kind === "forgot") {
        if (
          !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value("email")) ||
          value("email").length > 190
        )
          add("email", "Saisissez une adresse e-mail valide.");
      }
      if (kind === "activation" || kind === "reset") {
        if (value("mot_de_passe").length < 12)
          add("mot_de_passe", "Utilisez au moins 12 caractères.");
        if (value("confirmation") !== value("mot_de_passe"))
          add("confirmation", "Les mots de passe ne correspondent pas.");
      }
      if (["activation", "profil", "invitation", "sos"].includes(kind)) {
        if (
          field("telephone") &&
          !/^(?:\+216\s?)?[0-9]{8}$/.test(value("telephone"))
        )
          add("telephone", "Saisissez exactement 8 chiffres après +216.");
        if (
          kind !== "sos" &&
          field("ville") &&
          (value("ville").length < 2 || value("ville").length > 100)
        )
          add("ville", "Saisissez une ville valide.");
        if (field("date_naissance")) {
          const dob = value("date_naissance");
          const maxDob = addYears(-18);
          const minDob = addYears(-100);
          if (!parseRealDate(dob) || dob > maxDob || dob < minDob)
            add(
              "date_naissance",
              "Date de naissance invalide (entre 18 et 100 ans).",
            );
        }
      }
      if (["invitation", "invitation-responsable"].includes(kind)) {
        if (value("nom").length < 2 || value("nom").length > 100)
          add("nom", "Saisissez un nom valide.");
        if (
          !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value("email")) ||
          value("email").length > 190
        )
          add("email", "Saisissez une adresse e-mail valide.");
        if (kind === "invitation" && !field("consentement")?.checked)
          add("consentement", "Le consentement est nécessaire.");
      }
      if (
        kind === "profil" &&
        (value("nom").length < 2 || value("nom").length > 100)
      )
        add("nom", "Saisissez votre nom (2 à 100 caractères).");
      if (kind === "password") {
        if (!value("ancien"))
          add("ancien", "Saisissez votre mot de passe actuel.");
        if (value("nouveau").length < 12)
          add("nouveau", "Utilisez au moins 12 caractères.");
        if (value("nouveau") !== value("confirmation"))
          add("confirmation", "Les mots de passe ne correspondent pas.");
      }
      if (kind === "sos") {
        const etabSel = value("etablissement_id");
        if (!etabSel) {
          add(
            "etablissement_id",
            "Sélectionnez un établissement ou choisissez la saisie manuelle.",
          );
        } else if (etabSel === "autre") {
          if (value("lieu").length < 5 || value("lieu").length > 200)
            add("lieu", "Précisez le lieu (5 à 200 caractères).");
          if (value("ville").length < 2 || value("ville").length > 100)
            add("ville", "Précisez la ville (2 à 100 caractères).");
        }
        if (!value("groupe_receveur"))
          add("groupe_receveur", "Sélectionnez le groupe du receveur.");
        if (value("message").length > 500)
          add("message", "Message trop long (500 caractères maximum).");
        if (!field("consentement")?.checked)
          add("consentement", "Le consentement est nécessaire.");
      }
      if (kind === "parametres") {
        if (
          value("nom_organisation").length < 2 ||
          value("nom_organisation").length > 100
        )
          add(
            "nom_organisation",
            "Nom du centre invalide (2 à 100 caractères).",
          );
        const cap = Number(value("capacite_defaut"));
        if (!/^[0-9]+$/.test(value("capacite_defaut")) || cap < 1 || cap > 100)
          add(
            "capacite_defaut",
            "Indiquez un nombre de places entre 1 et 100.",
          );
      }
      if (
        kind === "don" &&
        (Number(value("volume_ml")) < 420 || Number(value("volume_ml")) > 1800)
      )
        add(
          "volume_ml",
          "Sélectionnez un nombre de poches valide (1 poche = 450 ml par défaut, jusqu’à 4 poches).",
        );
      if (kind === "scan" && !/^[A-Fa-f0-9]{48}$/.test(value("code")))
        add("code", "Code QR invalide.");
      if (kind === "collecte") {
        if (value("titre").length < 3 || value("titre").length > 160)
          add("titre", "Titre invalide (3 à 160 caractères).");
        if (value("ville").length < 2 || value("ville").length > 100)
          add("ville", "Ville invalide (2 à 100 caractères).");
        if (value("adresse").length < 5 || value("adresse").length > 255)
          add("adresse", "Adresse invalide (5 à 255 caractères).");
        const dtD = parseRealDT(value("debut"));
        const dtF = parseRealDT(value("fin"));
        const isNewCollecte = !value("id") || Number(value("id")) === 0;
        const maxC = addYears(2);
        if (!dtD)
          add(
            "debut",
            "Date/heure de début invalide (année réaliste requise).",
          );
        else if (isNewCollecte && value("debut").slice(0, 10) < todayIso)
          add(
            "debut",
            "La date de début d’une nouvelle collecte ne peut pas être dans le passé.",
          );
        else if (
          value("debut").slice(0, 10) < "2020-01-01" ||
          value("debut").slice(0, 10) > maxC
        )
          add(
            "debut",
            `Année de début irréaliste (maximum ${maxC.slice(0, 4)}).`,
          );
        if (!dtF || (dtD && dtF <= dtD))
          add(
            "fin",
            "La fin doit être postérieure au début (date réelle requise).",
          );
        else if (value("fin").slice(0, 10) > maxC)
          add(
            "fin",
            `Date de fin trop éloignée (maximum 2 ans, jusqu’en ${maxC.slice(0, 4)}).`,
          );
        else if (dtD && dtF - dtD > 90 * 86400000)
          add("fin", "Une collecte ne peut pas dépasser 90 jours consécutifs.");
      }
      if (kind === "creneau") {
        const dtD = parseRealDT(value("debut"));
        const dtF = parseRealDT(value("fin"));
        const maxC = addYears(2);
        if (
          !dtD ||
          value("debut").slice(0, 10) < "2020-01-01" ||
          value("debut").slice(0, 10) > maxC
        )
          add("debut", "Horaire de début invalide.");
        if (!dtF || (dtD && dtF <= dtD) || value("fin").slice(0, 10) > maxC)
          add(
            "fin",
            "Vérifiez les horaires du créneau (fin après début, année réaliste).",
          );
        if (Number(value("capacite")) < 1 || Number(value("capacite")) > 100)
          add("capacite", "Indiquez une capacité entre 1 et 100.");
      }
      if (
        kind === "sur-place" &&
        !/^(?:[1-9][0-9]*|[A-Fa-f0-9]{12}|[A-Fa-f0-9]{48})$/.test(
          value("donneur_id"),
        )
      )
        add(
          "donneur_id",
          "Saisissez un numéro de compte, un code de réservation ou un QR valide.",
        );
      if (kind === "examen") {
        const ranges = {
          tension_systolique: [70, 250, "Tension systolique entre 70 et 250."],
          tension_diastolique: [
            40,
            150,
            "Tension diastolique entre 40 et 150.",
          ],
          pouls: [30, 200, "Pouls entre 30 et 200."],
          temperature_c: [34, 42, "Température entre 34 et 42 °C."],
          hemoglobine_g_dl: [5, 25, "Hémoglobine entre 5 et 25 g/dL."],
          poids_kg: [25, 250, "Poids entre 25 et 250 kg."],
        };
        for (const [name, [min, max, msg]] of Object.entries(ranges)) {
          const v = value(name);
          if (!v) {
            if (value("decision") !== "EN_ATTENTE")
              add(
                name,
                "Remplissez cette mesure avant de choisir Apte ou Ajourné.",
              );
          } else if (
            Number.isNaN(Number(v)) ||
            Number(v) < min ||
            Number(v) > max
          ) {
            add(name, msg);
          }
        }
        if (
          value("tension_systolique") &&
          value("tension_diastolique") &&
          Number(value("tension_diastolique")) >=
            Number(value("tension_systolique"))
        ) {
          add(
            "tension_diastolique",
            "La tension diastolique doit être inférieure à la tension systolique.",
          );
        }
      }
      if (kind === "resultat") {
        const statut = value("statut");
        const suivi = value("statut_prochain_don");
        const tests = ["vih", "vhb", "vhc", "syphilis"].map((k) => value(k));
        if (statut === "VALIDE") {
          if (!value("groupe_confirme"))
            add("groupe_confirme", "Sélectionnez le groupe sanguin confirmé.");
          if (tests.some((t) => t !== "NON_REACTIF"))
            add(
              "statut",
              "La validation publique exige quatre dépistages non réactifs (aucune infection).",
            );
        }
        if (suivi === "AUTORISE") {
          if (statut !== "VALIDE")
            add(
              "statut_prochain_don",
              "Un avis favorable exige des résultats validés.",
            );
          const pDate = value("prochain_don_le");
          const maxN = addYears(5);
          if (
            !pDate ||
            !parseRealDate(pDate) ||
            pDate < todayIso ||
            pDate > maxN
          )
            add(
              "prochain_don_le",
              `Date du prochain don invalide (entre aujourd’hui et ${maxN}).`,
            );
        }
      }
      if (kind === "etablissement") {
        if (value("nom").length < 3 || value("nom").length > 160)
          add("nom", "Nom d’établissement invalide (3 à 160 caractères).");
        if (value("ville").length < 2 || value("ville").length > 100)
          add("ville", "Ville invalide (2 à 100 caractères).");
        if (value("adresse").length < 5 || value("adresse").length > 255)
          add("adresse", "Adresse invalide (5 à 255 caractères).");
        if (
          value("telephone") &&
          !/^(?:\+216\s?)?[0-9]{8}$/.test(value("telephone"))
        )
          add("telephone", "Saisissez exactement 8 chiffres après +216.");
        if (
          value("email") &&
          !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value("email"))
        )
          add("email", "Adresse e-mail invalide.");
      }
      if (kind === "service-medical") {
        if (!value("etablissement_id"))
          add("etablissement_id", "Sélectionnez un établissement.");
        if (value("nom").length < 3)
          add("nom", "Nom du service invalide (3 caractères min.).");
        if (value("specialite").length < 2)
          add("specialite", "Précisez la spécialité.");
        if (
          value("telephone") &&
          !/^(?:\+216\s?)?[0-9]{8}$/.test(value("telephone"))
        )
          add("telephone", "Saisissez exactement 8 chiffres après +216.");
      }
      if (kind === "praticien") {
        if (value("nom").length < 2) add("nom", "Nom du praticien invalide.");
        if (value("prenom").length < 2)
          add("prenom", "Prénom du praticien invalide.");
        if (value("specialite").length < 2)
          add("specialite", "Spécialité requise.");
        if (
          value("telephone") &&
          !/^(?:\+216\s?)?[0-9]{8}$/.test(value("telephone"))
        )
          add("telephone", "Saisissez exactement 8 chiffres après +216.");
        if (
          value("email") &&
          !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value("email"))
        )
          add("email", "Adresse e-mail invalide.");
      }
      if (kind === "rendez-vous") {
        if (!value("id_praticien"))
          add("id_praticien", "Sélectionnez un praticien.");
        const dr = value("date_rendezvous");
        const isEditRdv = !!(value("id") && Number(value("id")) > 0);
        const maxR = addYears(1);
        if (
          !parseRealDate(dr) ||
          (!isEditRdv && dr < todayIso) ||
          dr < "2020-01-01" ||
          dr > maxR
        )
          add(
            "date_rendezvous",
            `Date de rendez-vous invalide (jusqu’au ${maxR}).`,
          );
        if (
          !/^(?:0[7-9]|1[0-9]|20):[0-5][0-9](?::00)?$|^21:00(?::00)?$/.test(
            value("heure_rendezvous"),
          )
        )
          add(
            "heure_rendezvous",
            "Choisissez un horaire entre 07:00 et 21:00.",
          );
        if (
          value("patient_telephone") &&
          !/^(?:\+216\s?)?[0-9]{8}$/.test(value("patient_telephone"))
        )
          add(
            "patient_telephone",
            "Saisissez exactement 8 chiffres après +216.",
          );
        if (value("motif").length < 4)
          add("motif", "Précisez le motif (4 caractères minimum).");
      }
      if (kind === "medicament") {
        if (value("name").length < 2)
          add("name", "Nom du médicament requis (2 caractères min.).");
        if (value("form").length < 2)
          add("form", "Indiquez la forme (Comprimé, Sirop…).");
      }
      if (kind === "garde") {
        if (!value("etablissement_id"))
          add("etablissement_id", "Sélectionnez une pharmacie.");
        const sd = value("start_date"),
          ed = value("end_date");
        const dtS = parseRealDate(sd),
          dtE = parseRealDate(ed);
        const isEditG = !!(value("id") && Number(value("id")) > 0);
        const maxG = addYears(1);
        if (
          !dtS ||
          (!isEditG && sd < todayIso) ||
          sd < "2020-01-01" ||
          sd > maxG
        )
          add("start_date", `Date de début invalide (jusqu’au ${maxG}).`);
        if (!dtE || ed < sd || ed > maxG)
          add(
            "end_date",
            `Date de fin invalide (après début, jusqu’au ${maxG}).`,
          );
        else if (dtS && dtE - dtS > 60 * 86400000)
          add("end_date", "Une garde ne peut pas dépasser 60 jours.");
      }
      if (kind === "stock") {
        const qty = Number(value("quantity"));
        if (
          value("quantity") === "" ||
          Number.isNaN(qty) ||
          qty < 0 ||
          qty > 10000
        )
          add("quantity", "Quantité invalide (0 à 10 000).");
      }
      if (kind === "analyse") {
        if (value("nom").length < 3)
          add("nom", "Nom de l’analyse requis (3 caractères min.).");
        if (value("description").length < 4)
          add("description", "Description requise (4 caractères min.).");
        const pr = Number(value("prix"));
        if (Number.isNaN(pr) || pr < 0.5 || pr > 10000)
          add("prix", "Prix invalide (entre 0,5 et 10 000 DT).");
        const dl = Number(value("delai_heures"));
        if (Number.isNaN(dl) || dl < 1 || dl > 720)
          add("delai_heures", "Délai invalide (entre 1 et 720 heures).");
      }
      if (kind === "demande-analyse") {
        if (!value("id_analyse"))
          add("id_analyse", "Sélectionnez une analyse.");
        const ds = value("date_souhaitee"),
          maxD = addYears(1);
        if (!parseRealDate(ds) || ds < todayIso || ds > maxD)
          add(
            "date_souhaitee",
            `Date invalide (entre aujourd’hui et ${maxD}).`,
          );
        if (
          !/^(?:0[6-9]|1[0-9]|20):[0-5][0-9]$|^21:00$/.test(
            value("heure_souhaitee"),
          )
        )
          add(
            "heure_souhaitee",
            "Saisissez une heure réaliste entre 06:00 et 21:00.",
          );
        if (
          field("a_domicile")?.checked &&
          (value("adresse_domicile").length < 5 ||
            value("adresse_domicile").length > 255)
        ) {
          add(
            "adresse_domicile",
            "Indiquez une adresse de prélèvement de 5 à 255 caractères.",
          );
        }
      }
      if (kind === "compte-rendu") {
        if (!value("id_analyse") && !value("demande_id"))
          add(
            "id_analyse",
            "Sélectionnez une analyse ou une demande associée.",
          );
        if (
          !value("utilisateur_id") &&
          !value("demande_id") &&
          value("nom_patient").length < 3
        )
          add(
            "nom_patient",
            "Indiquez le patient (3 caractères min.) ou choisissez un compte.",
          );
        const dp = value("date_prelevement"),
          minP = addYears(-5);
        if (!parseRealDate(dp) || dp < minP || dp > todayIso)
          add(
            "date_prelevement",
            `Date de prélèvement invalide (entre ${minP} et aujourd’hui).`,
          );
        if (value("resultat").length < 3)
          add("resultat", "Saisissez le résultat de l’analyse.");
      }
      if (errors.length) {
        event.preventDefault();
        for (const [input, message] of errors) {
          const p = document.createElement("span");
          p.className = "field-error";
          p.textContent = message;
          const wrap =
            input.closest(
              ".password-input-wrap,.phone-input-wrap,.checkbox-line",
            ) || input;
          wrap.after(p);
        }
        const firstInput = errors[0][0];
        const firstWrap = firstInput.closest(".phone-input-wrap");
        (firstWrap?.querySelector('input[type="tel"]') || firstInput).focus();
      }
    });
  }
  const openConfirmModal = (message, onConfirm) => {
    let modal = document.getElementById("bloodlink-confirm-modal");
    if (!modal) {
      modal = document.createElement("div");
      modal.id = "bloodlink-confirm-modal";
      modal.className = "modal-backdrop";
      modal.innerHTML = `
        <div class="modal-card modal-card-sm" role="dialog" aria-modal="true" aria-labelledby="bl-confirm-title">
          <header class="modal-header">
            <div><span class="eyebrow">CONFIRMATION</span><h3 id="bl-confirm-title">Action requise</h3></div>
            <button type="button" class="modal-close" data-bl-cancel aria-label="Fermer">✕</button>
          </header>
          <p class="muted" id="bl-confirm-msg" style="margin:0 0 18px"></p>
          <div class="modal-footer">
            <button type="button" class="button button-quiet" data-bl-cancel>Annuler</button>
            <button type="button" class="button button-danger" data-bl-ok>Confirmer</button>
          </div>
        </div>`;
      document.body.appendChild(modal);
    }
    const msgEl = modal.querySelector("#bl-confirm-msg");
    if (msgEl) msgEl.textContent = message;
    modal.hidden = false;
    document.body.style.overflow = "hidden";
    const close = () => {
      modal.hidden = true;
      document.body.style.overflow = "";
    };
    const okBtn = modal.querySelector("[data-bl-ok]");
    const cancels = modal.querySelectorAll("[data-bl-cancel]");
    const newOk = okBtn.cloneNode(true);
    okBtn.replaceWith(newOk);
    newOk.addEventListener("click", () => {
      close();
      onConfirm();
    });
    cancels.forEach((btn) => {
      const nb = btn.cloneNode(true);
      btn.replaceWith(nb);
      nb.addEventListener("click", close);
    });
    modal.onclick = (ev) => {
      if (ev.target === modal) close();
    };
    newOk.focus();
  };
  for (const form of document.querySelectorAll("form[data-confirm]")) {
    if (form.dataset.confirmBound) continue;
    form.dataset.confirmBound = "1";
    form.addEventListener("submit", (e) => {
      if (form.dataset.confirmAccepted === "1") {
        delete form.dataset.confirmAccepted;
        return;
      }
      e.preventDefault();
      e.stopImmediatePropagation();
      openConfirmModal(form.dataset.confirm, () => {
        form.dataset.confirmAccepted = "1";
        form.requestSubmit();
      });
    });
  }
};
document.addEventListener("DOMContentLoaded", window.bloodlinkInitValidation);
