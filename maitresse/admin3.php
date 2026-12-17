<?php
/* Informations sur le jeu */
$Req = $bdd->prepare("SELECT TitreLivre, ImageLivre FROM LIVRE WHERE IdLIVRE = ?");
$Req->execute([$li]);
$val1 = $Req->fetch();

if (!$val1) {
    echo '<p class="message erreur">Ce jeu n\'existe pas.</p>';
    return;
}

/* Liste des clients qui ont emprunté ce jeu */
$Req = $bdd->prepare("SELECT ELEVE.NomEleve, ELEVE.PrenomEleve, EMPRUNT.DateDebut, EMPRUNT.DatePrevue, EMPRUNT.DateRetour
                      FROM EMPRUNT
                           INNER JOIN ELEVE ON EMPRUNT.IdELEVE = ELEVE.IdELEVE
                      WHERE EMPRUNT.IdLIVRE = ?
                      ORDER BY EMPRUNT.DateDebut");
$Req->execute([$li]);
$lignes = $Req->fetchAll();

/* En-tête : la couverture et le titre du jeu */
echo '<figure class="fiche">';
echo '<img src="' . h(chemin_image('livre', $val1['ImageLivre'])) . '" alt="">';
echo '<figcaption>' . h($val1['TitreLivre']) . '</figcaption>';
echo '</figure>';

if (count($lignes) == 0) {
    echo '<p class="message info">Ce jeu n\'a encore été emprunté par personne.</p>';
    return;
}

echo '<table class="tableau">';
echo '<thead><tr><th>Nom et prénom du client</th><th>Date d\'emprunt</th><th>Date prévue</th><th>Date de retour</th></tr></thead>';
echo '<tbody>';
foreach ($lignes as $val2) {
    $retard = empty($val2['DateRetour']) && $val2['DatePrevue'] < date('Y-m-d');
    echo '<tr' . ($retard ? ' class="en-retard"' : '') . '>';
    echo '<td>' . h($val2['NomEleve'] . ' ' . $val2['PrenomEleve']) . '</td>';
    echo '<td data-tri="' . h($val2['DateDebut']) . '">' . date_fr($val2['DateDebut']) . '</td>';
    echo '<td data-tri="' . h($val2['DatePrevue']) . '">' . date_fr($val2['DatePrevue']) . '</td>';
    if (empty($val2['DateRetour'])) {
        echo '<td data-tri="9999-12-31"><span class="etiquette">en cours</span></td>';
    } else {
        echo '<td data-tri="' . h($val2['DateRetour']) . '">' . date_fr($val2['DateRetour']) . '</td>';
    }
    echo '</tr>';
}
echo '</tbody></table>';
echo '<p class="legende"><span class="pastille en-retard"></span> retour prévu dépassé · <a href="?id=3">‹ Choisir un autre jeu</a></p>';
