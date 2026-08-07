document.addEventListener('DOMContentLoaded', function () {

  // --- Menu en tiroir (hamburger, façon app mobile) ---
  const hamburgerBtn = document.getElementById('hamburgerBtn');
  const closeDrawerBtn = document.getElementById('closeDrawerBtn');
  const drawerMenu = document.getElementById('drawerMenu');
  const drawerOverlay = document.getElementById('drawerOverlay');

  function openDrawer() {
    drawerMenu.classList.add('open');
    drawerOverlay.classList.add('open');
  }

  function closeDrawer() {
    drawerMenu.classList.remove('open');
    drawerOverlay.classList.remove('open');
  }

  hamburgerBtn.addEventListener('click', openDrawer);
  closeDrawerBtn.addEventListener('click', closeDrawer);
  drawerOverlay.addEventListener('click', closeDrawer);

  // --- Menu "Ajouter" (dropdown) ---
  const quickAddBtn = document.getElementById('quickAddBtn');
  const quickAddMenu = document.getElementById('quickAddMenu');

  quickAddBtn.addEventListener('click', function () {
    quickAddMenu.classList.toggle('open');
    notifMenu.classList.remove('open');
  });

  // --- Notifications (dropdown) ---
  const notifBell = document.getElementById('notifBell');
  const notifMenu = document.getElementById('notifMenu');

  notifBell.addEventListener('click', function () {
    notifMenu.classList.toggle('open');
    quickAddMenu.classList.remove('open');
  });

  // --- Fermer les menus si on clique ailleurs ---
  document.addEventListener('click', function (e) {
    if (!e.target.closest('.notif-wrapper')) notifMenu.classList.remove('open');
    if (!e.target.closest('.quick-add')) quickAddMenu.classList.remove('open');
  });

  // --- Graphiques (données injectées par dashboard.php dans window.chartData) ---
  if (typeof chartData !== 'undefined' && (chartData.role === 'administrateur' || chartData.role === 'responsable')) {

    const ctxCategorie = document.getElementById('chartCategorie');
    if (ctxCategorie) {
      new Chart(ctxCategorie, {
        type: 'doughnut',
        data: {
          labels: chartData.categories.labels,
          datasets: [{
            data: chartData.categories.values,
            backgroundColor: ['#2f6ff5', '#25c9a3', '#f5a623', '#f04141', '#8b3ff0', '#e8318f'],
            borderWidth: 0
          }]
        },
        options: { plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } } } }
      });
    }
    if (typeof chartData !== 'undefined' && (chartData.role === 'administrateur' || chartData.role === 'responsable')) {

  // ... (garde le chartCategorie existant, puis ajoute ceci) ...

  const ctxEtat = document.getElementById('chartEtat');
  if (ctxEtat) {
    new Chart(ctxEtat, {
      type: 'bar',
      data: {
        labels: chartData.etats.labels,
        datasets: [{
          data: chartData.etats.values,
          backgroundColor: ['#25c9a3', '#2f6ff5', '#e8318f', '#9aa1ac'],
          borderRadius: 6
        }]
      },
      options: {
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
      }
    });
  }

  // ... (garde chartPannes et chartService existants) ...
}

    const ctxPannes = document.getElementById('chartPannes');
    if (ctxPannes) {
      new Chart(ctxPannes, {
        type: 'line',
        data: {
          labels: chartData.mois.labels,
          datasets: [{
            label: 'Pannes',
            data: chartData.mois.values,
            borderColor: '#f04141',
            backgroundColor: 'rgba(240,65,65,0.15)',
            fill: true,
            tension: 0.3
          }]
        },
        options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } } }
      });
    }

    const ctxService = document.getElementById('chartService');
    if (ctxService && chartData.role === 'administrateur') {
      new Chart(ctxService, {
        type: 'bar',
        data: {
          labels: chartData.services.labels,
          datasets: [{ label: 'Équipements', data: chartData.services.values, backgroundColor: '#2f6ff5', borderRadius: 6 }]
        },
        options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } } }
      });
    }

  }

});

document.querySelectorAll('.nav-item, .drawer-item').forEach(function (link) {
  link.addEventListener('click', function (e) {
    if (this.classList.contains('nav-loading')) {
      e.preventDefault();
      return;
    }
    this.classList.add('nav-loading');
  });
});

let currentAbortController = null;

async function chargerEquipements() {
  const tbody = document.getElementById('equipementsTableBody');
  const colspan = window.userRole === 'administrateur' ? 8 : 7;
  tbody.innerHTML = `<tr><td colspan="${colspan}" class="loading">Chargement...</td></tr>`;

  // Annule la requête précédente si elle est encore en cours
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
    attacherActions(data.equipements);
    renderPagination(data.total, data.page);

  } catch (err) {
    if (err.name === 'AbortError') return; // requête annulée volontairement, pas une vraie erreur
    tbody.innerHTML = `<tr><td colspan="${colspan}" class="empty-row">Erreur de chargement.</td></tr>`;
  }
}
