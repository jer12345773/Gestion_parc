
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

// ==================== GET : liste des services (pour le formulaire d'ajout) ====================
if ($method === "GET" && $action === "services") {
    $services = $pdo->query("SELECT idService, nom FROM Service ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(["success" => true, "services" => $services]);
    exit;
}

// ==================== GET : liste de tous les utilisateurs (avec rôle, service, statut) ====================
if ($method === "GET" && $action === "list") {
    $utilisateurs = $pdo->query("SELECT idUtilisateur, nom, prenom, email, telephone, statut FROM Utilisateur ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);

    $admins = $pdo->query("SELECT idUtilisateur FROM Administrateur")->fetchAll(PDO::FETCH_COLUMN);
    $respMap = $pdo->query("SELECT idUtilisateur, idService FROM Responsable")->fetchAll(PDO::FETCH_KEY_PAIR);
    $empMap = $pdo->query("SELECT idUtilisateur, idService FROM Employe")->fetchAll(PDO::FETCH_KEY_PAIR);
    $servicesMap = $pdo->query("SELECT idService, nom FROM Service")->fetchAll(PDO::FETCH_KEY_PAIR);

    $users = array_map(function ($u) use ($admins, $respMap, $empMap, $servicesMap) {
        $id = $u["idUtilisateur"];
        if (in_array($id, $admins)) {
            $u["role"] = "administrateur";
            $u["serviceNom"] = null;
        } elseif (isset($respMap[$id])) {
            $u["role"] = "responsable";
            $u["serviceNom"] = $servicesMap[$respMap[$id]] ?? null;
        } elseif (isset($empMap[$id])) {
            $u["role"] = "employe";
            $u["serviceNom"] = $servicesMap[$empMap[$id]] ?? null;
        } else {
            $u["role"] = "inconnu";
            $u["serviceNom"] = null;
        }
        $u["statut"] = $u["statut"] ?? "Actif";
        return $u;
    }, $utilisateurs);

    echo json_encode(["success" => true, "users" => $users]);
    exit;
}

// ==================== GET : détails d'un utilisateur ====================
if ($method === "GET" && $action === "details") {
    $id = $_GET["id"] ?? null;
    if (!$id) { echo json_encode(["success" => false, "message" => "Identifiant manquant."]); exit; }

    $stmt = $pdo->prepare("SELECT idUtilisateur, nom, prenom, email, telephone, statut FROM Utilisateur WHERE idUtilisateur = :id");
    $stmt->execute(["id" => $id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) { echo json_encode(["success" => false, "message" => "Utilisateur introuvable."]); exit; }

    $role = determinerRole($pdo, $id);
    $user["role"] = $role;
    $user["statut"] = $user["statut"] ?? "Actif";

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

// ==================== POST : création / modification / suppression ====================
if ($method === "POST") {
    $data = json_decode(file_get_contents("php://input"), true);
    $subAction = $data["action"] ?? "";

    // ---- CRÉATION ----
    if ($subAction === "create") {
        $nom = trim($data["nom"] ?? "");
        $prenom = trim($data["prenom"] ?? "");
        $email = trim($data["email"] ?? "");
        $telephone = trim($data["telephone"] ?? "");
        $password = trim($data["password"] ?? "");
        $role = $data["role"] ?? "";
        $idService = $data["idService"] ?? null;

        if (empty($nom) || empty($prenom) || empty($email) || empty($password) || empty($role)) {
            echo json_encode(["success" => false, "message" => "Veuillez remplir tous les champs obligatoires."]);
            exit;
        }

        if (($role === "responsable" || $role === "employe") && empty($idService)) {
            // fallback si la ligne ci-dessus a une coquille dans un environnement strict
        }
        if (($role === "responsable" || $role === "employe") && empty($idService)) {
            echo json_encode(["success" => false, "message" => "Le service est obligatoire pour ce rôle."]);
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

            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare(
                "INSERT INTO Utilisateur (nom, prenom, email, telephone, mot_de_passe, statut)
                 VALUES (:nom, :prenom, :email, :telephone, :mdp, 'Actif')"
            );
            $stmt->execute(["nom" => $nom, "prenom" => $prenom, "email" => $email, "telephone" => $telephone, "mdp" => $hash]);

            $idUtilisateur = $pdo->lastInsertId();

            if ($role === "administrateur") {
                $pdo->prepare("INSERT INTO Administrateur (idUtilisateur) VALUES (:id)")->execute(["id" => $idUtilisateur]);

            } elseif ($role === "responsable") {
                $pdo->prepare("INSERT INTO Responsable (idUtilisateur, idService) VALUES (:id, :idService)")
                    ->execute(["id" => $idUtilisateur, "idService" => $idService]);

            } elseif ($role === "employe") {
                $matricule = "EMP-" . str_pad($idUtilisateur, 4, "0", STR_PAD_LEFT);
                $pdo->prepare("INSERT INTO Employe (matricule, idUtilisateur, idService) VALUES (:matricule, :id, :idService)")
                    ->execute(["matricule" => $matricule, "id" => $idUtilisateur, "idService" => $idService]);
            } else {
                throw new Exception("Rôle invalide.");
            }

            $pdo->commit();
            echo json_encode(["success" => true, "message" => "Utilisateur créé avec succès."]);

        } catch (Exception $e) {
            $pdo->rollBack();
            echo json_encode(["success" => false, "message" => "Erreur lors de la création du compte."]);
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
    $statut = $data["statut"] ?? "Actif";

    if (empty($id) || empty($nom) || empty($prenom) || empty($email)) {
        echo json_encode(["success" => false, "message" => "Veuillez remplir tous les champs obligatoires."]);
        exit;
    }

    if (!in_array($statut, ["Actif", "Inactif"])) {
        $statut = "Actif";
    }

    $checkEmail = $pdo->prepare("SELECT idUtilisateur FROM Utilisateur WHERE email = :email AND idUtilisateur != :id");
    $checkEmail->execute(["email" => $email, "id" => $id]);
    if ($checkEmail->fetch()) {
        echo json_encode(["success" => false, "message" => "Cet email est déjà utilisé par un autre compte."]);
        exit;
    }

    $stmt = $pdo->prepare(
        "UPDATE Utilisateur SET nom = :nom, prenom = :prenom, email = :email, telephone = :telephone, statut = :statut WHERE idUtilisateur = :id"
    );
    $stmt->execute(["nom" => $nom, "prenom" => $prenom, "email" => $email, "telephone" => $telephone, "statut" => $statut, "id" => $id]);

    echo json_encode(["success" => true, "message" => "Utilisateur modifié avec succès."]);
    exit;
}

echo json_encode(["success" => false, "message" => "Requête invalide."]);