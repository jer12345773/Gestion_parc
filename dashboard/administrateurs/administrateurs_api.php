<?php
session_start();
require_once __DIR__ . "/../../config.php";
header('Content-Type: application/json');

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "administrateur") {
    http_response_code(403);
    echo json_encode(["success" => false, "message" => "Accès réservé à l'administrateur."]);
    exit;
}

$idUtilisateurConnecte = $_SESSION["user_id"];
$method = $_SERVER["REQUEST_METHOD"];
$action = $_GET["action"] ?? null;

// ==================== GET : liste des administrateurs ====================
if ($method === "GET" && $action === "list") {
    $admins = $pdo->query(
        "SELECT a.idUtilisateur, u.nom, u.prenom, u.email, u.telephone, u.statut
         FROM Administrateur a
         JOIN Utilisateur u ON u.idUtilisateur = a.idUtilisateur
         ORDER BY u.nom"
    )->fetchAll(PDO::FETCH_ASSOC);

    foreach ($admins as &$a) $a["statut"] = $a["statut"] ?? "Actif";

    echo json_encode(["success" => true, "admins" => $admins]);
    exit;
}

// ==================== POST : modification / suppression ====================
if ($method === "POST") {
    $data = json_decode(file_get_contents("php://input"), true);
    $subAction = $data["action"] ?? "";

    // ---- SUPPRESSION ----
    if ($subAction === "delete") {
        $id = $data["idUtilisateur"] ?? null;
        if (!$id) { echo json_encode(["success" => false, "message" => "Identifiant manquant."]); exit; }

        if ((int)$id === (int)$idUtilisateurConnecte) {
            echo json_encode(["success" => false, "message" => "Vous ne pouvez pas supprimer votre propre compte."]);
            exit;
        }

        // Empêche de supprimer le dernier administrateur actif restant
        $checkCount = $pdo->query(
            "SELECT COUNT(*) FROM Administrateur a JOIN Utilisateur u ON u.idUtilisateur = a.idUtilisateur WHERE u.statut = 'Actif'"
        )->fetchColumn();

        $checkCible = $pdo->prepare("SELECT statut FROM Utilisateur WHERE idUtilisateur = :id");
        $checkCible->execute(["id" => $id]);
        $statutCible = $checkCible->fetchColumn();

        if ($statutCible === "Actif" && $checkCount <= 1) {
            echo json_encode(["success" => false, "message" => "Impossible de supprimer le dernier administrateur actif."]);
            exit;
        }

        $pdo->prepare("DELETE FROM Utilisateur WHERE idUtilisateur = :id")->execute(["id" => $id]);
        echo json_encode(["success" => true, "message" => "Administrateur supprimé."]);
        exit;
    }

    // ---- MODIFICATION ----
    $id = $data["idUtilisateur"] ?? null;
    $nom = trim($data["nom"] ?? "");
    $prenom = trim($data["prenom"] ?? "");
    $email = trim($data["email"] ?? "");
    $telephone = trim($data["telephone"] ?? "");
    $statut = $data["statut"] ?? "Actif";

    if (empty($id) || empty($nom) || empty($prenom) || empty($email)) {
        echo json_encode(["success" => false, "message" => "Veuillez remplir tous les champs obligatoires."]);
        exit;
    }
    if (!in_array($statut, ["Actif", "Inactif"])) $statut = "Actif";

    // Empêche de désactiver le dernier administrateur actif
    if ($statut === "Inactif") {
        $checkCount = $pdo->query(
            "SELECT COUNT(*) FROM Administrateur a JOIN Utilisateur u ON u.idUtilisateur = a.idUtilisateur WHERE u.statut = 'Actif'"
        )->fetchColumn();
        $checkCible = $pdo->prepare("SELECT statut FROM Utilisateur WHERE idUtilisateur = :id");
        $checkCible->execute(["id" => $id]);
        if ($checkCible->fetchColumn() === "Actif" && $checkCount <= 1) {
            echo json_encode(["success" => false, "message" => "Impossible de désactiver le dernier administrateur actif."]);
            exit;
        }
    }

    $checkEmail = $pdo->prepare("SELECT idUtilisateur FROM Utilisateur WHERE email = :email AND idUtilisateur != :id");
    $checkEmail->execute(["email" => $email, "id" => $id]);
    if ($checkEmail->fetch()) {
        echo json_encode(["success" => false, "message" => "Cet email est déjà utilisé par un autre compte."]);
        exit;
    }

    $pdo->prepare(
        "UPDATE Utilisateur SET nom = :nom, prenom = :prenom, email = :email, telephone = :telephone, statut = :statut WHERE idUtilisateur = :id"
    )->execute(["nom" => $nom, "prenom" => $prenom, "email" => $email, "telephone" => $telephone, "statut" => $statut, "id" => $id]);

    echo json_encode(["success" => true, "message" => "Administrateur modifié avec succès."]);
    exit;
}

echo json_encode(["success" => false, "message" => "Requête invalide."]);

