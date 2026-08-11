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

// ==================== GET : liste des services avec compteurs ====================
if ($method === "GET" && $action === "list") {
    $services = $pdo->query(
        "SELECT s.idService, s.nom, s.description,
                (SELECT COUNT(*) FROM Employe e WHERE e.idService = s.idService) AS nbEmployes,
                (SELECT COUNT(*) FROM Equipement eq WHERE eq.idService = s.idService) AS nbEquipements
         FROM Service s
         ORDER BY s.nom"
    )->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(["success" => true, "services" => $services]);
    exit;
}

// ==================== GET : détails d'un service ====================
if ($method === "GET" && $action === "details") {
    $id = $_GET["id"] ?? null;
    if (!$id) { echo json_encode(["success" => false, "message" => "Identifiant manquant."]); exit; }

    $stmt = $pdo->prepare("SELECT idService, nom, description FROM Service WHERE idService = :id");
    $stmt->execute(["id" => $id]);
    $service = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$service) { echo json_encode(["success" => false, "message" => "Service introuvable."]); exit; }

    $empStmt = $pdo->prepare(
        "SELECT e.matricule, u.nom, u.prenom
         FROM Employe e JOIN Utilisateur u ON u.idUtilisateur = e.idUtilisateur
         WHERE e.idService = :id ORDER BY u.nom"
    );
    $empStmt->execute(["id" => $id]);
    $employes = $empStmt->fetchAll(PDO::FETCH_ASSOC);

    $eqStmt = $pdo->prepare(
        "SELECT marque, modele, etat FROM Equipement WHERE idService = :id ORDER BY marque"
    );
    $eqStmt->execute(["id" => $id]);
    $equipements = $eqStmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(["success" => true, "service" => $service, "employes" => $employes, "equipements" => $equipements]);
    exit;
}

// ==================== POST : création / modification / suppression ====================
if ($method === "POST") {
    $data = json_decode(file_get_contents("php://input"), true);
    $subAction = $data["action"] ?? "";

    if ($subAction === "delete") {
        $id = $data["idService"] ?? null;
        if (!$id) { echo json_encode(["success" => false, "message" => "Identifiant manquant."]); exit; }

        $checkEmp = $pdo->prepare("SELECT COUNT(*) FROM Employe WHERE idService = :id");
        $checkEmp->execute(["id" => $id]);
        $checkEq = $pdo->prepare("SELECT COUNT(*) FROM Equipement WHERE idService = :id");
        $checkEq->execute(["id" => $id]);

        if ($checkEmp->fetchColumn() > 0 || $checkEq->fetchColumn() > 0) {
            echo json_encode(["success" => false, "message" => "Impossible de supprimer : ce service contient encore des employés ou des équipements."]);
            exit;
        }

        $pdo->prepare("DELETE FROM Service WHERE idService = :id")->execute(["id" => $id]);
        echo json_encode(["success" => true, "message" => "Service supprimé."]);
        exit;
    }

    $nom = trim($data["nom"] ?? "");
    $description = trim($data["description"] ?? "");
    $idService = $data["idService"] ?? null;

    if (empty($nom)) {
        echo json_encode(["success" => false, "message" => "Le nom est obligatoire."]);
        exit;
    }

    $checkNom = $pdo->prepare("SELECT idService FROM Service WHERE nom = :nom" . ($idService ? " AND idService != :id" : ""));
    $params = ["nom" => $nom];
    if ($idService) $params["id"] = $idService;
    $checkNom->execute($params);
    if ($checkNom->fetch()) {
        echo json_encode(["success" => false, "message" => "Un service porte déjà ce nom."]);
        exit;
    }

    if ($subAction === "update" && $idService) {
        $stmt = $pdo->prepare("UPDATE Service SET nom = :nom, description = :description WHERE idService = :id");
        $stmt->execute(["nom" => $nom, "description" => $description, "id" => $idService]);
        echo json_encode(["success" => true, "message" => "Service modifié avec succès."]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO Service (nom, description) VALUES (:nom, :description)");
        $stmt->execute(["nom" => $nom, "description" => $description]);
        echo json_encode(["success" => true, "message" => "Service ajouté avec succès."]);
    }
    exit;
}

echo json_encode(["success" => false, "message" => "Requête invalide."]);