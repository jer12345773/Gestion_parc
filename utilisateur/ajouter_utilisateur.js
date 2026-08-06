// Charge la liste des services au démarrage (appel GET à l'API PHP)
window.addEventListener('DOMContentLoaded', async function () {
  try {
    const res = await fetch('ajouter_utilisateur.php?action=services');
    const data = await res.json();

    if (data.success) {
      const select = document.getElementById('idService');
      select.innerHTML = '<option value="">-- Choisir un service --</option>';
      data.services.forEach(function (s) {
        const option = document.createElement('option');
        option.value = s.idService;
        option.textContent = s.nom;
        select.appendChild(option);
      });
    } else {
      showMessage(data.message || "Accès refusé.", false);
    }
  } catch (err) {
    showMessage("Impossible de charger les services.", false);
  }
});

// Affiche/masque les champs selon le rôle choisi
document.getElementById('role').addEventListener('change', function () {
  const role = this.value;
  document.getElementById('serviceField').style.display =
    (role === 'employe' || role === 'responsable') ? 'block' : 'none';
  document.getElementById('matriculeField').style.display =
    (role === 'employe') ? 'block' : 'none';
});

// Envoi du formulaire en POST via fetch (au lieu d'un envoi HTML classique)
document.getElementById('userForm').addEventListener('submit', async function (e) {
  e.preventDefault();

  const formData = new FormData(this);
  const payload = Object.fromEntries(formData.entries());

  try {
    const res = await fetch('ajouter_utilisateur.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    const data = await res.json();

    showMessage(data.message, data.success);

    if (data.success) {
      document.getElementById('userForm').reset();
      document.getElementById('serviceField').style.display = 'none';
      document.getElementById('matriculeField').style.display = 'none';
    }
  } catch (err) {
    showMessage("Erreur de communication avec le serveur.", false);
  }
});

function showMessage(text, success) {
  const banner = document.getElementById('messageBanner');
  banner.textContent = text;
  banner.style.color = success ? '#155724' : '#d93025';
  banner.style.background = success ? '#d4edda' : '#fdecea';
  banner.style.display = 'block';
}
