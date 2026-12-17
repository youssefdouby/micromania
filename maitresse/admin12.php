<?php
/* =====================================================================
   admin12.php - Ajouter un jeu : l'enregistrement
   Défi 3 : incluse par index.php AVANT le HTML ; se termine par rediriger().
   ===================================================================== */

$titre = trim($_POST['titre'] ?? '');
$image = trim($_POST['image'] ?? '');

if ($titre == '') {
    rediriger('?id=12', 'erreur', 'Veuillez saisir un titre !');
}
if (mb_strlen($titre) > 100) {
    rediriger('?id=12', 'erreur', 'Le titre a 100 caractères au plus.');
}
if (!in_array($image, liste_images('livre'))) {
    $image = null;
}
$titre = mb_strtoupper($titre, 'UTF-8');

/* Un nouveau jeu est toujours disponible (état 1) */
$Req = $bdd->prepare("INSERT INTO LIVRE (TitreLivre, CdETAT, ImageLivre)
                      VALUES (?, 1, ?)");
$Req->execute([$titre, $image]);

rediriger('?id=12', 'succes', 'Le jeu ' . $titre . ' a été ajouté.');
