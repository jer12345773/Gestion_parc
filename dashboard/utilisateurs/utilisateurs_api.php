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

// Détermine le rôle d'un utilisateur donné
function determinerRole($pdo, $id) {
    $check = $pdo->prepare("SELECT idUtilisateur FROM Administrateur WHERE idUtilisateur = :id");
    $check->execute(["id" => $id]);
    if ($check->fetch()) return "administrateur";

    $check = $pdo->prepare("SELECT idUtilisateur FROM Responsable WHERE idUtilisateur = :id");
    $check->execute(["id" => $id]);
    if ($check->fetch()) return "responsable";

    $check = $pdo->prepare("SELECT matricule FROM Employe WHERE idUtilisateur = :id");
    $check->execute(["id" => $id]);
    if ($check->fetch()) return "employe";

    return "inconnu";
}

// ==================== GET : liste de tous les utilisateurs avec leur rôle ====================
if ($method === "GET" && $action === "list") {
    $utilisateurs = $pdo->query("SELECT idUtilisateur, nom, prenom, email, telephone FROM Utilisateur ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);

    $admins = $pdo->query("SELECT idUtilisateur FROM Administrateur")->fetchAll(PDO::FETCH_COLUMN);
    $responsables = $pdo->query("SELECT idUtilisateur FROM Responsable")->fetchAll(PDO::FETCH_COLUMN);
    $employes = $pdo->query("SELECT idUtilisateur FROM Employe")->fetchAll(PDO::FETCH_COLUMN);

    $users = array_map(function ($u) use ($admins, $responsables, $employes) {
        if (in_array($u["idUtilisateur"], $admins)) $u["role"] = "administrateur";
        elseif (in_array($u["idUtilisateur"], $responsables)) $u["role"] = "responsable";
        elseif (in_array($u["idUtilisateur"], $employes)) $u["role"] = "employe";
        else $u["role"] = "inconnu";
        return $u;
    }, $utilisateurs);

    echo json_encode(["success" => true, "users" => $users, "currentUserId" => $idUtilisateurConnecte]);
    exit;
}

// ==================== GET : détails d'un utilisateur ====================
if ($method === "GET" && $action === "details") {
    $id = $_GET["id"] ?? null;
    if (!$id) { echo json_encode(["success" => false, "message" => "Identifiant manquant."]); exit; }

// ==================== GET : liste des services (pour le formulaire) ====================
if ($method === "GET" && $action === "services") {
    try {
        $services = $pdo->query("SELECT idService, nom FROM Service ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(["success" => true, "services" => $services]);
    } catch (Exception $e) {
        echo json_encode(["success" => false, "message" => $e->getMessage()]);
    }
    exit;
}


    $stmt = $pdo->prepare("SELECT idUtilisateur, nom, prenom, email, telephone FROM Utilisateur WHERE idUtilisateur = :id");
    $stmt->execute(["id" => $id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) { echo json_encode(["success" => false, "message" => "Utilisateur introuvable."]); exit; }

    $role = determinerRole($pdo, $id);
    $user["role"] = $role;

    if ($role === "employe") {
        $stmt = $pdo->prepare(
            "SELECT e.matricule, s.nom AS serviceNom FROM Employe e
             LEFT JOIN Service s ON s.idService = e.idService
             WHERE e.idUtilisateur = :id"
        );
        $stmt->execute(["id" => $id]);
        $extra = $stmt->fetch(PDO::FETCH_ASSOC);
        $user["matricule"] = $extra["matricule"] ?? null;
        $user["serviceNom"] = $extra["serviceNom"] ?? null;
    } elseif ($role === "responsable") {
        $stmt = $pdo->prepare(
            "SELECT s.nom AS serviceNom FROM Responsable r
             LEFT JOIN Service s ON s.idService = r.idService
             WHERE r.idUtilisateur = :id"
        );
        $stmt->execute(["id" => $id]);
        $extra = $stmt->fetch(PDO::FETCH_ASSOC);
        $user["serviceNom"] = $extra["serviceNom"] ?? null;
    }

    echo json_encode(["success" => true, "user" => $user]);
    exit;
}

// ==================== POST : modification / suppression ====================
if ($method === "POST") {
    $data = json_decode(file_get_contents("php://input"), true);
    $subAction = $data["action"] ?? "";
// ---- CRÉATION ----
    if ($subAction === "create") {
        $nom = trim($data["nom"] ?? "");
        $prenom = trim($data["prenom"] ?? "");
        $email = trim($data["email"] ?? "");
        $telephone = trim($data["telephone"] ?? "");
        $motDePasse = $data["motDePasse"] ?? "";
        $role = $data["role"] ?? "";
        $idService = $data["idService"] ?? null;
        $matricule = trim($data["matricule"] ?? "");

        if (empty($nom) || empty($prenom) || empty($email) || empty($motDePasse) || empty($role)) {
            echo json_encode(["success" => false, "message" => "Veuillez remplir tous les champs obligatoires."]);
            exit;
        }

        if (!in_array($role, ["administrateur", "responsable", "employe"])) {
            echo json_encode(["success" => false, "message" => "Rôle invalide."]);
            exit;
        }

        if (($role === "responsable" || $role === "employe") && empty($idService)) {
            echo json_encode(["success" => false, "message" => "Veuillez sélectionner un service."]);
            exit;
        }

        if ($role === "employe" && empty($matricule)) {
            echo json_encode(["success" => false, "message" => "Le matricule est obligatoire pour un employé."]);
            exit;
        }

        $checkEmail = $pdo->prepare("SELECT idUtilisateur FROM Utilisateur WHERE email = :email");
        $checkEmail->execute(["email" => $email]);
        if ($checkEmail->fetch()) {
            echo json_encode(["success" => false, "message" => "Cet email est déjà utilisé."]);
            exit;
        }

        try {
            $pdo->beginTransaction();

            $hash = password_hash($motDePasse, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare(
                "INSERT INTO Utilisateur (nom, prenom, email, telephone, motDePasse) VALUES (:nom, :prenom, :email, :telephone, :motDePasse)"
            );
            $stmt->execute(["nom" => $nom, "prenom" => $prenom, "email" => $email, "telephone" => $telephone, "motDePasse" => $hash]);
            $nouvelId = $pdo->lastInsertId();

            if ($role === "administrateur") {
                $pdo->prepare("INSERT INTO Administrateur (idUtilisateur) VALUES (:id)")->execute(["id" => $nouvelId]);
            } elseif ($role === "responsable") {
                $pdo->prepare("INSERT INTO Responsable (idUtilisateur, idService) VALUES (:id, :idService)")
                    ->execute(["id" => $nouvelId, "idService" => $idService]);
            } elseif ($role === "employe") {
                $pdo->prepare("INSERT INTO Employe (idUtilisateur, idService, matricule) VALUES (:id, :idService, :matricule)")
                    ->execute(["id" => $nouvelId, "idService" => $idService, "matricule" => $matricule]);
            }

            $pdo->commit();
            echo json_encode(["success" => true, "message" => "Utilisateur créé avec succès."]);
        } catch (Exception $e) {
            $pdo->rollBack();
            echo json_encode(["success" => false, "message" => "Erreur lors de la création : " . $e->getMessage()]);
        }
        exit;
    }
    // ---- SUPPRESSION ----
    if ($subAction === "delete") {
        $id = $data["idUtilisateur"] ?? null;
        if (!$id) { echo json_encode(["success" => false, "message" => "Identifiant manquant."]); exit; }

        if ((int)$id === (int)$idUtilisateurConnecte) {
            echo json_encode(["success" => false, "message" => "Vous ne pouvez pas supprimer votre propre compte."]);
            exit;
        }

        try {
            // ON DELETE CASCADE gère Administrateur/Responsable automatiquement.
            // Pour Employe, la suppression échoue si des équipements/pannes/demandes/affectations y font référence.
            $pdo->prepare("DELETE FROM Utilisateur WHERE idUtilisateur = :id")->execute(["id" => $id]);
            echo json_encode(["success" => true, "message" => "Utilisateur supprimé."]);
        } catch (Exception $e) {
            echo json_encode(["success" => false, "message" => "Impossible de supprimer : cet utilisateur est référencé ailleurs (équipements, pannes, demandes ou affectations)."]);
        }
        exit;
    }

    // ---- MODIFICATION ----
    $id = $data["idUtilisateur"] ?? null;
    $nom = trim($data["nom"] ?? "");
    $prenom = trim($data["prenom"] ?? "");
    $email = trim($data["email"] ?? "");
    $telephone = trim($data["telephone"] ?? "");

    if (empty($id) || empty($nom) || empty($prenom) || empty($email)) {
        echo json_encode(["success" => false, "message" => "Veuillez remplir tous les champs obligatoires."]);
        exit;
    }

    $checkEmail = $pdo->prepare("SELECT idUtilisateur FROM Utilisateur WHERE email = :email AND idUtilisateur != :id");
    $checkEmail->execute(["email" => $email, "id" => $id]);
    if ($checkEmail->fetch()) {
        echo json_encode(["success" => false, "message" => "Cet email est déjà utilisé par un autre compte."]);
        exit;
    }

    $stmt = $pdo->prepare(
        "UPDATE Utilisateur SET nom = :nom, prenom = :prenom, email = :email, telephone = :telephone WHERE idUtilisateur = :id"
    );
    $stmt->execute(["nom" => $nom, "prenom" => $prenom, "email" => $email, "telephone" => $telephone, "id" => $id]);

    echo json_encode(["success" => true, "message" => "Utilisateur modifié avec succès."]);
    exit;
}

echo json_encode(["success" => false, "message" => "Requête invalide."]);
