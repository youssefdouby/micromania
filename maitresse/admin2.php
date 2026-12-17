<?php
/* Données sur le client (requête préparée : $el vient de l'adresse) */
$Req = $bdd->prepare("SELECT NomEleve, PrenomEleve, ImageEleve FROM ELEVE WHERE IdELEVE = ?");
$Req->execute([$el]);
$val1 = $Req->fetch();

/* fetch() renvoie false si le client n'existe pas */
if (!$val1) {
    echo '<p class="message erreur">Ce client n\'existe pas.</p>';
    return;
}

/* Liste des jeux empruntés par le client, du plus ancien au plus récent */
$Req = $bdd->prepare("SELECT LIVRE.TitreLivre, EMPRUNT.DateDebut, EMPRUNT.DatePrevue, EMPRUNT.DateRetour
                      FROM EMPRUNT
                           INNER JOIN LIVRE ON EMPRUNT.IdLIVRE = LIVRE.IdLIVRE
                      WHERE EMPRUNT.IdELEVE = ?
                      ORDER BY EMPRUNT.DateDebut");
$Req->execute([$el]);
$lignes = $Req->fetchAll();

/* En-tête : la photo et le nom du client */
echo '<figure class="fiche">';
echo '<img src="' . h(chemin_image('eleve', $val1['ImageEleve'])) . '" alt="">';
echo '<figcaption>' . h($val1['PrenomEleve'] . ' ' . $val1['NomEleve']) . '</figcaption>';
echo '</figure>';

if (count($lignes) == 0) {
    echo '<p class="message info">Ce client n\'a encore emprunté aucun jeu.</p>';
    return;
}

echo '<table class="tableau">';
echo '<thead><tr><th>Titre du jeu</th><th>Date d\'emprunt</th><th>Date prévue</th><th>Date de retour</th></tr></thead>';
echo '<tbody>';
foreach ($lignes as $val2) {
    /* En retard = pas encore rendu et date prévue dépassée */
    $retard = empty($val2['DateRetour']) && $val2['DatePrevue'] < date('Y-m-d');
    echo '<tr' . ($retard ? ' class="en-retard"' : '') . '>';
    echo '<td>' . h($val2['TitreLivre']) . '</td>';
    echo '<td data-tri="' . h($val2['DateDebut']) . '">' . date_fr($val2['DateDebut']) . '</td>';
    echo '<td data-tri="' . h($val2['DatePrevue']) . '">' . date_fr($val2['DatePrevue']) . '</td>';
    /* Pas encore rendu : on l'indique au lieu de laisser la case vide */
    if (empty($val2['DateRetour'])) {
        echo '<td data-tri="9999-12-31"><span class="etiquette">en cours</span></td>';
    } else {
        echo '<td data-tri="' . h($val2['DateRetour']) . '">' . date_fr($val2['DateRetour']) . '</td>';
    }
    echo '</tr>';
}
echo '</tbody></table>';
echo '<p class="legende"><span class="pastille en-retard"></span> retour prévu dépassé · <a href="?id=2">‹ Choisir un autre client</a></p>';
