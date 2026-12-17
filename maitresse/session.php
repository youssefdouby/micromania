<?php
/* =====================================================================
   maitresse/session.php - La session et les messages du vendeur
   Inclus par securite.php, connexion.php et deconnexion.php.
   Défi 1 : démarrer la session.
   Défi 3 : rediriger() et afficher_message() (le « message flash »).
   ===================================================================== */

/* Le cookie de session (PHPSESSID) :
   - httponly : JavaScript ne peut pas le lire ;
   - samesite Strict : le navigateur ne l'envoie pas si le formulaire
     vient d'un autre site. */
if (session_status() === PHP_SESSION_NONE) {
    /* Nom de cookie propre à Micromania : la session de la Bibliothèque CP
       (même serveur localhost) ne donne pas accès à l'espace vendeur */
    session_name('MICROMANIA');
    session_set_cookie_params([
        'lifetime' => 0,            // le cookie disparaît à la fermeture du navigateur
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
}

/* Défi 3 : enregistre un message dans la session, puis redirige.
   $type vaut 'succes' ou 'erreur' (les classes CSS des messages). */
function rediriger(string $url, string $type = '', string $texte = ''): never
{
    if ($texte != '') {
        $_SESSION['message'] = ['type' => $type, 'texte' => $texte];
    }
    header('Location: ' . $url);    // « va plutôt à cette adresse »
    exit;                           // indispensable : on arrête le script ici
}

/* Défi 3 : affiche le message une seule fois, puis l'efface. */
function afficher_message(): void
{
    if (isset($_SESSION['message'])) {
        $m = $_SESSION['message'];
        unset($_SESSION['message']);            // un message flash ne s'affiche qu'une fois
        echo '<p class="message ' . htmlspecialchars($m['type']) . '">'
           . htmlspecialchars($m['texte']) . '</p>';
    }
}
