<?php
/* Liste des emprunts en cours de toute la classe
 * Un emprunt est en cours tant que DateRetour est vide (NULL) */
$SQL = "SELECT ELEVE.NomEleve, ELEVE.PrenomEleve, LIVRE.TitreLivre, EMPRUNT.DateDebut, EMPRUNT.DatePrevue
        FROM EMPRUNT
             INNER JOIN ELEVE ON EMPRUNT.IdELEVE = ELEVE.IdELEVE
             INNER JOIN LIVRE ON EMPRUNT.IdLIVRE = LIVRE.IdLIVRE
        WHERE EMPRUNT.DateRetour IS NULL
        ORDER BY EMPRUNT.DatePrevue, ELEVE.NomEleve";
$Req = $bdd->query($SQL);
$lignes = $Req->fetchAll();

if (count($lignes) == 0) {
    echo '<p class="message info">Aucun jeu n\'est emprunté en ce moment.</p>';
    return;
}

/* Création du tableau (le JavaScript ajoute la recherche et le tri) */
echo '<table class="tableau">';
echo '<thead><tr><th>Nom</th><th>Prénom</th><th>Titre du jeu</th><th>Date d\'emprunt</th><th>Date de retour prévue</th></tr></thead>';
echo '<tbody>';
foreach ($lignes as $val) {
    /* Retour prévu dépassé : la ligne est en rouge */
    $classe = $val['DatePrevue'] < date('Y-m-d') ? ' class="en-retard"' : '';
    echo '<tr' . $classe . '>';
    echo '<td>' . h($val['NomEleve']) . '</td>';
    echo '<td>' . h($val['PrenomEleve']) . '</td>';
    echo '<td>' . h($val['TitreLivre']) . '</td>';
    /* data-tri : valeur utilisée pour trier les dates dans le bon ordre */
    echo '<td data-tri="' . h($val['DateDebut']) . '">' . date_fr($val['DateDebut']) . '</td>';
    echo '<td data-tri="' . h($val['DatePrevue']) . '">' . date_fr($val['DatePrevue']) . '</td>';
    echo '</tr>';
}
echo '</tbody></table>';
echo '<p class="legende"><span class="pastille en-retard"></span> retour prévu dépassé</p>';
