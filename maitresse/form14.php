<?php
/* MODIFIER UN CLIENT - étape 2 : formulaire prérempli avec les données actuelles */
$Req = $bdd->prepare("SELECT NomEleve, PrenomEleve, ImageEleve, Email FROM ELEVE WHERE IdELEVE = ?");
$Req->execute([$el]);
$val = $Req->fetch();

if (!$val) {
    echo '<p class="message erreur">Ce client n\'existe pas.</p>';
    echo '<p><a class="bouton" href="?id=14">‹ Revenir à la liste</a></p>';
    return;
}

/* Images déjà attribuées à un client (pour les signaler dans la liste) */
$utilisees = $bdd->query("SELECT ImageEleve FROM ELEVE WHERE ImageEleve IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN);
?>
<!-- Le formulaire est envoyé à la même adresse (id=14&el=...) mais en POST :
     index.php inclut alors admin14.php -->
<form class="formulaire" action="?id=14&el=<?php echo $el; ?>" method="post">
	<div class="champs">
		<label for="nom">Nom du client</label>
		<!-- value : la valeur actuelle est déjà dans le champ (protégée par h()) -->
		<input type="text" id="nom" name="nom" maxlength="45" required autofocus class="majuscules"
		       value="<?php echo h($val['NomEleve']); ?>">

		<label for="prenom">Prénom du client</label>
		<input type="text" id="prenom" name="prenom" maxlength="45" required
		       value="<?php echo h($val['PrenomEleve']); ?>">

		<label for="email">E-mail (facultatif)</label>
		<input type="email" id="email" name="email" maxlength="100" value="<?php echo h((string) $val['Email']); ?>">

		<label for="image">Image du client</label>
		<?php select_images('eleve', 'image', $utilisees, (string) $val['ImageEleve']); ?>
	</div>
	<figure class="apercu">
		<img id="apercu-image" src="<?php echo h(chemin_image('eleve', $val['ImageEleve'])); ?>" alt="Aperçu de l'image">
		<figcaption>Aperçu</figcaption>
	</figure>
	<button type="submit" class="bouton">Enregistrer les modifications</button>
</form>
