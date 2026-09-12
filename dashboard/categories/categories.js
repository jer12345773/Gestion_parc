let allCategories = [];
let searchTerm = "";
let currentPage = 1;
const ITEMS_PER_PAGE = 5;


document.addEventListener('DOMContentLoaded', function () {
  chargerCategories();

  document.getElementById('openAddModalBtn').addEventListener('click', ouvrirModalAjout);
  document.getElementById('closeModalBtn').addEventListener('click', fermerModal);
  document.getElementById('modalOverlay').addEventListener('click', function (e) {
    if (e.target === this) fermerModal();
  });
  document.getElementById('categorieForm').addEventListener('submit', enregistrerCategorie);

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

function fermerModal() {
  document.getElementById('modalOverlay').classList.remove('open');
}

async function chargerCategories() {
  const tbody = document.getElementById('categoriesTableBody');
  tbody.innerHTML = '<tr><td colspan="5" class="loading">Chargement...</td></tr>';

  try {
    const res = await fetch('categories_api.php?action=list');
    const data = await res.json();
    if (!data.success) {
      tbody.innerHTML = `<tr><td colspan="5" class="empty-row">${data.message}</td></tr>`;
      return;
    }
    allCategories = data.categories;
    afficherTableau();
    afficherResume(data.categories);
  } catch (err) {
    tbody.innerHTML = '<tr><td colspan="5" class="empty-row">Erreur de chargement.</td></tr>';
  }
}

function afficherTableau() {
  const tbody = document.getElementById('categoriesTableBody');
  const liste = searchTerm
    ? allCategories.filter(c => c.nom.toLowerCase().includes(searchTerm) || (c.description || '').toLowerCase().includes(searchTerm))
    : allCategories;

  if (liste.length === 0) {
    tbody.innerHTML = '<tr><td colspan="5" class="empty-row">Aucune catégorie trouvée.</td></tr>';
    renderPagination(0);
    return;
  }

  const totalPages = Math.ceil(liste.length / ITEMS_PER_PAGE);
  if (currentPage > totalPages) currentPage = totalPages;
  const start = (currentPage - 1) * ITEMS_PER_PAGE;
  const pageListe = liste.slice(start, start + ITEMS_PER_PAGE);

  tbody.innerHTML = pageListe.map(c => `
    <tr>
      <td>#${c.idCategorie}</td>
      <td>${escapeHtml(c.nom)}</td>
      <td>${escapeHtml(c.description || '—')}</td>
      <td><span class="count-badge ${c.nbEquipements == 0 ? 'zero' : ''}">${c.nbEquipements}</span></td>
      <td>
        <div class="actions-cell">
          <button class="action-btn action-edit" data-id="${c.idCategorie}" title="Modifier"><i class="bi bi-pencil"></i></button>
          <button class="action-btn action-delete" data-id="${c.idCategorie}" title="Supprimer"><i class="bi bi-trash"></i></button>
        </div>
      </td>
    </tr>
  `).join('');

  document.querySelectorAll('.action-edit').forEach(b => b.addEventListener('click', () => ouvrirModalEdition(b.dataset.id)));
  document.querySelectorAll('.action-delete').forEach(b => b.addEventListener('click', () => supprimerCategorie(b.dataset.id)));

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


function afficherResume(categories) {
  const total = categories.length;
  const vides = categories.filter(c => c.nbEquipements == 0).length;
  const totalEq = categories.reduce((s, c) => s + parseInt(c.nbEquipements), 0);

  document.getElementById('statTotalCat').textContent = total;
  document.getElementById('statCatVides').textContent = vides;
  document.getElementById('statTotalEq').textContent = totalEq;

  const top = [...categories].sort((a, b) => b.nbEquipements - a.nbEquipements)[0];
  document.getElementById('topCategorie').textContent = top && top.nbEquipements > 0
    ? `${top.nom} (${top.nbEquipements})`
    : 'Aucune donnée';
}

function ouvrirModalAjout() {
  document.getElementById('categorieForm').reset();
  document.getElementById('idCategorie').value = '';
  document.getElementById('modalTitle').textContent = 'Nouvelle catégorie';
  document.getElementById('formError').textContent = '';
  document.getElementById('modalOverlay').classList.add('open');
}

function ouvrirModalEdition(id) {
  const cat = allCategories.find(c => String(c.idCategorie) === String(id));
  if (!cat) return;
  document.getElementById('modalTitle').textContent = 'Modifier la catégorie';
  document.getElementById('formError').textContent = '';
  document.getElementById('idCategorie').value = cat.idCategorie;
  document.getElementById('nom').value = cat.nom;
  document.getElementById('description').value = cat.description || '';
  document.getElementById('modalOverlay').classList.add('open');
}

async function enregistrerCategorie(e) {
  e.preventDefault();
  const formData = new FormData(e.target);
  const payload = Object.fromEntries(formData.entries());
  const isEdit = !!payload.idCategorie;

  try {
    const res = await fetch('categories_api.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ ...payload, action: isEdit ? 'update' : 'create' })
    });
    const data = await res.json();
    if (!data.success) {
      document.getElementById('formError').textContent = data.message;
      return;
    }
    fermerModal();
    chargerCategories();
  } catch (err) {
    document.getElementById('formError').textContent = "Erreur de communication avec le serveur.";
  }
}

async function supprimerCategorie(id) {
  const cat = allCategories.find(c => String(c.idCategorie) === String(id));
  if (cat && cat.nbEquipements > 0) {
    alert(`Impossible de supprimer : ${cat.nbEquipements} équipement(s) utilisent encore cette catégorie.`);
    return;
  }
  if (!confirm('Supprimer cette catégorie ?')) return;

  try {
    const res = await fetch('categories_api.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'delete', idCategorie: id })
    });
    const data = await res.json();
    if (!data.success) { alert(data.message); return; }
    chargerCategories();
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

 