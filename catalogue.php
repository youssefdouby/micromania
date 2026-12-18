<?php
/* =====================================================================
   catalogue.php - CATALOGUE DES JEUX (id=3)
   Recherche par titre, filtres par état, genre et plateforme,
   pagination de 12 jeux par page (LIMIT / OFFSET).
   Le formulaire est en GET : il ne modifie rien, l'adresse du résultat
   peut être copiée ou mise en favori.
   ===================================================================== */
const JEUX_PAR_PAGE = 12;

$recherche  = trim($_GET['q'] ?? '');
$etat       = (int) ($_GET['etat'] ?? 0);        // 0 = tous
$genre      = (int) ($_GET['genre'] ?? 0);
$plateforme = (int) ($_GET['plateforme'] ?? 0);
$page       = max(1, (int) ($_GET['page'] ?? 1));

/* Les listes déroulantes viennent des tables de référence */
$etats       = $bdd->query("SELECT CdETAT, LibEtat FROM ETAT ORDER BY CdETAT")->fetchAll();
$genres      = $bdd->query("SELECT CdGENRE, LibGenre FROM GENRE ORDER BY LibGenre")->fetchAll();
$plateformes = $bdd->query("SELECT CdPLATEFORME, LibPlateforme FROM PLATEFORME ORDER BY LibPlateforme")->fetchAll();

/* La condition WHERE est construite pas à pas, mais les valeurs
 * passent TOUJOURS par des ? (requête préparée). */
$where = " WHERE 1 = 1";
$parametres = [];
if ($recherche !== '') { $where .= " AND LIVRE.TitreLivre LIKE ?";   $parametres[] = '%' . $recherche . '%'; }
if ($etat > 0)         { $where .= " AND LIVRE.CdETAT = ?";          $parametres[] = $etat; }
if ($genre > 0)        { $where .= " AND LIVRE.CdGENRE = ?";         $parametres[] = $genre; }
if ($plateforme > 0)   { $where .= " AND LIVRE.CdPLATEFORME = ?";    $parametres[] = $plateforme; }

/* 1. Combien de jeux correspondent ? (pour le nombre de pages) */
$Req = $bdd->prepare("SELECT COUNT(*) FROM LIVRE" . $where);
$Req->execute($parametres);
$nbJeux  = (int) $Req->fetchColumn();
$nbPages = max(1, (int) ceil($nbJeux / JEUX_PAR_PAGE));
$page    = min($page, $nbPages);

/* 2. Seulement les jeux de la page demandée.
 * LIMIT = combien de lignes, OFFSET = combien on en saute.
 * Ce sont des nombres calculés par PHP (int), pas des saisies : on peut les écrire dans le SQL. */
$offset = ($page - 1) * JEUX_PAR_PAGE;
$Req = $bdd->prepare("SELECT LIVRE.IdLIVRE, LIVRE.TitreLivre, LIVRE.ImageLivre, ETAT.LibEtat, PLATEFORME.LibPlateforme
                      FROM LIVRE
                      INNER JOIN ETAT ON LIVRE.CdETAT = ETAT.CdETAT
                      LEFT JOIN PLATEFORME ON LIVRE.CdPLATEFORME = PLATEFORME.CdPLATEFORME"
                     . $where .
                     " ORDER BY LIVRE.TitreLivre
                      LIMIT " . JEUX_PAR_PAGE . " OFFSET " . (int) $offset);
$Req->execute($parametres);
$jeux = $Req->fetchAll();

/* Liste déroulante générique (évite de répéter 3 fois le même code) */
function liste_filtre(string $nom, string $libelle, array $lignes, string $cle, string $texte, int $choisi): void
{
    echo '<label for="' . $nom . '">' . $libelle . '</label><select id="' . $nom . '" name="' . $nom . '">';
    echo '<option value="0">Tous</option>';
    foreach ($lignes as $l) {
        $sel = (int) $l[$cle] === $choisi ? ' selected' : '';
        echo '<option value="' . (int) $l[$cle] . '"' . $sel . '>' . h($l[$texte]) . '</option>';
    }
    echo '</select>';
}

/* Adresse d'une page en gardant les filtres (http_build_query encode les valeurs) */
function adresse_page(int $n): string
{
    $p = array_filter([
        'id' => 3, 'q' => trim($_GET['q'] ?? ''), 'etat' => (int) ($_GET['etat'] ?? 0),
        'genre' => (int) ($_GET['genre'] ?? 0), 'plateforme' => (int) ($_GET['plateforme'] ?? 0),
    ]);
    $p['page'] = $n;
    return '?' . http_build_query($p);
}
?>
<h1 class="titre-page">Catalogue des jeux</h1>

<form class="filtres" action="" method="get" role="search">
	<input type="hidden" name="id" value="3">
	<label for="q">Titre</label>
	<input type="search" id="q" name="q" value="<?php echo h($recherche); ?>" placeholder="Ex : Mario" maxlength="100">
	<?php
	liste_filtre('etat', 'État', $etats, 'CdETAT', 'LibEtat', $etat);
	liste_filtre('genre', 'Genre', $genres, 'CdGENRE', 'LibGenre', $genre);
	liste_filtre('plateforme', 'Plateforme', $plateformes, 'CdPLATEFORME', 'LibPlateforme', $plateforme);
	?>
	<button type="submit" class="bouton">Rechercher</button>
	<?php if ($recherche !== '' || $etat || $genre || $plateforme) { ?>
		<a class="bouton secondaire" href="?id=3">Effacer</a>
	<?php } ?>
</form>

<?php
echo '<p class="consigne">' . $nbJeux . ' jeu' . ($nbJeux > 1 ? 'x' : '') . ' trouvé' . ($nbJeux > 1 ? 's' : '')
   . ($nbPages > 1 ? ' — page ' . $page . ' sur ' . $nbPages : '') . '.</p>';

$tableau = [];
foreach ($jeux as $val) {
    $detail = $val['LibEtat'] . ($val['LibPlateforme'] ? ' · ' . $val['LibPlateforme'] : '');
    $tableau[] = case_grille('?id=4&li=' . $val['IdLIVRE'], 'livre', $val['ImageLivre'], $val['TitreLivre'], $detail);
}
afficher_grille($tableau, 6);

/* Pagination : Précédente · 1 2 3 · Suivante */
if ($nbPages > 1) {
    echo '<nav class="pagination" aria-label="Pages du catalogue">';
    if ($page > 1) {
        echo '<a href="' . h(adresse_page($page - 1)) . '">‹ Précédente</a>';
    }
    for ($n = 1; $n <= $nbPages; $n++) {
        echo $n === $page ? '<span aria-current="page">' . $n . '</span>'
                          : '<a href="' . h(adresse_page($n)) . '">' . $n . '</a>';
    }
    if ($page < $nbPages) {
        echo '<a href="' . h(adresse_page($page + 1)) . '">Suivante ›</a>';
    }
    echo '</nav>';
}
