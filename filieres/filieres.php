<?php
include "../connexion.php";

$sql = "SELECT * FROM filiere";

$resultat = $connexion->query($sql);

while($filiere = $resultat->fetch(PDO::FETCH_ASSOC)){

    echo "
    <tr>

    <td>".$filiere['id']."</td>
    <td>".$filiere['libelle']."</td>
    <td>".$filiere['description']."</td>
    
    </tr>
    ";
}

?>

