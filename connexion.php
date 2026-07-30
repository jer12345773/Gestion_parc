<?php
$serveur = "localhost";
$user = "root";
$password = "";
$database = "app_eq"

try {
    $connexion = new PDO(

        "mysql:host=$serveur;dbname=$database;
        charset=utf8",
             $user,
             $password
    );
    $connexion->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

}catch(PDOException $e){
    die("Erreur : ".$e->getMessage());
}
?>