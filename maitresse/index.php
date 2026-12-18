<?php
/* =====================================================================
 * Espace vendeur : consulter les emprunts et gérer les tables
 * ELEVE et LIVRE.
 * Ce dossier réutilise la connexion, les fonctions, la feuille de style,
 * le script et les images du site (un dossier plus haut : ../).
 * ===================================================================== */

/* Chemin vers la racine du site, utilisé par chemin_image() et afficher_grille() */
const RACINE = '../';

/* DÉFI 1 : session + contrôle d'accès, AVANT tout affichage.
 * Sans connexion, on renvoie vers la fenêtre de connexion et on s'arrête (exit). */
require 'securite.php';
if (!est_connectee()) {
    header('Location: connexion.php');
    exit;
}

//Lance la connexion avec la base de données et charge les fonctions du site
include "../connection.php";
include "../fonction.php";

//Paramétrage permettant de savoir sur quelle page on doit aller
//id => donne la page à afficher
//		1 à 4   : consultation
//		10 à 13 : ajout / suppression
//		14, 15  : modification d'un client, d'un jeu
//el => donne l'id du client (IdELEVE)
//li => donne l'id du jeu (IdLIVRE)
$id = (int) ($_GET['id'] ?? 0);
$el = (int) ($_GET['el'] ?? 0);
$li = (int) ($_GET['li'] ?? 0);

/* DÉFIS 2 et 3 : les actions qui MODIFIENT la base arrivent en POST.
 * Elles sont traitées ICI, avant le moindre HTML, car elles se terminent
 * par rediriger() (header Location) : Post / Redirect / Get.
 *   10 ajouter un client · 11 supprimer un client
 *   12 ajouter un jeu    · 13 retirer un jeu
 *   16 supprimer un jeu  · 17 changer son mot de passe
 *   18 ajouter / supprimer un compte vendeur */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($id, [10, 11, 12, 13, 16, 17, 18])) {
    include 'admin' . $id . '.php';     // chaque page se termine par rediriger()
}

/* Adresse de l'étape précédente (bouton ◀ du bandeau)
 *   accueil (id = 0)                     => pas de bouton
 *   liste, choix ou formulaire (el = li = 0) => accueil de la maîtresse
 *   résultat (el ou li donné)            => la liste ou le formulaire de la même page */
if ($id == 0) {
    $precedent = '';
} elseif ($el == 0 && $li == 0) {
    $precedent = '?';
} else {
    $precedent = '?id=' . $id;
}

/* Titre affiché en haut de chaque page (match : PHP 8) */
$titre = match ($id) {
    1  => 'Jeux empruntés par les clients',
    2  => 'Jeux empruntés par un client',
    3  => 'Clients qui ont emprunté un jeu',
    4  => "Jeux qui ne sont pas au magasin",
    5  => 'Tous les jeux du magasin',
    6  => 'Tableau de bord',
    10 => 'Ajouter un client',
    11 => 'Supprimer un client',
    12 => 'Ajouter un jeu',
    13 => 'Retirer un jeu',
    14 => 'Modifier un client',
    15 => 'Modifier un jeu',
    16 => 'Supprimer un jeu',
    17 => 'Changer mon mot de passe',
    18 => 'Comptes vendeur',
    default => 'Espace vendeur',
};
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Micromania – <?php echo h($titre); ?></title>
<link rel="icon" href="../images/accueil.png">
<!-- Même feuille de style et même script que la partie client -->
<link rel="stylesheet" href="../styles.css">
<script src="../script.js" defer></script>
</head>
<!-- La classe "maitresse" indique à script.js et à styles.css qu'on est dans cet espace -->
<body class="maitresse">
	<div id="application">
		<header id="bandeau">
			<p class="date"><?php echo "Le " . jourdate_fr(date('Y-m-d-w')); ?></p>
			<?php
			/* Bouton « étape précédente » : même style et même touche Échap que la partie client */
			if ($precedent != '') {
				echo '<a class="precedent" href="' . h($precedent) . '" title="Revenir à l\'étape d\'avant">◀</a>';
			}
			?>
			<a class="accueil" href="?" title="Accueil vendeur"><img src="../images/accueil.png" alt="Accueil"></a>
		</header>
		<!-- Barre de navigation de la maîtresse -->
		<nav id="etapes" class="barre-maitresse" aria-label="Navigation">
			<span class="espace">🧑‍💼 Espace vendeur · Connecté : <b><?php echo h($_SESSION['maitresse']); ?></b></span>
			<a class="vers-eleves" href="../">Partie clients ›</a>
			<!-- DÉFI 1 : déconnexion par un formulaire POST (elle modifie la session) -->
			<form class="deconnexion" action="deconnexion.php" method="post">
				<?php echo champ_jeton(); ?>
				<button type="submit">Se déconnecter</button>
			</form>
		</nav>
		<main id="contenu">
			<?php if ($id != 0) { ?>
				<h1 class="titre-page"><?php echo h($titre); ?></h1>
			<?php } ?>
			<?php afficher_message(); /* défi 3 : message laissé avant la redirection */ ?>
			<!-- Définit la page qui doit être ouverte -->
			<?php
			switch ($id) {
				/* affiche la liste des jeux empruntés (emprunts en cours) */
				case 1:
					include 'admin1.php';
					break;
				/* jeux empruntés par un client */
				case 2:
					switch ($el) {
						/* choix du client */
						case 0:
							include 'eleve2.php';
							break;
						/* historique de ses emprunts */
						default:
							include 'admin2.php';
							break;
					}
					break;
				/* clients qui ont emprunté un jeu */
				case 3:
					switch ($li) {
						/* choix du jeu */
						case 0:
							include 'livre3.php';
							break;
						/* clients qui l'ont emprunté */
						default:
							include 'admin3.php';
							break;
					}
					break;
				/* jeux qui ne sont pas sur les étagères de le magasin */
				case 4:
					include 'admin4.php';
					break;
				/* tous les jeux du magasin */
				case 5:
					include 'livre5.php';
					break;
				/* tableau de bord (COUNT, GROUP BY, vue des retards) */
				case 6:
					include 'tableau6.php';
					break;

				case 10:
					include 'eleve10.php';          // le POST a déjà été traité plus haut
					break;
				/* supprimer un client */
				case 11:
					/* défi 2 : en GET on ne supprime jamais rien */
					include $el == 0 ? 'eleve11.php' : 'confirm11.php';
					break;
				/* ajouter un jeu */
				case 12:
					include 'livre12.php';          // le POST a déjà été traité plus haut
					break;
				/* retirer un jeu */
				case 13:
					/* défi 2 : en GET on ne retire jamais rien */
					include $li == 0 ? 'livre13.php' : 'confirm13.php';
					break;
				/* modifier un client */
				case 14:
					if ($el == 0) {
						/* 1. choix du client */
						include 'eleve14.php';
					} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
						/* 3. le formulaire a été envoyé : enregistrement */
						include 'admin14.php';
					} else {
						/* 2. formulaire prérempli */
						include 'form14.php';
					}
					break;
				/* modifier un jeu */
				case 15:
					if ($li == 0) {
						include 'livre15.php';
					} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
						include 'admin15.php';
					} else {
						include 'form15.php';
					}
					break;
				/* supprimer un jeu : liste, puis confirmation (GET) ; le POST est traité en haut */
				case 16:
					include $li == 0 ? 'livre16.php' : 'confirm16.php';
					break;
				/* mon compte : mot de passe, autres comptes vendeur (POST traités en haut) */
				case 17:
					include 'form17.php';
					break;
				case 18:
					include 'comptes18.php';
					break;
				/* page d'accueil (id = 0 ou valeur inconnue) */
				default:
					include 'accueil.php';
					break;
			}
			?>
		</main>
	</div>
</body>
</html>
