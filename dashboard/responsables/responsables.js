
let allResponsables = [];
let servicesMeta = [];
let searchTerm = "";
let serviceFilter = "";
let statutFilter = "";
let currentPage = 1;
const ITEMS_PER_PAGE = 10;

document.addEventListener('DOMContentLoaded', function () {
  chargerServices();
  chargerResponsables();

  document.getElementById('openAddModalBtn').addEventListener('click', ouvrirModalAjout);
  document.getElementById('closeAddModalBtn').addEventListener('click', () => fermerModal('addModalOverlay'));
  document.getElementById('addModalOverlay').addEventListener('click', function (e) {
    if (e.target === this) fermerModal('addModalOverlay');
  });
  document.getElementById('addForm').addEventListener('submit', creerResponsable);


  document.getElementById('closeDetailsModalBtn').addEventListener('click', () => fermerModal('detailsModalOverlay'));
  document.getElementById('closeEditModalBtn').addEventListener('click', () => fermerModal('editModalOverlay'));

  ['detailsModalOverlay', 'editModalOverlay'].forEach(id => {
    document.getElementById(id).addEventListener('click', function (e) {
      if (e.target === this) fermerModal(id);
    });
  });

  document.getElementById('editForm').addEventListener('submit', enregistrerModification);

  let t;
  document.getElementById('searchInput').addEventListener('input', function () {
    clearTimeout(t);
    t = setTimeout(() => { searchTerm = this.value.toLowerCase(); currentPage = 1; afficherTableau(); }, 250);
  });

  document.getElementById('filterService').addEventListener('change', function () {
    serviceFilter = this.value;
    currentPage = 1;
    afficherTableau();
  });

  document.getElementById('filterStatut').addEventListener('change', function () {
    statutFilter = this.value;
    currentPage = 1;
    afficherTableau();
  });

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
    const res = await fetch('responsables_api.php?action=services');
    const data = await res.json();
    if (!data.success) return;
    servicesMeta = data.services;
    const filterSvc = document.getElementById('filterService');
    servicesMeta.forEach(s => filterSvc.insertAdjacentHTML('beforeend', `<option value="${s.idService}">${escapeHtml(s.nom)}</option>`));
    document.getElementById('editService').innerHTML = servicesMeta.map(s => `<option value="${s.idService}">${escapeHtml(s.nom)}</option>`).join('');
    const addSvc = document.getElementById('addService');
    if (addSvc) addSvc.innerHTML = servicesMeta.map(s => `<option value="${s.idService}">${escapeHtml(s.nom)}</option>`).join('');
  } catch (err) { console.error(err); }
}


async function chargerResponsables() {
  const tbody = document.getElementById('responsablesTableBody');
  tbody.innerHTML = '<tr><td colspan="9" class="loading">Chargement...</td></tr>';

  try {
    const res = await fetch('responsables_api.php?action=list');
    const data = await res.json();
    if (!data.success) {
      tbody.innerHTML = `<tr><td colspan="9" class="empty-row">${data.message}</td></tr>`;
      return;
    }
    allResponsables = data.responsables;
    afficherResume(data.responsables, data.servicesSansResponsable);
    afficherTableau();
  } catch (err) {
    tbody.innerHTML = '<tr><td colspan="9" class="empty-row">Erreur de chargement.</td></tr>';
  }
}

function getListeFiltree() {
  let liste = allResponsables;
  if (serviceFilter) liste = liste.filter(r => String(r.idService) === String(serviceFilter));
  if (statutFilter) liste = liste.filter(r => r.statut === statutFilter);
  if (searchTerm) {
    liste = liste.filter(r =>
      r.nom.toLowerCase().includes(searchTerm) ||
      r.prenom.toLowerCase().includes(searchTerm) ||
      r.email.toLowerCase().includes(searchTerm)
    );
  }
  return liste;
}

function afficherTableau() {
  const tbody = document.getElementById('responsablesTableBody');
  const listeComplete = getListeFiltree();

  if (listeComplete.length === 0) {
    tbody.innerHTML = '<tr><td colspan="9" class="empty-row">Aucun responsable trouvé.</td></tr>';
    renderPagination(0);
    return;
  }

  const totalPages = Math.ceil(listeComplete.length / ITEMS_PER_PAGE);
  if (currentPage > totalPages) currentPage = totalPages;
  const start = (currentPage - 1) * ITEMS_PER_PAGE;
  const liste = listeComplete.slice(start, start + ITEMS_PER_PAGE);

  tbody.innerHTML = liste.map(r => `
    <tr>
      <td>#${r.idUtilisateur}</td>
      <td>${escapeHtml(r.nom)}</td>
      <td>${escapeHtml(r.prenom)}</td>
      <td>${escapeHtml(r.email)}</td>
      <td>${escapeHtml(r.telephone || '—')}</td>
      <td>${escapeHtml(r.serviceNom || '—')}</td>
      <td><span class="statut-badge statut-${r.statut}">${escapeHtml(r.statut)}</span></td>
      <td><span class="count-badge ${r.nbEmployes == 0 ? 'zero' : ''}">${r.nbEmployes}</span></td>
      <td>
        <div class="actions-cell">
          <button class="action-btn action-view" data-id="${r.idUtilisateur}" title="Voir"><i class="bi bi-eye"></i></button>
          <button class="action-btn action-edit" data-id="${r.idUtilisateur}" title="Modifier"><i class="bi bi-pencil"></i></button>
        </div>
      </td>
    </tr>
  `).join('');

  document.querySelectorAll('.action-view').forEach(b => b.addEventListener('click', () => ouvrirDetails(b.dataset.id)));
  document.querySelectorAll('.action-edit').forEach(b => b.addEventListener('click', () => ouvrirModification(b.dataset.id)));

  renderPagination(listeComplete.length);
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

function afficherResume(responsables, servicesSansResponsable) {
  document.getElementById('statTotal').textContent = responsables.length;
  document.getElementById('statActifs').textContent = responsables.filter(r => r.statut === 'Actif').length;
  document.getElementById('statSansResp').textContent = servicesSansResponsable;
}

async function ouvrirDetails(id) {
  document.getElementById('detailsModalOverlay').classList.add('open');
  document.getElementById('detailsContent').innerHTML = '<p class="loading">Chargement...</p>';

  try {
    const res = await fetch('responsables_api.php?action=details&id=' + id);
    const data = await res.json();
    if (!data.success) {
      document.getElementById('detailsContent').innerHTML = `<p class="empty-row">${data.message}</p>`;
      return;
    }
    const r = data.responsable;
    document.getElementById('detailsTitle').textContent = r.prenom + ' ' + r.nom;

    const employesHtml = data.employes.length
      ? data.employes.map(e => `<li><span>${escapeHtml(e.prenom + ' ' + e.nom)}</span><span>${escapeHtml(e.matricule)}</span></li>`).join('')
      : '<p class="history-empty">Aucun employé dans ce service.</p>';

    document.getElementById('detailsContent').innerHTML = `
      <div class="details-grid">
        <div class="details-item"><span>Email</span><span>${escapeHtml(r.email)}</span></div>
        <div class="details-item"><span>Téléphone</span><span>${escapeHtml(r.telephone || '—')}</span></div>
        <div class="details-item"><span>Service</span><span>${escapeHtml(r.serviceNom || '—')}</span></div>
        <div class="details-item"><span>Statut</span><span>${escapeHtml(r.statut)}</span></div>
      </div>
      <div class="details-section-title">Employés du service (${data.employes.length})</div>
      <ul class="history-list">${employesHtml}</ul>
    `;
  } catch (err) {
    document.getElementById('detailsContent').innerHTML = '<p class="empty-row">Erreur de chargement.</p>';
  }
}

function ouvrirModification(id) {
  const r = allResponsables.find(x => String(x.idUtilisateur) === String(id));
  if (!r) return;
  document.getElementById('editError').textContent = '';
  document.getElementById('editId').value = r.idUtilisateur;
  document.getElementById('editNom').value = r.nom;
  document.getElementById('editPrenom').value = r.prenom;
  document.getElementById('editEmail').value = r.email;
  document.getElementById('editTelephone').value = r.telephone || '';
  document.getElementById('editService').value = r.idService;
  document.getElementById('editStatut').value = r.statut;
  document.getElementById('editModalOverlay').classList.add('open');
}

async function enregistrerModification(e) {
  e.preventDefault();
  const formData = new FormData(e.target);
  const payload = Object.fromEntries(formData.entries());

  try {
    const res = await fetch('responsables_api.php', {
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
    chargerResponsables();
  } catch (err) {
    document.getElementById('editError').textContent = "Erreur de communication avec le serveur.";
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

async function creerResponsable(e) {
  e.preventDefault();
  const formData = new FormData(e.target);
  const payload = Object.fromEntries(formData.entries());
  payload.role = 'responsable';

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
    chargerResponsables();
  } catch (err) {
    document.getElementById('addError').textContent = "Erreur de communication avec le serveur.";
  }
}
