<?php
/* MODIFIER UN LIVRE - étape 3 : enregistrement des modifications */
$titre = trim($_POST['titre'] ?? '');
$image = trim($_POST['image'] ?? '');
$etat  = (int) ($_POST['etat'] ?? 0);

/* État actuel du jeu (et vérification qu'il existe) */
$Req = $bdd->prepare("SELECT CdETAT FROM LIVRE WHERE IdLIVRE = ?");
$Req->execute([$li]);
$actuel = $Req->fetchColumn();
if ($actuel === false) {
    echo '<p class="message erreur">Ce jeu n\'existe pas.</p>';
    echo '<p><a class="bouton" href="?id=15">‹ Revenir à la liste</a></p>';
    return;
}

if ($titre == '' || mb_strlen($titre) > 100) {
    echo '<p class="message erreur">Veuillez saisir un titre de 100 caractères au plus !</p>';
    echo '<p><a class="bouton" href="?id=15&li=' . $li . '">‹ Revenir au formulaire</a></p>';
    return;
}
if (!in_array($image, liste_images('livre'))) {
    $image = null;
}
$titre = mb_strtoupper($titre, 'UTF-8');

/* L'état :
 * - un jeu emprunté (2) garde son état : il changera au retour ;
 * - sinon on accepte seulement 1 (Disponible) ou 3 (Indisponible). */
if ($actuel == 2) {
    $etat = 2;
} elseif ($etat != 1 && $etat != 3) {
    $etat = (int) $actuel;
}

[$genre, $plateforme, $annee, $pegi, $description] = lire_details_jeu();

$Req = $bdd->prepare("UPDATE LIVRE
                      SET TitreLivre = ?, ImageLivre = ?, CdETAT = ?,
                          CdGENRE = ?, CdPLATEFORME = ?, AnneeSortie = ?, Pegi = ?, Description = ?
                      WHERE IdLIVRE = ?");
$Req->execute([$titre, $image, $etat, $genre, $plateforme, $annee, $pegi, $description, $li]);

/* Libellé de l'état pour le message */
$Req = $bdd->prepare("SELECT LibEtat FROM ETAT WHERE CdETAT = ?");
$Req->execute([$etat]);
$libelle = $Req->fetchColumn();

echo '<section class="resultat ajout">';
echo '<figure class="fiche">';
echo '<img src="' . h(chemin_image('livre', $image)) . '" alt="">';
echo '<figcaption>' . h($titre) . '</figcaption>';
echo '</figure>';
echo '<p class="message succes">Le jeu <b>' . h($titre) . '</b> a été enregistré. État : <b>' . h($libelle) . '</b>.</p>';
echo '<p><a class="bouton" href="?id=15">Modifier un autre jeu</a></p>';
echo '</section>';
