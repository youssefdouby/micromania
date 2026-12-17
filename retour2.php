<?php
/* RETOUR - étape 3 : enregistre le retour du jeu $li par le client $el */
$aujourdhui = date('Y-m-d');

/* Les deux mises à jour sont faites ensemble dans une transaction */
try {
    $bdd->beginTransaction();

    /* Met à jour la table des emprunts : le jeu est rendu aujourd'hui
     * (seulement si l'emprunt est encore en cours) */
    $Req = $bdd->prepare("UPDATE EMPRUNT SET DateRetour = ?
                          WHERE IdELEVE = ? AND IdLIVRE = ? AND DateRetour IS NULL");
    $Req->execute([$aujourdhui, $el, $li]);

    /* rowCount() donne le nombre de lignes modifiées : 0 = aucun emprunt en cours */
    if ($Req->rowCount() == 0) {
        $bdd->rollBack();
        echo '<p class="message erreur">Aucun emprunt en cours pour ce jeu.</p>';
        return; // arrête cette page, index.php continue normalement
    }

    /* Met à jour la table des jeux pour dire que le jeu est de nouveau disponible (CdETAT = 1) */
    $Req = $bdd->prepare("UPDATE LIVRE SET CdETAT = 1 WHERE IdLIVRE = ?");
    $Req->execute([$li]);

    $bdd->commit();
} catch (PDOException $e) {
    /* En cas d'erreur, on annule tout ce qui a été fait depuis beginTransaction() */
    $bdd->rollBack();
    echo '<p class="message erreur">Le retour n\'a pas pu être enregistré : ' . h($e->getMessage()) . '</p>';
    return;
}

/* Récupère le client et le jeu pour les afficher */
$Req = $bdd->prepare("SELECT NomEleve, PrenomEleve, ImageEleve FROM ELEVE WHERE IdELEVE = ?");
$Req->execute([$el]);
$val_el = $Req->fetch();

$Req = $bdd->prepare("SELECT TitreLivre, ImageLivre FROM LIVRE WHERE IdLIVRE = ?");
$Req->execute([$li]);
$val_li = $Req->fetch();

/* Affiche la confirmation : le client, puis le jeu */
echo '<section class="confirmation retour">';
echo '  <figure class="vignette">';
echo '    <img src="' . h(chemin_image('eleve', $val_el['ImageEleve'])) . '" alt="">';
echo '    <figcaption>' . h($val_el['PrenomEleve'] . ' ' . $val_el['NomEleve']) . '</figcaption>';
echo '  </figure>';
echo '  <p class="action">a rendu le jeu</p>';
echo '  <figure class="vignette">';
echo '    <img src="' . h(chemin_image('livre', $val_li['ImageLivre'])) . '" alt="">';
echo '    <figcaption>' . h($val_li['TitreLivre']) . '</figcaption>';
echo '  </figure>';
echo '</section>';
