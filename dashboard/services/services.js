let allServices = [];
let searchTerm = "";
let currentPage = 1;
const ITEMS_PER_PAGE = 5;

document.addEventListener('DOMContentLoaded', function () {
  chargerServices();

  document.getElementById('openAddModalBtn').addEventListener('click', ouvrirModalAjout);
  document.getElementById('closeModalBtn').addEventListener('click', () => fermerModal('modalOverlay'));
  document.getElementById('closeDetailsModalBtn').addEventListener('click', () => fermerModal('detailsModalOverlay'));

  ['modalOverlay', 'detailsModalOverlay'].forEach(id => {
    document.getElementById(id).addEventListener('click', function (e) {
      if (e.target === this) fermerModal(id);
    });
  });

  document.getElementById('serviceForm').addEventListener('submit', enregistrerService);

  let t;
  document.getElementById('searchInput').addEventListener('input', function () {
    clearTimeout(t);
    t = setTimeout(() => { searchTerm = this.value.toLowerCase(); currentPage = 1; afficherTableau(); }, 250);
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
  const tbody = document.getElementById('servicesTableBody');
  tbody.innerHTML = '<tr><td colspan="6" class="loading">Chargement...</td></tr>';

  try {
    const res = await fetch('services_api.php?action=list');
    const data = await res.json();
    if (!data.success) {
      tbody.innerHTML = `<tr><td colspan="6" class="empty-row">${data.message}</td></tr>`;
      return;
    }
    allServices = data.services;
    afficherTableau();
    afficherResume(data.services);
  } catch (err) {
    tbody.innerHTML = '<tr><td colspan="6" class="empty-row">Erreur de chargement.</td></tr>';
  }
}

function afficherTableau() {
  const tbody = document.getElementById('servicesTableBody');
  const liste = searchTerm
    ? allServices.filter(s => s.nom.toLowerCase().includes(searchTerm) || (s.description || '').toLowerCase().includes(searchTerm))
    : allServices;

  if (liste.length === 0) {
    tbody.innerHTML = '<tr><td colspan="6" class="empty-row">Aucun service trouvé.</td></tr>';
    renderPagination(0);
    return;
  }

  const totalPages = Math.ceil(liste.length / ITEMS_PER_PAGE);
  if (currentPage > totalPages) currentPage = totalPages;
  const start = (currentPage - 1) * ITEMS_PER_PAGE;
  const pageListe = liste.slice(start, start + ITEMS_PER_PAGE);

  tbody.innerHTML = pageListe.map(s => `
    <tr>
      <td>#${s.idService}</td>
      <td>${escapeHtml(s.nom)}</td>
      <td>${escapeHtml(s.description || '—')}</td>
      <td><span class="count-badge ${s.nbEmployes == 0 ? 'zero' : ''}">${s.nbEmployes}</span></td>
      <td><span class="count-badge ${s.nbEquipements == 0 ? 'zero' : ''}">${s.nbEquipements}</span></td>
      <td>
        <div class="actions-cell">
          <button class="action-btn action-view" data-id="${s.idService}" title="Voir"><i class="bi bi-eye"></i></button>
          <button class="action-btn action-edit" data-id="${s.idService}" title="Modifier"><i class="bi bi-pencil"></i></button>
          <button class="action-btn action-delete" data-id="${s.idService}" title="Supprimer"><i class="bi bi-trash"></i></button>
        </div>
      </td>
    </tr>
  `).join('');

  document.querySelectorAll('.action-view').forEach(b => b.addEventListener('click', () => ouvrirDetails(b.dataset.id)));
  document.querySelectorAll('.action-edit').forEach(b => b.addEventListener('click', () => ouvrirModalEdition(b.dataset.id)));
  document.querySelectorAll('.action-delete').forEach(b => b.addEventListener('click', () => supprimerService(b.dataset.id)));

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


function afficherResume(services) {
  const total = services.length;
  const vides = services.filter(s => s.nbEmployes == 0 && s.nbEquipements == 0).length;
  const totalEmp = services.reduce((sum, s) => sum + parseInt(s.nbEmployes), 0);
  const totalEq = services.reduce((sum, s) => sum + parseInt(s.nbEquipements), 0);

  document.getElementById('statTotalSvc').textContent = total;
  document.getElementById('statSvcVides').textContent = vides;
  document.getElementById('statTotalEmp').textContent = totalEmp;
  document.getElementById('statTotalEq').textContent = totalEq;

  const top = [...services].sort((a, b) => b.nbEquipements - a.nbEquipements)[0];
  document.getElementById('topService').textContent = top && top.nbEquipements > 0
    ? `${top.nom} (${top.nbEquipements})`
    : 'Aucune donnée';
}

function ouvrirModalAjout() {
  document.getElementById('serviceForm').reset();
  document.getElementById('idService').value = '';
  document.getElementById('modalTitle').textContent = 'Nouveau service';
  document.getElementById('formError').textContent = '';
  document.getElementById('modalOverlay').classList.add('open');
}

function ouvrirModalEdition(id) {
  const svc = allServices.find(s => String(s.idService) === String(id));
  if (!svc) return;
  document.getElementById('modalTitle').textContent = 'Modifier le service';
  document.getElementById('formError').textContent = '';
  document.getElementById('idService').value = svc.idService;
  document.getElementById('nom').value = svc.nom;
  document.getElementById('description').value = svc.description || '';
  document.getElementById('modalOverlay').classList.add('open');
}

async function enregistrerService(e) {
  e.preventDefault();
  const formData = new FormData(e.target);
  const payload = Object.fromEntries(formData.entries());
  const isEdit = !!payload.idService;

  try {
    const res = await fetch('services_api.php', {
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
    chargerServices();
  } catch (err) {
    document.getElementById('formError').textContent = "Erreur de communication avec le serveur.";
  }
}

async function ouvrirDetails(id) {
  document.getElementById('detailsModalOverlay').classList.add('open');
  document.getElementById('detailsContent').innerHTML = '<p class="loading">Chargement...</p>';

  try {
    const res = await fetch('services_api.php?action=details&id=' + id);
    const data = await res.json();
    if (!data.success) {
      document.getElementById('detailsContent').innerHTML = `<p class="empty-row">${data.message}</p>`;
      return;
    }

    document.getElementById('detailsTitle').textContent = data.service.nom;

    const employesHtml = data.employes.length
      ? data.employes.map(e => `<li><span>${escapeHtml(e.prenom + ' ' + e.nom)}</span><span>${escapeHtml(e.matricule)}</span></li>`).join('')
      : '<p class="history-empty">Aucun employé dans ce service.</p>';

    const equipementsHtml = data.equipements.length
      ? data.equipements.map(eq => `<li><span>${escapeHtml(eq.marque + ' ' + eq.modele)}</span><span>${escapeHtml(eq.etat)}</span></li>`).join('')
      : '<p class="history-empty">Aucun équipement dans ce service.</p>';

    document.getElementById('detailsContent').innerHTML = `
      <p style="color:#666; margin-bottom:20px;">${escapeHtml(data.service.description || 'Aucune description.')}</p>
      <div class="details-section-title">Employés (${data.employes.length})</div>
      <ul class="history-list">${employesHtml}</ul>
      <div class="details-section-title spaced">Équipements (${data.equipements.length})</div>
      <ul class="history-list">${equipementsHtml}</ul>
    `;
  } catch (err) {
    document.getElementById('detailsContent').innerHTML = '<p class="empty-row">Erreur de chargement.</p>';
  }
}

async function supprimerService(id) {
  const svc = allServices.find(s => String(s.idService) === String(id));
  if (svc && (svc.nbEmployes > 0 || svc.nbEquipements > 0)) {
    alert(`Impossible de supprimer : ce service contient encore ${svc.nbEmployes} employé(s) et ${svc.nbEquipements} équipement(s).`);
    return;
  }
  if (!confirm('Supprimer ce service ?')) return;

  try {
    const res = await fetch('services_api.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'delete', idService: id })
    });
    const data = await res.json();
    if (!data.success) { alert(data.message); return; }
    chargerServices();
  } catch (err) {
    alert("Erreur de communication avec le serveur.");
  }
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
