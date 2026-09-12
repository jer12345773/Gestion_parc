let allEmployes = [];
let servicesMeta = [];
let searchTerm = "";
let serviceFilter = "";
let statutFilter = "";
let currentPage = 1;
const ITEMS_PER_PAGE = 10;

document.addEventListener('DOMContentLoaded', function () {
  if (window.userRole === 'administrateur') chargerServices();
  chargerEmployes();
  const openBtn = document.getElementById('openAddEmployeModalBtn');
  if (openBtn) openBtn.addEventListener('click', ouvrirModalAjoutEmploye);

  const closeBtn = document.getElementById('closeAddEmployeModalBtn');
  if (closeBtn) closeBtn.addEventListener('click', () => fermerModal('addEmployeModalOverlay'));

  const overlay = document.getElementById('addEmployeModalOverlay');
  if (overlay) overlay.addEventListener('click', function (e) {
    if (e.target === this) fermerModal('addEmployeModalOverlay');
  });

  const addEmployeForm = document.getElementById('addEmployeForm');
  if (addEmployeForm) addEmployeForm.addEventListener('submit', creerEmploye);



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

  const filterSvc = document.getElementById('filterService');
  if (filterSvc) filterSvc.addEventListener('change', function () {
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
    const res = await fetch('employes_api.php?action=services');
    const data = await res.json();
    if (!data.success) return;
    servicesMeta = data.services;

    const filterSvc = document.getElementById('filterService');
    if (filterSvc) servicesMeta.forEach(s => filterSvc.insertAdjacentHTML('beforeend', `<option value="${s.idService}">${escapeHtml(s.nom)}</option>`));

    const editSvc = document.getElementById('editService');
    if (editSvc) editSvc.innerHTML = servicesMeta.map(s => `<option value="${s.idService}">${escapeHtml(s.nom)}</option>`).join('');

    const addEmpSvc = document.getElementById('addEmpService');
    if (addEmpSvc) addEmpSvc.innerHTML = servicesMeta.map(s => `<option value="${s.idService}">${escapeHtml(s.nom)}</option>`).join('');
  } catch (err) { console.error(err); }
}


async function chargerEmployes() {
  const colspan = window.userRole === 'administrateur' ? 9 : 8;
  const tbody = document.getElementById('employesTableBody');
  tbody.innerHTML = `<tr><td colspan="${colspan}" class="loading">Chargement...</td></tr>`;

  try {
    const res = await fetch('employes_api.php?action=list');
    const data = await res.json();
    if (!data.success) {
      tbody.innerHTML = `<tr><td colspan="${colspan}" class="empty-row">${data.message}</td></tr>`;
      return;
    }
    allEmployes = data.employes;
    afficherResume(data.employes);
    afficherTableau();
  } catch (err) {
    tbody.innerHTML = `<tr><td colspan="${colspan}" class="empty-row">Erreur de chargement.</td></tr>`;
  }
}

function getListeFiltree() {
  let liste = allEmployes;
  if (serviceFilter) liste = liste.filter(e => String(e.idService) === String(serviceFilter));
  if (statutFilter) liste = liste.filter(e => e.statut === statutFilter);
  if (searchTerm) {
    liste = liste.filter(e =>
      e.nom.toLowerCase().includes(searchTerm) ||
      e.prenom.toLowerCase().includes(searchTerm) ||
      e.matricule.toLowerCase().includes(searchTerm) ||
      e.email.toLowerCase().includes(searchTerm)
    );
  }
  return liste;
}

function afficherTableau() {
  const colspan = window.userRole === 'administrateur' ? 9 : 8;
  const tbody = document.getElementById('employesTableBody');
  const listeComplete = getListeFiltree();

  if (listeComplete.length === 0) {
    tbody.innerHTML = `<tr><td colspan="${colspan}" class="empty-row">Aucun employé trouvé.</td></tr>`;
    renderPagination(0);
    return;
  }

  const totalPages = Math.ceil(listeComplete.length / ITEMS_PER_PAGE);
  if (currentPage > totalPages) currentPage = totalPages;

  const start = (currentPage - 1) * ITEMS_PER_PAGE;
  const liste = listeComplete.slice(start, start + ITEMS_PER_PAGE);

  const serviceCol = window.userRole === 'administrateur';

  tbody.innerHTML = liste.map(e => `
    <tr>
      <td class="matricule-cell">${escapeHtml(e.matricule)}</td>
      <td>${escapeHtml(e.nom)}</td>
      <td>${escapeHtml(e.prenom)}</td>
      <td>${escapeHtml(e.email)}</td>
      <td>${escapeHtml(e.telephone || '—')}</td>
      ${serviceCol ? `<td>${escapeHtml(e.serviceNom || '—')}</td>` : ''}
      <td><span class="statut-badge statut-${e.statut}">${escapeHtml(e.statut)}</span></td>
      <td><span class="count-badge ${e.nbEquipements == 0 ? 'zero' : ''}">${e.nbEquipements}</span></td>
      <td>
        <div class="actions-cell">
          <button class="action-btn action-view" data-id="${e.matricule}" title="Voir"><i class="bi bi-eye"></i></button>
          <button class="action-btn action-edit" data-id="${e.matricule}" title="Modifier"><i class="bi bi-pencil"></i></button>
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

function afficherResume(employes) {
  document.getElementById('statTotal').textContent = employes.length;
  document.getElementById('statActifs').textContent = employes.filter(e => e.statut === 'Actif').length;
  document.getElementById('statInactifs').textContent = employes.filter(e => e.statut === 'Inactif').length;
  document.getElementById('statAvecEquip').textContent = employes.filter(e => e.nbEquipements > 0).length;
}

async function ouvrirDetails(matricule) {
  document.getElementById('detailsModalOverlay').classList.add('open');
  document.getElementById('detailsContent').innerHTML = '<p class="loading">Chargement...</p>';

  try {
    const res = await fetch('employes_api.php?action=details&matricule=' + encodeURIComponent(matricule));
    const data = await res.json();
    if (!data.success) {
      document.getElementById('detailsContent').innerHTML = `<p class="empty-row">${data.message}</p>`;
      return;
    }
    const e = data.employe;
    document.getElementById('detailsTitle').textContent = e.prenom + ' ' + e.nom;

    const equipHtml = data.equipements.length
      ? data.equipements.map(eq => `<li><span>${escapeHtml(eq.marque + ' ' + eq.modele)}</span><span>${escapeHtml(eq.etat)}</span></li>`).join('')
      : '<p class="history-empty">Aucun équipement affecté.</p>';

    const pannesHtml = data.pannes.length
      ? data.pannes.map(p => `<li><span>${escapeHtml(p.description)}</span><span>${escapeHtml(p.dateDeclaration)} — ${escapeHtml(p.statut)}</span></li>`).join('')
      : '<p class="history-empty">Aucune panne signalée.</p>';

    document.getElementById('detailsContent').innerHTML = `
      <div class="details-grid">
        <div class="details-item"><span>Matricule</span><span>${escapeHtml(e.matricule)}</span></div>
        <div class="details-item"><span>Email</span><span>${escapeHtml(e.email)}</span></div>
        <div class="details-item"><span>Téléphone</span><span>${escapeHtml(e.telephone || '—')}</span></div>
        <div class="details-item"><span>Service</span><span>${escapeHtml(e.serviceNom || '—')}</span></div>
        <div class="details-item"><span>Statut</span><span>${escapeHtml(e.statut)}</span></div>
      </div>
      <div class="details-section-title">Équipements affectés</div>
      <ul class="history-list">${equipHtml}</ul>
      <div class="details-section-title">Historique des pannes</div>
      <ul class="history-list">${pannesHtml}</ul>
    `;
  } catch (err) {
    document.getElementById('detailsContent').innerHTML = '<p class="empty-row">Erreur de chargement.</p>';
  }
}

function ouvrirModification(matricule) {
  const e = allEmployes.find(x => x.matricule === matricule);
  if (!e) return;
  document.getElementById('editError').textContent = '';
  document.getElementById('editMatricule').value = e.matricule;
  document.getElementById('editNom').value = e.nom;
  document.getElementById('editPrenom').value = e.prenom;
  document.getElementById('editEmail').value = e.email;
  document.getElementById('editTelephone').value = e.telephone || '';
  document.getElementById('editStatut').value = e.statut;
  const svc = document.getElementById('editService');
  if (svc) svc.value = e.idService;
  document.getElementById('editModalOverlay').classList.add('open');
}

async function enregistrerModification(e) {
  e.preventDefault();
  const formData = new FormData(e.target);
  const payload = Object.fromEntries(formData.entries());

  try {
    const res = await fetch('employes_api.php', {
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
    chargerEmployes();
  } catch (err) {
    document.getElementById('editError').textContent = "Erreur de communication avec le serveur.";
  }
}

function escapeHtml(str) {
  const div = document.createElement('div');
  div.textContent = str ?? '';
  return div.innerHTML;
}

function ouvrirModalAjoutEmploye() {
  document.getElementById('addEmployeForm').reset();
  document.getElementById('addEmpError').textContent = '';
  document.getElementById('addEmployeModalOverlay').classList.add('open');
}

async function creerEmploye(e) {
  e.preventDefault();
  const formData = new FormData(e.target);
  const payload = Object.fromEntries(formData.entries());
  payload.role = 'employe';

  try {
    const res = await fetch('../utilisateurs/utilisateurs_api.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ ...payload, action: 'create' })
    });
    const data = await res.json();
    if (!data.success) {
      document.getElementById('addEmpError').textContent = data.message;
      return;
    }
    fermerModal('addEmployeModalOverlay');
    chargerEmployes();
  } catch (err) {
    document.getElementById('addEmpError').textContent = "Erreur de communication avec le serveur.";
  }
}