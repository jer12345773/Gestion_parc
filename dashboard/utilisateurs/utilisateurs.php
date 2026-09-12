
<?php require_once "utilisateurs_logic.php"; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Utilisateurs</title>
<link rel="stylesheet" href="../dashboard.css">
<link rel="stylesheet" href="utilisateurs.css">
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

   

      <!-- ==================== COLONNE PRINCIPALE ==================== -->
      <div class="users-main-col">

        <div class="page-header">
          <h1>Utilisateurs</h1>
          <button class="btn-primary" id="openAddModalBtn"><i class="bi bi-person-plus"></i> Nouvel utilisateur</button>
        </div>

        <section class="search-bar-section">
          <div class="search-bar">
            <i class="bi bi-search"></i>
            <input type="text" id="searchInput" placeholder="Rechercher par nom, prénom, email...">
          </div>
        </section>

        <section class="filters-row">
          <select id="filterRole">
            <option value="">Tous les rôles</option>
            <option value="administrateur">Administrateur</option>
            <option value="responsable">Responsable</option>
            <option value="employe">Employé</option>
          </select>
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
                <th>ID</th>
                <th>Nom</th>
                <th>Prénom</th>
                <th>Email</th>
                <th>Téléphone</th>
                <th>Rôle</th>
                <th>Service</th>
                <th>Statut</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody id="usersTableBody">
              <tr><td colspan="9" class="loading">Chargement...</td></tr>
            </tbody>
          </table>
        </section>

        <div class="pagination" id="pagination"></div>

      </div>
     </main> 

      <!-- ==================== PANNEAU DROIT : RÉSUMÉ ==================== -->
      <aside class="resume-block">
        
        
          <h3><i class="bi bi-bar-chart"></i> Résumé</h3>
          <div class="resume-grid">
            <div class="resume-item">
              <span class="resume-label">Total utilisateurs</span>
              <span class="resume-value" id="statTotal">—</span>
              
            </div>
            <div class="resume-item">
              <span class="resume-label">Administrateurs</span>
          <span class="resume-value" id="statAdmin">—</span>
              
            </div>
            <div class="resume-item">
              <span class="resume-label">Responsables</span>
          <span class="resume-value" id="statResp">—</span>
              
            </div>
            <div class="resume-item">
               <span class="resume-label">Employés</span>
          <span class="resume-value" id="statEmp">—</span>
              
            </div>
            <div class="resume-item">
              <span class="resume-label">Comptes actifs</span>
          <span class="resume-value" id="statActifs">—</span>
            
            </div>
          </div>
        
      </aside>

    </div>

  
</div>

<!-- ==================== MODAL AJOUT (formulaire sur la même page) ==================== -->
<div class="modal-overlay" id="addModalOverlay">
  <div class="modal-box">
    <div class="modal-header">
      <h2>Nouvel utilisateur</h2>
      <button id="closeAddModalBtn"><i class="bi bi-x-lg"></i></button>
    </div>
    <form id="addForm">
      <div class="form-row">
        <div class="form-group">
          <label for="addNom">Nom</label>
          <input type="text" id="addNom" name="nom" required>
        </div>
        <div class="form-group">
          <label for="addPrenom">Prénom</label>
          <input type="text" id="addPrenom" name="prenom" required>
        </div>
      </div>

      <div class="form-group">
        <label for="addEmail">Email</label>
        <input type="email" id="addEmail" name="email" required>
      </div>

      <div class="form-group">
        <label for="addTelephone">Téléphone</label>
        <input type="text" id="addTelephone" name="telephone">
      </div>

      <div class="form-group">
        <label for="addPassword">Mot de passe</label>
        <input type="password" id="addPassword" name="password" required>
      </div>

      <div class="form-group">
        <label for="addRole">Rôle</label>
        <select id="addRole" name="role" required>
          <option value="">-- Choisir un rôle --</option>
          <option value="administrateur">Administrateur</option>
          <option value="responsable">Responsable</option>
          <option value="employe">Employé</option>
        </select>
      </div>

      <div class="form-group" id="addServiceField" style="display:none;">
        <label for="addService">Service</label>
        <select id="addService" name="idService"><option value="">-- Choisir un service --</option></select>
      </div>

      <div id="addError" class="form-error"></div>
      <button type="submit" class="btn-primary full-width">Créer le compte</button>
    </form>
  </div>
</div>

<!-- ==================== MODAL DÉTAILS ==================== -->
<div class="modal-overlay" id="detailsModalOverlay">
  <div class="modal-box">
    <div class="modal-header">
      <h2 id="detailsTitle">Détails</h2>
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
      <h2>Modifier l'utilisateur</h2>
      <button id="closeEditModalBtn"><i class="bi bi-x-lg"></i></button>
    </div>
    <form id="editForm">
      <input type="hidden" id="editId" name="idUtilisateur">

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

      <div class="form-group">
        <label for="editStatut">Statut</label>
        <select id="editStatut" name="statut">
          <option value="Actif">Actif</option>
          <option value="Inactif">Inactif</option>
        </select>
      </div>

      <p class="form-hint">Le rôle, le service et le mot de passe ne peuvent pas être modifiés ici.</p>

      <div id="editError" class="form-error"></div>
      <button type="submit" class="btn-primary full-width">Enregistrer</button>
    </form>
  </div>
</div>

<script>
  window.currentUserId = <?= json_encode($idUtilisateur) ?>;
</script>
<script src="../dashboard.js"></script>
<script src="utilisateurs.js"></script>

</body>
</html>
