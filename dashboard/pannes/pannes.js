let allPannes = [];
let currentPage = 1;
let searchTerm = "";
let statutFilter = "";
let serviceFilter = "";
let currentAbortController = null;
const ITEMS_PER_PAGE = 5;

document.addEventListener('DOMContentLoaded', function () {
  if (window.userRole === 'administrateur') chargerServices();
  chargerPannes();

  document.getElementById('closeDetailsModalBtn').addEventListener('click', () => fermerModal('detailsModalOverlay'));
  document.getElementById('detailsModalOverlay').addEventListener('click', function (e) {
    if (e.target === this) fermerModal('detailsModalOverlay');
  });

  let t;
  document.getElementById('searchInput').addEventListener('input', function () {
    clearTimeout(t);
    t = setTimeout(() => { searchTerm = this.value; currentPage = 1; chargerPannes(); }, 300);
  });

  document.getElementById('filterStatut').addEventListener('change', function () {
    statutFilter = this.value;
    currentPage = 1;
    chargerPannes();
  });

  const filterSvc = document.getElementById('filterService');
  if (filterSvc) filterSvc.addEventListener('change', function () {
    serviceFilter = this.value;
    currentPage = 1;
    chargerPannes();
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
    const res = await fetch('pannes_api.php?action=services');
    const data = await res.json();
    if (!data.success) return;
    const filterSvc = document.getElementById('filterService');
    data.services.forEach(s => filterSvc.insertAdjacentHTML('beforeend', `<option value="${s.idService}">${escapeHtml(s.nom)}</option>`));
  } catch (err) { console.error(err); }
}

async function chargerPannes() {
  const colspan = window.userRole === 'administrateur' ? 8 : (window.userRole === 'responsable' ? 7 : 6);
  const tbody = document.getElementById('pannesTableBody');
  tbody.innerHTML = `<tr><td colspan="${colspan}" class="loading">Chargement...</td></tr>`;

  if (currentAbortController) currentAbortController.abort();
  currentAbortController = new AbortController();

  const params = new URLSearchParams({ action: 'list', page: currentPage, limit: ITEMS_PER_PAGE });
  if (searchTerm) params.set('recherche', searchTerm);
  if (statutFilter) params.set('statut', statutFilter);
  if (serviceFilter) params.set('service', serviceFilter);

  try {
    const res = await fetch('pannes_api.php?' + params.toString(), { signal: currentAbortController.signal });
    const data = await res.json();

    if (!data.success) {
      tbody.innerHTML = `<tr><td colspan="${colspan}" class="empty-row">${data.message}</td></tr>`;
      return;
    }

    allPannes = data.pannes;

    if (data.pannes.length === 0) {
      tbody.innerHTML = `<tr><td colspan="${colspan}" class="empty-row">Aucune panne trouvée.</td></tr>`;
      renderPagination(0, 0);
    } else {
      tbody.innerHTML = data.pannes.map(p => renderRow(p)).join('');
      attacherActions();
      renderPagination(data.total, data.page);
    }

    if (data.stats) afficherResume(data.stats);

  } catch (err) {
    if (err.name === 'AbortError') return;
    tbody.innerHTML = `<tr><td colspan="${colspan}" class="empty-row">Erreur de chargement.</td></tr>`;
  }
}

function renderRow(p) {
  const statutClass = 'statut-' + p.statut.replace(/\s/g, '').replace('é', 'e');
  const declarantCol = window.userRole !== 'employe' ? `<td>${escapeHtml(p.employeNom)}</td>` : '';
  const serviceCol = window.userRole === 'administrateur' ? `<td>${escapeHtml(p.serviceNom || '—')}</td>` : '';

  let actions = `<button class="action-btn action-view" data-id="${p.idPanne}" title="Voir"><i class="bi bi-eye"></i></button>`;
  if ((window.userRole === 'administrateur' || window.userRole === 'responsable') && p.statut !== 'Résolue') {
    if (p.statut === 'Signalée') {
      actions += `<button class="action-btn action-encours" data-id="${p.idPanne}" title="Marquer en cours"><i class="bi bi-arrow-repeat"></i></button>`;
    }
    actions += `<button class="action-btn action-resoudre" data-id="${p.idPanne}" title="Résoudre"><i class="bi bi-check2-circle"></i></button>`;
  }

  return `
    <tr>
      <td>#${p.idPanne}</td>
      <td>${escapeHtml(p.equipementNom)}</td>
      ${declarantCol}
      ${serviceCol}
      <td class="description-cell" title="${escapeHtml(p.description)}">${escapeHtml(p.description)}</td>
      <td>${escapeHtml(p.dateDeclaration)}</td>
      <td><span class="statut-badge ${statutClass}">${escapeHtml(p.statut)}</span></td>
      <td><div class="actions-cell">${actions}</div></td>
    </tr>
  `;
}

function attacherActions() {
  document.querySelectorAll('.action-view').forEach(b => b.addEventListener('click', () => ouvrirDetails(b.dataset.id)));
  document.querySelectorAll('.action-encours').forEach(b => b.addEventListener('click', () => changerStatut(b.dataset.id, 'En cours')));
  document.querySelectorAll('.action-resoudre').forEach(b => b.addEventListener('click', () => changerStatut(b.dataset.id, 'Résolue')));
}

function afficherResume(stats) {
  const total = document.getElementById('statTotal');
  if (!total) return;
  total.textContent = stats.total;
  document.getElementById('statSignalees').textContent = stats.signalees;
  document.getElementById('statEnCours').textContent = stats.enCours;
  document.getElementById('statResolues').textContent = stats.resolues;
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
      chargerPannes();
    });
  });
}

async function ouvrirDetails(id) {
  const p = allPannes.find(x => String(x.idPanne) === String(id));
  document.getElementById('detailsModalOverlay').classList.add('open');
  if (!p) {
    document.getElementById('detailsContent').innerHTML = '<p class="empty-row">Panne introuvable.</p>';
    return;
  }

  document.getElementById('detailsContent').innerHTML = `
    <div class="details-grid">
      <div class="details-item"><span>Équipement</span><span>${escapeHtml(p.equipementNom)}</span></div>
      <div class="details-item"><span>Statut</span><span>${escapeHtml(p.statut)}</span></div>
      ${window.userRole !== 'employe' ? `<div class="details-item"><span>Déclarée par</span><span>${escapeHtml(p.employeNom)}</span></div>` : ''}
      <div class="details-item"><span>Date</span><span>${escapeHtml(p.dateDeclaration)}</span></div>
    </div>
    <div class="details-desc">${escapeHtml(p.description)}</div>
  `;
}

async function changerStatut(id, nouveauStatut) {
  const message = nouveauStatut === 'Résolue'
    ? 'Marquer cette panne comme résolue ?'
    : 'Marquer cette panne comme en cours de traitement ?';
  if (!confirm(message)) return;

  try {
    const res = await fetch('pannes_api.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'changer_statut', idPanne: id, statut: nouveauStatut })
    });
    const data = await res.json();
    if (!data.success) { alert(data.message); return; }
    chargerPannes();
  } catch (err) {
    alert("Erreur de communication avec le serveur.");
  }
}

function escapeHtml(str) {
  const div = document.createElement('div');
  div.textContent = str ?? '';
  return div.innerHTML;
}
