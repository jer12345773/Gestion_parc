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


// ==================== GET : métadonnées (équipements dispo + employés + services) ====================
if ($method === "GET" && $action === "meta") {
    if ($role === "responsable") {
        $stmt = $pdo->prepare("SELECT idEquipement, marque, modele, idService FROM Equipement WHERE idService = :s AND etat = 'Disponible' ORDER BY marque");
        $stmt->execute(["s" => $idServiceResponsable]);
        $equipements = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt = $pdo->prepare(
            "SELECT e.matricule, u.nom, u.prenom, e.idService FROM Employe e JOIN Utilisateur u ON u.idUtilisateur = e.idUtilisateur
             WHERE e.idService = :s ORDER BY u.nom"
        );
        $stmt->execute(["s" => $idServiceResponsable]);
        $employes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $services = [];
    } else {
        $equipements = $pdo->query("SELECT idEquipement, marque, modele, idService FROM Equipement WHERE etat = 'Disponible' ORDER BY marque")->fetchAll(PDO::FETCH_ASSOC);
        $employes = $pdo->query("SELECT e.matricule, u.nom, u.prenom, e.idService FROM Employe e JOIN Utilisateur u ON u.idUtilisateur = e.idUtilisateur ORDER BY u.nom")->fetchAll(PDO::FETCH_ASSOC);
        $services = $pdo->query("SELECT idService, nom FROM Service ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
    }

    echo json_encode(["success" => true, "equipements" => $equipements, "employes" => $employes, "services" => $services]);
    exit;
}


// ==================== GET : liste paginée + stats ====================
if ($method === "GET" && $action === "list") {
    $page = max(1, (int)($_GET["page"] ?? 1));
    $limit = max(1, (int)($_GET["limit"] ?? 10));
    $offset = ($page - 1) * $limit;

    $where = ["1=1"];
    $params = [];

    if ($role === "responsable") {
        $where[] = "emp.idService = :s";
        $params["s"] = $idServiceResponsable;
    }
    if (!empty($_GET["statut"])) {
        $where[] = "a.statut = :statut";
        $params["statut"] = $_GET["statut"];
    }
    if (!empty($_GET["recherche"])) {
        $where[] = "(u.nom LIKE :r1 OR u.prenom LIKE :r2 OR eq.marque LIKE :r3 OR eq.modele LIKE :r4)";
        $r = "%" . $_GET["recherche"] . "%";
        $params["r1"] = $r; $params["r2"] = $r; $params["r3"] = $r; $params["r4"] = $r;
    }
    $whereClause = implode(" AND ", $where);

    $baseFrom = "FROM Affectation a
                 JOIN Equipement eq ON eq.idEquipement = a.idEquipement
                 JOIN Employe emp ON emp.matricule = a.matricule
                 JOIN Utilisateur u ON u.idUtilisateur = emp.idUtilisateur";

    $countStmt = $pdo->prepare("SELECT COUNT(*) $baseFrom WHERE $whereClause");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();

    $stmt = $pdo->prepare(
        "SELECT a.idAffectation, a.dateAffectation, a.dateRetour, a.statut,
                CONCAT(eq.marque, ' ', eq.modele) AS equipementNom,
                CONCAT(u.prenom, ' ', u.nom) AS employeNom
         $baseFrom
         WHERE $whereClause
         ORDER BY a.idAffectation DESC
         LIMIT :limit OFFSET :offset"
    );
    foreach ($params as $k => $v) $stmt->bindValue(":$k", $v);
    $stmt->bindValue(":limit", $limit, PDO::PARAM_INT);
    $stmt->bindValue(":offset", $offset, PDO::PARAM_INT);
    $stmt->execute();
    $affectations = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Stats globales (indépendantes de la pagination, mais respectant le scope responsable)
    $scopeWhere = $role === "responsable" ? "WHERE emp.idService = :s" : "";
    $scopeParams = $role === "responsable" ? ["s" => $idServiceResponsable] : [];

    $statStmt = $pdo->prepare("SELECT COUNT(*) $baseFrom $scopeWhere");
    $statStmt->execute($scopeParams);
    $totalStat = (int)$statStmt->fetchColumn();

    $statStmt = $pdo->prepare("SELECT COUNT(*) $baseFrom " . ($scopeWhere ? "$scopeWhere AND" : "WHERE") . " a.statut = 'Active'");
    $statStmt->execute($scopeParams);
    $activesStat = (int)$statStmt->fetchColumn();

    $statStmt = $pdo->prepare("SELECT COUNT(*) $baseFrom " . ($scopeWhere ? "$scopeWhere AND" : "WHERE") . " a.statut = 'Terminée'");
    $statStmt->execute($scopeParams);
    $termineesStat = (int)$statStmt->fetchColumn();

    $statStmt = $pdo->prepare("SELECT COUNT(DISTINCT eq.idEquipement) $baseFrom " . ($scopeWhere ? "$scopeWhere AND" : "WHERE") . " a.statut = 'Active'");
    $statStmt->execute($scopeParams);
    $equipAffectesStat = (int)$statStmt->fetchColumn();

    echo json_encode([
        "success" => true,
        "affectations" => $affectations,
        "total" => $total,
        "page" => $page,
        "stats" => [
            "total" => $totalStat,
            "actives" => $activesStat,
            "terminees" => $termineesStat,
            "equipementsAffectes" => $equipAffectesStat
        ]
    ]);
    exit;
}

// ==================== POST : création / terminaison ====================
if ($method === "POST") {
    $data = json_decode(file_get_contents("php://input"), true);
    $subAction = $data["action"] ?? "";

    
// ---- CRÉATION ----
    if ($subAction === "create") {
        $idEquipement = $data["idEquipement"] ?? null;
        $matricule = $data["matricule"] ?? null;
        $dateAffectation = $data["dateAffectation"] ?? date("Y-m-d");
        $nouveauService = $data["idService"] ?? null;

        if (empty($idEquipement) || empty($matricule)) {
            echo json_encode(["success" => false, "message" => "Veuillez choisir un équipement et un employé."]);
            exit;
        }

        // Changement de service (admin uniquement, si un service a été choisi)
        if (!empty($nouveauService)) {
            if ($role !== "administrateur") {
                echo json_encode(["success" => false, "message" => "Seul l'administrateur peut changer le service d'un équipement."]);
                exit;
            }
            $pdo->prepare("UPDATE Equipement SET idService = :s WHERE idEquipement = :id")
                ->execute(["s" => $nouveauService, "id" => $idEquipement]);
        }

        // Vérifie le périmètre du responsable (équipement ET employé de son service)
        if ($role === "responsable") {
            $checkEq = $pdo->prepare("SELECT idService FROM Equipement WHERE idEquipement = :id");
            $checkEq->execute(["id" => $idEquipement]);
            $checkEmp = $pdo->prepare("SELECT idService FROM Employe WHERE matricule = :m");
            $checkEmp->execute(["m" => $matricule]);
            if ($checkEq->fetchColumn() != $idServiceResponsable || $checkEmp->fetchColumn() != $idServiceResponsable) {
                echo json_encode(["success" => false, "message" => "L'équipement et l'employé doivent appartenir à votre service."]);
                exit;
            }
        } else {
            // Pour l'administrateur : vérifie que l'équipement (éventuellement réaffecté ci-dessus)
            // et l'employé appartiennent bien au même service, sinon incohérence
            $checkEq = $pdo->prepare("SELECT idService FROM Equipement WHERE idEquipement = :id");
            $checkEq->execute(["id" => $idEquipement]);
            $checkEmp = $pdo->prepare("SELECT idService FROM Employe WHERE matricule = :m");
            $checkEmp->execute(["m" => $matricule]);
            if ($checkEq->fetchColumn() != $checkEmp->fetchColumn()) {
                echo json_encode(["success" => false, "message" => "L'équipement et l'employé doivent appartenir au même service. Choisissez le bon service ci-dessus si nécessaire."]);
                exit;
            }
        }

        // Vérifie que l'équipement n'a pas déjà une affectation active
        $checkActive = $pdo->prepare("SELECT COUNT(*) FROM Affectation WHERE idEquipement = :id AND statut = 'Active'");
        $checkActive->execute(["id" => $idEquipement]);
        if ($checkActive->fetchColumn() > 0) {
            echo json_encode(["success" => false, "message" => "Cet équipement a déjà une affectation active."]);
            exit;
        }

        $pdo->prepare(
            "INSERT INTO Affectation (dateAffectation, statut, matricule, idEquipement) VALUES (:date, 'Active', :matricule, :id)"
        )->execute(["date" => $dateAffectation, "matricule" => $matricule, "id" => $idEquipement]);

        $pdo->prepare("UPDATE Equipement SET matricule = :matricule, etat = 'En service' WHERE idEquipement = :id")
            ->execute(["matricule" => $matricule, "id" => $idEquipement]);

        echo json_encode(["success" => true, "message" => "Affectation créée avec succès."]);
        exit;
    }


    // ---- TERMINER ----
    if ($subAction === "terminer") {
        $id = $data["idAffectation"] ?? null;
        $dateRetour = $data["dateRetour"] ?? date("Y-m-d");

        if (!$id) { echo json_encode(["success" => false, "message" => "Identifiant manquant."]); exit; }

        // Vérifie le scope
        $check = $pdo->prepare(
            "SELECT a.idEquipement, emp.idService FROM Affectation a
             JOIN Employe emp ON emp.matricule = a.matricule
             WHERE a.idAffectation = :id"
        );
        $check->execute(["id" => $id]);
        $aff = $check->fetch(PDO::FETCH_ASSOC);

        if (!$aff) { echo json_encode(["success" => false, "message" => "Affectation introuvable."]); exit; }
        if ($role === "responsable" && $aff["idService"] != $idServiceResponsable) {
            echo json_encode(["success" => false, "message" => "Cette affectation n'appartient pas à votre service."]);
            exit;
        }

        $pdo->prepare("UPDATE Affectation SET statut = 'Terminée', dateRetour = :date WHERE idAffectation = :id")
            ->execute(["date" => $dateRetour, "id" => $id]);

        $pdo->prepare("UPDATE Equipement SET matricule = NULL, etat = 'Disponible' WHERE idEquipement = :id")
            ->execute(["id" => $aff["idEquipement"]]);

        echo json_encode(["success" => true, "message" => "Affectation terminée."]);
        exit;
    }


    // ---- SUPPRESSION (uniquement affectations terminées) ----
    if ($subAction === "delete") {
        $id = $data["idAffectation"] ?? null;
        if (!$id) { echo json_encode(["success" => false, "message" => "Identifiant manquant."]); exit; }

        $check = $pdo->prepare(
            "SELECT a.statut, emp.idService FROM Affectation a
             JOIN Employe emp ON emp.matricule = a.matricule
             WHERE a.idAffectation = :id"
        );
        $check->execute(["id" => $id]);
        $aff = $check->fetch(PDO::FETCH_ASSOC);

        if (!$aff) { echo json_encode(["success" => false, "message" => "Affectation introuvable."]); exit; }

        if ($aff["statut"] !== "Terminée") {
            echo json_encode(["success" => false, "message" => "Seules les affectations terminées peuvent être supprimées."]);
            exit;
        }

        if ($role === "responsable" && $aff["idService"] != $idServiceResponsable) {
            echo json_encode(["success" => false, "message" => "Cette affectation n'appartient pas à votre service."]);
            exit;
        }

        $pdo->prepare("DELETE FROM Affectation WHERE idAffectation = :id")->execute(["id" => $id]);
        echo json_encode(["success" => true, "message" => "Affectation supprimée."]);
        exit;
    }



}

echo json_encode(["success" => false, "message" => "Requête invalide."]);