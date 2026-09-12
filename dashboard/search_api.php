<?php
session_start();
require_once __DIR__ . "/../config.php";
header('Content-Type: application/json');

if (!isset($_SESSION["user_id"])) {
    http_response_code(401);
    echo json_encode(["success" => false, "results" => []]);
    exit;
}

$role = $_SESSION["role"] ?? "employe";
$idUtilisateur = $_SESSION["user_id"];
$matriculeSession = $_SESSION["matricule"] ?? null;

$idServiceResponsable = null;
if ($role === "responsable") {
    $stmt = $pdo->prepare("SELECT idService FROM Responsable WHERE idUtilisateur = :id");
    $stmt->execute(["id" => $idUtilisateur]);
    $idServiceResponsable = $stmt->fetchColumn();
}

$q = trim($_GET["q"] ?? "");
if (mb_strlen($q) < 2) {
    echo json_encode(["success" => true, "results" => []]);
    exit;
}
$like = "%$q%";
$results = [];

// ==================== ÉQUIPEMENTS ====================
if ($role === "administrateur") {
    $stmt = $pdo->prepare(
        "SELECT idEquipement, marque, modele, numeroSerie FROM Equipement
         WHERE marque LIKE :q OR modele LIKE :q OR numeroSerie LIKE :q LIMIT 5"
    );
    $stmt->execute(["q" => $like]);
} elseif ($role === "responsable") {
    $stmt = $pdo->prepare(
        "SELECT idEquipement, marque, modele, numeroSerie FROM Equipement
         WHERE idService = :s AND (marque LIKE :q OR modele LIKE :q OR numeroSerie LIKE :q) LIMIT 5"
    );
    $stmt->execute(["s" => $idServiceResponsable, "q" => $like]);
} else {
    $stmt = $pdo->prepare(
        "SELECT idEquipement, marque, modele, numeroSerie FROM Equipement
         WHERE matricule = :m AND (marque LIKE :q OR modele LIKE :q OR numeroSerie LIKE :q) LIMIT 5"
    );
    $stmt->execute(["m" => $matriculeSession, "q" => $like]);
}
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $results[] = [
        "type" => "Équipement",
        "icon" => "bi-laptop",
        "label" => $r["marque"] . " " . $r["modele"],
        "sub" => "N° série : " . $r["numeroSerie"],
        "path" => "equipements/equipements.php"
    ];
}

// ==================== EMPLOYÉS (admin + responsable) ====================
if ($role === "administrateur" || $role === "responsable") {
    if ($role === "administrateur") {
        $stmt = $pdo->prepare(
            "SELECT e.matricule, u.nom, u.prenom, u.email FROM Employe e JOIN Utilisateur u ON u.idUtilisateur = e.idUtilisateur
             WHERE u.nom LIKE :q OR u.prenom LIKE :q OR e.matricule LIKE :q OR u.email LIKE :q LIMIT 5"
        );
        $stmt->execute(["q" => $like]);
    } else {
        $stmt = $pdo->prepare(
            "SELECT e.matricule, u.nom, u.prenom, u.email FROM Employe e JOIN Utilisateur u ON u.idUtilisateur = e.idUtilisateur
             WHERE e.idService = :s AND (u.nom LIKE :q OR u.prenom LIKE :q OR e.matricule LIKE :q OR u.email LIKE :q) LIMIT 5"
        );
        $stmt->execute(["s" => $idServiceResponsable, "q" => $like]);
    }
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $results[] = [
            "type" => "Employé",
            "icon" => "bi-person",
            "label" => $r["prenom"] . " " . $r["nom"],
            "sub" => $r["matricule"],
            "path" => "employes/employes.php"
        ];
    }
}

// ==================== RESPONSABLES (admin uniquement) ====================
if ($role === "administrateur") {
    $stmt = $pdo->prepare(
        "SELECT r.idUtilisateur, u.nom, u.prenom, u.email FROM Responsable r
         JOIN Utilisateur u ON u.idUtilisateur = r.idUtilisateur
         WHERE u.nom LIKE :q OR u.prenom LIKE :q OR u.email LIKE :q LIMIT 5"
    );
    $stmt->execute(["q" => $like]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $results[] = [
            "type" => "Responsable",
            "icon" => "bi-person-badge",
            "label" => $r["prenom"] . " " . $r["nom"],
            "sub" => $r["email"],
            "path" => "responsables/responsables.php"
        ];
    }
}





// ==================== ADMINISTRATEURS (admin uniquement) ====================
if ($role === "administrateur") {
    $stmt = $pdo->prepare(
        "SELECT a.idUtilisateur, u.nom, u.prenom, u.email FROM Administrateur a
         JOIN Utilisateur u ON u.idUtilisateur = a.idUtilisateur
         WHERE u.nom LIKE :q OR u.prenom LIKE :q OR u.email LIKE :q LIMIT 5"
    );
    $stmt->execute(["q" => $like]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $results[] = [
            "type" => "Administrateur",
            "icon" => "bi-shield-lock",
            "label" => $r["prenom"] . " " . $r["nom"],
            "sub" => $r["email"],
            "path" => "administrateurs/administrateurs.php"
        ];
    }
}


// ==================== SERVICES (admin uniquement) ====================
if ($role === "administrateur") {
    $stmt = $pdo->prepare("SELECT idService, nom FROM Service WHERE nom LIKE :q LIMIT 5");
    $stmt->execute(["q" => $like]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $results[] = [
            "type" => "Service",
            "icon" => "bi-diagram-3",
            "label" => $r["nom"],
            "sub" => "",
            "path" => "services/services.php"
        ];
    }

    // ==================== CATÉGORIES (admin uniquement) ====================
    $stmt = $pdo->prepare("SELECT idCategorie, nom FROM Categorie WHERE nom LIKE :q LIMIT 5");
    $stmt->execute(["q" => $like]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $results[] = [
            "type" => "Catégorie",
            "icon" => "bi-tags",
            "label" => $r["nom"],
            "sub" => "",
            "path" => "categories/categories.php"
        ];
    }
}

echo json_encode(["success" => true, "results" => $results]);
