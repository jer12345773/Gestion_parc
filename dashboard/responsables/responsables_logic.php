<?php
session_start();
require_once __DIR__ . "/../../config.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../../login/login.html");
    exit;
}

$role = $_SESSION["role"] ?? "employe";

if ($role !== "administrateur") {
    header("Location: ../dashboard.php");
    exit;
}

$nom = $_SESSION["nom"] ?? "";
$prenom = $_SESSION["prenom"] ?? "";
$idUtilisateur = $_SESSION["user_id"];
$pageActuelle = basename($_SERVER["PHP_SELF"]);

// ==================== NOTIFICATIONS (header) ====================
$notifications = [];
$n = $pdo->query("SELECT COUNT(*) FROM Demande WHERE statut = 'Envoyée'")->fetchColumn();
if ($n > 0) $notifications[] = ["icon" => "bi-envelope", "text" => "$n nouvelle(s) demande(s)"];
$n = $pdo->query("SELECT COUNT(*) FROM Panne WHERE statut = 'Signalée'")->fetchColumn();
if ($n > 0) $notifications[] = ["icon" => "bi-exclamation-triangle text-red", "text" => "$n panne(s) critique(s)"];
$nbNotifs = count($notifications);

// ==================== MENU "AJOUTER" ====================
$quickAddItems = [
    ["icon" => "bi-person-plus", "label" => "Nouvel utilisateur", "url" => "../utilisateurs/utilisateurs.php?action=nouveau"],
    ["icon" => "bi-tags", "label" => "Nouvelle catégorie", "url" => "../categories/categories.php?action=nouveau"],
    ["icon" => "bi-diagram-3", "label" => "Nouveau service", "url" => "../services/services.php?action=nouveau"],
    ["icon" => "bi-laptop", "label" => "Nouvel équipement", "url" => "../equipements/equipements.php?action=nouveau"],
];

// ==================== MENU LATÉRAL GROUPÉ ====================
$menuGroups = [];
$menuTop = ["icon" => "bi-speedometer2", "label" => "Tableau de bord", "url" => "../dashboard.php"];

$menuGroups[] = ["label" => "Gestion", "items" => [
    ["icon" => "bi-laptop", "label" => "Équipements", "url" => "../equipements/equipements.php"],
    ["icon" => "bi-tags", "label" => "Catégories", "url" => "../categories/categories.php"],
    ["icon" => "bi-diagram-3", "label" => "Services", "url" => "../services/services.php"],
    ["icon" => "bi-people", "label" => "Employés", "url" => "../employes/employes.php"],
    ["icon" => "bi-person-badge", "label" => "Responsables", "url" => "responsables.php"],
]];

$menuGroups[] = ["label" => "Suivi", "items" => [
    ["icon" => "bi-box-arrow-in-right", "label" => "Affectations", "url" => "../affectations/affectations.php"],
    ["icon" => "bi-envelope", "label" => "Demandes", "url" => "../demandes/demandes.php"],
    ["icon" => "bi-exclamation-triangle", "label" => "Pannes", "url" => "../pannes/pannes.php"],
]];

$menuGroups[] = ["label" => "Administration", "items" => [
    ["icon" => "bi-person-plus", "label" => "Utilisateurs", "url" => "../utilisateurs/utilisateurs.php"],
    ["icon" => "bi-shield-lock", "label" => "Administrateurs", "url" => "../administrateurs/administrateurs.php"],
]];

function estActif($page, $pageActuelle) {
    return $page === $pageActuelle ? "active" : "";
}

