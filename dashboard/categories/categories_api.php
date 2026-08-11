<?php
session_start();
require_once __DIR__ . "/../../config.php";
header('Content-Type: application/json');

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "administrateur") {
    http_response_code(403);
    echo json_encode(["success" => false, "message" => "Accès réservé à l'administrateur."]);
    exit;
}

$method = $_SERVER["REQUEST_METHOD"];
$action = $_GET["action"] ?? null;

// ==================== GET : liste des catégories avec compteur d'équipements ====================
if ($method === "GET" && $action === "list") {
    $categories = $pdo->query(
        "SELECT c.idCategorie, c.nom, c.description, COUNT(e.idEquipement) AS nbEquipements
         FROM Categorie c
         LEFT JOIN Equipement e ON e.idCategorie = c.idCategorie
         GROUP BY c.idCategorie, c.nom, c.description
         ORDER BY c.nom"
    )->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(["success" => true, "categories" => $categories]);
    exit;
}

// ==================== POST : création / modification / suppression ====================
if ($method === "POST") {
    $data = json_decode(file_get_contents("php://input"), true);
    $subAction = $data["action"] ?? "";

    if ($subAction === "delete") {
        $id = $data["idCategorie"] ?? null;
        if (!$id) { echo json_encode(["success" => false, "message" => "Identifiant manquant."]); exit; }

        $check = $pdo->prepare("SELECT COUNT(*) FROM Equipement WHERE idCategorie = :id");
        $check->execute(["id" => $id]);
        if ($check->fetchColumn() > 0) {
            echo json_encode(["success" => false, "message" => "Impossible de supprimer : des équipements utilisent cette catégorie."]);
            exit;
        }

        $pdo->prepare("DELETE FROM Categorie WHERE idCategorie = :id")->execute(["id" => $id]);
        echo json_encode(["success" => true, "message" => "Catégorie supprimée."]);
        exit;
    }

    $nom = trim($data["nom"] ?? "");
    $description = trim($data["description"] ?? "");
    $idCategorie = $data["idCategorie"] ?? null;

    if (empty($nom)) {
        echo json_encode(["success" => false, "message" => "Le nom est obligatoire."]);
        exit;
    }

    // Vérifie l'unicité du nom (contrainte UNIQUE en base)
    $checkNom = $pdo->prepare("SELECT idCategorie FROM Categorie WHERE nom = :nom" . ($idCategorie ? " AND idCategorie != :id" : ""));
    $params = ["nom" => $nom];
    if ($idCategorie) $params["id"] = $idCategorie;
    $checkNom->execute($params);
    if ($checkNom->fetch()) {
        echo json_encode(["success" => false, "message" => "Une catégorie porte déjà ce nom."]);
        exit;
    }

    if ($subAction === "update" && $idCategorie) {
        $stmt = $pdo->prepare("UPDATE Categorie SET nom = :nom, description = :description WHERE idCategorie = :id");
        $stmt->execute(["nom" => $nom, "description" => $description, "id" => $idCategorie]);
        echo json_encode(["success" => true, "message" => "Catégorie modifiée avec succès."]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO Categorie (nom, description) VALUES (:nom, :description)");
        $stmt->execute(["nom" => $nom, "description" => $description]);
        echo json_encode(["success" => true, "message" => "Catégorie ajoutée avec succès."]);
    }
    exit;
}

echo json_encode(["success" => false, "message" => "Requête invalide."]);

