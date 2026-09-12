let allUsers = [];
let searchTerm = "";
let roleFilter = "";
let statutFilter = "";
let currentPage = 1;
const ITEMS_PER_PAGE = 5;


document.addEventListener('DOMContentLoaded', function () {
  chargerServices();
  chargerUtilisateurs();

  document.getElementById('openAddModalBtn').addEventListener('click', ouvrirModalAjout);
  document.getElementById('closeAddModalBtn').addEventListener('click', () => fermerModal('addModalOverlay'));
  document.getElementById('closeDetailsModalBtn').addEventListener('click', () => fermerModal('detailsModalOverlay'));
  document.getElementById('closeEditModalBtn').addEventListener('click', () => fermerModal('editModalOverlay'));

  ['addModalOverlay', 'detailsModalOverlay', 'editModalOverlay'].forEach(id => {
    document.getElementById(id).addEventListener('click', function (e) {
      if (e.target === this) fermerModal(id);
    });
  });

  document.getElementById('addRole').addEventListener('change', function () {
    const needsService = this.value === 'responsable' || this.value === 'employe';
    document.getElementById('addServiceField').style.display = needsService ? 'block' : 'none';
  });

  document.getElementById('addForm').addEventListener('submit', creerUtilisateur);
  document.getElementById('editForm').addEventListener('submit', enregistrerModification);

  let t;
  document.getElementById('searchInput').addEventListener('input', function () {
    clearTimeout(t);
    t = setTimeout(() => { searchTerm = this.value.toLowerCase(); currentPage = 1; afficherTableau(); }, 250);
  });

  document.getElementById('filterRole').addEventListener('change', function () {
    roleFilter = this.value;
    currentPage = 1;
    afficherTableau();
  });

  document.getElementById('filterStatut').addEventListener('change', function () {
    statutFilter = this.value;
    currentPage = 1;
    afficherTableau();
  });

  // Ouvre directement le formulaire d'ajout si on arrive via ?action=nouveau
   const params = new URLSearchParams(window.location.search);
  if (params.get('action') === 'nouveau') {
    const roleParam = params.get('role');
    ouvrirModalAjout(roleParam);
  }

  // Pré-remplit et lance la recherche si on arrive via la recherche globale du header
  const searchParams = new URLSearchParams(window.location.search);
  const qFromHeader = searchParams.get('q');
  if (qFromHeader) {
    const localSearchInput = document.getElementById('searchInput');
    if (localSearchInput) {
      localSearchInput.value = qFromHeader;
      localSearchInput.dispatchEvent(new Event('input'));
    }
  }
});

function fermerModal(id) {
  document.getElementById(id).classList.remove('open');
}

async function chargerServices() {
  try {
    const res = await fetch('utilisateurs_api.php?action=services');
    const data = await res.json();
    if (!data.success) return;
    servicesMeta = data.services;
    document.getElementById('addService').innerHTML =
      '<option value="">-- Choisir un service --</option>' +
      servicesMeta.map(s => `<option value="${s.idService}">${escapeHtml(s.nom)}</option>`).join('');
  } catch (err) { console.error(err); }
}

async function chargerUtilisateurs() {
  const tbody = document.getElementById('usersTableBody');
  tbody.innerHTML = '<tr><td colspan="9" class="loading">Chargement...</td></tr>';

  try {
    const res = await fetch('utilisateurs_api.php?action=list');
    const data = await res.json();
    if (!data.success) {
      tbody.innerHTML = `<tr><td colspan="9" class="empty-row">${data.message}</td></tr>`;
      return;
    }
    allUsers = data.users;
    afficherTableau();
    afficherResume(data.users);
  } catch (err) {
    tbody.innerHTML = '<tr><td colspan="9" class="empty-row">Erreur de chargement.</td></tr>';
  }
}

function afficherTableau() {
  const tbody = document.getElementById('usersTableBody');
  let liste = allUsers;

  if (roleFilter) liste = liste.filter(u => u.role === roleFilter);
  if (statutFilter) liste = liste.filter(u => u.statut === statutFilter);
  if (searchTerm) {
    liste = liste.filter(u =>
      u.nom.toLowerCase().includes(searchTerm) ||
      u.prenom.toLowerCase().includes(searchTerm) ||
      u.email.toLowerCase().includes(searchTerm)
    );
  }

  if (liste.length === 0) {
    tbody.innerHTML = '<tr><td colspan="9" class="empty-row">Aucun utilisateur trouvé.</td></tr>';
    renderPagination(0);
    return;
  }

  const totalPages = Math.ceil(liste.length / ITEMS_PER_PAGE);
  if (currentPage > totalPages) currentPage = totalPages;
  const start = (currentPage - 1) * ITEMS_PER_PAGE;
  const pageListe = liste.slice(start, start + ITEMS_PER_PAGE);

  tbody.innerHTML = pageListe.map(u => `
    <tr>
      <td>#${u.idUtilisateur}</td>
      <td>${escapeHtml(u.nom)}</td>
      <td>${escapeHtml(u.prenom)}</td>
      <td>${escapeHtml(u.email)}</td>
      <td>${escapeHtml(u.telephone || '—')}</td>
      <td><span class="role-badge role-${u.role}">${escapeHtml(capitalize(u.role))}</span></td>
      <td class="service-cell">${u.serviceNom ? escapeHtml(u.serviceNom) : '<span class="service-vide">—</span>'}</td>
      <td><span class="statut-badge statut-${u.statut}">${escapeHtml(u.statut)}</span></td>
      <td>
        <div class="actions-cell">
          <button class="action-btn action-view" data-id="${u.idUtilisateur}" title="Voir"><i class="bi bi-eye"></i></button>
          <button class="action-btn action-edit" data-id="${u.idUtilisateur}" title="Modifier"><i class="bi bi-pencil"></i></button>
          <button class="action-btn action-delete" data-id="${u.idUtilisateur}" title="Supprimer"><i class="bi bi-trash"></i></button>
        </div>
      </td>
    </tr>
  `).join('');

  document.querySelectorAll('.action-view').forEach(b => b.addEventListener('click', () => ouvrirDetails(b.dataset.id)));
  document.querySelectorAll('.action-edit').forEach(b => b.addEventListener('click', () => ouvrirModification(b.dataset.id)));
  document.querySelectorAll('.action-delete').forEach(b => b.addEventListener('click', () => supprimerUtilisateur(b.dataset.id)));

  renderPagination(liste.length);
}

function renderPagination(total) {
  const container = document.getElementById('pagination');
  const totalPages = Math.ceil(total / ITEMS_PER_PAGE);
  if (totalPages <= 1) { container.innerHTML = ''; return; }

  let html = `<button ${currentPage <= 1 ? 'disabled' : ''} data-page="${currentPage - 1}">&laquo;</button>`;
  for (let i = 1; i <= totalPages; i++) {
    html += `<button class="${i === currentPage ? 'active' : ''}" data-page="${i}">${i}</button>`;
  }
  html += `<button ${currentPage >= totalPages ? 'disabled' : ''} data-page="${currentPage + 1}">&raquo;</button>`;

  container.innerHTML = html;
  container.querySelectorAll('button[data-page]').forEach(b => {
    b.addEventListener('click', function () {
      currentPage = parseInt(this.dataset.page);
      afficherTableau();
    });
  });
}




function afficherResume(users) {
  document.getElementById('statTotal').textContent = users.length;
  document.getElementById('statAdmin').textContent = users.filter(u => u.role === 'administrateur').length;
  document.getElementById('statResp').textContent = users.filter(u => u.role === 'responsable').length;
  document.getElementById('statEmp').textContent = users.filter(u => u.role === 'employe').length;
  document.getElementById('statActifs').textContent = users.filter(u => u.statut === 'Actif').length;
}

function ouvrirModalAjout(preselectRole = null) {
  document.getElementById('addForm').reset();
  document.getElementById('addServiceField').style.display = 'none';
  document.getElementById('addError').textContent = '';

  if (preselectRole) {
    document.getElementById('addRole').value = preselectRole;
    const needsService = preselectRole === 'responsable' || preselectRole === 'employe';
    document.getElementById('addServiceField').style.display = needsService ? 'block' : 'none';
  }

  document.getElementById('addModalOverlay').classList.add('open');
}


async function creerUtilisateur(e) {
  e.preventDefault();
  const formData = new FormData(e.target);
  const payload = Object.fromEntries(formData.entries());

  if ((payload.role === 'responsable' || payload.role === 'employe') && !payload.idService) {
    document.getElementById('addError').textContent = "Veuillez choisir un service.";
    return;
  }

  try {
    const res = await fetch('utilisateurs_api.php', {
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
    chargerUtilisateurs();
  } catch (err) {
    document.getElementById('addError').textContent = "Erreur de communication avec le serveur.";
  }
}

async function ouvrirDetails(id) {
  document.getElementById('detailsModalOverlay').classList.add('open');
  document.getElementById('detailsContent').innerHTML = '<p class="loading">Chargement...</p>';

  try {
    const res = await fetch('utilisateurs_api.php?action=details&id=' + id);
    const data = await res.json();
    if (!data.success) {
      document.getElementById('detailsContent').innerHTML = `<p class="empty-row">${data.message}</p>`;
      return;
    }
    const u = data.user;
    document.getElementById('detailsTitle').textContent = u.prenom + ' ' + u.nom;

    let extra = '';
    if (u.role === 'employe') {
      extra = `
        <div class="details-item"><span>Matricule</span><span>${escapeHtml(u.matricule || '—')}</span></div>
        <div class="details-item"><span>Service</span><span>${escapeHtml(u.serviceNom || '—')}</span></div>
      `;
    } else if (u.role === 'responsable') {
      extra = `<div class="details-item"><span>Service</span><span>${escapeHtml(u.serviceNom || '—')}</span></div>`;
    }

    document.getElementById('detailsContent').innerHTML = `
      <div class="details-grid">
        <div class="details-item"><span>Email</span><span>${escapeHtml(u.email)}</span></div>
        <div class="details-item"><span>Téléphone</span><span>${escapeHtml(u.telephone || '—')}</span></div>
        <div class="details-item"><span>Rôle</span><span>${escapeHtml(capitalize(u.role))}</span></div>
        <div class="details-item"><span>Statut</span><span>${escapeHtml(u.statut)}</span></div>
        ${extra}
      </div>
    `;
  } catch (err) {
    document.getElementById('detailsContent').innerHTML = '<p class="empty-row">Erreur de chargement.</p>';
  }
}

function ouvrirModification(id) {
  const u = allUsers.find(x => String(x.idUtilisateur) === String(id));
  if (!u) return;
  document.getElementById('editError').textContent = '';
  document.getElementById('editId').value = u.idUtilisateur;
  document.getElementById('editNom').value = u.nom;
  document.getElementById('editPrenom').value = u.prenom;
  document.getElementById('editEmail').value = u.email;
  document.getElementById('editTelephone').value = u.telephone || '';
  document.getElementById('editStatut').value = u.statut;
  document.getElementById('editModalOverlay').classList.add('open');
}

async function enregistrerModification(e) {
  e.preventDefault();
  const formData = new FormData(e.target);
  const payload = Object.fromEntries(formData.entries());

  try {
    const res = await fetch('utilisateurs_api.php', {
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
    chargerUtilisateurs();
  } catch (err) {
    document.getElementById('editError').textContent = "Erreur de communication avec le serveur.";
  }
}

async function supprimerUtilisateur(id) {
  if (String(id) === String(window.currentUserId)) {
    alert("Vous ne pouvez pas supprimer votre propre compte.");
    return;
  }
  if (!confirm('Supprimer définitivement cet utilisateur ?')) return;

  try {
    const res = await fetch('utilisateurs_api.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'delete', idUtilisateur: id })
    });
    const data = await res.json();
    if (!data.success) { alert(data.message); return; }
    chargerUtilisateurs();
  } catch (err) {
    alert("Erreur de communication avec le serveur.");
  }
}

function capitalize(str) {
  return str.charAt(0).toUpperCase() + str.slice(1);
}

function escapeHtml(str) {
  const div = document.createElement('div');
  div.textContent = str ?? '';
  return div.innerHTML;
}
