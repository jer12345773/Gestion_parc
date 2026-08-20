<?php
session_start();
require_once __DIR__ . "/../../config.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../../login/login.html");
    exit;
}

$role = $_SESSION["role"] ?? "employe";
$nom = $_SESSION["nom"] ?? "";
$prenom = $_SESSION["prenom"] ?? "";
$matricule = $_SESSION["matricule"] ?? null;
$idUtilisateur = $_SESSION["user_id"];
$pageActuelle = basename($_SERVER["PHP_SELF"]);

$idServiceResponsable = null;
if ($role === "responsable") {
    $stmt = $pdo->prepare("SELECT idService FROM Responsable WHERE idUtilisateur = :id");
    $stmt->execute(["id" => $idUtilisateur]);
    $idServiceResponsable = $stmt->fetchColumn();
}

// ==================== NOTIFICATIONS (header) ====================
$notifications = [];
if ($role === "administrateur") {
    $n = $pdo->query("SELECT COUNT(*) FROM Demande WHERE statut = 'Envoyée'")->fetchColumn();
    if ($n > 0) $notifications[] = ["icon" => "bi-envelope", "text" => "$n nouvelle(s) demande(s)"];
    $n = $pdo->query("SELECT COUNT(*) FROM Panne WHERE statut = 'Signalée'")->fetchColumn();
    if ($n > 0) $notifications[] = ["icon" => "bi-exclamation-triangle text-red", "text" => "$n panne(s) critique(s)"];
} elseif ($role === "responsable") {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM Demande WHERE idResponsable = :id AND statut = 'Envoyée'");
    $stmt->execute(["id" => $idUtilisateur]); $n = $stmt->fetchColumn();
    if ($n > 0) $notifications[] = ["icon" => "bi-envelope", "text" => "$n nouvelle(s) demande(s)"];
} else {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM Demande WHERE matricule = :m AND statut = 'traitée'");
    $stmt->execute(["m" => $matricule]); $n = $stmt->fetchColumn();
    if ($n > 0) $notifications[] = ["icon" => "bi-check-circle", "text" => "$n demande(s) validée(s)"];
}
$nbNotifs = count($notifications);

// ==================== MENU "AJOUTER" ====================
if ($role === "administrateur") {
    $quickAddItems = [
        ["icon" => "bi-person-plus", "label" => "Nouvel utilisateur", "url" => "../utilisateurs/utilisateurs.php?action=nouveau"],
        ["icon" => "bi-tags", "label" => "Nouvelle catégorie", "url" => "../categories/categories.php?action=nouveau"],
        ["icon" => "bi-diagram-3", "label" => "Nouveau service", "url" => "../services/services.php?action=nouveau"],
        ["icon" => "bi-laptop", "label" => "Nouvel équipement", "url" => "../equipements/equipements.php?action=nouveau"],
    ];
} elseif ($role === "responsable") {
    $quickAddItems = [
        ["icon" => "bi-laptop", "label" => "Nouvel équipement", "url" => "../equipements/equipements.php?action=nouveau"],
        ["icon" => "bi-box-arrow-in-right", "label" => "Nouvelle affectation", "url" => "../affectations/affectations.php?action=nouveau"],
    ];
} else {
    $quickAddItems = [
        ["icon" => "bi-envelope", "label" => "Nouvelle demande", "url" => "../demandes/demandes.php?action=nouvelle"],
    ];
}

// ==================== MENU LATÉRAL GROUPÉ ====================
$menuGroups = [];
$menuTop = ["icon" => "bi-speedometer2", "label" => "Tableau de bord", "url" => "../dashboard.php"];

$gestionItems = [
    ["icon" => "bi-laptop", "label" => "Équipements", "url" => "../equipements/equipements.php"],
];
if ($role === "administrateur") {
    $gestionItems[] = ["icon" => "bi-tags", "label" => "Catégories", "url" => "../categories/categories.php"];
    $gestionItems[] = ["icon" => "bi-diagram-3", "label" => "Services", "url" => "../services/services.php"];
}
if ($role === "administrateur" || $role === "responsable") {
    $gestionItems[] = ["icon" => "bi-people", "label" => "Employés", "url" => "../employes/employes.php"];
}
if ($role === "administrateur") {
    $gestionItems[] = ["icon" => "bi-person-badge", "label" => "Responsables", "url" => "../responsables/responsables.php"];
}
$menuGroups[] = ["label" => "Gestion", "items" => $gestionItems];

$suiviItems = [];
if ($role === "administrateur" || $role === "responsable") {
    $suiviItems[] = ["icon" => "bi-box-arrow-in-right", "label" => "Affectations", "url" => "../affectations/affectations.php"];
}
$suiviItems[] = ["icon" => "bi-envelope", "label" => "Demandes", "url" => "../demandes/demandes.php"];
$suiviItems[] = ["icon" => "bi-exclamation-triangle", "label" => "Pannes", "url" => "pannes.php"];
$menuGroups[] = ["label" => "Suivi", "items" => $suiviItems];

if ($role === "administrateur") {
    $menuGroups[] = ["label" => "Administration", "items" => [
        ["icon" => "bi-person-plus", "label" => "Utilisateurs", "url" => "../utilisateurs/utilisateurs.php"],
        ["icon" => "bi-shield-lock", "label" => "Administrateurs", "url" => "../administrateurs/administrateurs.php"],
    ]];
}

function estActif($page, $pageActuelle) {
    return $page === $pageActuelle ? "active" : "";
}
