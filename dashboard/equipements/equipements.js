let categoriesMeta = [];
let servicesMeta = [];
let employesMeta = [];
let currentPage = 1;
let currentFilters = {};
let currentAbortController = null;
const ITEMS_PER_PAGE = 10;

document.addEventListener('DOMContentLoaded', function () {
  chargerMeta();
  if (window.userRole !== 'employe') {
    chargerStats();
  }
  chargerTagsRepartition();
  chargerEquipements();

  const toggleBtn = document.getElementById('toggleFiltersBtn');
  if (toggleBtn) {
    toggleBtn.addEventListener('click', function () {
      const panel = document.getElementById('filtersPanel');
      panel.style.display = panel.style.display === 'none' ? 'block' : 'none';
    });
  }

  const addBtn = document.getElementById('openAddModalBtn');
  if (addBtn) addBtn.addEventListener('click', () => ouvrirModalAjout());

  document.getElementById('closeModalBtn').addEventListener('click', () => fermerModal('modalOverlay'));
  document.getElementById('closeDetailsModalBtn').addEventListener('click', () => fermerModal('detailsModalOverlay'));
  document.getElementById('closeAffecterModalBtn').addEventListener('click', () => fermerModal('affecterModalOverlay'));
  document.getElementById('closePanneModalBtn').addEventListener('click', () => fermerModal('panneModalOverlay'));

  ['modalOverlay', 'detailsModalOverlay', 'affecterModalOverlay', 'panneModalOverlay'].forEach(id => {
    document.getElementById(id).addEventListener('click', function (e) {
      if (e.target === this) fermerModal(id);
    });
  });

  document.getElementById('equipementForm').addEventListener('submit', enregistrerEquipement);
  document.getElementById('affecterForm').addEventListener('submit', envoyerAffectation);
  document.getElementById('panneForm').addEventListener('submit', envoyerPanne);

  const resetBtn = document.getElementById('resetFiltersBtn');
  if (resetBtn) resetBtn.addEventListener('click', reinitialiserFiltres);

  let searchTimeout;
  document.getElementById('searchInput').addEventListener('input', function () {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
      currentFilters.recherche = this.value;
      currentPage = 1;
      chargerEquipements();
    }, 350);
  });

  ['filterCategorie', 'filterService', 'filterEtat', 'filterDateAchat', 'filterGarantie'].forEach(id => {
    const el = document.getElementById(id);
    if (el) el.addEventListener('change', function () {
      const key = id.replace('filter', '').replace(/^./, c => c.toLowerCase());
      currentFilters[key] = this.value;
      currentPage = 1;
      chargerEquipements();
    });
  });
});

function fermerModal(id) {
  document.getElementById(id).classList.remove('open');
}

async function chargerMeta() {
  try {
    const res = await fetch('equipements_api.php?action=meta');
    const data = await res.json();
    if (!data.success) return;

    categoriesMeta = data.categories;
    servicesMeta = data.services || [];
    employesMeta = data.employes || [];

    document.getElementById('idCategorie').innerHTML = categoriesMeta.map(c => `<option value="${c.idCategorie}">${c.nom}</option>`).join('');
    const filterCat = document.getElementById('filterCategorie');
    if (filterCat) categoriesMeta.forEach(c => filterCat.insertAdjacentHTML('beforeend', `<option value="${c.idCategorie}">${c.nom}</option>`));

    const idServiceSelect = document.getElementById('idService');
    if (idServiceSelect) idServiceSelect.innerHTML = servicesMeta.map(s => `<option value="${s.idService}">${s.nom}</option>`).join('');

    const filterService = document.getElementById('filterService');
    if (filterService) servicesMeta.forEach(s => filterService.insertAdjacentHTML('beforeend', `<option value="${s.idService}">${s.nom}</option>`));

    const affecterServiceSelect = document.getElementById('affecterServiceSelect');
    if (affecterServiceSelect) affecterServiceSelect.innerHTML = servicesMeta.map(s => `<option value="${s.idService}">${s.nom}</option>`).join('');
    // affecterMatricule n'est plus rempli ici — il est rempli dynamiquement dans ouvrirAffecter()
  } catch (err) { console.error(err); }
}


async function chargerStats() {
  try {
    const res = await fetch('equipements_api.php?action=stats');
    const data = await res.json();
    if (!data.success) return;
    const total = document.getElementById('statTotal');
    if (!total) return;
    total.textContent = data.stats.total;
    document.getElementById('statDisponible').textContent = data.stats.disponible;
    document.getElementById('statService').textContent = data.stats.enService;
    document.getElementById('statPanne').textContent = data.stats.enPanne;
    document.getElementById('statReforme').textContent = data.stats.reforme;
    document.getElementById('statHorsService').textContent = data.stats.enPanne + data.stats.reforme;
  } catch (err) { console.error(err); }
}

async function chargerTagsRepartition() {
  const catWrapper = document.getElementById('categoryTags');
  const svcWrapper = document.getElementById('serviceTags');
  if (!catWrapper && !svcWrapper) return;

  try {
    const res = await fetch('equipements_api.php?action=tags');
    const data = await res.json();

    if (!data.success) {
      if (catWrapper) catWrapper.innerHTML = '<span class="tag-loading">Erreur de chargement.</span>';
      return;
    }

    if (catWrapper) {
      catWrapper.innerHTML = data.categories.length
        ? data.categories.map(t => `<span class="category-tag">${escapeHtml(t.nom)} <span class="tag-count">${t.total}</span></span>`).join('')
        : '<span class="tag-loading">Aucune catégorie.</span>';
    }

    if (svcWrapper) {
      svcWrapper.innerHTML = (data.services && data.services.length)
        ? data.services.map(t => `<span class="category-tag">${escapeHtml(t.nom)} <span class="tag-count">${t.total}</span></span>`).join('')
        : '<span class="tag-loading">Aucun service.</span>';
    }
  } catch (err) {
    if (catWrapper) catWrapper.innerHTML = '<span class="tag-loading">Erreur de chargement.</span>';
  }
}

async function chargerEquipements() {
  const tbody = document.getElementById('equipementsTableBody');
  const colspan = window.userRole === 'administrateur' ? 8 : 7;
  tbody.innerHTML = `<tr><td colspan="${colspan}" class="loading">Chargement...</td></tr>`;

  if (currentAbortController) currentAbortController.abort();
  currentAbortController = new AbortController();

  const params = new URLSearchParams({ action: 'list', page: currentPage, limit: ITEMS_PER_PAGE });
  Object.entries(currentFilters).forEach(([k, v]) => { if (v) params.set(k, v); });

  try {
    const res = await fetch('equipements_api.php?' + params.toString(), { signal: currentAbortController.signal });
    const data = await res.json();

    if (!data.success) {
      tbody.innerHTML = `<tr><td colspan="${colspan}" class="empty-row">${data.message}</td></tr>`;
      return;
    }

    if (data.equipements.length === 0) {
      tbody.innerHTML = `<tr><td colspan="${colspan}" class="empty-row">Aucun équipement trouvé.</td></tr>`;
      renderPagination(0, 0);
      return;
    }

    tbody.innerHTML = data.equipements.map(eq => renderRow(eq)).join('');
    window.currentEquipementsListe = data.equipements;
    attacherActions(data.equipements);
    renderPagination(data.total, data.page);


  } catch (err) {
    if (err.name === 'AbortError') return;
    tbody.innerHTML = `<tr><td colspan="${colspan}" class="empty-row">Erreur de chargement.</td></tr>`;
  }
}

function renderRow(eq) {
  const etatClass = 'etat-' + eq.etat.replace(/\s/g, '');
  const affecte = eq.employeNom ? escapeHtml(eq.employeNom) : '<span class="affecte-vide">Non affecté</span>';
  const serviceCol = window.userRole === 'administrateur' ? `<td>${escapeHtml(eq.serviceNom || '—')}</td>` : '';

  return `
    <tr>
      <td>#${eq.idEquipement}</td>
      <td>${escapeHtml(eq.marque)}</td>
      <td>${escapeHtml(eq.modele)}</td>
      <td>${escapeHtml(eq.categorieNom || '—')}</td>
      ${serviceCol}
      <td><span class="etat-badge ${etatClass}">${escapeHtml(eq.etat)}</span></td>
      <td>${affecte}</td>
      <td><div class="actions-cell">${renderActions(eq)}</div></td>
    </tr>
  `;
}

function renderActions(eq) {
  const role = window.userRole;
  let btns = `<button class="action-btn action-view" data-id="${eq.idEquipement}" title="Voir"><i class="bi bi-eye"></i></button>`;

  if (role === 'administrateur' || role === 'responsable') {
    btns += `<button class="action-btn action-edit" data-id="${eq.idEquipement}" title="Modifier"><i class="bi bi-pencil"></i></button>`;
    if (!eq.employeNom) {
      btns += `<button class="action-btn action-affecter" data-id="${eq.idEquipement}" title="Affecter à un employé"><i class="bi bi-person-plus"></i></button>`;
    }
    if (eq.aPanneActive) {
      btns += `<button class="action-btn action-resoudre" data-id="${eq.idEquipement}" title="Résoudre la panne"><i class="bi bi-check2-circle"></i></button>`;
    }
  }
  if (role === 'administrateur') {
    btns += `<button class="action-btn action-affecter-service" data-id="${eq.idEquipement}" title="Affecter à un service"><i class="bi bi-diagram-3"></i></button>`;
    btns += `<button class="action-btn action-reformer" data-id="${eq.idEquipement}" title="Réformer"><i class="bi bi-archive"></i></button>`;
    btns += `<button class="action-btn action-delete" data-id="${eq.idEquipement}" title="Supprimer"><i class="bi bi-trash"></i></button>`;
  }
  if (role === 'employe') {
    btns += `<button class="action-btn action-panne" data-id="${eq.idEquipement}" title="Déclarer une panne"><i class="bi bi-exclamation-triangle"></i></button>`;
  }
  return btns;
}


function attacherActions(liste) {
  document.querySelectorAll('.action-view').forEach(b => b.addEventListener('click', () => ouvrirDetails(b.dataset.id)));
  document.querySelectorAll('.action-edit').forEach(b => b.addEventListener('click', () => ouvrirModalEdition(b.dataset.id, liste)));
  document.querySelectorAll('.action-affecter').forEach(b => b.addEventListener('click', () => ouvrirAffecter(b.dataset.id)));
  document.querySelectorAll('.action-resoudre').forEach(b => b.addEventListener('click', () => resoudrePanne(b.dataset.id)));
  document.querySelectorAll('.action-reformer').forEach(b => b.addEventListener('click', () => reformerEquipement(b.dataset.id)));
  document.querySelectorAll('.action-delete').forEach(b => b.addEventListener('click', () => supprimerEquipement(b.dataset.id)));
  document.querySelectorAll('.action-panne').forEach(b => b.addEventListener('click', () => ouvrirDeclarerPanne(b.dataset.id)));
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
      chargerEquipements();
    });
  });
}

function reinitialiserFiltres() {
  currentFilters = {};
  currentPage = 1;
  document.getElementById('searchInput').value = '';
  ['filterCategorie', 'filterService', 'filterEtat', 'filterDateAchat', 'filterGarantie'].forEach(id => {
    const el = document.getElementById(id);
    if (el) el.value = '';
  });
  chargerEquipements();
}

function ouvrirModalAjout() {
  document.getElementById('equipementForm').reset();
  document.getElementById('idEquipement').value = '';
  document.getElementById('modalTitle').textContent = 'Nouvel équipement';
  document.getElementById('formError').textContent = '';
  document.getElementById('modalOverlay').classList.add('open');
}

function ouvrirModalEdition(id, liste) {
  const eq = liste.find(e => String(e.idEquipement) === String(id));
  if (!eq) return;
  document.getElementById('modalTitle').textContent = "Modifier l'équipement";
  document.getElementById('formError').textContent = '';
  document.getElementById('idEquipement').value = eq.idEquipement;
  document.getElementById('marque').value = eq.marque;
  document.getElementById('modele').value = eq.modele;
  document.getElementById('numeroSerie').value = eq.numeroSerie;
  document.getElementById('idCategorie').value = eq.idCategorie;
  const svc = document.getElementById('idService');
  if (svc) svc.value = eq.idService;
  document.getElementById('dateAchat').value = eq.dateAchat || '';
  document.getElementById('prixAchat').value = eq.prixAchat || '';
  document.getElementById('etat').value = eq.etat;
  document.getElementById('modalOverlay').classList.add('open');
}

async function enregistrerEquipement(e) {
  e.preventDefault();
  const formData = new FormData(e.target);
  const payload = Object.fromEntries(formData.entries());
  const isEdit = !!payload.idEquipement;

  try {
    const res = await fetch('equipements_api.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ ...payload, action: isEdit ? 'update' : 'create' })
    });
    const data = await res.json();
    if (!data.success) {
      document.getElementById('formError').textContent = data.message;
      return;
    }
    fermerModal('modalOverlay');
    chargerEquipements();
    if (window.userRole !== 'employe') chargerStats();
    chargerTagsRepartition();
  } catch (err) {
    document.getElementById('formError').textContent = "Erreur de communication avec le serveur.";
  }
}

async function ouvrirDetails(id) {
  document.getElementById('detailsModalOverlay').classList.add('open');
  document.getElementById('detailsContent').innerHTML = '<p class="loading">Chargement...</p>';

  try {
    const res = await fetch('equipements_api.php?action=details&id=' + id);
    const data = await res.json();
    if (!data.success) {
      document.getElementById('detailsContent').innerHTML = `<p class="empty-row">${data.message}</p>`;
      return;
    }
    const eq = data.equipement;
    const pannesHtml = data.pannes.length
      ? data.pannes.map(p => `<li><span>${escapeHtml(p.description)}</span><span>${escapeHtml(p.dateDeclaration)} — ${escapeHtml(p.statut)}</span></li>`).join('')
      : '<p class="history-empty">Aucune panne enregistrée.</p>';
    const affectationsHtml = data.affectations.length
      ? data.affectations.map(a => `<li><span>${escapeHtml(a.employeNom)}</span><span>${escapeHtml(a.dateAffectation)} → ${a.dateRetour ? escapeHtml(a.dateRetour) : 'en cours'}</span></li>`).join('')
      : '<p class="history-empty">Aucune affectation enregistrée.</p>';

    document.getElementById('detailsContent').innerHTML = `
      <div class="details-photo"><i class="bi bi-image"></i></div>
      <div class="details-grid">
        <div class="details-item"><span>Marque</span><span>${escapeHtml(eq.marque)}</span></div>
        <div class="details-item"><span>Modèle</span><span>${escapeHtml(eq.modele)}</span></div>
        <div class="details-item"><span>N° série</span><span>${escapeHtml(eq.numeroSerie)}</span></div>
        <div class="details-item"><span>Catégorie</span><span>${escapeHtml(eq.categorieNom || '—')}</span></div>
        <div class="details-item"><span>Service</span><span>${escapeHtml(eq.serviceNom || '—')}</span></div>
        <div class="details-item"><span>Employé affecté</span><span>${eq.employeNom ? escapeHtml(eq.employeNom) : 'Non affecté'}</span></div>
        <div class="details-item"><span>Date d'achat</span><span>${eq.dateAchat ? escapeHtml(eq.dateAchat) : '—'}</span></div>
        <div class="details-item"><span>État</span><span>${escapeHtml(eq.etat)}</span></div>
      </div>
      <div class="details-section-title">Historique des pannes</div>
      <ul class="history-list">${pannesHtml}</ul>
      <div class="details-section-title">Historique des affectations</div>
      <ul class="history-list">${affectationsHtml}</ul>
    `;
  } catch (err) {
    document.getElementById('detailsContent').innerHTML = '<p class="empty-row">Erreur de chargement.</p>';
  }
}

function ouvrirAffecter(id) {
  document.getElementById('affecterForm').reset();
  document.getElementById('affecterIdEquipement').value = id;
  document.getElementById('affecterError').textContent = '';
  document.getElementById('affecterDate').value = new Date().toISOString().split('T')[0];

  // Trouve le service de l'équipement cliqué à partir de la dernière liste chargée
  const eq = window.currentEquipementsListe ? window.currentEquipementsListe.find(e => String(e.idEquipement) === String(id)) : null;
  const idServiceEquipement = eq ? eq.idService : null;

  const select = document.getElementById('affecterMatricule');
  const employesFiltres = idServiceEquipement
    ? employesMeta.filter(e => String(e.idService) === String(idServiceEquipement))
    : employesMeta;

  select.innerHTML = employesFiltres.length
    ? employesFiltres.map(e => `<option value="${e.matricule}">${e.prenom} ${e.nom} (${e.matricule})</option>`).join('')
    : '<option value="">Aucun employé disponible dans ce service</option>';

  document.getElementById('affecterModalOverlay').classList.add('open');
}


async function envoyerAffectation(e) {
  e.preventDefault();
  const formData = new FormData(e.target);
  const payload = Object.fromEntries(formData.entries());

  try {
    const res = await fetch('equipements_api.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ ...payload, action: 'affecter' })
    });
    const data = await res.json();
    if (!data.success) {
      document.getElementById('affecterError').textContent = data.message;
      return;
    }
    fermerModal('affecterModalOverlay');
    chargerEquipements();
  } catch (err) {
    document.getElementById('affecterError').textContent = "Erreur de communication avec le serveur.";
  }
}

async function reformerEquipement(id) {
  if (!confirm('Marquer cet équipement comme réformé ?')) return;
  try {
    const res = await fetch('equipements_api.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'reformer', idEquipement: id })
    });
    const data = await res.json();
    if (!data.success) { alert(data.message); return; }
    chargerEquipements();
    chargerStats();
  } catch (err) { alert("Erreur de communication avec le serveur."); }
}

async function resoudrePanne(id) {
  if (!confirm('Marquer la panne de cet équipement comme résolue ?')) return;
  try {
    const res = await fetch('equipements_api.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'resoudre_panne', idEquipement: id })
    });
    const data = await res.json();
    if (!data.success) { alert(data.message); return; }
    chargerEquipements();
    chargerStats();
  } catch (err) { alert("Erreur de communication avec le serveur."); }
}

function ouvrirDeclarerPanne(id) {
  document.getElementById('panneModalTitle').textContent = 'Déclarer une panne';
  document.getElementById('panneForm').reset();
  document.getElementById('panneIdEquipement').value = id;
  document.getElementById('panneError').textContent = '';
  document.getElementById('panneModalOverlay').classList.add('open');
}

async function envoyerPanne(e) {
  e.preventDefault();
  const formData = new FormData(e.target);
  const payload = Object.fromEntries(formData.entries());

  if (!payload.description || payload.description.trim().length < 5) {
    document.getElementById('panneError').textContent = "Merci de décrire la panne (5 caractères minimum).";
    return;
  }

  try {
    const res = await fetch('equipements_api.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ ...payload, action: 'declarer_panne' })
    });
    const data = await res.json();
    if (!data.success) {
      document.getElementById('panneError').textContent = data.message;
      return;
    }
    fermerModal('panneModalOverlay');
    chargerEquipements();
  } catch (err) {
    document.getElementById('panneError').textContent = "Erreur de communication avec le serveur.";
  }
}

async function supprimerEquipement(id) {
  if (!confirm('Supprimer définitivement cet équipement ?')) return;
  try {
    const res = await fetch('equipements_api.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'delete', idEquipement: id })
    });
    const data = await res.json();
    if (!data.success) { alert(data.message); return; }
    chargerEquipements();
    chargerStats();
    chargerTagsRepartition();
  } catch (err) { alert("Erreur de communication avec le serveur."); }
}

function escapeHtml(str) {
  const div = document.createElement('div');
  div.textContent = str ?? '';
  return div.innerHTML;
}

const params = new URLSearchParams(window.location.search);
  if (params.get('action') === 'nouveau') {
    ouvrirModalAjout();
  }

  ;
