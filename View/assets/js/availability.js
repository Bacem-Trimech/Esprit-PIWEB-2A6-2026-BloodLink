document.addEventListener('DOMContentLoaded', () => {
  const practitioner = document.getElementById('rdv-praticien');
  const date = document.getElementById('rdv-date');
  const time = document.getElementById('rdv-heure');
  const message = document.getElementById('rdv-disponibilite-message');

  if (!practitioner || !date || !time || !message) return;

  const showMessage = (text, disabled = true) => {
    time.innerHTML = '';
    const option = document.createElement('option');
    option.value = '';
    option.textContent = text;
    time.appendChild(option);
    time.disabled = disabled;
    message.textContent = text;
  };

  const loadSlots = async () => {
    const practitionerId = practitioner.value;
    const selectedDate = date.value;

    if (!practitionerId || !selectedDate) {
      showMessage('Choisissez un praticien et une date pour voir les créneaux.');
      return;
    }

    showMessage('Chargement des créneaux...');
    try {
      const url = new URL(time.dataset.availabilityUrl, window.location.href);
      url.searchParams.set('id_praticien', practitionerId);
      url.searchParams.set('date', selectedDate);

      const response = await fetch(url, { headers: { 'Accept': 'application/json' } });
      if (!response.ok) throw new Error('Erreur serveur');
      const result = await response.json();

      time.innerHTML = '';
      if (!result.ok || !Array.isArray(result.creneaux) || result.creneaux.length === 0) {
        showMessage(result.message || 'Aucun créneau disponible.');
        return;
      }

      const placeholder = document.createElement('option');
      placeholder.value = '';
      placeholder.textContent = '— Choisir un horaire —';
      time.appendChild(placeholder);

      result.creneaux.forEach((slot) => {
        const option = document.createElement('option');
        option.value = slot;
        option.textContent = slot;
        time.appendChild(option);
      });

      time.disabled = false;
      message.textContent = result.message;
    } catch (error) {
      showMessage('Impossible de charger les créneaux. Réessayez.');
    }
  };

  practitioner.addEventListener('change', loadSlots);
  date.addEventListener('change', loadSlots);
  if (practitioner.value && date.value) loadSlots();
});
