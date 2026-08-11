
<?php require_once "equipements_logic.php"; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Gestion des équipements</title>
<link rel="stylesheet" href="../dashboard.css">
<link rel="stylesheet" href="equipements.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
</head>
<body data-role="<?= htmlspecialchars($role) ?>">

<header class="topbar">
  <div class="topbar-left">
    <button class="hamburger-btn" id="hamburgerBtn" aria-label="Menu"><i class="bi bi-list"></i></button>
    <div class="logo"><i class="bi bi-hdd-stack-fill"></i> GestEQ</div>
  </div>
  <div class="topbar-search">
    <i class="bi bi-search"></i>
    <input type="text" id="topSearchInput" placeholder="Rechercher...">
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
    <div class="user-block">
      <div class="avatar-small"><?= strtoupper(substr($prenom, 0, 1) . substr($nom, 0, 1)) ?></div>
      <div class="user-text">
        <span class="user-name"><?= htmlspecialchars($prenom . " " . $nom) ?></span>
        <span class="user-role badge-role-<?= $role ?>"><?= htmlspecialchars(ucfirst($role)) ?></span>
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
      <h1>Gestion des équipements</h1>
      <div class="page-header-actions">
        <button class="btn-secondary" id="toggleFiltersBtn"><i class="bi bi-funnel"></i> Filtres</button>
        <?php if ($role === "administrateur" || $role === "responsable"): ?>
        <button class="btn-primary" id="openAddModalBtn"><i class="bi bi-plus-lg"></i> Ajouter</button>
        <?php endif; ?>
      </div>
    </div>

    <!-- Barre de recherche -->
    <section class="search-bar-section">
      <div class="search-bar">
        <i class="bi bi-search"></i>
        <input type="text" id="searchInput" placeholder="Rechercher par identifiant, marque, modèle, catégorie, service, état...">
      </div>
    </section>

    <!-- Filtres (masqués par défaut, affichés au clic sur le bouton Filtres) -->
    <section class="search-filters" id="filtersPanel" style="display:none;">
      <div class="filters-grid">
        <div class="filter-item">
          <label>Catégorie</label>
          <select id="filterCategorie"><option value="">Toutes</option></select>
        </div>
        <?php if ($role === "administrateur"): ?>
        <div class="filter-item">
          <label>Service</label>
          <select id="filterService"><option value="">Tous</option></select>
        </div>
        <?php endif; ?>
        <div class="filter-item">
          <label>État</label>
          <select id="filterEtat">
            <option value="">Tous</option>
            <option value="Disponible">Disponible</option>
            <option value="En service">En service</option>
            <option value="En panne">En panne</option>
            <option value="Réformé">Réformé</option>
          </select>
        </div>
        <?php if ($role === "administrateur" || $role === "responsable"): ?>
        <div class="filter-item">
          <label>Date d'achat</label>
          <input type="date" id="filterDateAchat">
        </div>
        <div class="filter-item">
          <label>Garantie</label>
          <select id="filterGarantie">
            <option value="">Toutes</option>
            <option value="sous">Sous garantie</option>
            <option value="hors">Hors garantie</option>
          </select>
        </div>
        <?php endif; ?>
        <div class="filter-item filter-reset">
          <button class="btn-secondary" id="resetFiltersBtn"><i class="bi bi-x-circle"></i> Réinitialiser</button>
        </div>
      </div>
    </section>

    <!-- Tableau -->
    <section class="table-wrapper">
      <table class="data-table">
        <thead>
          <tr>
            <th>N° ID</th>
            <th>Marque</th>
            <th>Modèle</th>
            <th>Catégorie</th>
            <?php if ($role === "administrateur"): ?><th>Service</th><?php endif; ?>
            <th>État</th>
            <th>Affecté à</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody id="equipementsTableBody">
          <tr><td colspan="8" class="loading">Chargement...</td></tr>
        </tbody>
      </table>
    </section>

    <div class="pagination" id="pagination"></div>

    <!-- Répartition par catégorie -->
    <section class="repartition-block">
      <h3>Répartition par catégorie</h3>
      <div class="tags-wrapper" id="categoryTags">
        <span class="tag-loading">Chargement...</span>
      </div>
    </section>

    <!-- Répartition par service (admin uniquement) -->
    <?php if ($role === "administrateur"): ?>
    <section class="repartition-block">
      <h3>Répartition par service</h3>
      <div class="tags-wrapper" id="serviceTags">
        <span class="tag-loading">Chargement...</span>
      </div>
    </section>
    <?php endif; ?>

    <!-- Résumé (visible pour responsable et administrateur uniquement) -->
    <?php if ($role === "administrateur" || $role === "responsable"): ?>
    <section class="resume-block">
      <h3><i class="bi bi-bar-chart"></i> Résumé</h3>
      <div class="resume-grid">
        <div class="resume-item">
          <span class="resume-label">Total équipements</span>
          <span class="resume-value" id="statTotal">—</span>
        </div>
        <div class="resume-item">
          <span class="resume-label">Équipements disponibles</span>
          <span class="resume-value" id="statDisponible">—</span>
        </div>
        <div class="resume-item">
          <span class="resume-label">Équipements en panne</span>
          <span class="resume-value" id="statPanne">—</span>
        </div>
        <div class="resume-item">
          <span class="resume-label">Équipements en service</span>
          <span class="resume-value" id="statService">—</span>
        </div>
        <div class="resume-item">
          <span class="resume-label">Équipements hors service</span>
          <span class="resume-value" id="statHorsService">—</span>
        </div>
        <div class="resume-item">
          <span class="resume-label">Équipements réformés</span>
          <span class="resume-value" id="statReforme">—</span>
        </div>
      </div>
    </section>
    <?php endif; ?>

  </main>
</div>

<!-- ==================== MODAL AJOUT / MODIFICATION ==================== -->
<div class="modal-overlay" id="modalOverlay">
  <div class="modal-box">
    <div class="modal-header">
      <h2 id="modalTitle">Nouvel équipement</h2>
      <button id="closeModalBtn"><i class="bi bi-x-lg"></i></button>
    </div>
    <form id="equipementForm">
      <input type="hidden" id="idEquipement" name="idEquipement">

      <div class="form-row">
        <div class="form-group">
          <label for="marque">Marque</label>
          <input type="text" id="marque" name="marque" required>
        </div>
        <div class="form-group">
          <label for="modele">Modèle</label>
          <input type="text" id="modele" name="modele" required>
        </div>
      </div>

      <div class="form-group">
        <label for="numeroSerie">Numéro de série</label>
        <input type="text" id="numeroSerie" name="numeroSerie" required>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label for="idCategorie">Catégorie</label>
          <select id="idCategorie" name="idCategorie" required></select>
        </div>
        <?php if ($role === "administrateur"): ?>
        <div class="form-group">
          <label for="idService">Service</label>
          <select id="idService" name="idService" required></select>
        </div>
        <?php endif; ?>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label for="dateAchat">Date d'achat</label>
          <input type="date" id="dateAchat" name="dateAchat">
        </div>
        <div class="form-group">
          <label for="prixAchat">Prix d'achat (FCFA)</label>
          <input type="number" id="prixAchat" name="prixAchat" step="0.01" min="0">
        </div>
      </div>

      <div class="form-group">
        <label for="etat">État</label>
        <select id="etat" name="etat" required>
          <option value="Disponible">Disponible</option>
          <option value="En service">En service</option>
          <option value="En panne">En panne</option>
          <option value="Réformé">Réformé</option>
        </select>
      </div>

      <div id="formError" class="form-error"></div>
      <button type="submit" class="btn-primary full-width">Enregistrer</button>
    </form>
  </div>
</div>

<!-- ==================== MODAL DÉTAILS ==================== -->
<div class="modal-overlay" id="detailsModalOverlay">
  <div class="modal-box modal-large">
    <div class="modal-header">
      <h2>Détails de l'équipement</h2>
      <button id="closeDetailsModalBtn"><i class="bi bi-x-lg"></i></button>
    </div>
    <div id="detailsContent" class="details-content">
      <p class="loading">Chargement...</p>
    </div>
  </div>
</div>

<!-- ==================== MODAL AFFECTER ==================== -->
<div class="modal-overlay" id="affecterModalOverlay">
  <div class="modal-box">
    <div class="modal-header">
      <h2>Affecter l'équipement</h2>
      <button id="closeAffecterModalBtn"><i class="bi bi-x-lg"></i></button>
    </div>
    <form id="affecterForm">
      <input type="hidden" id="affecterIdEquipement" name="idEquipement">
      <div class="form-group">
        <label for="affecterMatricule">Employé</label>
        <select id="affecterMatricule" name="matricule" required></select>
      </div>
      <div class="form-group">
        <label for="affecterDate">Date d'affectation</label>
        <input type="date" id="affecterDate" name="dateAffectation" required>
      </div>
      <div id="affecterError" class="form-error"></div>
      <button type="submit" class="btn-primary full-width">Confirmer l'affectation</button>
    </form>
  </div>
</div>

<!-- ==================== MODAL DÉCLARER / RÉSOUDRE PANNE ==================== -->
<div class="modal-overlay" id="panneModalOverlay">
  <div class="modal-box">
    <div class="modal-header">
      <h2 id="panneModalTitle">Déclarer une panne</h2>
      <button id="closePanneModalBtn"><i class="bi bi-x-lg"></i></button>
    </div>
    <form id="panneForm">
      <input type="hidden" id="panneIdEquipement" name="idEquipement">
      <div class="form-group" id="panneDescriptionGroup">
        <label for="panneDescription">Description de la panne</label>
        <textarea id="panneDescription" name="description" rows="4"></textarea>
      </div>
      <div id="panneError" class="form-error"></div>
      <button type="submit" class="btn-primary full-width" id="panneSubmitBtn">Envoyer</button>
    </form>
  </div>
</div>

<script>
  window.userRole = <?= json_encode($role) ?>;
  window.userMatricule = <?= json_encode($matricule) ?>;
</script>
<script src="../dashboard.js"></script>
<script src="equipements.js"></script>

</body>
</html>
