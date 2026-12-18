<?php
/* Images déjà attribuées à un jeu (pour les signaler dans la liste) */
$utilisees = $bdd->query("SELECT ImageLivre FROM LIVRE WHERE ImageLivre IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN);
?>
<!-- Formulaire d'ajout d'un jeu, envoyé en POST à admin12.php.
     enctype="multipart/form-data" : obligatoire pour envoyer un fichier -->
<form class="formulaire" action="?id=12" method="post" enctype="multipart/form-data">
	<div class="champs">
		<label for="titre">Titre du jeu</label>
		<!-- 100 = taille de la colonne TitreLivre -->
		<input type="text" id="titre" name="titre" maxlength="100" required autofocus class="majuscules">

		<label for="image">Image du jeu (déjà sur le serveur)</label>
		<?php select_images('livre', 'image', $utilisees); ?>

		<label for="fichier">… ou envoyer une nouvelle image (PNG, 2 Mo au plus)</label>
		<input type="file" id="fichier" name="fichier" accept="image/png">

		<?php champs_details_jeu($bdd); ?>
	</div>
	<figure class="apercu">
		<img id="apercu-image" src="<?php echo h(chemin_image('livre', '')); ?>" alt="Aperçu de l'image">
		<figcaption>Aperçu</figcaption>
	</figure>
	<button type="submit" class="bouton">Enregistrer</button>
</form>
