<?php
/* DÉFI 1 : fenêtre de connexion du vendeur */
require 'securite.php';
include '../connection.php';     // $bdd : connexion PDO (un seul fichier pour tout le site)

/* Déjà connectée : on va directement à l'espace */
if (est_connectee()) {
    rediriger('./');
}

$erreur = '';
$login  = '';

/* Le formulaire envoie ses données en POST (un mot de passe ne doit jamais
 * apparaître dans l'adresse, l'historique ou les journaux du serveur) */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $mdp   = $_POST['mdp'] ?? '';

    /* On cherche le compte dans la table MAITRESSE (requête préparée),
     * puis password_verify compare le mot de passe tapé à l'empreinte stockée. */
    $Req = $bdd->prepare("SELECT IdMAITRESSE, Login, MotDePasse FROM MAITRESSE WHERE Login = ?");
    $Req->execute([$login]);
    $compte = $Req->fetch();          // false si l'identifiant n'existe pas

    if (jeton_valide() && $compte && password_verify($mdp, $compte['MotDePasse'])) {
        /* Nouvel identifiant de session : empêche la fixation de session */
        session_regenerate_id(true);
        $_SESSION['maitresse'] = $compte['Login'];
        $_SESSION['id_maitresse'] = (int) $compte['IdMAITRESSE'];
        rediriger('./');                     // PRG : F5 ne renvoie pas le mot de passe
    }
    /* Message volontairement vague : on ne dit pas si c'est l'identifiant ou le mot de passe */
    $erreur = 'Identifiant ou mot de passe incorrect.';
    sleep(1);                                // ralentit les essais en série
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Micromania – Connexion du vendeur</title>
<link rel="icon" href="../images/accueil.png">
<link rel="stylesheet" href="../styles.css">
</head>
<body class="maitresse">
	<div id="application">
		<header id="bandeau">
			<a class="accueil" href="../" title="Partie clients"><img src="../images/accueil.png" alt="Accueil"></a>
		</header>
		<nav id="etapes" class="barre-maitresse">
			<span class="espace">🔒 Espace vendeur</span>
			<a class="vers-eleves" href="../">Partie clients ›</a>
		</nav>
		<main id="contenu">
			<h1 class="titre-page">Connexion</h1>
			<?php if ($erreur) { echo '<p class="message erreur">' . htmlspecialchars($erreur) . '</p>'; } ?>
			<form class="formulaire connexion" action="connexion.php" method="post">
				<div class="champs">
					<label for="login">Identifiant</label>
					<input type="text" id="login" name="login" required autofocus autocomplete="username"
					       value="<?php echo htmlspecialchars($login); ?>">
					<label for="mdp">Mot de passe</label>
					<input type="password" id="mdp" name="mdp" required autocomplete="current-password">
					<?php echo champ_jeton(); ?>
				</div>
				<button type="submit" class="bouton">Se connecter</button>
			</form>
		</main>
	</div>
</body>
</html>
