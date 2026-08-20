<?php
session_start();
require_once __DIR__ . "/../config.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login/login.html");
    exit;
}

$role = $_SESSION["role"] ?? "employe";
$nom = $_SESSION["nom"] ?? "";
$prenom = $_SESSION["prenom"] ?? "";
$matricule = $_SESSION["matricule"] ?? null;
$idUtilisateur = $_SESSION["user_id"];
$derniereConnexion = $_SESSION["derniere_connexion"] ?? null;

$pageActuelle = basename($_SERVER["PHP_SELF"]);

$idServiceResponsable = null;
if ($role === "responsable") {
    $stmt = $pdo->prepare("SELECT idService FROM Responsable WHERE idUtilisateur = :id");
    $stmt->execute(["id" => $idUtilisateur]);
    $idServiceResponsable = $stmt->fetchColumn();
}

// ==================== RÉSUMÉ (panneau droit) ====================
if ($role === "administrateur") {
    $resumeEquipements = $pdo->query("SELECT COUNT(*) FROM Equipement")->fetchColumn();
    $resumeEmployes = $pdo->query("SELECT COUNT(*) FROM Employe")->fetchColumn();
    $resumePannesOuvertes = $pdo->query("SELECT COUNT(*) FROM Panne WHERE statut != 'Résolue'")->fetchColumn();
    $resumeDemandes = $pdo->query("SELECT COUNT(*) FROM Demande WHERE statut != 'traitée'")->fetchColumn();

} elseif ($role === "responsable") {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM Equipement WHERE idService = :s");
    $stmt->execute(["s" => $idServiceResponsable]); $resumeEquipements = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM Employe WHERE idService = :s");
    $stmt->execute(["s" => $idServiceResponsable]); $resumeEmployes = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM Panne p JOIN Employe e ON e.matricule = p.matricule WHERE e.idService = :s AND p.statut != 'Résolue'");
    $stmt->execute(["s" => $idServiceResponsable]); $resumePannesOuvertes = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM Demande d JOIN Employe e ON e.matricule = d.matricule WHERE e.idService = :s AND d.statut != 'traitée'");
    $stmt->execute(["s" => $idServiceResponsable]); $resumeDemandes = $stmt->fetchColumn();

} else { // employe
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM Affectation WHERE matricule = :m AND statut = 'Active'");
    $stmt->execute(["m" => $matricule]); $resumeEquipements = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM Panne WHERE matricule = :m AND statut != 'Résolue'");
    $stmt->execute(["m" => $matricule]); $resumePannesOuvertes = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM Demande WHERE matricule = :m AND statut != 'traitée'");
    $stmt->execute(["m" => $matricule]); $resumeDemandes = $stmt->fetchColumn();
}

// ==================== CARTES DE STATISTIQUES (zone centrale) ====================
$nbEquipements = $resumeEquipements;
$nbPannes = $resumePannesOuvertes;
$nbDemandes = $resumeDemandes;

if ($role === "administrateur" || $role === "responsable") {
    $nbEmployes = $resumeEmployes;

    if ($role === "administrateur") {
        $nbAffectations = $pdo->query("SELECT COUNT(*) FROM Affectation WHERE statut = 'Active'")->fetchColumn();
        $nbServices = $pdo->query("SELECT COUNT(*) FROM Service")->fetchColumn();
        $nbResponsables = $pdo->query("SELECT COUNT(*) FROM Responsable")->fetchColumn();
    } else {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM Affectation a JOIN Employe e ON e.matricule = a.matricule WHERE e.idService = :s AND a.statut = 'Active'");
        $stmt->execute(["s" => $idServiceResponsable]); $nbAffectations = $stmt->fetchColumn();
    }
}

// ==================== ALERTES IMPORTANTES ====================
if ($role === "administrateur") {
    $pannesCritiques = $pdo->query("SELECT COUNT(*) FROM Panne WHERE statut = 'Signalée'")->fetchColumn();
    $demandesUrgentes = $pdo->query("SELECT COUNT(*) FROM Demande WHERE statut = 'Envoyée'")->fetchColumn();
    $equipementsHS = $pdo->query("SELECT COUNT(*) FROM Equipement WHERE etat = 'En panne'")->fetchColumn();

} elseif ($role === "responsable") {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM Panne p JOIN Employe e ON e.matricule = p.matricule WHERE e.idService = :s AND p.statut = 'Signalée'");
    $stmt->execute(["s" => $idServiceResponsable]); $pannesCritiques = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM Demande d JOIN Employe e ON e.matricule = d.matricule WHERE e.idService = :s AND d.statut = 'Envoyée'");
    $stmt->execute(["s" => $idServiceResponsable]); $demandesUrgentes = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM Equipement WHERE idService = :s AND etat = 'En panne'");
    $stmt->execute(["s" => $idServiceResponsable]); $equipementsHS = $stmt->fetchColumn();

} else {
    $pannesCritiques = 0;
    $demandesUrgentes = 0;
    $equipementsHS = 0;
}

$alertes = [];
if ($pannesCritiques > 0) $alertes[] = ["color" => "red", "icon" => "bi-exclamation-triangle-fill", "text" => "$pannesCritiques panne(s) critique(s)"];
if ($demandesUrgentes > 0) $alertes[] = ["color" => "orange", "icon" => "bi-envelope-fill", "text" => "$demandesUrgentes demande(s) urgente(s)"];
if ($equipementsHS > 0) $alertes[] = ["color" => "yellow", "icon" => "bi-tools", "text" => "$equipementsHS équipement(s) HS"];

// ==================== NOTIFICATIONS (cloche du header) ====================
$notifications = [];
foreach ($alertes as $a) {
    $iconClass = $a["color"] === "red" ? "bi-exclamation-triangle text-red" : $a["icon"];
    $notifications[] = ["icon" => $iconClass, "text" => $a["text"]];
}
if ($role === "employe") {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM Demande WHERE matricule = :m AND statut = 'traitée'");
    $stmt->execute(["m" => $matricule]); $n = $stmt->fetchColumn();
    if ($n > 0) $notifications[] = ["icon" => "bi-check-circle", "text" => "$n demande(s) validée(s)"];
}
$nbNotifs = count($notifications);

// ==================== GRAPHIQUES ====================
if ($role === "administrateur") {
    $parCategorie = $pdo->query(
        "SELECT c.nom, COUNT(e.idEquipement) AS total FROM Categorie c
         LEFT JOIN Equipement e ON e.idCategorie = c.idCategorie GROUP BY c.idCategorie, c.nom"
    )->fetchAll(PDO::FETCH_ASSOC);

    $parMois = $pdo->query(
        "SELECT DATE_FORMAT(dateDeclaration, '%Y-%m') AS mois, COUNT(*) AS total FROM Panne
         WHERE dateDeclaration >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) GROUP BY mois ORDER BY mois"
    )->fetchAll(PDO::FETCH_ASSOC);

    $parService = $pdo->query(
        "SELECT s.nom, COUNT(e.idEquipement) AS total FROM Service s
         LEFT JOIN Equipement e ON e.idService = s.idService GROUP BY s.idService, s.nom"
    )->fetchAll(PDO::FETCH_ASSOC);

    $parEtatRaw = $pdo->query("SELECT etat, COUNT(*) AS total FROM Equipement GROUP BY etat")->fetchAll(PDO::FETCH_ASSOC);

} elseif ($role === "responsable") {
    $stmt = $pdo->prepare(
        "SELECT c.nom, COUNT(e.idEquipement) AS total FROM Categorie c
         LEFT JOIN Equipement e ON e.idCategorie = c.idCategorie AND e.idService = :s
         GROUP BY c.idCategorie, c.nom"
    );
    $stmt->execute(["s" => $idServiceResponsable]);
    $parCategorie = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->prepare(
        "SELECT DATE_FORMAT(p.dateDeclaration, '%Y-%m') AS mois, COUNT(*) AS total
         FROM Panne p JOIN Employe e ON e.matricule = p.matricule
         WHERE e.idService = :s AND p.dateDeclaration >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
         GROUP BY mois ORDER BY mois"
    );
    $stmt->execute(["s" => $idServiceResponsable]);
    $parMois = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->prepare("SELECT etat, COUNT(*) AS total FROM Equipement WHERE idService = :s GROUP BY etat");
    $stmt->execute(["s" => $idServiceResponsable]);
    $parEtatRaw = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $parService = [];
} else {
    $parCategorie = []; $parMois = []; $parService = []; $parEtatRaw = [];
}

$labelsCategories = array_column($parCategorie, "nom");
$valeursCategories = array_column($parCategorie, "total");
$labelsMois = array_column($parMois, "mois");
$valeursMois = array_column($parMois, "total");
$labelsService = array_column($parService, "nom");
$valeursService = array_column($parService, "total");

// Équipements par état — ordre fixe pour un affichage cohérent
$etatsOrdre = ["Disponible", "En service", "En panne", "Réformé"];
$etatMap = array_column($parEtatRaw, "total", "etat");
$labelsEtat = $etatsOrdre;
$valeursEtat = array_map(function($e) use ($etatMap){
    return (int)($etatMap[$e] ?? 0);
}, $etatsOrdre);

// ==================== ACTIVITÉS RÉCENTES ====================
if ($role === "administrateur") {
    $activites = $pdo->query(
        "SELECT 'ajout_equipement' AS type, dateAchat AS date_action, CONCAT('Équipement ajouté : ', marque, ' ', modele) AS libelle
         FROM Equipement WHERE dateAchat IS NOT NULL
         UNION ALL
         SELECT 'affectation', dateAffectation, CONCAT('Affectation créée pour ', matricule) FROM Affectation
         UNION ALL
         SELECT 'demande', dateEnvoit, CONCAT('Demande de ', matricule, ' — ', statut) FROM Demande
         UNION ALL
         SELECT 'panne', dateDeclaration, CONCAT('Panne signalée par ', matricule) FROM Panne
         ORDER BY date_action DESC LIMIT 10"
    )->fetchAll(PDO::FETCH_ASSOC);

} elseif ($role === "responsable") {
    $activites = $pdo->prepare(
        "SELECT 'ajout_equipement' AS type, eq.dateAchat AS date_action, CONCAT('Équipement ajouté : ', eq.marque, ' ', eq.modele) AS libelle
         FROM Equipement eq WHERE eq.idService = :s1 AND eq.dateAchat IS NOT NULL
         UNION ALL
         SELECT 'affectation', a.dateAffectation, CONCAT('Affectation créée pour ', a.matricule)
         FROM Affectation a JOIN Employe e ON e.matricule = a.matricule WHERE e.idService = :s2
         UNION ALL
         SELECT 'demande', d.dateEnvoit, CONCAT('Demande de ', d.matricule, ' — ', d.statut)
         FROM Demande d JOIN Employe e ON e.matricule = d.matricule WHERE e.idService = :s3
         UNION ALL
         SELECT 'panne', p.dateDeclaration, CONCAT('Panne signalée par ', p.matricule)
         FROM Panne p JOIN Employe e ON e.matricule = p.matricule WHERE e.idService = :s4
         ORDER BY date_action DESC LIMIT 10"
    );
    $activites->execute(["s1" => $idServiceResponsable, "s2" => $idServiceResponsable, "s3" => $idServiceResponsable, "s4" => $idServiceResponsable]);
    $activites = $activites->fetchAll(PDO::FETCH_ASSOC);

} else {
    $activites = $pdo->prepare(
        "SELECT 'demande' AS type, dateEnvoit AS date_action, CONCAT('Demande — ', statut) AS libelle FROM Demande WHERE matricule = :m1
         UNION ALL
         SELECT 'panne', dateDeclaration, CONCAT('Panne — ', statut) FROM Panne WHERE matricule = :m2
         ORDER BY date_action DESC LIMIT 10"
    );
    $activites->execute(["m1" => $matricule, "m2" => $matricule]);
    $activites = $activites->fetchAll(PDO::FETCH_ASSOC);
}

$icones = [
    "ajout_equipement" => "bi-laptop", "affectation" => "bi-box-arrow-in-right",
    "demande" => "bi-envelope", "panne" => "bi-exclamation-triangle"
];

function estActif($page, $pageActuelle) {
    return $page === $pageActuelle ? "active" : "";
}

// ==================== MENU "AJOUTER" SELON LE RÔLE ====================
if ($role === "administrateur") {
    $quickAddItems = [
        ["icon" => "bi-person-plus", "label" => "Nouvel utilisateur", "url" => "utilisateurs/utilisateurs.php?action=nouveau"],
        ["icon" => "bi-tags", "label" => "Nouvelle catégorie", "url" => "categories/categories.php?action=nouveau"],
        ["icon" => "bi-diagram-3", "label" => "Nouveau service", "url" => "services/services.php?action=nouveau"],
        ["icon" => "bi-laptop", "label" => "Nouvel équipement", "url" => "equipements/equipements.php?action=nouveau"],
    ];
} elseif ($role === "responsable") {
    $quickAddItems = [
        ["icon" => "bi-laptop", "label" => "Nouvel équipement", "url" => "equipements/equipements.php?action=nouveau"],
        ["icon" => "bi-box-arrow-in-right", "label" => "Nouvelle affectation", "url" => "affectations/affectations.php?action=nouvelle"],
    ];
} else {
    $quickAddItems = [
        ["icon" => "bi-envelope", "label" => "Nouvelle demande", "url" => "demandes/demandes.php?action=nouvelle"],
    ];
}


// ==================== MENU LATÉRAL, GROUPÉ (Gestion / Suivi / Administration) ====================
$menuGroups = [];
$menuTop = ["icon" => "bi-speedometer2", "label" => "Tableau de bord", "url" => "dashboard.php"];

$gestionItems = [];
if ($role === "administrateur" || $role === "responsable") {
    $gestionItems[] = ["icon" => "bi-laptop", "label" => "Équipements", "url" => "equipements/equipements.php"];
    if ($role === "administrateur") {
        $gestionItems[] = ["icon" => "bi-tags", "label" => "Catégories", "url" => "categories/categories.php"];
        $gestionItems[] = ["icon" => "bi-diagram-3", "label" => "Services", "url" => "services/services.php"];
    }
    $gestionItems[] = ["icon" => "bi-people", "label" => "Employés", "url" => "employes/employes.php"];
    if ($role === "administrateur") {
        $gestionItems[] = ["icon" => "bi-person-badge", "label" => "Responsables", "url" => "responsables/responsables.php"];
    }
} else {
    $gestionItems[] = ["icon" => "bi-laptop", "label" => "Équipements", "url" => "equipements/equipements.php"];
}
$menuGroups[] = ["label" => "Gestion", "items" => $gestionItems];

$suiviItems = [];
if ($role === "administrateur" || $role === "responsable") {
    $suiviItems[] = ["icon" => "bi-box-arrow-in-right", "label" => "Affectations", "url" => "affectations/affectations.php"];
}
$suiviItems[] = ["icon" => "bi-envelope", "label" => "Demandes", "url" => "demandes/demandes.php"];
$suiviItems[] = ["icon" => "bi-exclamation-triangle", "label" => "Pannes", "url" => "pannes/pannes.php"];
$menuGroups[] = ["label" => "Suivi", "items" => $suiviItems];

if ($role === "administrateur") {
    $menuGroups[] = ["label" => "Administration", "items" => [
        ["icon" => "bi-person-plus", "label" => "Utilisateurs", "url" => "utilisateurs/utilisateurs.php"],
        ["icon" => "bi-shield-lock", "label" => "Administrateurs", "url" => "administrateurs/administrateurs.php"],
    ]];
}
