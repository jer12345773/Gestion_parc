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


