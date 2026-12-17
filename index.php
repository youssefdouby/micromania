<?php
//Lance la connexion avec la base de données et charge les fonctions
include "connection.php";
include "fonction.php";

//Paramétrage permettant de récupérer les données pour savoir sur quelle page on doit aller
//id => donne la page à afficher
//		1 : emprunt
//		2 : retour
//		3 : catalogue des jeux (recherche + filtre)
//		4 : fiche d'un jeu
//el => donne l'id du client (IdELEVE)
//li => donne l'id du jeu (IdLIVRE)
//
//(int) transforme la valeur en nombre entier : si quelqu'un tape n'importe quoi
//dans la barre d'adresse, on obtient 0 (protection contre l'injection SQL).
//?? 0 (PHP 7 et plus) donne 0 si la variable n'existe pas dans l'adresse.
$id = (int) ($_GET['id'] ?? 0);
$el = (int) ($_GET['el'] ?? 0);
$li = (int) ($_GET['li'] ?? 0);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<!-- Adapte l'affichage à la largeur de l'écran (tablette, téléphone) -->
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Micromania</title>
<link rel="icon" href="images/accueil.png">
<link rel="stylesheet" href="styles.css">
<!-- defer : le script est exécuté une fois la page entièrement chargée -->
<script src="script.js" defer></script>
</head>
<body>
	<!-- L'application : un bandeau en haut, le contenu en dessous -->
	<div id="application">
		<!-- Le bandeau : titre (image de fond), date du jour, bouton accueil -->
		<header id="bandeau">
			<p class="date"><?php echo "Le " . jourdate_fr(date('Y-m-d-w')); ?></p>
			<?php
			/* Bouton « étape précédente » : revient d'un cran sans repasser par l'accueil */
			$precedent = match ($id) {
				3 => '?',                       // catalogue => accueil
				4 => '?id=3',                   // fiche => catalogue
				default => etape_precedente($id, $el, $li),
			};
			if ($precedent != '') {
				echo '<a class="precedent" href="' . h($precedent) . '" title="Revenir à l\'étape d\'avant">◀</a>';
			}
			?>
			<a class="accueil" href="?" title="Retour à l'accueil"><img src="images/accueil.png" alt="Accueil"></a>
			<!-- Lien discret vers l'espace de la maîtresse (dossier maitresse) -->
			<a class="lien-maitresse" href="maitresse/">Vendeur</a>
		</header>
		<!-- Fil d'étapes (rempli par script.js selon l'adresse) -->
		<nav id="etapes" aria-label="Étapes"></nav>
		<!-- Corps de la page -->
		<main id="contenu">
			<!-- Définit la page qui doit être ouverte -->
			<?php
			switch ($id) {
				/* affiche la page d'accueil */
				case 0:
					include 'accueil.php';
					break;
				/* affiche la page d'emprunt d'un jeu */
				case 1:
					switch ($el) {
						/* affiche la liste des clients qui n'ont pas de jeu */
						case 0:
							include 'eleve1.php';
							break;
						default:
							switch ($li) {
								/* affiche la liste des jeux disponibles */
								case 0:
									include 'livre1.php';
									break;
								/* indique que le jeu a été emprunté */
								default:
									include 'emprunt1.php';
									break;
							}
							break;
					}
					break;
				/* affiche la page de retour d'un jeu */
				case 2:
					switch ($el) {
						/* affiche la liste des clients qui ont un jeu en cours d'emprunt */
						case 0:
							include 'eleve2.php';
							break;
						default:
							switch ($li) {
								/* affiche la liste des jeux empruntés par le client */
								case 0:
									include 'livre2.php';
									break;
								/* indique que le jeu a été rendu */
								default:
									include 'retour2.php';
									break;
							}
							break;
					}
					break;
				/* catalogue des jeux */
				case 3:
					include 'catalogue.php';
					break;
				/* fiche d'un jeu */
				case 4:
					include 'fiche.php';
					break;
				/* valeur inconnue : retour à l'accueil */
				default:
					include 'accueil.php';
					break;
			}
			?>
		</main>
	</div>
</body>
</html>
