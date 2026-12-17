<?php
/* Jeux qui ne sont pas sur les étagères de le magasin :
 *   - les jeux empruntés (CdETAT = 2) : on affiche le client qui l'a chez lui ;
 *   - les jeux indisponibles (CdETAT = 3) : retirés, abîmés, rendus à la médiathèque...
 * LEFT JOIN : on garde le jeu même s'il n'a pas d'emprunt en cours (cas des indisponibles) */
$SQL = "SELECT LIVRE.TitreLivre, LIVRE.CdETAT, ETAT.LibEtat,
               ELEVE.NomEleve, ELEVE.PrenomEleve, EMPRUNT.DateDebut, EMPRUNT.DatePrevue
        FROM LIVRE
             INNER JOIN ETAT ON LIVRE.CdETAT = ETAT.CdETAT
             LEFT JOIN EMPRUNT ON EMPRUNT.IdLIVRE = LIVRE.IdLIVRE AND EMPRUNT.DateRetour IS NULL
             LEFT JOIN ELEVE ON EMPRUNT.IdELEVE = ELEVE.IdELEVE
        WHERE LIVRE.CdETAT <> 1
        ORDER BY LIVRE.CdETAT, LIVRE.TitreLivre";
$Req = $bdd->query($SQL);
$lignes = $Req->fetchAll();

if (count($lignes) == 0) {
    echo '<p class="message info">Tous les jeux sont au magasin.</p>';
    return;
}

echo '<table class="tableau">';
echo '<thead><tr><th>Titre du jeu</th><th>État</th><th>Nom et prénom du client</th><th>Date d\'emprunt</th><th>Date de retour prévue</th></tr></thead>';
echo '<tbody>';
foreach ($lignes as $val) {
    $emprunte = !empty($val['NomEleve']);
    $retard = $emprunte && $val['DatePrevue'] < date('Y-m-d');
    echo '<tr' . ($retard ? ' class="en-retard"' : '') . '>';
    echo '<td>' . h($val['TitreLivre']) . '</td>';
    /* L'étiquette prend la couleur de l'état (etat-2, etat-3 dans styles.css) */
    echo '<td><span class="etiquette etat-' . (int) $val['CdETAT'] . '">' . h($val['LibEtat']) . '</span></td>';
    if ($emprunte) {
        echo '<td>' . h($val['NomEleve'] . ' ' . $val['PrenomEleve']) . '</td>';
        echo '<td data-tri="' . h($val['DateDebut']) . '">' . date_fr($val['DateDebut']) . '</td>';
        echo '<td data-tri="' . h($val['DatePrevue']) . '">' . date_fr($val['DatePrevue']) . '</td>';
    } else {
        echo '<td>–</td><td>–</td><td>–</td>';
    }
    echo '</tr>';
}
echo '</tbody></table>';
echo '<p class="legende"><span class="pastille en-retard"></span> retour prévu dépassé</p>';
