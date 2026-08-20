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

// ==================== GET : services (filtre + formulaire) ====================
if ($method === "GET" && $action === "services") {
    $services = $pdo->query("SELECT idService, nom FROM Service ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(["success" => true, "services" => $services]);
    exit;
}

// ==================== GET : liste des responsables ====================
if ($method === "GET" && $action === "list") {
    $responsables = $pdo->query(
        "SELECT r.idUtilisateur, r.idService, u.nom, u.prenom, u.email, u.telephone, u.statut, s.nom AS serviceNom,
                (SELECT COUNT(*) FROM Employe e WHERE e.idService = r.idService) AS nbEmployes
         FROM Responsable r
         JOIN Utilisateur u ON u.idUtilisateur = r.idUtilisateur
         LEFT JOIN Service s ON s.idService = r.idService
         ORDER BY u.nom"
    )->fetchAll(PDO::FETCH_ASSOC);

    foreach ($responsables as &$r) $r["statut"] = $r["statut"] ?? "Actif";

    $servicesSansResponsable = $pdo->query(
        "SELECT COUNT(*) FROM Service s WHERE NOT EXISTS (SELECT 1 FROM Responsable r WHERE r.idService = s.idService)"
    )->fetchColumn();

    echo json_encode(["success" => true, "responsables" => $responsables, "servicesSansResponsable" => (int)$servicesSansResponsable]);
    exit;
}

// ==================== GET : détails d'un responsable ====================
if ($method === "GET" && $action === "details") {
    $id = $_GET["id"] ?? null;
    if (!$id) { echo json_encode(["success" => false, "message" => "Identifiant manquant."]); exit; }

    $stmt = $pdo->prepare(
        "SELECT r.idUtilisateur, r.idService, u.nom, u.prenom, u.email, u.telephone, u.statut, s.nom AS serviceNom
         FROM Responsable r
         JOIN Utilisateur u ON u.idUtilisateur = r.idUtilisateur
         LEFT JOIN Service s ON s.idService = r.idService
         WHERE r.idUtilisateur = :id"
    );
    $stmt->execute(["id" => $id]);
    $responsable = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$responsable) { echo json_encode(["success" => false, "message" => "Responsable introuvable."]); exit; }
    $responsable["statut"] = $responsable["statut"] ?? "Actif";

    $empStmt = $pdo->prepare(
        "SELECT e.matricule, u.nom, u.prenom FROM Employe e JOIN Utilisateur u ON u.idUtilisateur = e.idUtilisateur
         WHERE e.idService = :s ORDER BY u.nom"
    );
    $empStmt->execute(["s" => $responsable["idService"]]);
    $employes = $empStmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(["success" => true, "responsable" => $responsable, "employes" => $employes]);
    exit;
}

// ==================== POST : modification ====================
if ($method === "POST") {
    $data = json_decode(file_get_contents("php://input"), true);
    $subAction = $data["action"] ?? "";

    if ($subAction === "update") {
        $id = $data["idUtilisateur"] ?? null;
        $nom = trim($data["nom"] ?? "");
        $prenom = trim($data["prenom"] ?? "");
        $email = trim($data["email"] ?? "");
        $telephone = trim($data["telephone"] ?? "");
        $idService = $data["idService"] ?? null;
        $statut = $data["statut"] ?? "Actif";

        if (empty($id) || empty($nom) || empty($prenom) || empty($email) || empty($idService)) {
            echo json_encode(["success" => false, "message" => "Veuillez remplir tous les champs obligatoires."]);
            exit;
        }
        if (!in_array($statut, ["Actif", "Inactif"])) $statut = "Actif";

        $checkEmail = $pdo->prepare("SELECT idUtilisateur FROM Utilisateur WHERE email = :email AND idUtilisateur != :id");
        $checkEmail->execute(["email" => $email, "id" => $id]);
        if ($checkEmail->fetch()) {
            echo json_encode(["success" => false, "message" => "Cet email est déjà utilisé par un autre compte."]);
            exit;
        }

        $pdo->prepare(
            "UPDATE Utilisateur SET nom = :nom, prenom = :prenom, email = :email, telephone = :telephone, statut = :statut WHERE idUtilisateur = :id"
        )->execute(["nom" => $nom, "prenom" => $prenom, "email" => $email, "telephone" => $telephone, "statut" => $statut, "id" => $id]);

        $pdo->prepare("UPDATE Responsable SET idService = :s WHERE idUtilisateur = :id")
            ->execute(["s" => $idService, "id" => $id]);

        echo json_encode(["success" => true, "message" => "Responsable modifié avec succès."]);
        exit;
    }
}

echo json_encode(["success" => false, "message" => "Requête invalide."]);

