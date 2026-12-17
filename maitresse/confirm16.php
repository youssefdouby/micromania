<?php
/* =====================================================================
   confirm16.php - Supprimer un jeu : étape 2, la confirmation
   Appelée en GET (?id=16&li=...) : elle NE SUPPRIME RIEN.
   Elle affiche le jeu et un formulaire POST « Oui, supprimer ».
   ===================================================================== */
$Req = $bdd->prepare("SELECT TitreLivre, ImageLivre, CdETAT FROM LIVRE WHERE IdLIVRE = ?");
$Req->execute([$li]);
$val = $Req->fetch();

if (!$val) {
    echo '<p class="message erreur">Ce jeu n\'existe pas.</p>';
    echo '<p><a class="bouton" href="?id=16">Choisir un autre jeu</a></p>';
    return;
}

/* Nombre d'emprunts dans l'historique (ils seront effacés avec le jeu) */
$Req = $bdd->prepare("SELECT COUNT(*) FROM EMPRUNT WHERE IdLIVRE = ?");
$Req->execute([$li]);
$nbEmprunts = (int) $Req->fetchColumn();
?>
<div class="resultat">
  <img class="photo" src="<?php echo h(chemin_image('livre', $val['ImageLivre'])); ?>" alt="">
  <p class="nom"><?php echo h($val['TitreLivre']); ?></p>

<?php if ((int) $val['CdETAT'] === 2) { ?>
  <p class="message erreur">Ce jeu est chez un client : il doit d'abord être rendu.</p>
  <p><a class="bouton" href="?id=16">Choisir un autre jeu</a></p>
<?php } else { ?>
  <p class="message erreur">
    Voulez-vous vraiment supprimer <?php echo h($val['TitreLivre']); ?> ?
    <?php if ($nbEmprunts > 0) { echo 'Ses ' . $nbEmprunts . ' emprunt(s) passé(s) seront aussi effacés.'; } ?>
    Cette action est définitive.
  </p>
  <form action="?id=16" method="post" class="confirmation">
    <input type="hidden" name="li" value="<?php echo (int) $li; ?>">
    <button type="submit" class="bouton danger">Oui, supprimer</button>
    <a class="bouton" href="?id=16">Non, annuler</a>
  </form>
<?php } ?>
</div>
