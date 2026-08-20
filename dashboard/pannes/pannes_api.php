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
        return "p.matricule = :scopeMatricule";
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

    if (!empty($_GET["statut"])) { $where[] = "p.statut = :statut"; $params["statut"] = $_GET["statut"]; }
    if (!empty($_GET["service"]) && $role === "administrateur") { $where[] = "emp.idService = :svc"; $params["svc"] = $_GET["service"]; }
    if (!empty($_GET["recherche"])) {
        $where[] = "(eq.marque LIKE :r1 OR eq.modele LIKE :r2 OR p.description LIKE :r3)";
        $r = "%" . $_GET["recherche"] . "%";
        $params["r1"] = $r; $params["r2"] = $r; $params["r3"] = $r;
    }

    $whereClause = implode(" AND ", $where);

    $baseFrom = "FROM Panne p
                 JOIN Equipement eq ON eq.idEquipement = p.idEquipement
                 JOIN Employe emp ON emp.matricule = p.matricule
                 JOIN Utilisateur u ON u.idUtilisateur = emp.idUtilisateur
                 LEFT JOIN Service s ON s.idService = emp.idService";

    $countStmt = $pdo->prepare("SELECT COUNT(*) $baseFrom WHERE $whereClause");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();

    $stmt = $pdo->prepare(
        "SELECT p.idPanne, p.description, p.dateDeclaration, p.statut,
                CONCAT(eq.marque, ' ', eq.modele) AS equipementNom,
                CONCAT(u.prenom, ' ', u.nom) AS employeNom,
                s.nom AS serviceNom
         $baseFrom
         WHERE $whereClause
         ORDER BY p.dateDeclaration DESC, p.idPanne DESC
         LIMIT :limit OFFSET :offset"
    );
    foreach ($params as $k => $v) $stmt->bindValue(":$k", $v);
    $stmt->bindValue(":limit", $limit, PDO::PARAM_INT);
    $stmt->bindValue(":offset", $offset, PDO::PARAM_INT);
    $stmt->execute();
    $pannes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $response = ["success" => true, "pannes" => $pannes, "total" => $total, "page" => $page];

    // Stats globales (scope respecté, indépendant de la pagination/filtres)
    if ($role === "administrateur" || $role === "responsable") {
        $scopeParams = [];
        $scopeClause = clauseScope($role, $idServiceResponsable, $matriculeSession, $scopeParams);

        $statStmt = $pdo->prepare("SELECT COUNT(*) $baseFrom WHERE $scopeClause");
        $statStmt->execute($scopeParams);
        $totalStat = (int)$statStmt->fetchColumn();

        $stats = ["total" => $totalStat];
        foreach (["Signalée" => "signalees", "En cours" => "enCours", "Résolue" => "resolues"] as $etat => $key) {
            $p = $scopeParams; $p["etat"] = $etat;
            $s = $pdo->prepare("SELECT COUNT(*) $baseFrom WHERE $scopeClause AND p.statut = :etat");
            $s->execute($p);
            $stats[$key] = (int)$s->fetchColumn();
        }
        $response["stats"] = $stats;
    }

    echo json_encode($response);
    exit;
}

// ==================== POST : changement de statut ====================
if ($method === "POST") {
    if (!in_array($role, ["administrateur", "responsable"])) {
        echo json_encode(["success" => false, "message" => "Accès non autorisé."]); exit;
    }

    $data = json_decode(file_get_contents("php://input"), true);
    $subAction = $data["action"] ?? "";

    if ($subAction === "changer_statut") {
        $id = $data["idPanne"] ?? null;
        $nouveauStatut = $data["statut"] ?? null;

        if (!$id || !in_array($nouveauStatut, ["Signalée", "En cours", "Résolue"])) {
            echo json_encode(["success" => false, "message" => "Requête invalide."]); exit;
        }

        // Vérifie le scope pour le responsable
        if ($role === "responsable") {
            $check = $pdo->prepare(
                "SELECT emp.idService FROM Panne p JOIN Employe emp ON emp.matricule = p.matricule WHERE p.idPanne = :id"
            );
            $check->execute(["id" => $id]);
            if ($check->fetchColumn() != $idServiceResponsable) {
                echo json_encode(["success" => false, "message" => "Cette panne n'appartient pas à votre service."]); exit;
            }
        }

        $pdo->prepare("UPDATE Panne SET statut = :statut WHERE idPanne = :id")
            ->execute(["statut" => $nouveauStatut, "id" => $id]);

        // Si résolue, remet l'équipement disponible ; si "en cours", pas de changement d'état équipement
        if ($nouveauStatut === "Résolue") {
            $eqStmt = $pdo->prepare("SELECT idEquipement FROM Panne WHERE idPanne = :id");
            $eqStmt->execute(["id" => $id]);
            $idEquipement = $eqStmt->fetchColumn();

            // Ne remet disponible que s'il n'a plus d'autre panne active
            $checkAutres = $pdo->prepare("SELECT COUNT(*) FROM Panne WHERE idEquipement = :id AND statut != 'Résolue'");
            $checkAutres->execute(["id" => $idEquipement]);
            if ($checkAutres->fetchColumn() == 0) {
                $pdo->prepare("UPDATE Equipement SET etat = 'Disponible' WHERE idEquipement = :id")->execute(["id" => $idEquipement]);
            }
        }

        echo json_encode(["success" => true, "message" => "Statut mis à jour."]);
        exit;
    }
}

echo json_encode(["success" => false, "message" => "Requête invalide."]);
