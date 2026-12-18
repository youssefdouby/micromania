<?php
/* DÉFI 1 : fenêtre de connexion du vendeur */
require 'securite.php';
include '../connection.php';     // $bdd : connexion PDO (un seul fichier pour tout le site)

/* Protection contre les essais en série (constantes : écrites dans le code, pas saisies) */
const MAX_ECHECS = 5;
const DUREE_BLOCAGE_MIN = 5;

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

    /* On cherche le compte dans la table MAITRESSE (requête préparée) */
    $Req = $bdd->prepare("SELECT IdMAITRESSE, Login, MotDePasse, NbEchecs, BloqueJusqua
                          FROM MAITRESSE WHERE Login = ?");
    $Req->execute([$login]);
    $compte = $Req->fetch();          // false si l'identifiant n'existe pas

    /* Compte bloqué ? (5 erreurs => 5 minutes d'attente).
     * On compare avec NOW() de MySQL pour éviter un décalage d'heure entre PHP et la base. */
    $bloque = false;
    if ($compte && $compte['BloqueJusqua'] !== null) {
        $Req = $bdd->prepare("SELECT TIMESTAMPDIFF(SECOND, NOW(), ?)");
        $Req->execute([$compte['BloqueJusqua']]);
        $reste = (int) $Req->fetchColumn();
        $bloque = $reste > 0;
    }

    if ($bloque) {
        $erreur = 'Trop d\'erreurs : ce compte est bloqué encore ' . max(1, (int) ceil($reste / 60)) . ' minute(s).';
    } elseif (jeton_valide() && $compte && password_verify($mdp, $compte['MotDePasse'])) {
        /* Réussite : on remet le compteur à zéro et on note la date de connexion */
        $Req = $bdd->prepare("UPDATE MAITRESSE SET NbEchecs = 0, BloqueJusqua = NULL, DerniereConnexion = NOW()
                              WHERE IdMAITRESSE = ?");
        $Req->execute([$compte['IdMAITRESSE']]);

        /* Nouvel identifiant de session : empêche la fixation de session */
        session_regenerate_id(true);
        $_SESSION['maitresse'] = $compte['Login'];
        $_SESSION['id_maitresse'] = (int) $compte['IdMAITRESSE'];
        rediriger('./');                     // PRG : F5 ne renvoie pas le mot de passe
    } else {
        /* Échec sur un compte qui existe : +1 erreur ; à la 5e, blocage 5 minutes */
        if ($compte) {
            $echecs = (int) $compte['NbEchecs'] + 1;
            if ($echecs >= MAX_ECHECS) {
                $Req = $bdd->prepare("UPDATE MAITRESSE
                                      SET NbEchecs = 0, BloqueJusqua = NOW() + INTERVAL " . DUREE_BLOCAGE_MIN . " MINUTE
                                      WHERE IdMAITRESSE = ?");
                $Req->execute([$compte['IdMAITRESSE']]);
            } else {
                $Req = $bdd->prepare("UPDATE MAITRESSE SET NbEchecs = ? WHERE IdMAITRESSE = ?");
                $Req->execute([$echecs, $compte['IdMAITRESSE']]);
            }
        }
        /* Message volontairement vague : on ne dit pas si c'est l'identifiant ou le mot de passe */
        $erreur = 'Identifiant ou mot de passe incorrect.';
        sleep(1);                            // ralentit les essais en série
    }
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
