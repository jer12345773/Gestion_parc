fetch("filieres.php")
.then(response => response.text())
.then(data => {

    document
    .getElementById("tableFiliere")
    .innerHTML += data;

});



function chercherFiliere() {

    let recherche = document
    .getElementById("rechercheFiliere")
    .value
    .toLowerCase();

    let lignes = document
    .querySelectorAll("#tableFiliere tr");

    for(let i=1;i<lignes.length;i++){

        let texte = lignes[i]
        .textContent
        .toLowerCase();

        if (texte.indexOf(recherche)>-1){
            lignes[i].style.display="";
        }
        else{
            lignes[i].style.display="none";

        }
            
        }

    }

    
