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


  // ---- Recherche globale (header) ----
  const searchInput = document.getElementById('globalSearchInput');
  const searchResults = document.getElementById('globalSearchResults');
  const searchWrapper = searchInput ? searchInput.closest('.topbar-search') : null;

  if (searchInput && searchResults && searchWrapper) {
    const basePath = searchWrapper.getAttribute('data-base') || '';
    let searchTimeout;

    searchInput.addEventListener('input', function () {
      clearTimeout(searchTimeout);
      const q = this.value.trim();
      if (q.length < 2) {
        searchResults.classList.remove('open');
        return;
      }
      searchTimeout = setTimeout(() => lancerRecherche(q, basePath), 300);
    });

    searchInput.addEventListener('focus', function () {
      if (searchResults.innerHTML.trim()) searchResults.classList.add('open');
    });

    document.addEventListener('click', function (e) {
      if (!e.target.closest('.topbar-search')) searchResults.classList.remove('open');
    });

    async function lancerRecherche(q, basePath) {
      try {
        const res = await fetch(basePath + 'search_api.php?q=' + encodeURIComponent(q));
        const data = await res.json();

        if (!data.success || data.results.length === 0) {
          searchResults.innerHTML = '<div class="gsr-empty">Aucun résultat trouvé.</div>';
          searchResults.classList.add('open');
          return;
        }

        searchResults.innerHTML = data.results.map(r => `
          <div class="gsr-item" data-path="${basePath}${r.path}">
            <i class="bi ${r.icon}"></i>
            <div class="gsr-item-text">
              <span class="gsr-item-label">${escapeHtmlSearch(r.label)}</span>
              <span class="gsr-item-sub">${escapeHtmlSearch(r.type)}${r.sub ? ' — ' + escapeHtmlSearch(r.sub) : ''}</span>
            </div>
          </div>
        `).join('');

        searchResults.querySelectorAll('.gsr-item').forEach(item => {
          item.addEventListener('click', function () {
            const separator = this.dataset.path.includes('?') ? '&' : '?';
            window.location.href = this.dataset.path + separator + 'q=' + encodeURIComponent(q);
          });
        });


        searchResults.classList.add('open');
      } catch (err) {
        searchResults.innerHTML = '<div class="gsr-empty">Erreur de recherche.</div>';
        searchResults.classList.add('open');
      }
    }

    function escapeHtmlSearch(str) {
      const div = document.createElement('div');
      div.textContent = str ?? '';
      return div.innerHTML;
    }
  }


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






document.addEventListener('DOMContentLoaded', function () {
  const userBlock = document.getElementById('userBlock');
  const userMenu = document.getElementById('userMenu');

  if (userBlock && userMenu) {
    userBlock.addEventListener('click', function (e) {
      e.stopPropagation();
      userMenu.classList.toggle('open');
    });

    document.addEventListener('click', function (e) {
      if (!e.target.closest('.user-wrapper')) {
        userMenu.classList.remove('open');
      }
    });
  }
});



document.addEventListener('DOMContentLoaded', function () {
  const dashPages = document.querySelectorAll('.dash-page');
  const dashPagination = document.getElementById('dashPagination');

  if (dashPages.length > 0 && dashPagination) {
    let currentDashPage = 1;
    const totalDashPages = dashPages.length;

    function showDashPage(page) {
      currentDashPage = page;
      dashPages.forEach(p => {
        p.classList.toggle('active', parseInt(p.dataset.dashPage) === page);
      });
      renderDashPagination();
    }

    function renderDashPagination() {
      let html = `<button ${currentDashPage <= 1 ? 'disabled' : ''} data-page="${currentDashPage - 1}">&laquo;</button>`;
      for (let i = 1; i <= totalDashPages; i++) {
        html += `<button class="${i === currentDashPage ? 'active' : ''}" data-page="${i}">${i}</button>`;
      }
      html += `<button ${currentDashPage >= totalDashPages ? 'disabled' : ''} data-page="${currentDashPage + 1}">&raquo;</button>`;

      dashPagination.innerHTML = html;
      dashPagination.querySelectorAll('button[data-page]').forEach(b => {
        b.addEventListener('click', function () {
          showDashPage(parseInt(this.dataset.page));
        });
      });
    }

    renderDashPagination();
  }
});
