<?php require_once "employes_logic.php"; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Employés</title>
<link rel="stylesheet" href="../dashboard.css">
<link rel="stylesheet" href="employes.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
</head>
<body>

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
      <h1>Employés</h1>
      <?php if ($role === "administrateur"): ?>
      <button class="btn-primary" id="openAddEmployeModalBtn"><i class="bi bi-person-plus"></i> Nouvel employé</button>


      <?php endif; ?>
    </div>

    <section class="search-bar-section">
      <div class="search-bar">
        <i class="bi bi-search"></i>
        <input type="text" id="searchInput" placeholder="Rechercher par nom, prénom, matricule, email...">
      </div>
    </section>

    <section class="filters-row">
      <?php if ($role === "administrateur"): ?>
      <select id="filterService"><option value="">Tous les services</option></select>
      <?php endif; ?>
      <select id="filterStatut">
        <option value="">Tous les statuts</option>
        <option value="Actif">Actif</option>
        <option value="Inactif">Inactif</option>
      </select>
    </section>

    <section class="table-wrapper">
      <table class="data-table">
        <thead>
          <tr>
            <th>Matricule</th>
            <th>Nom</th>
            <th>Prénom</th>
            <th>Email</th>
            <th>Téléphone</th>
            <?php if ($role === "administrateur"): ?><th>Service</th><?php endif; ?>
            <th>Statut</th>
            <th>Équipements</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody id="employesTableBody">
          <tr><td colspan="9" class="loading">Chargement...</td></tr>
        </tbody>
      </table>
    </section>
 <div class="pagination" id="pagination"></div>

  </main>

  <!-- ==================== TROISIÈME COLONNE : RÉSUMÉ (même niveau que sidebar et content) ==================== -->
  <aside class="resume-block">
      <h3><i class="bi bi-bar-chart"></i> Résumé</h3>
      <div class="resume-grid">

      <div class="resume-item">
          <span class="resume-label"><?= $role === 'responsable' ? 'Employés du service' : 'Total employés' ?></span>
          <span class="resume-value" id="statTotal">—</span>
        </div>
    
        <div class="resume-item">
          <span class="resume-label">Actifs</span>
          <span class="resume-value" id="statActifs">—</span>
        </div>

        <div class="resume-item">
          <span class="resume-label">Inactifs</span>
          <span class="resume-value" id="statInactifs">—</span>
        </div>

        <div class="resume-item">
          <span class="resume-label">Avec équipement affecté</span>
          <span class="resume-value" id="statAvecEquip">—</span>
        </div>

      </div>
    
  </aside>

</div>

<!-- ==================== MODAL DÉTAILS ==================== -->
<div class="modal-overlay" id="detailsModalOverlay">
  <div class="modal-box modal-large">
    <div class="modal-header">
      <h2 id="detailsTitle">Détails de l'employé</h2>
      <button id="closeDetailsModalBtn"><i class="bi bi-x-lg"></i></button>
    </div>
    <div id="detailsContent" class="details-content">
      <p class="loading">Chargement...</p>
    </div>
  </div>
</div>

<!-- ==================== MODAL MODIFICATION ==================== -->
<div class="modal-overlay" id="editModalOverlay">
  <div class="modal-box">
    <div class="modal-header">
      <h2>Modifier l'employé</h2>
      <button id="closeEditModalBtn"><i class="bi bi-x-lg"></i></button>
    </div>
    <form id="editForm">
      <input type="hidden" id="editMatricule" name="matricule">

      <div class="form-row">
        <div class="form-group">
          <label for="editNom">Nom</label>
          <input type="text" id="editNom" name="nom" required>
        </div>
        <div class="form-group">
          <label for="editPrenom">Prénom</label>
          <input type="text" id="editPrenom" name="prenom" required>
        </div>
      </div>

      <div class="form-group">
        <label for="editEmail">Email</label>
        <input type="email" id="editEmail" name="email" required>
      </div>

      <div class="form-group">
        <label for="editTelephone">Téléphone</label>
        <input type="text" id="editTelephone" name="telephone">
      </div>

      <?php if ($role === "administrateur"): ?>
      <div class="form-group">
        <label for="editService">Service</label>
        <select id="editService" name="idService" required></select>
      </div>
      <?php endif; ?>

      <div class="form-group">
        <label for="editStatut">Statut</label>
        <select id="editStatut" name="statut">
          <option value="Actif">Actif</option>
          <option value="Inactif">Inactif</option>
        </select>
      </div>

      <div id="editError" class="form-error"></div>
      <button type="submit" class="btn-primary full-width">Enregistrer</button>
    </form>
  </div>
</div>

<div class="modal-overlay" id="addEmployeModalOverlay">
  <div class="modal-box">
    <div class="modal-header">
      <h2>Nouvel employé</h2>
      <button id="closeAddEmployeModalBtn"><i class="bi bi-x-lg"></i></button>
    </div>
    <form id="addEmployeForm">
      <div class="form-row">
        <div class="form-group">
          <label for="addEmpNom">Nom</label>
          <input type="text" id="addEmpNom" name="nom" required>
        </div>
        <div class="form-group">
          <label for="addEmpPrenom">Prénom</label>
          <input type="text" id="addEmpPrenom" name="prenom" required>
        </div>
      </div>

      <div class="form-group">
        <label for="addEmpEmail">Email</label>
        <input type="email" id="addEmpEmail" name="email" required>
      </div>

      <div class="form-group">
        <label for="addEmpTelephone">Téléphone</label>
        <input type="text" id="addEmpTelephone" name="telephone">
      </div>

      <div class="form-group">
        <label for="addEmpPassword">Mot de passe</label>
        <input type="password" id="addEmpPassword" name="password" required>
      </div>

      <div class="form-group">
        <label for="addEmpService">Service</label>
        <select id="addEmpService" name="idService" required></select>
      </div>

      <div id="addEmpError" class="form-error"></div>
      <button type="submit" class="btn-primary full-width">Créer le compte</button>
    </form>
  </div>
</div>

<script>
  window.userRole = <?= json_encode($role) ?>;

</script>

<script src="../dashboard.js"></script>
<script src="employes.js"></script>

</body>
</html>
