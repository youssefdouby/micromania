<?php
/* RETOUR - étape 1 : liste les clients qui ont un emprunt en cours (DateRetour vide)
 * DISTINCT évite d'afficher deux fois un client qui aurait plusieurs jeux */
$SQL = "SELECT DISTINCT ELEVE.IdELEVE, ELEVE.NomEleve, ELEVE.PrenomEleve, ELEVE.ImageEleve
        FROM ELEVE
        INNER JOIN EMPRUNT ON ELEVE.IdELEVE = EMPRUNT.IdELEVE
        WHERE EMPRUNT.DateRetour IS NULL
        ORDER BY ELEVE.PrenomEleve, ELEVE.NomEleve";
$Req = $bdd->query($SQL);

/* Création d'un tableau contenant, pour chaque client, le lien vers l'étape suivante */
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
