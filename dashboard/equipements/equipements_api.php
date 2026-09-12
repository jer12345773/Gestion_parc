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

// Construit la clause de portée selon le rôle (utilisée partout)
function clauseScope($role, $idServiceResponsable, $matriculeSession, &$params, $alias = "e") {
    if ($role === "responsable") {
        $params["scopeService"] = $idServiceResponsable;
        return "$alias.idService = :scopeService";
    }
    if ($role === "employe") {
        $params["scopeMatricule"] = $matriculeSession;
        return "$alias.matricule = :scopeMatricule";
    }
    return "1=1";
}

$method = $_SERVER["REQUEST_METHOD"];
$action = $_GET["action"] ?? null;

// ==================== GET : métadonnées ====================
if ($method === "GET" && $action === "meta") {
    $categories = $pdo->query("SELECT idCategorie, nom FROM Categorie ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);

    $services = [];
    if ($role === "administrateur") {
        $services = $pdo->query("SELECT idService, nom FROM Service ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
    }

    $employes = [];
    if ($role === "administrateur" || $role === "responsable") {
        if ($role === "responsable") {
            $stmt = $pdo->prepare(
                "SELECT e.matricule, e.idService, u.nom, u.prenom FROM Employe e JOIN Utilisateur u ON u.idUtilisateur = e.idUtilisateur
                 WHERE e.idService = :s ORDER BY u.nom"
            );
            $stmt->execute(["s" => $idServiceResponsable]);
        } else {
            $stmt = $pdo->query(
                "SELECT e.matricule, e.idService, u.nom, u.prenom FROM Employe e JOIN Utilisateur u ON u.idUtilisateur = e.idUtilisateur ORDER BY u.nom"
            );
        }
        $employes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    echo json_encode(["success" => true, "categories" => $categories, "services" => $services, "employes" => $employes]);
    exit;
}

// ==================== GET : statistiques ====================
if ($method === "GET" && $action === "stats") {
    $params = [];
    $scope = clauseScope($role, $idServiceResponsable, $matriculeSession, $params);

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM Equipement e WHERE $scope");
    $stmt->execute($params);
    $total = $stmt->fetchColumn();

    $stats = ["total" => (int)$total];
    foreach (["Disponible" => "disponible", "En service" => "enService", "En panne" => "enPanne", "Réformé" => "reforme"] as $etat => $key) {
        $p = $params; $p["etat"] = $etat;
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM Equipement e WHERE $scope AND e.etat = :etat");
        $stmt->execute($p);
        $stats[$key] = (int)$stmt->fetchColumn();
    }

    echo json_encode(["success" => true, "stats" => $stats]);
    exit;
}

// ==================== GET : étiquettes par catégorie ====================
if ($method === "GET" && $action === "tags") {
    $params = [];
    $scope = clauseScope($role, $idServiceResponsable, $matriculeSession, $params, "e");

    $sql = "SELECT c.nom, COUNT(e.idEquipement) AS total
            FROM Categorie c
            LEFT JOIN Equipement e ON e.idCategorie = c.idCategorie AND $scope
            GROUP BY c.idCategorie, c.nom
            HAVING total > 0
            ORDER BY total DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $tags = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(["success" => true, "tags" => $tags]);
    exit;
}

// ==================== GET : liste paginée ====================
if ($method === "GET" && $action === "list") {
    $page = max(1, (int)($_GET["page"] ?? 1));
    $limit = max(1, (int)($_GET["limit"] ?? 10));
    $offset = ($page - 1) * $limit;

    $params = [];
    $where = [clauseScope($role, $idServiceResponsable, $matriculeSession, $params)];

    if (!empty($_GET["etat"])) { $where[] = "e.etat = :etat"; $params["etat"] = $_GET["etat"]; }
    if (!empty($_GET["categorie"])) { $where[] = "e.idCategorie = :cat"; $params["cat"] = $_GET["categorie"]; }
    if (!empty($_GET["service"]) && $role === "administrateur") { $where[] = "e.idService = :svc"; $params["svc"] = $_GET["service"]; }
    if (!empty($_GET["dateAchat"])) { $where[] = "e.dateAchat = :dateAchat"; $params["dateAchat"] = $_GET["dateAchat"]; }
    if (!empty($_GET["garantie"])) {
        if ($_GET["garantie"] === "sous") {
            $where[] = "DATE_ADD(e.dateAchat, INTERVAL 1 YEAR) >= CURDATE()";
        } else {
            $where[] = "DATE_ADD(e.dateAchat, INTERVAL 1 YEAR) < CURDATE()";
        }
    }
    if (!empty($_GET["recherche"])) {
        $where[] = "(e.idEquipement LIKE :rech1 OR e.marque LIKE :rech2 OR e.modele LIKE :rech3
                     OR c.nom LIKE :rech4 OR s.nom LIKE :rech5 OR e.etat LIKE :rech6)";
        $r = "%" . $_GET["recherche"] . "%";
        $params["rech1"] = $r; $params["rech2"] = $r; $params["rech3"] = $r;
        $params["rech4"] = $r; $params["rech5"] = $r; $params["rech6"] = $r;
    }

    $whereClause = implode(" AND ", $where);

    $countSql = "SELECT COUNT(*) FROM Equipement e
                 LEFT JOIN Categorie c ON c.idCategorie = e.idCategorie
                 LEFT JOIN Service s ON s.idService = e.idService
                 WHERE $whereClause";
    $stmt = $pdo->prepare($countSql);
    $stmt->execute($params);
    $total = (int)$stmt->fetchColumn();

    $sql = "SELECT e.idEquipement, e.marque, e.modele, e.numeroSerie, e.etat, e.dateAchat, e.prixAchat,
                   e.idCategorie, e.idService, e.matricule,
                   c.nom AS categorieNom, s.nom AS serviceNom,
                   u.nom AS empNom, u.prenom AS empPrenom,
                   (SELECT COUNT(*) FROM Panne p WHERE p.idEquipement = e.idEquipement AND p.statut != 'Résolue') AS nbPannesActives
            FROM Equipement e
            LEFT JOIN Categorie c ON c.idCategorie = e.idCategorie
            LEFT JOIN Service s ON s.idService = e.idService
            LEFT JOIN Employe emp ON emp.matricule = e.matricule
            LEFT JOIN Utilisateur u ON u.idUtilisateur = emp.idUtilisateur
            WHERE $whereClause
            ORDER BY e.idEquipement DESC
            LIMIT :limit OFFSET :offset";

    $stmt = $pdo->prepare($sql);
    foreach ($params as $k => $v) $stmt->bindValue(":$k", $v);
    $stmt->bindValue(":limit", $limit, PDO::PARAM_INT);
    $stmt->bindValue(":offset", $offset, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $equipements = array_map(function ($r) {
        return [
            "idEquipement" => $r["idEquipement"],
            "marque" => $r["marque"],
            "modele" => $r["modele"],
            "numeroSerie" => $r["numeroSerie"],
            "etat" => $r["etat"],
            "dateAchat" => $r["dateAchat"],
            "prixAchat" => $r["prixAchat"],
            "idCategorie" => $r["idCategorie"],
            "idService" => $r["idService"],
            "categorieNom" => $r["categorieNom"],
            "serviceNom" => $r["serviceNom"],
            "employeNom" => $r["empNom"] ? $r["empPrenom"] . " " . $r["empNom"] : null,
            "aPanneActive" => $r["nbPannesActives"] > 0,
        ];
    }, $rows);

    echo json_encode(["success" => true, "equipements" => $equipements, "total" => $total, "page" => $page]);
    exit;
}

// ==================== GET : détails (fiche + historiques) ====================
if ($method === "GET" && $action === "details") {
    $id = $_GET["id"] ?? null;
    if (!$id) { echo json_encode(["success" => false, "message" => "Identifiant manquant."]); exit; }

    $params = ["id" => $id];
    $scope = clauseScope($role, $idServiceResponsable, $matriculeSession, $params);

    $stmt = $pdo->prepare(
        "SELECT e.*, c.nom AS categorieNom, s.nom AS serviceNom, u.nom AS empNom, u.prenom AS empPrenom
         FROM Equipement e
         LEFT JOIN Categorie c ON c.idCategorie = e.idCategorie
         LEFT JOIN Service s ON s.idService = e.idService
         LEFT JOIN Employe emp ON emp.matricule = e.matricule
         LEFT JOIN Utilisateur u ON u.idUtilisateur = emp.idUtilisateur
         WHERE e.idEquipement = :id AND $scope"
    );
    $stmt->execute($params);
    $eq = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$eq) { echo json_encode(["success" => false, "message" => "Équipement introuvable."]); exit; }

    $eq["employeNom"] = $eq["empNom"] ? $eq["empPrenom"] . " " . $eq["empNom"] : null;

    $pannesStmt = $pdo->prepare("SELECT description, dateDeclaration, statut FROM Panne WHERE idEquipement = :id ORDER BY dateDeclaration DESC");
    $pannesStmt->execute(["id" => $id]);
    $pannes = $pannesStmt->fetchAll(PDO::FETCH_ASSOC);

    $affStmt = $pdo->prepare(
        "SELECT a.dateAffectation, a.dateRetour, u.nom, u.prenom
         FROM Affectation a
         JOIN Employe emp ON emp.matricule = a.matricule
         JOIN Utilisateur u ON u.idUtilisateur = emp.idUtilisateur
         WHERE a.idEquipement = :id ORDER BY a.dateAffectation DESC"
    );
    $affStmt->execute(["id" => $id]);
    $affectations = array_map(function ($a) {
        return ["employeNom" => $a["prenom"] . " " . $a["nom"], "dateAffectation" => $a["dateAffectation"], "dateRetour" => $a["dateRetour"]];
    }, $affStmt->fetchAll(PDO::FETCH_ASSOC));

    echo json_encode(["success" => true, "equipement" => $eq, "pannes" => $pannes, "affectations" => $affectations]);
    exit;
}

// ==================== POST : actions d'écriture ====================
if ($method === "POST") {
    $data = json_decode(file_get_contents("php://input"), true);
    $subAction = $data["action"] ?? "";

    // ---- Vérifie l'appartenance d'un équipement au périmètre du responsable ----
    function verifierScopeEquipement($pdo, $id, $role, $idServiceResponsable) {
        if ($role !== "responsable") return true;
        $stmt = $pdo->prepare("SELECT idService FROM Equipement WHERE idEquipement = :id");
        $stmt->execute(["id" => $id]);
        return $stmt->fetchColumn() == $idServiceResponsable;
    }

    // ---- DÉCLARER UNE PANNE (employé) ----
    if ($subAction === "declarer_panne") {
        if ($role !== "employe") {
            echo json_encode(["success" => false, "message" => "Action réservée aux employés."]); exit;
        }
        $idEquipement = $data["idEquipement"] ?? null;
        $description = trim($data["description"] ?? "");

        $check = $pdo->prepare("SELECT matricule FROM Equipement WHERE idEquipement = :id");
        $check->execute(["id" => $idEquipement]);
        if ($check->fetchColumn() != $matriculeSession) {
            echo json_encode(["success" => false, "message" => "Cet équipement ne vous est pas affecté."]); exit;
        }

        $stmt = $pdo->prepare(
            "INSERT INTO Panne (dateDeclaration, description, statut, matricule, idEquipement)
             VALUES (CURDATE(), :desc, 'Signalée', :matricule, :id)"
        );
        $stmt->execute(["desc" => $description, "matricule" => $matriculeSession, "id" => $idEquipement]);

        $pdo->prepare("UPDATE Equipement SET etat = 'En panne' WHERE idEquipement = :id")->execute(["id" => $idEquipement]);

        echo json_encode(["success" => true, "message" => "Panne déclarée avec succès."]);
        exit;
    }

    // Actions suivantes réservées à administrateur / responsable
    if (!in_array($role, ["administrateur", "responsable"])) {
        echo json_encode(["success" => false, "message" => "Accès non autorisé."]); exit;
    }

    // ---- SUPPRESSION (admin uniquement, équipement disponible uniquement) ----
    if ($subAction === "delete") {
        if ($role !== "administrateur") {
            echo json_encode(["success" => false, "message" => "Seul l'administrateur peut supprimer un équipement."]); exit;
        }
        $id = $data["idEquipement"] ?? null;

        $check = $pdo->prepare("SELECT etat FROM Equipement WHERE idEquipement = :id");
        $check->execute(["id" => $id]);
        $etat = $check->fetchColumn();

        if ($etat === false) {
            echo json_encode(["success" => false, "message" => "Équipement introuvable."]); exit;
        }
        if ($etat !== "Disponible") {
            echo json_encode(["success" => false, "message" => "Seuls les équipements disponibles peuvent être supprimés."]); exit;
        }

        try {
            $pdo->prepare("DELETE FROM Equipement WHERE idEquipement = :id")->execute(["id" => $id]);
            echo json_encode(["success" => true, "message" => "Équipement supprimé."]);
        } catch (Exception $e) {
            echo json_encode(["success" => false, "message" => "Impossible de supprimer : références existantes (pannes, affectations)."]);
        }
        exit;
    }

    // ---- RÉFORMER (admin uniquement) ----
    if ($subAction === "reformer") {
        if ($role !== "administrateur") {
            echo json_encode(["success" => false, "message" => "Seul l'administrateur peut réformer un équipement."]); exit;
        }
        $id = $data["idEquipement"] ?? null;
        $pdo->prepare("UPDATE Equipement SET etat = 'Réformé' WHERE idEquipement = :id")->execute(["id" => $id]);
        echo json_encode(["success" => true, "message" => "Équipement réformé."]);
        exit;
    }

    // ---- RÉSOUDRE UNE PANNE ----
    if ($subAction === "resoudre_panne") {
        $id = $data["idEquipement"] ?? null;
        if (!verifierScopeEquipement($pdo, $id, $role, $idServiceResponsable)) {
            echo json_encode(["success" => false, "message" => "Cet équipement n'appartient pas à votre service."]); exit;
        }
        $pdo->prepare(
            "UPDATE Panne SET statut = 'Résolue' WHERE idEquipement = :id AND statut != 'Résolue'
             ORDER BY dateDeclaration DESC LIMIT 1"
        )->execute(["id" => $id]);
        $pdo->prepare("UPDATE Equipement SET etat = 'Disponible' WHERE idEquipement = :id")->execute(["id" => $id]);
        echo json_encode(["success" => true, "message" => "Panne résolue."]);
        exit;
    }

    // ---- AFFECTER ----
    if ($subAction === "affecter") {
        $id = $data["idEquipement"] ?? null;
        $matriculeCible = $data["matricule"] ?? null;
        $dateAffectation = $data["dateAffectation"] ?? date("Y-m-d");

        if (!verifierScopeEquipement($pdo, $id, $role, $idServiceResponsable)) {
            echo json_encode(["success" => false, "message" => "Cet équipement n'appartient pas à votre service."]); exit;
        }
        if (empty($matriculeCible)) {
            echo json_encode(["success" => false, "message" => "Veuillez choisir un employé."]); exit;
        }

        // Vérifie que l'équipement n'a pas déjà une affectation active
        $checkActive = $pdo->prepare("SELECT COUNT(*) FROM Affectation WHERE idEquipement = :id AND statut = 'Active'");
        $checkActive->execute(["id" => $id]);
        if ($checkActive->fetchColumn() > 0) {
            echo json_encode(["success" => false, "message" => "Cet équipement a déjà une affectation active."]); exit;
        }

        // Vérifie que l'employé appartient bien au même service que l'équipement
        $checkEqService = $pdo->prepare("SELECT idService FROM Equipement WHERE idEquipement = :id");
        $checkEqService->execute(["id" => $id]);
        $idServiceEquipement = $checkEqService->fetchColumn();

        $checkEmpService = $pdo->prepare("SELECT idService FROM Employe WHERE matricule = :m");
        $checkEmpService->execute(["m" => $matriculeCible]);
        $idServiceEmploye = $checkEmpService->fetchColumn();

        if ($idServiceEquipement != $idServiceEmploye) {
            echo json_encode(["success" => false, "message" => "L'employé doit appartenir au même service que l'équipement."]); exit;
        }

        // Termine l'ancienne affectation active si elle existe (sécurité supplémentaire)
        $pdo->prepare(
            "UPDATE Affectation SET statut = 'Terminée', dateRetour = CURDATE()
             WHERE idEquipement = :id AND statut = 'Active'"
        )->execute(["id" => $id]);

        // Crée la nouvelle affectation
        $pdo->prepare(
            "INSERT INTO Affectation (dateAffectation, statut, matricule, idEquipement)
             VALUES (:date, 'Active', :matricule, :id)"
        )->execute(["date" => $dateAffectation, "matricule" => $matriculeCible, "id" => $id]);

        // Met à jour le raccourci sur Equipement
        $pdo->prepare("UPDATE Equipement SET matricule = :matricule, etat = 'En service' WHERE idEquipement = :id")
            ->execute(["matricule" => $matriculeCible, "id" => $id]);

        echo json_encode(["success" => true, "message" => "Équipement affecté avec succès."]);
        exit;
    }

    // ---- CRÉATION / MODIFICATION ----
    $marque = trim($data["marque"] ?? "");
    $modele = trim($data["modele"] ?? "");
    $numeroSerie = trim($data["numeroSerie"] ?? "");
    $etat = $data["etat"] ?? "Disponible";
    $dateAchat = !empty($data["dateAchat"]) ? $data["dateAchat"] : null;
    $prixAchat = !empty($data["prixAchat"]) ? $data["prixAchat"] : null;
    $idCategorie = $data["idCategorie"] ?? null;
    $idService = ($role === "responsable") ? $idServiceResponsable : ($data["idService"] ?? null);
    $idEquipement = $data["idEquipement"] ?? null;

    if (empty($marque) || empty($modele) || empty($numeroSerie) || empty($idCategorie) || empty($idService)) {
        echo json_encode(["success" => false, "message" => "Veuillez remplir tous les champs obligatoires."]); exit;
    }

    if ($subAction === "update" && $idEquipement) {
        if (!verifierScopeEquipement($pdo, $idEquipement, $role, $idServiceResponsable)) {
            echo json_encode(["success" => false, "message" => "Cet équipement n'appartient pas à votre service."]); exit;
        }
        $stmt = $pdo->prepare(
            "UPDATE Equipement SET marque=:marque, modele=:modele, numeroSerie=:numeroSerie, etat=:etat,
             dateAchat=:dateAchat, prixAchat=:prixAchat, idCategorie=:idCategorie, idService=:idService
             WHERE idEquipement=:id"
        );
        $stmt->execute([
            "marque" => $marque, "modele" => $modele, "numeroSerie" => $numeroSerie, "etat" => $etat,
            "dateAchat" => $dateAchat, "prixAchat" => $prixAchat,
            "idCategorie" => $idCategorie, "idService" => $idService, "id" => $idEquipement
        ]);
        echo json_encode(["success" => true, "message" => "Équipement modifié avec succès."]);
    } else {
        $stmt = $pdo->prepare(
            "INSERT INTO Equipement (marque, modele, numeroSerie, etat, dateAchat, prixAchat, idCategorie, idService)
             VALUES (:marque, :modele, :numeroSerie, :etat, :dateAchat, :prixAchat, :idCategorie, :idService)"
        );
        try {
            $stmt->execute([
                "marque" => $marque, "modele" => $modele, "numeroSerie" => $numeroSerie, "etat" => $etat,
                "dateAchat" => $dateAchat, "prixAchat" => $prixAchat,
                "idCategorie" => $idCategorie, "idService" => $idService
            ]);
            echo json_encode(["success" => true, "message" => "Équipement ajouté avec succès."]);
        } catch (Exception $e) {
            echo json_encode(["success" => false, "message" => "Ce numéro de série existe déjà."]);
        }
    }
    exit;
}

echo json_encode(["success" => false, "message" => "Requête invalide."]);
