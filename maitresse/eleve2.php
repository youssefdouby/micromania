<?php
/* Liste de tous les clients : on choisit celui dont on veut voir les emprunts */
$SQL = "SELECT IdELEVE, NomEleve, PrenomEleve, ImageEleve
        FROM ELEVE
        ORDER BY PrenomEleve, NomEleve";
$Req = $bdd->query($SQL);

/* Création d'un tableau contenant, pour chaque client, le lien vers la page suivante */
$tableau = [];
while ($val = $Req->fetch()) {
    $tableau[] = case_grille(
        "?id=2&el=" . $val['IdELEVE'],
        'eleve',
        $val['ImageEleve'],
        $val['PrenomEleve'] . " " . $val['NomEleve']
    );
}

/* Affichage des clients sur 7 colonnes */
afficher_grille($tableau, 7);
