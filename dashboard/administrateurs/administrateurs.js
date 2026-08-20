let allAdmins = [];
let searchTerm = "";

document.addEventListener('DOMContentLoaded', function () {
  chargerAdmins();

document.getElementById('openAddModalBtn').addEventListener('click', ouvrirModalAjout);
  document.getElementById('closeAddModalBtn').addEventListener('click', () => fermerModal('addModalOverlay'));
  document.getElementById('addModalOverlay').addEventListener('click', function (e) {
    if (e.target === this) fermerModal('addModalOverlay');
  });
  document.getElementById('addForm').addEventListener('submit', creerAdmin);


  document.getElementById('closeEditModalBtn').addEventListener('click', () => fermerModal('editModalOverlay'));
  document.getElementById('editModalOverlay').addEventListener('click', function (e) {
    if (e.target === this) fermerModal('editModalOverlay');
  });

  document.getElementById('editForm').addEventListener('submit', enregistrerModification);

  let t;
  document.getElementById('searchInput').addEventListener('input', function () {
    clearTimeout(t);
    t = setTimeout(() => { searchTerm = this.value.toLowerCase(); afficherTableau(); }, 250);
  });
});

function fermerModal(id) {
  document.getElementById(id).classList.remove('open');
}

async function chargerAdmins() {
  const tbody = document.getElementById('adminsTableBody');
  tbody.innerHTML = '<tr><td colspan="7" class="loading">Chargement...</td></tr>';

  try {
    const res = await fetch('administrateurs_api.php?action=list');
    const data = await res.json();
    if (!data.success) {
      tbody.innerHTML = `<tr><td colspan="7" class="empty-row">${data.message}</td></tr>`;
      return;
    }
    allAdmins = data.admins;
    afficherResume(data.admins);
    afficherTableau();
  } catch (err) {
    tbody.innerHTML = '<tr><td colspan="7" class="empty-row">Erreur de chargement.</td></tr>';
  }
}

function afficherTableau() {
  const tbody = document.getElementById('adminsTableBody');
  const liste = searchTerm
    ? allAdmins.filter(a => a.nom.toLowerCase().includes(searchTerm) || a.prenom.toLowerCase().includes(searchTerm) || a.email.toLowerCase().includes(searchTerm))
    : allAdmins;

  if (liste.length === 0) {
    tbody.innerHTML = '<tr><td colspan="7" class="empty-row">Aucun administrateur trouvé.</td></tr>';
    return;
  }

  tbody.innerHTML = liste.map(a => `
    <tr>
      <td>#${a.idUtilisateur}</td>
      <td>${escapeHtml(a.nom)}</td>
      <td>${escapeHtml(a.prenom)}</td>
      <td>${escapeHtml(a.email)}</td>
      <td>${escapeHtml(a.telephone || '—')}</td>
      <td><span class="statut-badge statut-${a.statut}">${escapeHtml(a.statut)}</span></td>
      <td>
        <div class="actions-cell">
          <button class="action-btn action-edit" data-id="${a.idUtilisateur}" title="Modifier"><i class="bi bi-pencil"></i></button>
          ${String(a.idUtilisateur) !== String(window.currentUserId) ? `<button class="action-btn action-delete" data-id="${a.idUtilisateur}" title="Supprimer"><i class="bi bi-trash"></i></button>` : ''}
        </div>
      </td>
    </tr>
  `).join('');

  document.querySelectorAll('.action-edit').forEach(b => b.addEventListener('click', () => ouvrirModification(b.dataset.id)));
  document.querySelectorAll('.action-delete').forEach(b => b.addEventListener('click', () => supprimerAdmin(b.dataset.id)));
}

function afficherResume(admins) {
  document.getElementById('statTotal').textContent = admins.length;
  document.getElementById('statActifs').textContent = admins.filter(a => a.statut === 'Actif').length;
}

function ouvrirModification(id) {
  const a = allAdmins.find(x => String(x.idUtilisateur) === String(id));
  if (!a) return;
  document.getElementById('editError').textContent = '';
  document.getElementById('editId').value = a.idUtilisateur;
  document.getElementById('editNom').value = a.nom;
  document.getElementById('editPrenom').value = a.prenom;
  document.getElementById('editEmail').value = a.email;
  document.getElementById('editTelephone').value = a.telephone || '';
  document.getElementById('editStatut').value = a.statut;
  document.getElementById('editModalOverlay').classList.add('open');
}

async function enregistrerModification(e) {
  e.preventDefault();
  const formData = new FormData(e.target);
  const payload = Object.fromEntries(formData.entries());

  try {
    const res = await fetch('administrateurs_api.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ ...payload, action: 'update' })
    });
    const data = await res.json();
    if (!data.success) {
      document.getElementById('editError').textContent = data.message;
      return;
    }
    fermerModal('editModalOverlay');
    chargerAdmins();
  } catch (err) {
    document.getElementById('editError').textContent = "Erreur de communication avec le serveur.";
  }
}

async function supprimerAdmin(id) {
  if (String(id) === String(window.currentUserId)) {
    alert("Vous ne pouvez pas supprimer votre propre compte.");
    return;
  }
  if (!confirm('Supprimer définitivement cet administrateur ?')) return;

  try {
    const res = await fetch('administrateurs_api.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'delete', idUtilisateur: id })
    });
    const data = await res.json();
    if (!data.success) { alert(data.message); return; }
    chargerAdmins();
  } catch (err) {
    alert("Erreur de communication avec le serveur.");
  }
}

function escapeHtml(str) {
  const div = document.createElement('div');
  div.textContent = str ?? '';
  return div.innerHTML;
} 



function ouvrirModalAjout() {
  document.getElementById('addForm').reset();
  document.getElementById('addError').textContent = '';
  document.getElementById('addModalOverlay').classList.add('open');
}

async function creerAdmin(e) {
  e.preventDefault();
  const formData = new FormData(e.target);
  const payload = Object.fromEntries(formData.entries());
  payload.role = 'administrateur';

  try {
    const res = await fetch('../utilisateurs/utilisateurs_api.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ ...payload, action: 'create' })
    });
    const data = await res.json();
    if (!data.success) {
      document.getElementById('addError').textContent = data.message;
      return;
    }
    fermerModal('addModalOverlay');
    chargerAdmins();
  } catch (err) {
    document.getElementById('addError').textContent = "Erreur de communication avec le serveur.";
  }
}
