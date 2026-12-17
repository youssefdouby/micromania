<?php
/* MODIFIER UN CLIENT - étape 1 : choisir le client à modifier */
$SQL = "SELECT IdELEVE, NomEleve, PrenomEleve, ImageEleve
        FROM ELEVE
        ORDER BY PrenomEleve, NomEleve";
$Req = $bdd->query($SQL);

$tableau = [];
while ($val = $Req->fetch()) {
    $tableau[] = case_grille(
        "?id=14&el=" . $val['IdELEVE'],
        'eleve',
        $val['ImageEleve'],
        $val['PrenomEleve'] . " " . $val['NomEleve']
    );
}

echo '<p class="consigne">Cliquez sur le client à modifier.</p>';
afficher_grille($tableau, 7);
