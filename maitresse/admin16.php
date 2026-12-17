<?php
/* =====================================================================
   admin16.php - Supprimer un jeu : étape 3, la suppression
   Uniquement en POST, incluse par index.php AVANT le HTML,
   se termine toujours par rediriger() (Post / Redirect / Get).
   ===================================================================== */
$li = (int) ($_POST['li'] ?? 0);

$Req = $bdd->prepare("SELECT TitreLivre, CdETAT FROM LIVRE WHERE IdLIVRE = ?");
$Req->execute([$li]);
$val = $Req->fetch();
if (!$val) {
    rediriger('?id=16', 'erreur', 'Ce jeu n\'existe pas (ou a déjà été supprimé).');
}

/* On revérifie côté serveur : un jeu emprunté ne peut pas être supprimé */
if ((int) $val['CdETAT'] === 2) {
    rediriger('?id=16', 'erreur', 'Le jeu ' . $val['TitreLivre'] . ' est chez un client : suppression impossible.');
}

/* La clé étrangère EMPRUNT.IdLIVRE (ON DELETE RESTRICT) interdit de supprimer
 * un jeu qui a un historique : on efface d'abord ses emprunts, puis le jeu,
 * dans une transaction (tout ou rien). */
try {
    $bdd->beginTransaction();
    $bdd->prepare("DELETE FROM EMPRUNT WHERE IdLIVRE = ?")->execute([$li]);
    $bdd->prepare("DELETE FROM LIVRE   WHERE IdLIVRE = ?")->execute([$li]);
    $bdd->commit();
} catch (PDOException $e) {
    $bdd->rollBack();
    rediriger('?id=16', 'erreur', 'La suppression a échoué : rien n\'a été effacé.');
}

rediriger('?id=16', 'succes', 'Le jeu ' . $val['TitreLivre'] . ' a été supprimé.');
