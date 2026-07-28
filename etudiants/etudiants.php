<?php
include "../connexion.php";

$sql = "SELECT * FROM etudiant";

$resultat = $connexion->query($sql);

while($etudiants = $resultat->fetch(PDO::FETCH_ASSOC)){
    echo "
    <tr>
    <td>".$etudiants['id']."</td>
    <td>".$etudiants['nom']."</td>
    <td>".$etudiants['prenom']."</td>
    <td>".$etudiants['email']."</td>
    <td>".$etudiants['matricule']."</td>
    <td>".$etudiants['tel']."</td>
    <td>".$etudiants['id_filiere']."</td>
    </tr>
    ";
}

?>

