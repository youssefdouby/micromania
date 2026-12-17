<?php
/* =====================================================================
   catalogue.php - CATALOGUE DES JEUX (id=3)
   Liste de tous les jeux avec leur état, recherche par titre et
   filtre par état. Le formulaire est en GET : il ne modifie rien,
   et l'adresse du résultat peut être copiée ou mise en favori.
   ===================================================================== */

$recherche = trim($_GET['q'] ?? '');
$etat      = (int) ($_GET['etat'] ?? 0);        // 0 = tous les états

/* Les états pour la liste déroulante, lus dans la table ETAT */
$etats = $bdd->query("SELECT CdETAT, LibEtat FROM ETAT ORDER BY CdETAT")->fetchAll();

/* La requête est construite pas à pas, mais les valeurs tapées passent
 * TOUJOURS par des ? (requête préparée) : jamais collées dans le SQL. */
$SQL = "SELECT LIVRE.IdLIVRE, LIVRE.TitreLivre, LIVRE.ImageLivre, LIVRE.CdETAT, ETAT.LibEtat
        FROM LIVRE
        INNER JOIN ETAT ON LIVRE.CdETAT = ETAT.CdETAT
        WHERE 1 = 1";
$parametres = [];
if ($recherche !== '') {
    $SQL .= " AND LIVRE.TitreLivre LIKE ?";
    $parametres[] = '%' . $recherche . '%';     // % = n'importe quels caractères avant/après
}
if ($etat > 0) {
    $SQL .= " AND LIVRE.CdETAT = ?";
    $parametres[] = $etat;
}
$SQL .= " ORDER BY LIVRE.TitreLivre";

$Req = $bdd->prepare($SQL);
$Req->execute($parametres);
$jeux = $Req->fetchAll();
?>
<h1 class="titre-page">Catalogue des jeux</h1>

<form class="filtres" action="" method="get" role="search">
	<input type="hidden" name="id" value="3">
	<label for="q">Titre</label>
	<input type="search" id="q" name="q" value="<?php echo h($recherche); ?>" placeholder="Ex : Mario" maxlength="100">
	<label for="etat">État</label>
	<select id="etat" name="etat">
		<option value="0">Tous</option>
		<?php foreach ($etats as $e) {
			$choisi = (int) $e['CdETAT'] === $etat ? ' selected' : '';
			echo '<option value="' . (int) $e['CdETAT'] . '"' . $choisi . '>' . h($e['LibEtat']) . '</option>';
		} ?>
	</select>
	<button type="submit" class="bouton">Rechercher</button>
	<?php if ($recherche !== '' || $etat > 0) { ?>
		<a class="bouton secondaire" href="?id=3">Effacer</a>
	<?php } ?>
</form>

<?php
echo '<p class="consigne">' . count($jeux) . ' jeu' . (count($jeux) > 1 ? 'x' : '') . ' trouvé' . (count($jeux) > 1 ? 's' : '') . '.</p>';

$tableau = [];
foreach ($jeux as $val) {
    $tableau[] = case_grille(
        '?id=4&li=' . $val['IdLIVRE'],
        'livre',
        $val['ImageLivre'],
        $val['TitreLivre'],
        $val['LibEtat']
    );
}
afficher_grille($tableau, 6);
