<?php require_once "dashboard_logic.php"; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Tableau de bord</title>
<link rel="stylesheet" href="dashboard.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
</head>
<body>

<header class="topbar">
  <div class="topbar-left">
    <button class="hamburger-btn" id="hamburgerBtn" aria-label="Menu"><i class="bi bi-list"></i></button>
    <div class="logo"><i class="bi bi-hdd-stack-fill"></i> GestEQ</div>
  </div>

  <div class="topbar-search" data-base="">
  <i class="bi bi-search"></i>
  <input type="text" id="globalSearchInput" placeholder="Rechercher un équipement, un employé, un service...">
  <div class="global-search-results" id="globalSearchResults"></div>
</div>


  <div class="topbar-right">
    <div class="quick-add">
      <button class="quick-add-btn" id="quickAddBtn"><i class="bi bi-plus-lg"></i> <span class="quick-add-label">Ajouter</span></button>
      <div class="quick-add-menu" id="quickAddMenu">
        <?php foreach ($quickAddItems as $item): ?>
          <a href="<?= htmlspecialchars($item['url']) ?>"><i class="bi <?= $item['icon'] ?>"></i> <?= htmlspecialchars($item['label']) ?></a>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="notif-wrapper">
      <div class="notif-bell" id="notifBell">
        <i class="bi bi-bell"></i>
        <?php if ($nbNotifs > 0): ?><span class="notif-count"><?= $nbNotifs ?></span><?php endif; ?>
      </div>
      <div class="notif-menu" id="notifMenu">
        <?php if (empty($notifications)): ?>
          <div class="notif-item empty">Aucune notification</div>
        <?php else: ?>
          <?php foreach ($notifications as $notif): ?>
            <div class="notif-item"><i class="bi <?= $notif['icon'] ?>"></i> <?= htmlspecialchars($notif['text']) ?></div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

    <div class="user-wrapper">
  <div class="user-block" id="userBlock">
    <div class="avatar-small"><?= strtoupper(substr($prenom, 0, 1) . substr($nom, 0, 1)) ?></div>
    <div class="user-text">
      <span class="user-name"><?= htmlspecialchars($prenom . " " . $nom) ?></span>
      <span class="user-role badge-role-<?= $role ?>"><?= htmlspecialchars(ucfirst($role)) ?></span>
    </div>
  </div>
  <div class="user-menu" id="userMenu">
  <a href="../login/deconnexion.php" class="user-menu-item">
    <i class="bi bi-box-arrow-right"></i> Déconnexion
  </a>
</div>

</div>

  </div>
</header>

<div class="drawer-overlay" id="drawerOverlay"></div>
<nav class="drawer-menu" id="drawerMenu">
  <div class="drawer-header">
    <span>Menu</span>
    <button id="closeDrawerBtn" aria-label="Fermer"><i class="bi bi-x-lg"></i></button>
  </div>
  <div class="drawer-items">
    <a href="<?= htmlspecialchars($menuTop['url']) ?>" class="drawer-item <?= estActif($menuTop['url'], $pageActuelle) ?>">
      <i class="bi <?= $menuTop['icon'] ?>"></i> <?= htmlspecialchars($menuTop['label']) ?>
    </a>
    <?php foreach ($menuGroups as $group): ?>
      <div class="drawer-group"><?= strtoupper(htmlspecialchars($group['label'])) ?></div>
      <?php foreach ($group['items'] as $item): ?>
        <a href="<?= htmlspecialchars($item['url']) ?>" class="drawer-item <?= estActif($item['url'], $pageActuelle) ?>">
          <i class="bi <?= $item['icon'] ?>"></i> <?= htmlspecialchars($item['label']) ?>
        </a>
      <?php endforeach; ?>
    <?php endforeach; ?>
    <a href="../login/deconnexion.php" class="drawer-item logout"><i class="bi bi-box-arrow-right"></i> Déconnexion</a>
  </div>
</nav>

<div class="layout">

  <aside class="sidebar">
    <nav>
      <a href="<?= htmlspecialchars($menuTop['url']) ?>" class="nav-item <?= estActif($menuTop['url'], $pageActuelle) ?>">
        <i class="bi <?= $menuTop['icon'] ?>"></i> <?= htmlspecialchars($menuTop['label']) ?>
      </a>
      <?php foreach ($menuGroups as $group): ?>
        <div class="nav-group"><?= strtoupper(htmlspecialchars($group['label'])) ?></div>
        <?php foreach ($group['items'] as $item): ?>
          <a href="<?= htmlspecialchars($item['url']) ?>" class="nav-item <?= estActif($item['url'], $pageActuelle) ?>">
            <i class="bi <?= $item['icon'] ?>"></i> <?= htmlspecialchars($item['label']) ?>
          </a>
        <?php endforeach; ?>
      <?php endforeach; ?>
      <a href="../login/deconnexion.php" class="nav-item logout"><i class="bi bi-box-arrow-right"></i> Déconnexion</a>
    </nav>
  </aside>

  <main class="content">

    <div class="dash-pages-wrapper">

      <!-- ==================== PAGE 1 : ÉTIQUETTES (cartes de statistiques) ==================== -->
      <div class="dash-page active" data-dash-page="1">
        <section class="stat-cards">
          <div class="stat-card blue">
            <i class="bi bi-laptop"></i>
            <div><span class="stat-value"><?= $nbEquipements ?></span><span class="stat-label"><?= $role === 'employe' ? 'Mes équipements' : 'Équipements' ?></span></div>
          </div>
          <?php if ($role === "administrateur" || $role === "responsable"): ?>
          <div class="stat-card green">
            <i class="bi bi-people-fill"></i>
            <div><span class="stat-value"><?= $nbEmployes ?></span><span class="stat-label">Employés</span></div>
          </div>
          <div class="stat-card orange">
            <i class="bi bi-box-arrow-in-right"></i>
            <div><span class="stat-value"><?= $nbAffectations ?></span><span class="stat-label">Affectations</span></div>
          </div>
          <?php endif; ?>
          <div class="stat-card red">
            <i class="bi bi-tools"></i>
            <div><span class="stat-value"><?= $nbPannes ?></span><span class="stat-label"><?= $role === 'employe' ? 'Mes pannes' : 'Pannes ouvertes' ?></span></div>
          </div>
          <div class="stat-card violet">
            <i class="bi bi-envelope"></i>
            <div><span class="stat-value"><?= $nbDemandes ?></span><span class="stat-label"><?= $role === 'employe' ? 'Mes demandes' : 'Demandes' ?></span></div>
          </div>
          <?php if ($role === "administrateur"): ?>
          <div class="stat-card teal">
            <i class="bi bi-diagram-3"></i>
            <div><span class="stat-value"><?= $nbServices ?></span><span class="stat-label">Services</span></div>
          </div>
          <div class="stat-card indigo">
            <i class="bi bi-person-badge"></i>
            <div><span class="stat-value"><?= $nbResponsables ?></span><span class="stat-label">Responsables</span></div>
          </div>
          <?php endif; ?>
        </section>

        <?php if (!empty($alertes)): ?>
        <section class="alertes-banner-group">
          <?php foreach ($alertes as $a): ?>
            <div class="alerte-item alerte-<?= $a['color'] ?>">
              <i class="bi <?= $a['icon'] ?>"></i>
              <span><?= htmlspecialchars($a['text']) ?></span>
            </div>
          <?php endforeach; ?>
        </section>
        <?php endif; ?>
      </div>

      <?php if ($role === "administrateur" || $role === "responsable"): ?>
      <!-- ==================== PAGE 2 : PREMIER DIAGRAMME ==================== -->
      <div class="dash-page" data-dash-page="2">
        <div class="chart-box chart-box-solo">
          <h3>Équipements par catégorie</h3>
          <canvas id="chartCategorie"></canvas>
        </div>
      </div>

      <!-- ==================== PAGE 3 : AUTRES DIAGRAMMES ==================== -->
      <div class="dash-page" data-dash-page="3">
        <section class="charts-row">
          <div class="chart-box">
            <h3>Équipements par état</h3>
            <canvas id="chartEtat"></canvas>
          </div>
          <div class="chart-box">
            <h3>Évolution des pannes (6 derniers mois)</h3>
            <canvas id="chartPannes"></canvas>
          </div>
          <?php if ($role === "administrateur"): ?>
          <div class="chart-box">
            <h3>Équipements par service</h3>
            <canvas id="chartService"></canvas>
          </div>
          <?php endif; ?>
        </section>
      </div>
      <?php endif; ?>

      <!-- ==================== PAGE 4 : TABLEAU (défilement horizontal) ==================== -->
      <div class="dash-page" data-dash-page="4">
        <section class="activity-section">
          <h2>Activités récentes</h2>
          <div class="activity-table-wrapper">
            <table class="activity-table">
              <thead><tr><th></th><th>Activité</th><th>Date</th></tr></thead>
              <tbody>
                <?php if (empty($activites)): ?>
                  <tr><td colspan="3" class="empty">Aucune activité récente.</td></tr>
                <?php else: ?>
                  <?php foreach ($activites as $a): ?>
                    <tr>
                      <td><i class="bi <?= $icones[$a['type']] ?? 'bi-circle' ?>"></i></td>
                      <td><?= htmlspecialchars($a["libelle"]) ?></td>
                      <td class="activity-date"><?= htmlspecialchars($a["date_action"]) ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </section>
      </div>

    </div>

    <!-- ==================== NAVIGATION ENTRE LES 4 PAGES ==================== -->
    <div class="dash-pagination" id="dashPagination"></div>

  </main>


  <!-- ==================== PANNEAU DROIT (restructuré) ==================== -->
  <aside class="right-panel">

    <div class="panel-block">
      <h4 class="panel-title"><i class="bi bi-bar-chart"></i> Résumé</h4>
      <div class="resume-list">
        <div class="resume-row">
          <span><?= $role === 'employe' ? 'Mes équipements' : 'Équipements' ?></span>
          <strong><?= $resumeEquipements ?></strong>
        </div>
        <?php if ($role === "administrateur" || $role === "responsable"): ?>
        <div class="resume-row">
          <span>Employés</span>
          <strong><?= $resumeEmployes ?></strong>
        </div>
        <?php endif; ?>
        <div class="resume-row">
          <span><?= $role === 'employe' ? 'Mes pannes ouvertes' : 'Pannes ouvertes' ?></span>
          <strong><?= $resumePannesOuvertes ?></strong>
        </div>
        <div class="resume-row">
          <span><?= $role === 'employe' ? 'Mes demandes' : 'Demandes' ?></span>
          <strong><?= $resumeDemandes ?></strong>
        </div>
      </div>
    </div>

    <div class="panel-block">
      <h4 class="panel-title"><i class="bi bi-bell"></i> Alertes importantes</h4>
      <?php if (!empty($alertes)): ?>
        <div class="alert-list">
          <?php foreach ($alertes as $a): ?>
            <div class="alert-row">
              <span class="alert-dot dot-<?= $a['color'] ?>"></span>
              <span><?= htmlspecialchars($a['text']) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
        <a href="pannes.php" class="alert-link">Voir toutes →</a>
      <?php else: ?>
        <p class="alert-empty"><i class="bi bi-check-circle"></i> Aucune alerte pour le moment.</p>
      <?php endif; ?>
    </div>

    <div class="panel-block">
      <h4 class="panel-title"><i class="bi bi-clock-history"></i> Connexion</h4>
      <div class="quick-stats">
        <div class="quick-stat-row"><span>Connexion</span><strong>Aujourd'hui</strong></div>
        <div class="quick-stat-row">
          <span>Dernière connexion</span>
          <strong><?= $derniereConnexion ? date("d/m/Y à H:i", strtotime($derniereConnexion)) : "Première connexion" ?></strong>
        </div>
      </div>
    </div>

    <div class="panel-block profile-block">
      <div class="profile-card">
        <div class="avatar"><?= strtoupper(substr($prenom, 0, 1) . substr($nom, 0, 1)) ?></div>
        <h3><?= htmlspecialchars($prenom . " " . $nom) ?></h3>
        <p class="badge-role-<?= $role ?>"><?= htmlspecialchars(ucfirst($role)) ?></p>
      </div>
    </div>

  </aside>

</div>

<script>
  const chartData = {
    role: <?= json_encode($role) ?>,
    categories: { labels: <?= json_encode($labelsCategories) ?>, values: <?= json_encode($valeursCategories) ?> },
    mois: { labels: <?= json_encode($labelsMois) ?>, values: <?= json_encode($valeursMois) ?> },
    services: { labels: <?= json_encode($labelsService) ?>, values: <?= json_encode($valeursService) ?> },
    etats: { labels: <?= json_encode($labelsEtat) ?>, values: <?= json_encode($valeursEtat) ?> }
  };
</script>
<script src="dashboard.js"></script>

</body>
</html>

