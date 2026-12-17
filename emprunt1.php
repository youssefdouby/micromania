<?php
/* EMPRUNT - étape 3 : enregistre l'emprunt du jeu $li par le client $el
 * La date de retour prévue est fixée à 15 jours. */
$aujourdhui = date('Y-m-d');
$prevue     = date('Y-m-d', strtotime('+15 days'));

/* Vérifie que le jeu est toujours disponible (CdETAT = 1)
 * Requête préparée : les valeurs sont envoyées à part avec ?, jamais collées dans le SQL */
$Req = $bdd->prepare("SELECT CdETAT FROM LIVRE WHERE IdLIVRE = ?");
$Req->execute([$li]);
$livre = $Req->fetch();

if (!$livre || $livre['CdETAT'] != 1) {
    echo '<p class="message erreur">Ce jeu n\'est pas disponible.</p>';
    return; // arrête cette page, index.php continue normalement
}

/* Vérifie que le client n'a pas déjà MAX_EMPRUNTS jeux en cours
 * (la liste eleve1.php le cache déjà, mais quelqu'un peut taper l'adresse à la main) */
$Req = $bdd->prepare("SELECT COUNT(*) FROM EMPRUNT WHERE IdELEVE = ? AND DateRetour IS NULL");
$Req->execute([$el]);
if ($Req->fetchColumn() >= MAX_EMPRUNTS) {
    echo '<p class="message erreur">Ce client a déjà ' . MAX_EMPRUNTS . ' jeux : il doit en rendre un avant d\'en emprunter un autre.</p>';
    return;
}

/* La clé primaire de EMPRUNT est (IdELEVE, IdLIVRE, DateDebut) :
 * chaque emprunt est une NOUVELLE ligne, l'historique des emprunts précédents est conservé.
 * Seul cas particulier : le même client reprend le même jeu le même jour
 * (emprunté, rendu, puis repris). La clé existe déjà : on rouvre cette ligne
 * au lieu d'en créer une autre, sinon MySQL refuserait l'INSERT (doublon de clé primaire). */
$Req = $bdd->prepare("SELECT COUNT(*) FROM EMPRUNT WHERE IdELEVE = ? AND IdLIVRE = ? AND DateDebut = ?");
$Req->execute([$el, $li, $aujourdhui]);
$dejaAujourdhui = $Req->fetchColumn() > 0;

/* Les deux mises à jour sont faites ensemble dans une transaction :
 * soit tout est enregistré, soit rien (pas de jeu "emprunté" sans emprunt) */
try {
    $bdd->beginTransaction();

    if ($dejaAujourdhui) {
        /* Même jour : on remet la ligne "en cours" */
        $Req = $bdd->prepare("UPDATE EMPRUNT
                              SET DatePrevue = ?, DateRetour = NULL
                              WHERE IdELEVE = ? AND IdLIVRE = ? AND DateDebut = ?");
        $Req->execute([$prevue, $el, $li, $aujourdhui]);
    } else {
        /* Cas normal : un nouvel emprunt = une nouvelle ligne */
        $Req = $bdd->prepare("INSERT INTO EMPRUNT (IdELEVE, IdLIVRE, DateDebut, DatePrevue, DateRetour)
                              VALUES (?, ?, ?, ?, NULL)");
        $Req->execute([$el, $li, $aujourdhui, $prevue]);
    }

    /* Met à jour la table des jeux pour dire que le jeu est emprunté (CdETAT = 2) */
    $Req = $bdd->prepare("UPDATE LIVRE SET CdETAT = 2 WHERE IdLIVRE = ?");
    $Req->execute([$li]);

    $bdd->commit();
} catch (PDOException $e) {
    /* En cas d'erreur, on annule tout ce qui a été fait depuis beginTransaction() */
    $bdd->rollBack();
    echo '<p class="message erreur">L\'emprunt n\'a pas pu être enregistré : ' . h($e->getMessage()) . '</p>';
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
echo '<section class="confirmation emprunt">';
echo '  <figure class="vignette">';
echo '    <img src="' . h(chemin_image('eleve', $val_el['ImageEleve'])) . '" alt="">';
echo '    <figcaption>' . h($val_el['PrenomEleve'] . ' ' . $val_el['NomEleve']) . '</figcaption>';
echo '  </figure>';
echo '  <p class="action">a emprunté le jeu</p>';
echo '  <figure class="vignette">';
echo '    <img src="' . h(chemin_image('livre', $val_li['ImageLivre'])) . '" alt="">';
echo '    <figcaption>' . h($val_li['TitreLivre']) . '</figcaption>';
echo '  </figure>';
echo '  <p class="date-retour">À rendre le ' . date_fr($prevue) . '</p>';
echo '</section>';
