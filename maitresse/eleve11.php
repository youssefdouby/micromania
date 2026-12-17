<?php
/* =====================================================================
   eleve11.php - Supprimer un client : étape 1, choisir le client
   Défi 2 : le lien mène à la page de confirmation (?id=11&el=...),
   une requête GET qui NE SUPPRIME RIEN. La suppression se fait ensuite
   par le formulaire POST de confirm11.php.
   ===================================================================== */

$SQL = "SELECT IdELEVE, NomEleve, PrenomEleve, ImageEleve
        FROM ELEVE
        ORDER BY PrenomEleve, NomEleve";
$Req = $bdd->query($SQL);

$tableau = [];
while ($val = $Req->fetch()) {
    $tableau[] = case_grille(
        "?id=11&el=" . $val['IdELEVE'],
        'eleve',
        $val['ImageEleve'],
        $val['PrenomEleve'] . " " . $val['NomEleve']
    );
}

echo '<p class="consigne">Cliquez sur le client à supprimer.</p>';
afficher_grille($tableau);
