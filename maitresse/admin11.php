<?php
/* =====================================================================
   admin11.php - Supprimer un client : étape 3, la suppression
   Défi 2 : appelée uniquement en POST (bouton « Oui, supprimer »).
   Défi 3 : incluse par index.php AVANT le HTML ; elle n'affiche rien
            et se termine toujours par rediriger().
   ===================================================================== */

/* Le client vient du champ caché du formulaire, pas de l'adresse */
$el = (int) ($_POST['el'] ?? 0);

/* 1. Le client existe-t-il ? */
$Req = $bdd->prepare("SELECT NomEleve, PrenomEleve FROM ELEVE WHERE IdELEVE = ?");
$Req->execute([$el]);
$val = $Req->fetch();
if (!$val) {
    rediriger('?id=11', 'erreur', 'Ce client n\'existe pas (ou a déjà été supprimé).');
}
$nom = $val['PrenomEleve'] . ' ' . $val['NomEleve'];

/* 2. On revérifie côté serveur : pas de jeu chez lui */
$Req = $bdd->prepare("SELECT COUNT(*) FROM EMPRUNT
                      WHERE IdELEVE = ? AND DateRetour IS NULL");
$Req->execute([$el]);
if ($Req->fetchColumn() > 0) {
    rediriger('?id=11', 'erreur', $nom . ' a encore un jeu à rendre : suppression impossible.');
}

/* 3. Les deux DELETE dans une transaction : tout ou rien.
      D'abord ses emprunts (clé étrangère), puis le client. */
try {
    $bdd->beginTransaction();
    $bdd->prepare("DELETE FROM EMPRUNT WHERE IdELEVE = ?")->execute([$el]);
    $bdd->prepare("DELETE FROM ELEVE   WHERE IdELEVE = ?")->execute([$el]);
    $bdd->commit();
} catch (PDOException $e) {
    $bdd->rollBack();
    rediriger('?id=11', 'erreur', 'La suppression a échoué : rien n\'a été effacé.');
}

/* 4. Défi 3 : on redirige vers la liste. F5 rechargera la LISTE,
      pas la suppression. */
rediriger('?id=11', 'succes', 'Le client ' . $nom . ' a été supprimé.');
