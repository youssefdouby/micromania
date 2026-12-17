<?php
/* =====================================================================
   fiche.php - FICHE D'UN JEU (id=4&li=...)
   Titre, image, état et, s'il est emprunté, la date de retour prévue.
   ===================================================================== */

$Req = $bdd->prepare("SELECT LIVRE.TitreLivre, LIVRE.ImageLivre, LIVRE.CdETAT, ETAT.LibEtat
                      FROM LIVRE
                      INNER JOIN ETAT ON LIVRE.CdETAT = ETAT.CdETAT
                      WHERE LIVRE.IdLIVRE = ?");
$Req->execute([$li]);
$jeu = $Req->fetch();

if (!$jeu) {
    echo '<p class="message erreur">Ce jeu n\'existe pas.</p>';
    echo '<p><a class="bouton" href="?id=3">‹ Revenir au catalogue</a></p>';
    return;
}

/* Emprunt en cours : il y en a au plus un par jeu (DateRetour IS NULL) */
$Req = $bdd->prepare("SELECT DateDebut, DatePrevue FROM EMPRUNT
                      WHERE IdLIVRE = ? AND DateRetour IS NULL");
$Req->execute([$li]);
$emprunt = $Req->fetch();
?>
<article class="fiche-jeu">
	<img src="<?php echo h(chemin_image('livre', $jeu['ImageLivre'])); ?>" alt="Image du jeu <?php echo h($jeu['TitreLivre']); ?>">
	<div>
		<h1><?php echo h($jeu['TitreLivre']); ?></h1>
		<p>État : <span class="etiquette etat-<?php echo (int) $jeu['CdETAT']; ?>"><?php echo h($jeu['LibEtat']); ?></span></p>
		<?php if ($emprunt) {
			$enRetard = $emprunt['DatePrevue'] < date('Y-m-d');
			echo '<p>Emprunté le ' . h(date_fr($emprunt['DateDebut'])) . '</p>';
			echo '<p class="' . ($enRetard ? 'retour en-retard' : 'retour') . '">Date de retour prévue : <b>'
			   . h(date_fr($emprunt['DatePrevue'])) . '</b>' . ($enRetard ? ' (en retard)' : '') . '</p>';
		} elseif ((int) $jeu['CdETAT'] === 1) {
			echo '<p class="retour">Disponible : vous pouvez l\'emprunter.</p>';
		} else {
			echo '<p class="retour">Ce jeu n\'est pas proposé à l\'emprunt pour le moment.</p>';
		} ?>
		<p><a class="bouton" href="?id=3">‹ Revenir au catalogue</a></p>
	</div>
</article>
