<?php
/* =====================================================================
   admin13.php - Retirer un jeu : étape 3, le retrait
   Défi 2 : uniquement en POST.  Défi 3 : se termine par rediriger().
   ===================================================================== */

$li = (int) ($_POST['li'] ?? 0);

$Req = $bdd->prepare("SELECT TitreLivre FROM LIVRE WHERE IdLIVRE = ?");
$Req->execute([$li]);
$titre = $Req->fetchColumn();
if ($titre === false) {
    rediriger('?id=13', 'erreur', 'Ce jeu n\'existe pas.');
}

/* Le WHERE CdETAT = 1 protège : on ne retire qu'un jeu disponible.
   rowCount() = 0 : il a été emprunté ou retiré entre-temps. */
$Req = $bdd->prepare("UPDATE LIVRE SET CdETAT = 3
                      WHERE IdLIVRE = ? AND CdETAT = 1");
$Req->execute([$li]);

if ($Req->rowCount() == 0) {
    rediriger('?id=13', 'erreur', 'Le jeu ' . $titre . ' n\'est plus disponible : il n\'a pas été retiré.');
}

rediriger('?id=13', 'succes', 'Le jeu ' . $titre . ' a été retiré : il est maintenant indisponible.');
