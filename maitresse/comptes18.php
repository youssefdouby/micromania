<?php
/* =====================================================================
   comptes18.php - COMPTES VENDEUR (id=18)
   Liste des comptes de la table MAITRESSE + formulaire d'ajout.
   Les actions (ajouter, supprimer) partent en POST vers admin18.php.
   ===================================================================== */
$comptes = $bdd->query("SELECT IdMAITRESSE, Login, DerniereConnexion, BloqueJusqua > NOW() AS bloque
                        FROM MAITRESSE ORDER BY Login")->fetchAll();
?>
<table class="tableau">
	<thead><tr><th>Identifiant</th><th>Dernière connexion</th><th>État</th><th></th></tr></thead>
	<tbody>
	<?php foreach ($comptes as $c) {
		$moi = (int) $c['IdMAITRESSE'] === (int) ($_SESSION['id_maitresse'] ?? 0); ?>
		<tr>
			<td><?php echo h($c['Login']) . ($moi ? ' <span class="etiquette">vous</span>' : ''); ?></td>
			<td><?php echo $c['DerniereConnexion'] ? h(date_fr(substr($c['DerniereConnexion'], 0, 10)) . ' à ' . substr($c['DerniereConnexion'], 11, 5)) : 'jamais'; ?></td>
			<td><?php echo $c['bloque'] ? '<span class="etiquette etat-3">bloqué</span>' : 'actif'; ?></td>
			<td>
				<?php if (!$moi) { /* on ne peut pas supprimer son propre compte */ ?>
					<form method="post" action="?id=18" class="confirmation-js" data-question="Supprimer le compte <?php echo h($c['Login']); ?> ?">
						<?php echo champ_jeton(); ?>
						<input type="hidden" name="action" value="supprimer">
						<input type="hidden" name="compte" value="<?php echo (int) $c['IdMAITRESSE']; ?>">
						<button type="submit" class="bouton danger petit">Supprimer</button>
					</form>
				<?php } ?>
			</td>
		</tr>
	<?php } ?>
	</tbody>
</table>

<h2 class="sous-titre">Ajouter un compte vendeur</h2>
<form class="formulaire" action="?id=18" method="post">
	<div class="champs">
		<label for="login">Identifiant</label>
		<input type="text" id="login" name="login" required maxlength="45" pattern="[A-Za-z0-9._\-]{3,45}"
		       title="3 à 45 caractères : lettres, chiffres, point, tiret">

		<label for="mdp">Mot de passe (8 caractères au moins)</label>
		<input type="password" id="mdp" name="mdp" required minlength="8" autocomplete="new-password">

		<label for="confirmation">Confirmer le mot de passe</label>
		<input type="password" id="confirmation" name="confirmation" required minlength="8" autocomplete="new-password">
		<input type="hidden" name="action" value="ajouter">
		<?php echo champ_jeton(); ?>
	</div>
	<button type="submit" class="bouton">Créer le compte</button>
</form>
