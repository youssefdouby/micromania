<?php
/* =====================================================================
   tableau6.php - TABLEAU DE BORD DU VENDEUR (id=6)
   Chiffres clés calculés par MySQL avec COUNT, SUM et GROUP BY.
   ===================================================================== */

/* 1. Les jeux par état : une seule requête, regroupée par état */
$parEtat = $bdd->query("SELECT ETAT.CdETAT, ETAT.LibEtat, COUNT(LIVRE.IdLIVRE) AS nb
                        FROM ETAT
                        LEFT JOIN LIVRE ON LIVRE.CdETAT = ETAT.CdETAT
                        GROUP BY ETAT.CdETAT, ETAT.LibEtat
                        ORDER BY ETAT.CdETAT")->fetchAll();
$total = array_sum(array_column($parEtat, 'nb'));

/* 2. Les emprunts en retard : on interroge la VUE comme une table */
$retards = $bdd->query("SELECT PrenomEleve, NomEleve, TitreLivre, DatePrevue, JoursDeRetard
                        FROM V_EMPRUNTS_EN_RETARD
                        ORDER BY JoursDeRetard DESC")->fetchAll();

/* 3. Les jeux les plus empruntés (tout l'historique) */
$top = $bdd->query("SELECT LIVRE.TitreLivre, COUNT(*) AS nb
                    FROM EMPRUNT
                    INNER JOIN LIVRE ON EMPRUNT.IdLIVRE = LIVRE.IdLIVRE
                    GROUP BY LIVRE.IdLIVRE, LIVRE.TitreLivre
                    ORDER BY nb DESC, LIVRE.TitreLivre
                    LIMIT 5")->fetchAll();

/* 4. Les meilleurs clients et les genres préférés */
$clients = $bdd->query("SELECT ELEVE.PrenomEleve, ELEVE.NomEleve, COUNT(*) AS nb
                        FROM EMPRUNT
                        INNER JOIN ELEVE ON EMPRUNT.IdELEVE = ELEVE.IdELEVE
                        GROUP BY ELEVE.IdELEVE, ELEVE.PrenomEleve, ELEVE.NomEleve
                        ORDER BY nb DESC, ELEVE.PrenomEleve
                        LIMIT 5")->fetchAll();
$genres = $bdd->query("SELECT GENRE.LibGenre, COUNT(*) AS nb
                       FROM EMPRUNT
                       INNER JOIN LIVRE ON EMPRUNT.IdLIVRE = LIVRE.IdLIVRE
                       INNER JOIN GENRE ON LIVRE.CdGENRE = GENRE.CdGENRE
                       GROUP BY GENRE.CdGENRE, GENRE.LibGenre
                       ORDER BY nb DESC
                       LIMIT 5")->fetchAll();
$nbEmprunts = (int) $bdd->query("SELECT COUNT(*) FROM EMPRUNT")->fetchColumn();
?>
<section class="stats">
	<div class="stat"><span class="valeur"><?php echo $total; ?></span><span class="libelle">jeux au catalogue</span></div>
	<?php foreach ($parEtat as $e) { ?>
		<div class="stat etat-<?php echo (int) $e['CdETAT']; ?>">
			<span class="valeur"><?php echo (int) $e['nb']; ?></span>
			<span class="libelle"><?php echo h(mb_strtolower($e['LibEtat'])); ?></span>
		</div>
	<?php } ?>
	<div class="stat <?php echo count($retards) ? 'alerte' : ''; ?>">
		<span class="valeur"><?php echo count($retards); ?></span><span class="libelle">en retard</span>
	</div>
	<div class="stat"><span class="valeur"><?php echo $nbEmprunts; ?></span><span class="libelle">emprunts au total</span></div>
</section>

<h2 class="sous-titre">Emprunts en retard</h2>
<?php if (count($retards) == 0) { ?>
	<p class="message succes">Aucun retard : tous les jeux empruntés sont dans les temps.</p>
<?php } else { ?>
	<table class="tableau">
		<thead><tr><th>Client</th><th>Jeu</th><th>Retour prévu</th><th>Retard</th></tr></thead>
		<tbody>
		<?php foreach ($retards as $r) { ?>
			<tr class="en-retard">
				<td><?php echo h($r['PrenomEleve'] . ' ' . $r['NomEleve']); ?></td>
				<td><?php echo h($r['TitreLivre']); ?></td>
				<td><?php echo h(date_fr($r['DatePrevue'])); ?></td>
				<td><?php echo (int) $r['JoursDeRetard']; ?> jour(s)</td>
			</tr>
		<?php } ?>
		</tbody>
	</table>
<?php } ?>

<div class="tops">
	<?php
	$blocs = [
		'Jeux les plus empruntés' => array_map(fn($l) => [$l['TitreLivre'], $l['nb']], $top),
		'Meilleurs clients'       => array_map(fn($l) => [$l['PrenomEleve'] . ' ' . $l['NomEleve'], $l['nb']], $clients),
		'Genres préférés'         => array_map(fn($l) => [$l['LibGenre'], $l['nb']], $genres),
	];
	foreach ($blocs as $titreBloc => $lignes) {
		$max = max(array_column($lignes, 1) ?: [1]);
		echo '<section class="top"><h2 class="sous-titre">' . h($titreBloc) . '</h2><ol>';
		foreach ($lignes as [$nom, $nb]) {
			/* barre proportionnelle au nombre d'emprunts */
			echo '<li><span class="nom">' . h($nom) . '</span>'
			   . '<span class="barre" style="--part:' . round($nb / $max * 100) . '%"></span>'
			   . '<span class="nb">' . (int) $nb . '</span></li>';
		}
		echo '</ol></section>';
	}
	?>
</div>
