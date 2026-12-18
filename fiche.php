<?php
/* =====================================================================
   fiche.php - FICHE D'UN JEU (id=4&li=...)
   Titre, image, état, détails (genre, plateforme, année, PEGI),
   date de retour prévue s'il est emprunté, historique des emprunts.
   ===================================================================== */

/* LEFT JOIN : un jeu sans genre ou sans plateforme s'affiche quand même */
$Req = $bdd->prepare("SELECT LIVRE.TitreLivre, LIVRE.ImageLivre, LIVRE.CdETAT, ETAT.LibEtat,
                             GENRE.LibGenre, PLATEFORME.LibPlateforme,
                             LIVRE.AnneeSortie, LIVRE.Pegi, LIVRE.Description
                      FROM LIVRE
                      INNER JOIN ETAT ON LIVRE.CdETAT = ETAT.CdETAT
                      LEFT JOIN GENRE ON LIVRE.CdGENRE = GENRE.CdGENRE
                      LEFT JOIN PLATEFORME ON LIVRE.CdPLATEFORME = PLATEFORME.CdPLATEFORME
                      WHERE LIVRE.IdLIVRE = ?");
$Req->execute([$li]);
$jeu = $Req->fetch();

if (!$jeu) {
    echo '<p class="message erreur">Ce jeu n\'existe pas.</p>';
    echo '<p><a class="bouton" href="?id=3">‹ Revenir au catalogue</a></p>';
    return;
}

/* Historique : tous les emprunts de ce jeu, le plus récent d'abord.
 * L'emprunt en cours est celui dont DateRetour IS NULL. */
$Req = $bdd->prepare("SELECT ELEVE.PrenomEleve, EMPRUNT.DateDebut, EMPRUNT.DatePrevue, EMPRUNT.DateRetour
                      FROM EMPRUNT
                      INNER JOIN ELEVE ON EMPRUNT.IdELEVE = ELEVE.IdELEVE
                      WHERE EMPRUNT.IdLIVRE = ?
                      ORDER BY EMPRUNT.DateDebut DESC");
$Req->execute([$li]);
$historique = $Req->fetchAll();
$enCours = null;
foreach ($historique as $e) {
    if ($e['DateRetour'] === null) { $enCours = $e; }
}
$aujourdhui = date('Y-m-d');
?>
<article class="fiche-jeu">
	<img src="<?php echo h(chemin_image('livre', $jeu['ImageLivre'])); ?>" alt="Image du jeu <?php echo h($jeu['TitreLivre']); ?>">
	<div>
		<h1><?php echo h($jeu['TitreLivre']); ?></h1>
		<p>
			<span class="etiquette etat-<?php echo (int) $jeu['CdETAT']; ?>"><?php echo h($jeu['LibEtat']); ?></span>
			<?php if ($jeu['Pegi']) { ?><span class="etiquette pegi">PEGI <?php echo (int) $jeu['Pegi']; ?></span><?php } ?>
		</p>
		<?php if ($jeu['Description']) { echo '<p class="description">' . h($jeu['Description']) . '</p>'; } ?>
		<dl class="details">
			<dt>Genre</dt><dd><?php echo h($jeu['LibGenre'] ?? 'non renseigné'); ?></dd>
			<dt>Plateforme</dt><dd><?php echo h($jeu['LibPlateforme'] ?? 'non renseignée'); ?></dd>
			<dt>Sortie</dt><dd><?php echo $jeu['AnneeSortie'] ? (int) $jeu['AnneeSortie'] : 'non renseignée'; ?></dd>
		</dl>
		<?php if ($enCours) {
			$enRetard = $enCours['DatePrevue'] < $aujourdhui;
			echo '<p class="' . ($enRetard ? 'retour en-retard' : 'retour') . '">Date de retour prévue : <b>'
			   . h(date_fr($enCours['DatePrevue'])) . '</b>' . ($enRetard ? ' (en retard)' : '') . '</p>';
		} elseif ((int) $jeu['CdETAT'] === 1) {
			echo '<p class="retour">Disponible : vous pouvez l\'emprunter.</p>';
		} else {
			echo '<p class="retour">Ce jeu n\'est pas proposé à l\'emprunt pour le moment.</p>';
		} ?>
	</div>
</article>

<h2 class="sous-titre">Historique des emprunts (<?php echo count($historique); ?>)</h2>
<?php if (count($historique) == 0) { ?>
	<p class="consigne">Ce jeu n'a encore jamais été emprunté.</p>
<?php } else { ?>
	<table class="tableau">
		<thead><tr><th>Client</th><th>Emprunté le</th><th>Retour prévu</th><th>Rendu le</th></tr></thead>
		<tbody>
		<?php foreach ($historique as $e) {
			/* en retard : rendu après la date prévue, ou pas rendu et date dépassée */
			$retard = $e['DateRetour'] !== null ? $e['DateRetour'] > $e['DatePrevue'] : $e['DatePrevue'] < $aujourdhui; ?>
			<tr<?php echo $retard ? ' class="en-retard"' : ''; ?>>
				<td><?php echo h($e['PrenomEleve']); ?></td>
				<td><?php echo h(date_fr($e['DateDebut'])); ?></td>
				<td><?php echo h(date_fr($e['DatePrevue'])); ?></td>
				<td><?php echo $e['DateRetour'] ? h(date_fr($e['DateRetour'])) : '<b>en cours</b>'; ?></td>
			</tr>
		<?php } ?>
		</tbody>
	</table>
<?php } ?>
<p><a class="bouton" href="?id=3">‹ Revenir au catalogue</a></p>
