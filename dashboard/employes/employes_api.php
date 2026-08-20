<?php
session_start();
require_once __DIR__ . "/../../config.php";
header('Content-Type: application/json');

if (!isset($_SESSION["user_id"]) || !in_array($_SESSION["role"] ?? "", ["administrateur", "responsable"])) {
    http_response_code(403);
    echo json_encode(["success" => false, "message" => "Accès non autorisé."]);
    exit;
}

$role = $_SESSION["role"];
$idUtilisateur = $_SESSION["user_id"];

$idServiceResponsable = null;
if ($role === "responsable") {
    $stmt = $pdo->prepare("SELECT idService FROM Responsable WHERE idUtilisateur = :id");
    $stmt->execute(["id" => $idUtilisateur]);
    $idServiceResponsable = $stmt->fetchColumn();
}

$method = $_SERVER["REQUEST_METHOD"];
$action = $_GET["action"] ?? null;

// ==================== GET : services (admin uniquement, pour filtres/formulaire) ====================
if ($method === "GET" && $action === "services") {
    if ($role !== "administrateur") { echo json_encode(["success" => false, "message" => "Accès non autorisé."]); exit; }
    $services = $pdo->query("SELECT idService, nom FROM Service ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(["success" => true, "services" => $services]);
    exit;
}

// ==================== GET : liste des employés ====================
if ($method === "GET" && $action === "list") {
    $where = "1=1";
    $params = [];
    if ($role === "responsable") {
        $where = "e.idService = :s";
        $params["s"] = $idServiceResponsable;
    }

    $stmt = $pdo->prepare(
        "SELECT e.matricule, e.idService, u.idUtilisateur, u.nom, u.prenom, u.email, u.telephone, u.statut,
                s.nom AS serviceNom,
                (SELECT COUNT(*) FROM Affectation a WHERE a.matricule = e.matricule AND a.statut = 'Active') AS nbEquipements
         FROM Employe e
         JOIN Utilisateur u ON u.idUtilisateur = e.idUtilisateur
         LEFT JOIN Service s ON s.idService = e.idService
         WHERE $where
         ORDER BY u.nom"
    );
    $stmt->execute($params);
    $employes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($employes as &$e) $e["statut"] = $e["statut"] ?? "Actif";

    echo json_encode(["success" => true, "employes" => $employes]);
    exit;
}

// ==================== GET : détails d'un employé ====================
if ($method === "GET" && $action === "details") {
    $matricule = $_GET["matricule"] ?? null;
    if (!$matricule) { echo json_encode(["success" => false, "message" => "Matricule manquant."]); exit; }

    $where = "e.matricule = :m";
    $params = ["m" => $matricule];
    if ($role === "responsable") {
        $where .= " AND e.idService = :s";
        $params["s"] = $idServiceResponsable;
    }

    $stmt = $pdo->prepare(
        "SELECT e.matricule, e.idService, u.nom, u.prenom, u.email, u.telephone, u.statut, s.nom AS serviceNom
         FROM Employe e
         JOIN Utilisateur u ON u.idUtilisateur = e.idUtilisateur
         LEFT JOIN Service s ON s.idService = e.idService
         WHERE $where"
    );
    $stmt->execute($params);
    $employe = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$employe) { echo json_encode(["success" => false, "message" => "Employé introuvable."]); exit; }
    $employe["statut"] = $employe["statut"] ?? "Actif";

    $eqStmt = $pdo->prepare(
        "SELECT eq.marque, eq.modele, eq.etat FROM Affectation a
         JOIN Equipement eq ON eq.idEquipement = a.idEquipement
         WHERE a.matricule = :m AND a.statut = 'Active'"
    );
    $eqStmt->execute(["m" => $matricule]);
    $equipements = $eqStmt->fetchAll(PDO::FETCH_ASSOC);

    $panneStmt = $pdo->prepare(
        "SELECT description, dateDeclaration, statut FROM Panne WHERE matricule = :m ORDER BY dateDeclaration DESC LIMIT 10"
    );
    $panneStmt->execute(["m" => $matricule]);
    $pannes = $panneStmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(["success" => true, "employe" => $employe, "equipements" => $equipements, "pannes" => $pannes]);
    exit;
}

// ==================== POST : modification ====================
if ($method === "POST") {
    $data = json_decode(file_get_contents("php://input"), true);
    $subAction = $data["action"] ?? "";

    if ($subAction === "update") {
        $matricule = $data["matricule"] ?? null;
        $nom = trim($data["nom"] ?? "");
        $prenom = trim($data["prenom"] ?? "");
        $email = trim($data["email"] ?? "");
        $telephone = trim($data["telephone"] ?? "");
        $statut = $data["statut"] ?? "Actif";
        $idService = $data["idService"] ?? null;

        if (empty($matricule) || empty($nom) || empty($prenom) || empty($email)) {
            echo json_encode(["success" => false, "message" => "Veuillez remplir tous les champs obligatoires."]);
            exit;
        }

        // Vérifie le périmètre du responsable
        $check = $pdo->prepare("SELECT idUtilisateur, idService FROM Employe WHERE matricule = :m");
        $check->execute(["m" => $matricule]);
        $emp = $check->fetch(PDO::FETCH_ASSOC);
        if (!$emp) { echo json_encode(["success" => false, "message" => "Employé introuvable."]); exit; }

        if ($role === "responsable" && $emp["idService"] != $idServiceResponsable) {
            echo json_encode(["success" => false, "message" => "Cet employé n'appartient pas à votre service."]);
            exit;
        }

        $checkEmail = $pdo->prepare("SELECT idUtilisateur FROM Utilisateur WHERE email = :email AND idUtilisateur != :id");
        $checkEmail->execute(["email" => $email, "id" => $emp["idUtilisateur"]]);
        if ($checkEmail->fetch()) {
            echo json_encode(["success" => false, "message" => "Cet email est déjà utilisé par un autre compte."]);
            exit;
        }

        if (!in_array($statut, ["Actif", "Inactif"])) $statut = "Actif";

        $pdo->prepare(
            "UPDATE Utilisateur SET nom = :nom, prenom = :prenom, email = :email, telephone = :telephone, statut = :statut WHERE idUtilisateur = :id"
        )->execute(["nom" => $nom, "prenom" => $prenom, "email" => $email, "telephone" => $telephone, "statut" => $statut, "id" => $emp["idUtilisateur"]]);

        // Seul l'administrateur peut changer le service
        if ($role === "administrateur" && !empty($idService)) {
            $pdo->prepare("UPDATE Employe SET idService = :s WHERE matricule = :m")->execute(["s" => $idService, "m" => $matricule]);
        }

        echo json_encode(["success" => true, "message" => "Employé modifié avec succès."]);
        exit;
    }
}

echo json_encode(["success" => false, "message" => "Requête invalide."]);