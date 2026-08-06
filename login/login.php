<?php
session_start();
require_once __DIR__ . "/../config.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");
    $password = trim($_POST["password"] ?? "");

    if (empty($email) || empty($password)) {
        header("Location: login.html?error=" . urlencode("Veuillez remplir tous les champs."));
        exit;
    }

    $stmt = $pdo->prepare("SELECT idUtilisateur, nom, prenom, email, mot_de_passe, derniere_connexion FROM Utilisateur WHERE email = :email");
    $stmt->execute(["email" => $email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user["mot_de_passe"])) {

        $id = $user["idUtilisateur"];

        $checkAdmin = $pdo->prepare("SELECT idUtilisateur FROM Administrateur WHERE idUtilisateur = :id");
        $checkAdmin->execute(["id" => $id]);

        $checkResp = $pdo->prepare("SELECT idUtilisateur FROM Responsable WHERE idUtilisateur = :id");
        $checkResp->execute(["id" => $id]);

        $checkEmp = $pdo->prepare("SELECT matricule, idService FROM Employe WHERE idUtilisateur = :id");
        $checkEmp->execute(["id" => $id]);
        $employe = $checkEmp->fetch(PDO::FETCH_ASSOC);

        if ($checkAdmin->fetch()) {
            $role = "administrateur";
        } elseif ($checkResp->fetch()) {
            $role = "responsable";
        } elseif ($employe) {
            $role = "employe";
            $_SESSION["matricule"] = $employe["matricule"];
            $_SESSION["idService"] = $employe["idService"];
        } else {
            $role = "inconnu";
        }

        $_SESSION["derniere_connexion"] = $user["derniere_connexion"];

        $update = $pdo->prepare("UPDATE Utilisateur SET derniere_connexion = NOW() WHERE idUtilisateur = :id");
        $update->execute(["id" => $id]);

        $_SESSION["user_id"] = $id;
        $_SESSION["nom"] = $user["nom"];
        $_SESSION["prenom"] = $user["prenom"];
        $_SESSION["email"] = $user["email"];
        $_SESSION["role"] = $role;

        header("Location: ../dashboard/dashboard.php");
        exit;

    } else {
        header("Location: login.html?error=" . urlencode("Email ou mot de passe incorrect."));
        exit;
    }
} else {
    header("Location: login.html");
    exit;
}
