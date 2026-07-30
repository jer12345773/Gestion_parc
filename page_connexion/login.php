<?php
session_start();
require_once "config.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");
    $password = trim($_POST["password"] ?? "");

    if (empty($email) || empty($password)) {
        $_SESSION['login_error'] = "Veuillez remplir tous les champs.";
        header("Location: index.php");
        exit;
    }

    // Table supposée : utilisateurs (id, email, mot_de_passe)
    $stmt = $pdo->prepare("SELECT idUtilisateur, email, mot_de_passe FROM utilisateur WHERE email = :email");
    $stmt->execute(["email" => $email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user["mot_de_passe"])) {
        $_SESSION["user_id"] = $user["id"];
        $_SESSION["email"] = $user["email"];
        header("Location: accueil.php");
        exit;
    } else {
         $_SESSION['login_error'] = "Email ou mot de passe incorrect.";
        header("Location: index.php");
        exit;
    }
} else {
    header("Location: index.php");
    exit;
}
