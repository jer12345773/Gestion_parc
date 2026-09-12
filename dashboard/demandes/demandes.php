<?php require_once "demandes_logic.php"; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Demandes</title>
<link rel="stylesheet" href="../dashboard.css">
<link rel="stylesheet" href="demandes.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
</head>
<body data-role="<?= htmlspecialchars($role) ?>">

<header class="topbar">
  <div class="topbar-left">
    <button class="hamburger-btn" id="hamburgerBtn" aria-label="Menu"><i class="bi bi-list"></i></button>
    <div class="logo"><i class="bi bi-hdd-stack-fill"></i> GestEQ</div>
  </div>
  <div class="topbar-search" data-base="../">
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
    <a href="<?= (strpos($_SERVER['PHP_SELF'], '/dashboard/') !== false && substr_count($_SERVER['PHP_SELF'], '/') > 3) ? '../../login/deconnexion.php' : '../login/deconnexion.php' ?>" class="user-menu-item">
      <i class="bi bi-box-arrow-right"></i> Déconnexion
    </a>
  </div>
</div>

  </div>
</header>

<div class="drawer-overlay" id="drawerOverlay"></div>
<nav class="drawer-menu" id="drawerMenu">
  <div class="drawer-header"><span>Menu</span><button id="closeDrawerBtn"><i class="bi bi-x-lg"></i></button></div>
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
    <a href="../../login/deconnexion.php" class="drawer-item logout"><i class="bi bi-box-arrow-right"></i> Déconnexion</a>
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
      <a href="../../login/deconnexion.php" class="nav-item logout"><i class="bi bi-box-arrow-right"></i> Déconnexion</a>
    </nav>
  </aside>

  <main class="content">

    <div class="page-header">
      <h1><?= $role === 'employe' ? 'Mes demandes' : 'Demandes' ?></h1>
      <?php if ($role === "employe"): ?>
      <button class="btn-primary" id="openAddModalBtn"><i class="bi bi-plus-lg"></i> Nouvelle demande</button>
      <?php endif; ?>
    </div>

    <section class="search-bar-section">
      <div class="search-bar">
        <i class="bi bi-search"></i>
        <input type="text" id="searchInput" placeholder="Rechercher par description...">
      </div>
    </section>

    <section class="filters-row">
      <select id="filterStatut">
        <option value="">Tous les statuts</option>
        <option value="Envoyée">Envoyée</option>
        <option value="En cours de traitement">En cours de traitement</option>
        <option value="traitée">Traitée</option>
      </select>
      <?php if ($role === "administrateur"): ?>
      <select id="filterService"><option value="">Tous les services</option></select>
      <?php endif; ?>
    </section>

    <section class="table-wrapper">
      <table class="data-table">
        <thead>
          <tr>
            <th>N° ID</th>
            <?php if ($role !== "employe"): ?><th>Employé</th><?php endif; ?>
            <?php if ($role === "administrateur"): ?><th>Service</th><?php endif; ?>
            <th>Description</th>
            <th>Date d'envoi</th>
            <th>Statut</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody id="demandesTableBody">
          <tr><td colspan="7" class="loading">Chargement...</td></tr>
        </tbody>
      </table>
    </section>

    <div class="pagination" id="pagination"></div>

  </main>

  <?php if ($role === "administrateur" || $role === "responsable"): ?>
  <!-- ==================== TROISIÈME COLONNE : RÉSUMÉ ==================== -->
   <aside class="resume-block">
  
      <h3><i class="bi bi-bar-chart"></i> Résumé</h3>
      <div class="resume-grid">
        <div class="resume-item">
            <span class="resume-label">Total demandes</span>
              <span class="resume-value" id="statTotal">—</span>
        </div>

          <div class="resume-item">
          <span class="resume-label">Envoyées</span>
          <span class="resume-value" id="statEnvoyees">—</span>
        </div>

        <div class="resume-item">
          <span class="resume-label">En cours</span>
          <span class="resume-value" id="statEnCours">—</span>
        </div>

        <div class="resume-item">
          <span class="resume-label">Traitées</span>
          <span class="resume-value" id="statTraitees">—</span>
        </div>
     
      
    </div>
  </aside>
  <?php endif; ?>

</div>

<!-- ==================== MODAL NOUVELLE DEMANDE (employé) ==================== -->
<div class="modal-overlay" id="addModalOverlay">
  <div class="modal-box">
    <div class="modal-header">
      <h2>Nouvelle demande</h2>
      <button id="closeAddModalBtn"><i class="bi bi-x-lg"></i></button>
    </div>
    <form id="addForm">
      <div class="form-group">
        <label for="addDescription">Description de la demande</label>
        <textarea id="addDescription" name="description" rows="5" required></textarea>
      </div>
      <div id="addError" class="form-error"></div>
      <button type="submit" class="btn-primary full-width">Envoyer la demande</button>
    </form>
  </div>
</div>

<!-- ==================== MODAL DÉTAILS ==================== -->
<div class="modal-overlay" id="detailsModalOverlay">
  <div class="modal-box">
    <div class="modal-header">
      <h2>Détails de la demande</h2>
      <button id="closeDetailsModalBtn"><i class="bi bi-x-lg"></i></button>
    </div>
    <div id="detailsContent" class="details-content">
      <p class="loading">Chargement...</p>
    </div>
  </div>
</div>

<script>
  window.userRole = <?= json_encode($role) ?>;
</script>
<script src="../dashboard.js"></script>
<script src="demandes.js"></script>

</body>
</html>
