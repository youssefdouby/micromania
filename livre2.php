<?php
/* RETOUR - étape 2 : liste les jeux que le client $el n'a pas encore rendus */
$SQL = "SELECT LIVRE.IdLIVRE, LIVRE.TitreLivre, LIVRE.ImageLivre, EMPRUNT.DatePrevue
        FROM LIVRE
        INNER JOIN EMPRUNT ON LIVRE.IdLIVRE = EMPRUNT.IdLIVRE
        WHERE EMPRUNT.IdELEVE = ?
          AND EMPRUNT.DateRetour IS NULL
        ORDER BY EMPRUNT.DatePrevue, LIVRE.TitreLivre";
/* Requête préparée : la valeur de $el remplace le ? au moment de l'exécution */
$Req = $bdd->prepare($SQL);
$Req->execute([$el]);

/* Création d'un tableau contenant, pour chaque jeu, le lien vers l'enregistrement du retour
 * Sous chaque jeu : la date de retour prévue, en rouge si elle est dépassée */
$aujourdhui = date('Y-m-d');
$tableau = [];
while ($val = $Req->fetch()) {
    /* Les dates aaaa-mm-jj se comparent directement comme du texte */
    $enRetard = $val['DatePrevue'] < $aujourdhui;
    $tableau[] = case_grille(
        "?id=2&el=" . $el . "&li=" . $val['IdLIVRE'],
        'livre',
        $val['ImageLivre'],
        $val['TitreLivre'],
        ($enRetard ? 'En retard ! ' : '') . 'À rendre le ' . date_fr($val['DatePrevue']),
        $enRetard ? 'en-retard' : ''
    );
}

/* Affichage des jeux sur 7 colonnes */
afficher_grille($tableau, 7);
