<?php
/* MODIFIER UN LIVRE - étape 2 : formulaire prérempli */
$Req = $bdd->prepare("SELECT TitreLivre, ImageLivre, CdETAT, CdGENRE, CdPLATEFORME, AnneeSortie, Pegi, Description
                      FROM LIVRE WHERE IdLIVRE = ?");
$Req->execute([$li]);
$val = $Req->fetch();

if (!$val) {
    echo '<p class="message erreur">Ce jeu n\'existe pas.</p>';
    echo '<p><a class="bouton" href="?id=15">‹ Revenir à la liste</a></p>';
    return;
}

$utilisees = $bdd->query("SELECT ImageLivre FROM LIVRE WHERE ImageLivre IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN);

/* États proposés : tous sauf « Emprunté » (CdETAT = 2), qui est géré par l'emprunt et le retour */
$etats = $bdd->query("SELECT CdETAT, LibEtat FROM ETAT WHERE CdETAT <> 2 ORDER BY CdETAT")->fetchAll();
$emprunte = $val['CdETAT'] == 2;
?>
<form class="formulaire" action="?id=15&li=<?php echo $li; ?>" method="post">
	<div class="champs">
		<label for="titre">Titre du jeu</label>
		<input type="text" id="titre" name="titre" maxlength="100" required autofocus class="majuscules"
		       value="<?php echo h($val['TitreLivre']); ?>">

		<label for="image">Image du jeu</label>
		<?php select_images('livre', 'image', $utilisees, (string) $val['ImageLivre']); ?>

		<label for="etat">État du jeu</label>
		<?php if ($emprunte) { ?>
			<!-- Jeu chez un client : l'état ne peut pas être changé ici -->
			<p class="etat-fixe"><span class="etiquette etat-2">Emprunté</span> il redeviendra disponible à son retour</p>
		<?php } else { ?>
			<select id="etat" name="etat">
				<?php foreach ($etats as $etat) {
					$select = $etat['CdETAT'] == $val['CdETAT'] ? ' selected' : '';
					echo '<option value="' . (int) $etat['CdETAT'] . '"' . $select . '>' . h($etat['LibEtat']) . '</option>';
				} ?>
			</select>
		<?php } ?>

		<?php champs_details_jeu($bdd, $val); ?>
	</div>
	<figure class="apercu">
		<img id="apercu-image" src="<?php echo h(chemin_image('livre', $val['ImageLivre'])); ?>" alt="Aperçu de l'image">
		<figcaption>Aperçu</figcaption>
	</figure>
	<button type="submit" class="bouton">Enregistrer les modifications</button>
</form>
