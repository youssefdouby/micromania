<?php
/* =====================================================================
   livre16.php - Supprimer un jeu : étape 1, choisir le jeu
   Le lien mène à la page de confirmation (GET) : il ne supprime rien.
   On ne propose pas les jeux empruntés (état 2) : ils sont chez un client.
   ===================================================================== */
$SQL = "SELECT IdLIVRE, TitreLivre, ImageLivre, CdETAT
        FROM LIVRE
        WHERE CdETAT <> 2
        ORDER BY TitreLivre";
$Req = $bdd->query($SQL);

$tableau = [];
while ($val = $Req->fetch()) {
    $tableau[] = case_grille(
        "?id=16&li=" . $val['IdLIVRE'],
        'livre',
        $val['ImageLivre'],
        $val['TitreLivre'],
        (int) $val['CdETAT'] === 3 ? 'Indisponible' : ''
    );
}

if (count($tableau) == 0) {
    echo '<p class="message info">Aucun jeu ne peut être supprimé.</p>';
    return;
}
echo '<p class="consigne">Cliquez sur le jeu à supprimer définitivement. Pour le mettre seulement de côté, utilisez plutôt « Retirer un jeu ».</p>';
afficher_grille($tableau);
