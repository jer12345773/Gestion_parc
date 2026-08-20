<?php
session_start();
require_once __DIR__ . "/../../config.php";
header('Content-Type: application/json');

if (!isset($_SESSION["user_id"])) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Non authentifié."]);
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

function clauseScope($role, $idServiceResponsable, $matriculeSession, &$params) {
    if ($role === "responsable") {
        $params["scopeService"] = $idServiceResponsable;
        return "emp.idService = :scopeService";
    }
    if ($role === "employe") {
        $params["scopeMatricule"] = $matriculeSession;
        return "d.matricule = :scopeMatricule";
    }
    return "1=1";
}

$method = $_SERVER["REQUEST_METHOD"];
$action = $_GET["action"] ?? null;

// ==================== GET : services (admin uniquement, pour filtre) ====================
if ($method === "GET" && $action === "services") {
    if ($role !== "administrateur") { echo json_encode(["success" => false, "message" => "Accès non autorisé."]); exit; }
    $services = $pdo->query("SELECT idService, nom FROM Service ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(["success" => true, "services" => $services]);
    exit;
}

// ==================== GET : liste paginée + stats ====================
if ($method === "GET" && $action === "list") {
    $page = max(1, (int)($_GET["page"] ?? 1));
    $limit = max(1, (int)($_GET["limit"] ?? 10));
    $offset = ($page - 1) * $limit;

    $where = [];
    $params = [];
    $where[] = clauseScope($role, $idServiceResponsable, $matriculeSession, $params);

    if (!empty($_GET["statut"])) { $where[] = "d.statut = :statut"; $params["statut"] = $_GET["statut"]; }
    if (!empty($_GET["service"]) && $role === "administrateur") { $where[] = "emp.idService = :svc"; $params["svc"] = $_GET["service"]; }
    if (!empty($_GET["recherche"])) {
        $where[] = "d.description LIKE :rech";
        $params["rech"] = "%" . $_GET["recherche"] . "%";
    }

    $whereClause = implode(" AND ", $where);

    $baseFrom = "FROM Demande d
                 JOIN Employe emp ON emp.matricule = d.matricule
                 JOIN Utilisateur u ON u.idUtilisateur = emp.idUtilisateur
                 LEFT JOIN Service s ON s.idService = emp.idService";

    $countStmt = $pdo->prepare("SELECT COUNT(*) $baseFrom WHERE $whereClause");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();

    $stmt = $pdo->prepare(
        "SELECT d.idDemande, d.description, d.dateEnvoit, d.statut,
                CONCAT(u.prenom, ' ', u.nom) AS employeNom,
                s.nom AS serviceNom
         $baseFrom
         WHERE $whereClause
         ORDER BY d.dateEnvoit DESC, d.idDemande DESC
         LIMIT :limit OFFSET :offset"
    );
    foreach ($params as $k => $v) $stmt->bindValue(":$k", $v);
    $stmt->bindValue(":limit", $limit, PDO::PARAM_INT);
    $stmt->bindValue(":offset", $offset, PDO::PARAM_INT);
    $stmt->execute();
    $demandes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $response = ["success" => true, "demandes" => $demandes, "total" => $total, "page" => $page];

    if ($role === "administrateur" || $role === "responsable") {
        $scopeParams = [];
        $scopeClause = clauseScope($role, $idServiceResponsable, $matriculeSession, $scopeParams);

        $statStmt = $pdo->prepare("SELECT COUNT(*) $baseFrom WHERE $scopeClause");
        $statStmt->execute($scopeParams);
        $totalStat = (int)$statStmt->fetchColumn();

        $stats = ["total" => $totalStat];
        foreach (["Envoyée" => "envoyees", "En cours de traitement" => "enCours", "traitée" => "traitees"] as $etat => $key) {
            $p = $scopeParams; $p["etat"] = $etat;
            $s = $pdo->prepare("SELECT COUNT(*) $baseFrom WHERE $scopeClause AND d.statut = :etat");
            $s->execute($p);
            $stats[$key] = (int)$s->fetchColumn();
        }
        $response["stats"] = $stats;
    }

    echo json_encode($response);
    exit;
}

// ==================== POST : création (employé) / changement de statut (admin+responsable) ====================
if ($method === "POST") {
    $data = json_decode(file_get_contents("php://input"), true);
    $subAction = $data["action"] ?? "";

    // ---- CRÉATION (employé) ----
    if ($subAction === "create") {
        if ($role !== "employe") {
            echo json_encode(["success" => false, "message" => "Seul un employé peut créer une demande."]); exit;
        }
        $description = trim($data["description"] ?? "");
        if (mb_strlen($description) < 5) {
            echo json_encode(["success" => false, "message" => "Merci de décrire votre demande (5 caractères minimum)."]); exit;
        }

        $pdo->prepare(
            "INSERT INTO Demande (dateEnvoit, description, statut, matricule) VALUES (CURDATE(), :desc, 'Envoyée', :matricule)"
        )->execute(["desc" => $description, "matricule" => $matriculeSession]);

        echo json_encode(["success" => true, "message" => "Demande envoyée avec succès."]);
        exit;
    }

    // ---- CHANGEMENT DE STATUT (admin + responsable) ----
    if ($subAction === "changer_statut") {
        if (!in_array($role, ["administrateur", "responsable"])) {
            echo json_encode(["success" => false, "message" => "Accès non autorisé."]); exit;
        }

        $id = $data["idDemande"] ?? null;
        $nouveauStatut = $data["statut"] ?? null;

        if (!$id || !in_array($nouveauStatut, ["Envoyée", "En cours de traitement", "traitée"])) {
            echo json_encode(["success" => false, "message" => "Requête invalide."]); exit;
        }

        if ($role === "responsable") {
            $check = $pdo->prepare(
                "SELECT emp.idService FROM Demande d JOIN Employe emp ON emp.matricule = d.matricule WHERE d.idDemande = :id"
            );
            $check->execute(["id" => $id]);
            if ($check->fetchColumn() != $idServiceResponsable) {
                echo json_encode(["success" => false, "message" => "Cette demande n'appartient pas à votre service."]); exit;
            }
        }

        $params = ["statut" => $nouveauStatut, "id" => $id];
        $sql = "UPDATE Demande SET statut = :statut";

        // Enregistre le responsable qui prend en charge (dès le passage à "En cours de traitement")
        if ($nouveauStatut !== "Envoyée" && $role === "responsable") {
            $sql .= ", idResponsable = :idResp";
            $params["idResp"] = $idUtilisateur;
        }

        $sql .= " WHERE idDemande = :id";
        $pdo->prepare($sql)->execute($params);

        echo json_encode(["success" => true, "message" => "Statut mis à jour."]);
        exit;
    }
}

echo json_encode(["success" => false, "message" => "Requête invalide."]);
