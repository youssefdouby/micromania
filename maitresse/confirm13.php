<?php
/* =====================================================================
   confirm13.php - Retirer un jeu : étape 2, la confirmation
   Défi 2. Appelée en GET (?id=13&li=...) : elle NE RETIRE RIEN.
   ===================================================================== */

$Req = $bdd->prepare("SELECT TitreLivre, ImageLivre, CdETAT
                      FROM LIVRE WHERE IdLIVRE = ?");
$Req->execute([$li]);
$val = $Req->fetch();

if (!$val) {
    echo '<p class="message erreur">Ce jeu n\'existe pas.</p>';
    echo '<p><a class="bouton" href="?id=13">Choisir un autre jeu</a></p>';
    return;
}
?>
<div class="resultat">
  <img class="photo" src="<?php echo h(chemin_image('livre', $val['ImageLivre'])); ?>" alt="">
  <p class="nom"><?php echo h($val['TitreLivre']); ?></p>

<?php if ($val['CdETAT'] != 1) { ?>
  <p class="message erreur">Ce jeu n'est pas disponible (emprunté ou déjà retiré) : il ne peut pas être retiré.</p>
  <p><a class="bouton" href="?id=13">Choisir un autre jeu</a></p>

<?php } else { ?>
  <p class="message erreur">
    Voulez-vous vraiment retirer <?php echo h($val['TitreLivre']); ?> ?
    Il ne sera plus proposé aux clients.
  </p>
  <form action="?id=13" method="post" class="confirmation">
    <input type="hidden" name="li" value="<?php echo (int) $li; ?>">
    <button type="submit" class="bouton danger">Oui, retirer</button>
    <a class="bouton" href="?id=13">Non, annuler</a>
  </form>
<?php } ?>
</div>
