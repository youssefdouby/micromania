<?php
/* Images déjà attribuées à un jeu (pour les signaler dans la liste) */
$utilisees = $bdd->query("SELECT ImageLivre FROM LIVRE WHERE ImageLivre IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN);
?>
<!-- Formulaire d'ajout d'un jeu : les données sont envoyées à admin12.php (id=12&li=1) -->
<form class="formulaire" action="?id=12" method="post">
	<div class="champs">
		<label for="titre">Titre du jeu</label>
		<!-- 100 = taille de la colonne TitreLivre -->
		<input type="text" id="titre" name="titre" maxlength="100" required autofocus class="majuscules">

		<label for="image">Image du jeu</label>
		<?php select_images('livre', 'image', $utilisees); ?>
	</div>
	<figure class="apercu">
		<img id="apercu-image" src="<?php echo h(chemin_image('livre', '')); ?>" alt="Aperçu de l'image">
		<figcaption>Aperçu</figcaption>
	</figure>
	<button type="submit" class="bouton">Enregistrer</button>
</form>
