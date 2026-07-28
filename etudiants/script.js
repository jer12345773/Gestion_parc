fetch("etudiants.php")
.then(response => response.text())
.then(data => {

    document
    .getElementById("tableEtudiant")
    .innerHTML += data;

});



function chercherEtudiant() {

    let recherche = document
    .getElementById("rechercheEtudiant")
    .value
    .toLowerCase();

    let lignes = document
    .querySelectorAll("#tableEtudiant tr")

    for(let i=1;i<lignes.length;i++){

        let texte = lignes[i]
        .textContent
        .toLowerCase();

        if (texte.includes(recherche)){
            lignes[i].style.display="";
        }
        else{
            lignes[i].style.display="none";

        }
            
        }

    }

    
