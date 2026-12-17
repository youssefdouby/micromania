<?php
/* EMPRUNT - étape 2 : liste les jeux disponibles (CdETAT = 1 dans la table ETAT) */
$SQL = "SELECT LIVRE.IdLIVRE, LIVRE.TitreLivre, LIVRE.ImageLivre
        FROM LIVRE
        WHERE LIVRE.CdETAT = 1
        ORDER BY LIVRE.TitreLivre";
$Req = $bdd->query($SQL);

/* Création d'un tableau contenant, pour chaque jeu, le lien vers l'enregistrement de l'emprunt */
$tableau = [];
while ($val = $Req->fetch()) {
    $tableau[] = case_grille(
        "?id=1&el=" . $el . "&li=" . $val['IdLIVRE'],
        'livre',
        $val['ImageLivre'],
        $val['TitreLivre']
    );
}

/* Affichage des jeux sur 7 colonnes */
afficher_grille($tableau, 7);
