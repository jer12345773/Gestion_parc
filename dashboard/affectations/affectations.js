let allAffectations = [];
let equipementsMeta = [];
let employesMeta = [];
let servicesMeta = [];
let currentPage = 1;
let searchTerm = "";
let statutFilter = "";
let currentAbortController = null;
const ITEMS_PER_PAGE = 5;

document.addEventListener('DOMContentLoaded', function () {
  chargerMeta();
  chargerAffectations();

  document.getElementById('openAddModalBtn').addEventListener('click', ouvrirModalAjout);
  document.getElementById('closeAddModalBtn').addEventListener('click', () => fermerModal('addModalOverlay'));
  document.getElementById('closeTerminerModalBtn').addEventListener('click', () => fermerModal('terminerModalOverlay'));

  ['addModalOverlay', 'terminerModalOverlay'].forEach(id => {
    document.getElementById(id).addEventListener('click', function (e) {
      if (e.target === this) fermerModal(id);
    });
  });

  document.getElementById('addForm').addEventListener('submit', creerAffectation);
  document.getElementById('terminerForm').addEventListener('submit', terminerAffectation);

  const addServiceSelect = document.getElementById('addService');
  if (addServiceSelect) {
    addServiceSelect.addEventListener('change', function () {
      remplirEmployesParService(this.value);
    });
  }

  let t;
  document.getElementById('searchInput').addEventListener('input', function () {
    clearTimeout(t);
    t = setTimeout(() => { searchTerm = this.value; currentPage = 1; chargerAffectations(); }, 300);
  });

  document.getElementById('filterStatut').addEventListener('change', function () {
    statutFilter = this.value;
    currentPage = 1;
    chargerAffectations();
  });

  const params = new URLSearchParams(window.location.search);
  if (params.get('action') === 'nouveau') {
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

async function chargerMeta() {
  try {
    const res = await fetch('affectations_api.php?action=meta');
    const data = await res.json();
    if (!data.success) return;
    equipementsMeta = data.equipements;
    employesMeta = data.employes;
    servicesMeta = data.services || [];

    document.getElementById('addEquipement').innerHTML =
      '<option value="">-- Choisir un équipement --</option>' +
      equipementsMeta.map(e => `<option value="${e.idEquipement}" data-service="${e.idService || ''}">${escapeHtml(e.marque + ' ' + e.modele)}</option>`).join('');

    const addServiceSelect = document.getElementById('addService');
    if (addServiceSelect) {
      addServiceSelect.innerHTML =
        '<option value="">-- Ne pas changer --</option>' +
        servicesMeta.map(s => `<option value="${s.idService}">${escapeHtml(s.nom)}</option>`).join('');
    }

    document.getElementById('addEmploye').innerHTML =
      '<option value="">-- Choisir un employé --</option>' +
      employesMeta.map(e => `<option value="${e.matricule}" data-service="${e.idService || ''}">${escapeHtml(e.prenom + ' ' + e.nom)} (${escapeHtml(e.matricule)})</option>`).join('');
  } catch (err) { console.error(err); }
}

function remplirEmployesParService(idService) {
  const select = document.getElementById('addEmploye');
  const liste = idService
    ? employesMeta.filter(e => String(e.idService) === String(idService))
    : employesMeta;

  select.innerHTML =
    '<option value="">-- Choisir un employé --</option>' +
    liste.map(e => `<option value="${e.matricule}">${escapeHtml(e.prenom + ' ' + e.nom)} (${escapeHtml(e.matricule)})</option>`).join('');
}

async function chargerAffectations() {
  const tbody = document.getElementById('affectationsTableBody');
  tbody.innerHTML = '<tr><td colspan="7" class="loading">Chargement...</td></tr>';

  if (currentAbortController) currentAbortController.abort();
  currentAbortController = new AbortController();

  const params = new URLSearchParams({ action: 'list', page: currentPage, limit: ITEMS_PER_PAGE });
  if (searchTerm) params.set('recherche', searchTerm);
  if (statutFilter) params.set('statut', statutFilter);

  try {
    const res = await fetch('affectations_api.php?' + params.toString(), { signal: currentAbortController.signal });
    const data = await res.json();

    if (!data.success) {
      tbody.innerHTML = `<tr><td colspan="7" class="empty-row">${data.message}</td></tr>`;
      return;
    }

    if (data.affectations.length === 0) {
      tbody.innerHTML = '<tr><td colspan="7" class="empty-row">Aucune affectation trouvée.</td></tr>';
      renderPagination(0, 0);
      return;
    }

    tbody.innerHTML = data.affectations.map(a => renderRow(a)).join('');
    attacherActions();
    renderPagination(data.total, data.page);
    afficherResume(data.stats);

  } catch (err) {
    if (err.name === 'AbortError') return;
    tbody.innerHTML = '<tr><td colspan="7" class="empty-row">Erreur de chargement.</td></tr>';
  }
}

function renderRow(a) {
  const statutClass = 'statut-' + a.statut.replace('é', 'e');
  const retour = a.dateRetour ? escapeHtml(a.dateRetour) : '<span class="retour-vide">En cours</span>';

  let actionBtn = '';
  if (a.statut === 'Active') {
    actionBtn = `<button class="action-btn action-terminer" data-id="${a.idAffectation}" title="Terminer"><i class="bi bi-check2-circle"></i></button>`;
  } else {
    actionBtn = `<button class="action-btn action-delete" data-id="${a.idAffectation}" title="Supprimer"><i class="bi bi-trash"></i></button>`;
  }

  return `
    <tr>
      <td>#${a.idAffectation}</td>
      <td>${escapeHtml(a.equipementNom)}</td>
      <td>${escapeHtml(a.employeNom)}</td>
      <td>${escapeHtml(a.dateAffectation)}</td>
      <td>${retour}</td>
      <td><span class="statut-badge ${statutClass}">${escapeHtml(a.statut)}</span></td>
      <td><div class="actions-cell">${actionBtn}</div></td>
    </tr>
  `;
}


function attacherActions() {
  document.querySelectorAll('.action-terminer').forEach(b => b.addEventListener('click', () => ouvrirTerminer(b.dataset.id)));
  document.querySelectorAll('.action-delete').forEach(b => b.addEventListener('click', () => supprimerAffectation(b.dataset.id)));
}


function afficherResume(stats) {
  document.getElementById('statTotal').textContent = stats.total;
  document.getElementById('statActives').textContent = stats.actives;
  document.getElementById('statTerminees').textContent = stats.terminees;
  document.getElementById('statEquipAffectes').textContent = stats.equipementsAffectes;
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
      chargerAffectations();
    });
  });
}

function ouvrirModalAjout() {
  document.getElementById('addForm').reset();
  document.getElementById('addError').textContent = '';
  document.getElementById('addDate').value = new Date().toISOString().split('T')[0];
  remplirEmployesParService(null);
  document.getElementById('addModalOverlay').classList.add('open');
}

async function creerAffectation(e) {
  e.preventDefault();
  const formData = new FormData(e.target);
  const payload = Object.fromEntries(formData.entries());

  try {
    const res = await fetch('affectations_api.php', {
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
    chargerAffectations();
  } catch (err) {
    document.getElementById('addError').textContent = "Erreur de communication avec le serveur.";
  }
}

function ouvrirTerminer(id) {
  document.getElementById('terminerForm').reset();
  document.getElementById('terminerId').value = id;
  document.getElementById('terminerError').textContent = '';
  document.getElementById('terminerDate').value = new Date().toISOString().split('T')[0];
  document.getElementById('terminerModalOverlay').classList.add('open');
}

async function terminerAffectation(e) {
  e.preventDefault();
  const formData = new FormData(e.target);
  const payload = Object.fromEntries(formData.entries());

  try {
    const res = await fetch('affectations_api.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ ...payload, action: 'terminer' })
    });
    const data = await res.json();
    if (!data.success) {
      document.getElementById('terminerError').textContent = data.message;
      return;
    }
    fermerModal('terminerModalOverlay');
    chargerAffectations();
  } catch (err) {
    document.getElementById('terminerError').textContent = "Erreur de communication avec le serveur.";
  }
}

function escapeHtml(str) {
  const div = document.createElement('div');
  div.textContent = str ?? '';
  return div.innerHTML;
}


async function supprimerAffectation(id) {
  if (!confirm('Supprimer définitivement cette affectation terminée ?')) return;
  try {
    const res = await fetch('affectations_api.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'delete', idAffectation: id })
    });
    const data = await res.json();
    if (!data.success) { alert(data.message); return; }
    chargerAffectations();
  } catch (err) {
    alert("Erreur de communication avec le serveur.");
  }
}
