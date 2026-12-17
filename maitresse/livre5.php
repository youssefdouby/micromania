<?php
/* TOUS LES JEUX DU MAGASIN : grille de tous les jeux avec leur état */
$SQL = "SELECT IdLIVRE, TitreLivre, ImageLivre, CdETAT FROM LIVRE ORDER BY TitreLivre";
$Req = $bdd->query($SQL);
$tableau = [];
$nb = 0;
while ($val = $Req->fetch()) {
    $nb++;
    $detail = match ((int) $val['CdETAT']) {
        1 => 'Disponible',
        2 => 'Emprunté',
        3 => 'Indisponible',
        default => '',
    };
    $tableau[] = case_grille("?id=3&li=" . $val['IdLIVRE'], 'livre', $val['ImageLivre'], $val['TitreLivre'], $detail);
}
echo '<p class="consigne">' . $nb . ' jeux au catalogue. Cliquez sur un jeu pour voir les clients qui l\'ont emprunté.</p>';
afficher_grille($tableau, 7);
