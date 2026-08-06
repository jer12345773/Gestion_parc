<?php
session_start();
require_once __DIR__ . "/../config.php";
header('Content-Type: application/json');

// Accès réservé à l'administrateur (contrôle serveur — indépendant de la page HTML)
if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "administrateur") {
    http_response_code(403);
    echo json_encode(["success" => false, "message" => "Accès réservé à l'administrateur."]);
    exit;
}

// ---- GET : renvoie la liste des services (pour remplir le <select>) ----
if ($_SERVER["REQUEST_METHOD"] === "GET" && ($_GET["action"] ?? "") === "services") {
    $services = $pdo->query("SELECT idService, nom FROM Service ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(["success" => true, "services" => $services]);
    exit;
}

// ---- POST : crée l'utilisateur ----
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $data = json_decode(file_get_contents("php://input"), true);

    $nom = trim($data["nom"] ?? "");
    $prenom = trim($data["prenom"] ?? "");
    $email = trim($data["email"] ?? "");
    $telephone = trim($data["telephone"] ?? "");
    $password = trim($data["password"] ?? "");
    $role = $data["role"] ?? "";
    $matricule = trim($data["matricule"] ?? "");
    $idService = $data["idService"] ?? "";

    if (empty($nom) || empty($prenom) || empty($email) || empty($password) || empty($role)) {
        echo json_encode(["success" => false, "message" => "Veuillez remplir tous les champs obligatoires."]);
        exit;
    }
    if ($role === "employe" && (empty($matricule) || empty($idService))) {
        echo json_encode(["success" => false, "message" => "Matricule et service sont obligatoires pour un employé."]);
        exit;
    }
    if ($role === "responsable" && empty($idService)) {
        echo json_encode(["success" => false, "message" => "Le service est obligatoire pour un responsable."]);
        exit;
    }

    $check = $pdo->prepare("SELECT idUtilisateur FROM Utilisateur WHERE email = :email");
    $check->execute(["email" => $email]);
    if ($check->fetch()) {
        echo json_encode(["success" => false, "message" => "Cet email est déjà utilisé."]);
        exit;
    }

    try {
        $pdo->beginTransaction();

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare(
            "INSERT INTO Utilisateur (nom, prenom, email, telephone, mot_de_passe) VALUES (:nom, :prenom, :email, :telephone, :mdp)"
        );
        $stmt->execute(["nom" => $nom, "prenom" => $prenom, "email" => $email, "telephone" => $telephone, "mdp" => $hash]);

        $idUtilisateur = $pdo->lastInsertId();

        if ($role === "administrateur") {
            $pdo->prepare("INSERT INTO Administrateur (idUtilisateur) VALUES (:id)")->execute(["id" => $idUtilisateur]);
        } elseif ($role === "responsable") {
            $pdo->prepare("INSERT INTO Responsable (idUtilisateur, idService) VALUES (:id, :idService)")
                ->execute(["id" => $idUtilisateur, "idService" => $idService]);
        } elseif ($role === "employe") {
            $pdo->prepare("INSERT INTO Employe (matricule, idUtilisateur, idService) VALUES (:matricule, :id, :idService)")
                ->execute(["matricule" => $matricule, "id" => $idUtilisateur, "idService" => $idService]);
        }

        $pdo->commit();
        echo json_encode(["success" => true, "message" => "Compte créé avec succès."]);

    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(["success" => false, "message" => "Erreur lors de la création du compte."]);
    }
    exit;
}