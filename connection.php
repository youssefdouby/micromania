<?php
/*
 * Connexion à la base de données MySQL "micromania" (WampServer).
 *
 * Les anciennes fonctions mysql_connect(), mysql_query()... ont été supprimées
 * en PHP 7 : on utilise maintenant PDO (PHP Data Objects).
 * La variable $bdd est ensuite utilisée par toutes les pages du site.
 */
/* Les identifiants ne sont PAS écrits ici : ils sont dans config.php,
 * qui est exclu de Git (.gitignore). Ainsi aucun mot de passe n'est publié
 * sur GitHub. Sur un nouveau poste ou chez l'hébergeur : copier
 * config.exemple.php en config.php et le remplir. */
if (!file_exists(__DIR__ . '/config.php')) {
    die('<p class="message erreur">Fichier config.php manquant : copiez config.exemple.php en config.php et remplissez-le.</p>');
}
require __DIR__ . '/config.php';

$serveur     = DB_SERVEUR;
$port        = DB_PORT;
$base        = DB_BASE;
$utilisateur = DB_UTILISATEUR;
$motdepasse  = DB_MOTDEPASSE;

// Les dates (emprunt, retour, bandeau) sont calculées à l'heure française
date_default_timezone_set('Europe/Paris');

try {
    $bdd = new PDO(
        "mysql:host=$serveur;port=$port;dbname=$base;charset=utf8mb4",
        $utilisateur,
        $motdepasse,
        [
            // En cas d'erreur SQL, PDO lève une exception (au lieu de rester silencieux)
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            // Les lignes sont renvoyées sous forme de tableau associatif : $ligne['NomEleve']
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    die('<p class="message erreur">Erreur de connexion à la base de données "' . $base . '" (port ' . $port . ') : '
        . htmlspecialchars($e->getMessage()) . '<br>Vérifie que WampServer est vert, que la base "micromania" existe '
        . 'et que le port correspond au SGBD où tu as importé Ecole.sql (MySQL = 3306, MariaDB = 3307).</p>');
}

/* Si une requête SQL échoue plus tard (table absente, clé étrangère...),
 * on annule la transaction en cours et on affiche un message lisible au lieu d'une page blanche */
set_exception_handler(function ($e) use ($bdd) {
    if ($bdd->inTransaction()) {
        $bdd->rollBack();
    }
    echo '<p class="message erreur">Erreur SQL : ' . htmlspecialchars($e->getMessage()) . '</p>';
});
