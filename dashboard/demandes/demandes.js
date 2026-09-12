let allDemandes = [];
let currentPage = 1;
let searchTerm = "";
let statutFilter = "";
let serviceFilter = "";
let currentAbortController = null;
const ITEMS_PER_PAGE = 5;

document.addEventListener('DOMContentLoaded', function () {
  if (window.userRole === 'administrateur') chargerServices();
  chargerDemandes();

  const openBtn = document.getElementById('openAddModalBtn');
  if (openBtn) openBtn.addEventListener('click', ouvrirModalAjout);

  const closeAdd = document.getElementById('closeAddModalBtn');
  if (closeAdd) closeAdd.addEventListener('click', () => fermerModal('addModalOverlay'));

  document.getElementById('closeDetailsModalBtn').addEventListener('click', () => fermerModal('detailsModalOverlay'));

  ['addModalOverlay', 'detailsModalOverlay'].forEach(id => {
    const overlay = document.getElementById(id);
    if (overlay) overlay.addEventListener('click', function (e) {
      if (e.target === this) fermerModal(id);
    });
  });

  const addForm = document.getElementById('addForm');
  if (addForm) addForm.addEventListener('submit', envoyerDemande);

  let t;
  document.getElementById('searchInput').addEventListener('input', function () {
    clearTimeout(t);
    t = setTimeout(() => { searchTerm = this.value; currentPage = 1; chargerDemandes(); }, 300);
  });

  document.getElementById('filterStatut').addEventListener('change', function () {
    statutFilter = this.value;
    currentPage = 1;
    chargerDemandes();
  });

  const filterSvc = document.getElementById('filterService');
  if (filterSvc) filterSvc.addEventListener('change', function () {
    serviceFilter = this.value;
    currentPage = 1;
    chargerDemandes();
  });

  const params = new URLSearchParams(window.location.search);
  if (params.get('action') === 'nouvelle' && window.userRole === 'employe') {
    ouvrirModalAjout();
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
    const res = await fetch('demandes_api.php?action=services');
    const data = await res.json();
    if (!data.success) return;
    const filterSvc = document.getElementById('filterService');
    data.services.forEach(s => filterSvc.insertAdjacentHTML('beforeend', `<option value="${s.idService}">${escapeHtml(s.nom)}</option>`));
  } catch (err) { console.error(err); }
}

async function chargerDemandes() {
  const colspan = window.userRole === 'administrateur' ? 7 : (window.userRole === 'responsable' ? 6 : 5);
  const tbody = document.getElementById('demandesTableBody');
  tbody.innerHTML = `<tr><td colspan="${colspan}" class="loading">Chargement...</td></tr>`;

  if (currentAbortController) currentAbortController.abort();
  currentAbortController = new AbortController();

  const params = new URLSearchParams({ action: 'list', page: currentPage, limit: ITEMS_PER_PAGE });
  if (searchTerm) params.set('recherche', searchTerm);
  if (statutFilter) params.set('statut', statutFilter);
  if (serviceFilter) params.set('service', serviceFilter);

  try {
    const res = await fetch('demandes_api.php?' + params.toString(), { signal: currentAbortController.signal });
    const data = await res.json();

    if (!data.success) {
      tbody.innerHTML = `<tr><td colspan="${colspan}" class="empty-row">${data.message}</td></tr>`;
      return;
    }

    allDemandes = data.demandes;

    if (data.demandes.length === 0) {
      tbody.innerHTML = `<tr><td colspan="${colspan}" class="empty-row">Aucune demande trouvée.</td></tr>`;
      renderPagination(0, 0);
    } else {
      tbody.innerHTML = data.demandes.map(d => renderRow(d)).join('');
      attacherActions();
      renderPagination(data.total, data.page);
    }

    if (data.stats) afficherResume(data.stats);

  } catch (err) {
    if (err.name === 'AbortError') return;
    tbody.innerHTML = `<tr><td colspan="${colspan}" class="empty-row">Erreur de chargement.</td></tr>`;
  }
}

function statutToClass(statut) {
  return 'statut-' + statut.replace(/\s/g, '').replace('é', 'e');
}

function renderRow(d) {
  const statutClass = statutToClass(d.statut);
  const employeCol = window.userRole !== 'employe' ? `<td>${escapeHtml(d.employeNom)}</td>` : '';
  const serviceCol = window.userRole === 'administrateur' ? `<td>${escapeHtml(d.serviceNom || '—')}</td>` : '';

  let actions = `<button class="action-btn action-view" data-id="${d.idDemande}" title="Voir"><i class="bi bi-eye"></i></button>`;
  if ((window.userRole === 'administrateur' || window.userRole === 'responsable') && d.statut !== 'traitée') {
    if (d.statut === 'Envoyée') {
      actions += `<button class="action-btn action-encours" data-id="${d.idDemande}" title="Prendre en charge"><i class="bi bi-arrow-repeat"></i></button>`;
    }
    actions += `<button class="action-btn action-traiter" data-id="${d.idDemande}" title="Marquer traitée"><i class="bi bi-check2-circle"></i></button>`;
  }

  return `
    <tr>
      <td>#${d.idDemande}</td>
      ${employeCol}
      ${serviceCol}
      <td class="description-cell" title="${escapeHtml(d.description)}">${escapeHtml(d.description)}</td>
      <td>${escapeHtml(d.dateEnvoit)}</td>
      <td><span class="statut-badge ${statutClass}">${escapeHtml(d.statut)}</span></td>
      <td><div class="actions-cell">${actions}</div></td>
    </tr>
  `;
}

function attacherActions() {
  document.querySelectorAll('.action-view').forEach(b => b.addEventListener('click', () => ouvrirDetails(b.dataset.id)));
  document.querySelectorAll('.action-encours').forEach(b => b.addEventListener('click', () => changerStatut(b.dataset.id, 'En cours de traitement')));
  document.querySelectorAll('.action-traiter').forEach(b => b.addEventListener('click', () => changerStatut(b.dataset.id, 'traitée')));
}

function afficherResume(stats) {
  const total = document.getElementById('statTotal');
  if (!total) return;
  total.textContent = stats.total;
  document.getElementById('statEnvoyees').textContent = stats.envoyees;
  document.getElementById('statEnCours').textContent = stats.enCours;
  document.getElementById('statTraitees').textContent = stats.traitees;
}

function renderPagination(total, page) {
  const container = document.getElementById('pagination');
  const totalPages = Math.ceil(total / ITEMS_PER_PAGE);
  if (totalPages <= 1) { container.innerHTML = ''; return; }

  let html = `<button ${page <= 1 ? 'disabled' : ''} data-page="${page - 1}">&laquo;</button>`;
  for (let i = 1; i <= totalPages; i++) {
    html += `<button class="${i === page ? 'active' : ''}" data-page="${i}">${i}</button>`;
  }
  html += `<button ${page >= totalPages ? 'disabled' : ''} data-page="${page + 1}">&raquo;</button>`;

  container.innerHTML = html;
  container.querySelectorAll('button[data-page]').forEach(b => {
    b.addEventListener('click', function () {
      currentPage = parseInt(this.dataset.page);
      chargerDemandes();
    });
  });
}

function ouvrirModalAjout() {
  document.getElementById('addForm').reset();
  document.getElementById('addError').textContent = '';
  document.getElementById('addModalOverlay').classList.add('open');
}

async function envoyerDemande(e) {
  e.preventDefault();
  const formData = new FormData(e.target);
  const payload = Object.fromEntries(formData.entries());

  if (!payload.description || payload.description.trim().length < 5) {
    document.getElementById('addError').textContent = "Merci de décrire votre demande (5 caractères minimum).";
    return;
  }

  try {
    const res = await fetch('demandes_api.php', {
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
    chargerDemandes();
  } catch (err) {
    document.getElementById('addError').textContent = "Erreur de communication avec le serveur.";
  }
}

async function ouvrirDetails(id) {
  const d = allDemandes.find(x => String(x.idDemande) === String(id));
  document.getElementById('detailsModalOverlay').classList.add('open');
  if (!d) {
    document.getElementById('detailsContent').innerHTML = '<p class="empty-row">Demande introuvable.</p>';
    return;
  }

  document.getElementById('detailsContent').innerHTML = `
    <div class="details-grid">
      ${window.userRole !== 'employe' ? `<div class="details-item"><span>Employé</span><span>${escapeHtml(d.employeNom)}</span></div>` : ''}
      <div class="details-item"><span>Statut</span><span>${escapeHtml(d.statut)}</span></div>
      <div class="details-item"><span>Date d'envoi</span><span>${escapeHtml(d.dateEnvoit)}</span></div>
    </div>
    <div class="details-desc">${escapeHtml(d.description)}</div>
  `;
}

async function changerStatut(id, nouveauStatut) {
  const message = nouveauStatut === 'traitée'
    ? 'Marquer cette demande comme traitée ?'
    : 'Prendre en charge cette demande ?';
  if (!confirm(message)) return;

  try {
    const res = await fetch('demandes_api.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'changer_statut', idDemande: id, statut: nouveauStatut })
    });
    const data = await res.json();
    if (!data.success) { alert(data.message); return; }
    chargerDemandes();
  } catch (err) {
    alert("Erreur de communication avec le serveur.");
  }
}

function escapeHtml(str) {
  const div = document.createElement('div');
  div.textContent = str ?? '';
  return div.innerHTML;
}
