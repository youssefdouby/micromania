<?php
/* EMPRUNT - étape 1 : liste les clients qui peuvent encore emprunter un jeu
 * Un emprunt est "en cours" tant que DateRetour est vide (NULL).
 * Un client peut avoir jusqu'à MAX_EMPRUNTS jeux en même temps (2, voir fonction.php).
 *
 * LEFT JOIN : on garde aussi les clients qui n'ont aucun emprunt en cours.
 * COUNT(EMPRUNT.IdLIVRE) compte ses jeux en cours (0 s'il n'en a pas).
 * HAVING filtre APRÈS le regroupement (WHERE ne peut pas utiliser COUNT). */
$SQL = "SELECT ELEVE.IdELEVE, ELEVE.NomEleve, ELEVE.PrenomEleve, ELEVE.ImageEleve,
               COUNT(EMPRUNT.IdLIVRE) AS NbEnCours
        FROM ELEVE
             LEFT JOIN EMPRUNT ON EMPRUNT.IdELEVE = ELEVE.IdELEVE
                              AND EMPRUNT.DateRetour IS NULL
        GROUP BY ELEVE.IdELEVE, ELEVE.NomEleve, ELEVE.PrenomEleve, ELEVE.ImageEleve
        HAVING COUNT(EMPRUNT.IdLIVRE) < " . MAX_EMPRUNTS . "
        ORDER BY ELEVE.PrenomEleve, ELEVE.NomEleve";
/* MAX_EMPRUNTS est une constante écrite dans le code (pas une saisie) : on peut la coller dans le SQL */
$Req = $bdd->query($SQL);

/* Création d'un tableau contenant, pour chaque client, le lien vers l'étape suivante
 * Sous le nom : un petit jeu 🎮 par jeu déjà emprunté */
$tableau = [];
while ($val = $Req->fetch()) {
    $tableau[] = case_grille(
        "?id=1&el=" . $val['IdELEVE'],
        'eleve',
        $val['ImageEleve'],
        $val['PrenomEleve'] . " " . $val['NomEleve'],
        str_repeat('🎮', (int) $val['NbEnCours'])
    );
}

/* Affichage des clients sur 7 colonnes */
afficher_grille($tableau, 7);
