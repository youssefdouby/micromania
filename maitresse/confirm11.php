<?php
/* =====================================================================
   confirm11.php - Supprimer un client : étape 2, la confirmation
   Défi 2. Appelée en GET (?id=11&el=...) : elle NE SUPPRIME RIEN.
   Elle affiche le client et un formulaire POST « Oui, supprimer ».
   ===================================================================== */

$Req = $bdd->prepare("SELECT NomEleve, PrenomEleve, ImageEleve
                      FROM ELEVE WHERE IdELEVE = ?");
$Req->execute([$el]);
$val = $Req->fetch();

if (!$val) {
    echo '<p class="message erreur">Ce client n\'existe pas.</p>';
    echo '<p><a class="bouton" href="?id=11">Choisir un autre client</a></p>';
    return;
}
$nom = $val['PrenomEleve'] . ' ' . $val['NomEleve'];

/* Un client qui a encore un jeu chez lui ne peut pas être supprimé :
   on le dit tout de suite, sans proposer le bouton. */
$Req = $bdd->prepare("SELECT COUNT(*) FROM EMPRUNT
                      WHERE IdELEVE = ? AND DateRetour IS NULL");
$Req->execute([$el]);
$en_cours = (int) $Req->fetchColumn();
?>
<div class="resultat">
  <img class="photo" src="<?php echo h(chemin_image('eleve', $val['ImageEleve'])); ?>" alt="">
  <p class="nom"><?php echo h($nom); ?></p>

<?php if ($en_cours > 0) { ?>
  <p class="message erreur">
    <?php echo h($nom); ?> a encore <?php echo $en_cours; ?> jeu(s) à rendre :
    impossible de le supprimer pour l'instant.
  </p>
  <p><a class="bouton" href="?id=11">Choisir un autre client</a></p>

<?php } else { ?>
  <p class="message erreur">
    Voulez-vous vraiment supprimer <?php echo h($nom); ?> ?
    Son historique d'emprunts sera aussi effacé.
  </p>

  <!-- Le formulaire POST : seule cette action supprime.
       L'identifiant voyage dans un champ caché, pas dans l'adresse. -->
  <form action="?id=11" method="post" class="confirmation">
    <input type="hidden" name="el" value="<?php echo (int) $el; ?>">
    <button type="submit" class="bouton danger">Oui, supprimer</button>
    <a class="bouton" href="?id=11">Non, annuler</a>
  </form>
<?php } ?>
</div>
