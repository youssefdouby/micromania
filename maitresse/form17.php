<?php
/* =====================================================================
   form17.php - CHANGER MON MOT DE PASSE (id=17), le formulaire
   Envoyé en POST à admin17.php, traité avant le HTML (Post/Redirect/Get).
   ===================================================================== */
?>
<form class="formulaire mot-de-passe" action="?id=17" method="post">
	<div class="champs">
		<label for="ancien">Mot de passe actuel</label>
		<input type="password" id="ancien" name="ancien" required autocomplete="current-password" autofocus>

		<label for="nouveau">Nouveau mot de passe (8 caractères au moins)</label>
		<input type="password" id="nouveau" name="nouveau" required minlength="8" autocomplete="new-password">

		<label for="confirmation">Confirmer le nouveau mot de passe</label>
		<input type="password" id="confirmation" name="confirmation" required minlength="8" autocomplete="new-password">
		<?php echo champ_jeton(); ?>
	</div>
	<button type="submit" class="bouton">Changer le mot de passe</button>
</form>
