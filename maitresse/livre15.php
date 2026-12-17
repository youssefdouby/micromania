<?php
/* MODIFIER UN LIVRE - étape 1 : choisir le jeu à modifier (tous les jeux, quel que soit leur état) */
$SQL = "SELECT IdLIVRE, TitreLivre, ImageLivre, CdETAT
        FROM LIVRE
        ORDER BY TitreLivre";
$Req = $bdd->query($SQL);

$tableau = [];
while ($val = $Req->fetch()) {
    /* Sous le titre : l'état du jeu s'il n'est pas disponible */
    $detail = match ((int) $val['CdETAT']) {
        2 => 'Emprunté',
        3 => 'Indisponible',
        default => '',
    };
    $tableau[] = case_grille(
        "?id=15&li=" . $val['IdLIVRE'],
        'livre',
        $val['ImageLivre'],
        $val['TitreLivre'],
        $detail
    );
}

echo '<p class="consigne">Cliquez sur le jeu à modifier. Vous pouvez aussi remettre en service un jeu « Indisponible ».</p>';
afficher_grille($tableau, 7);
