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

/* Une image envoyée remplace l'image choisie dans la liste.
 * enregistrer_image_jeu() vérifie le vrai type du fichier avec finfo. */
try {
    $envoyee = enregistrer_image_jeu('fichier');
} catch (RuntimeException $e) {
    rediriger('?id=12', 'erreur', $e->getMessage());
}
if ($envoyee !== null) {
    $image = $envoyee;
}
$titre = mb_strtoupper($titre, 'UTF-8');
[$genre, $plateforme, $annee, $pegi, $description] = lire_details_jeu();

/* Un nouveau jeu est toujours disponible (état 1) */
$Req = $bdd->prepare("INSERT INTO LIVRE (TitreLivre, CdETAT, ImageLivre, CdGENRE, CdPLATEFORME, AnneeSortie, Pegi, Description)
                      VALUES (?, 1, ?, ?, ?, ?, ?, ?)");
$Req->execute([$titre, $image, $genre, $plateforme, $annee, $pegi, $description]);

rediriger('?id=12', 'succes', 'Le jeu ' . $titre . ' a été ajouté' . ($envoyee ? ' avec sa nouvelle image.' : '.'));
