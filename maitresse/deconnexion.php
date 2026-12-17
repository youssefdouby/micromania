<?php
/* DÉFI 1 : déconnexion. Elle modifie l'état (on quitte la session) :
 * on l'accepte donc seulement en POST, avec le jeton. */
require 'securite.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && jeton_valide()) {
    $_SESSION = [];                          // vide les données de la session
    session_destroy();                       // supprime la session côté serveur
    setcookie(session_name(), '', time() - 3600, '/');   // efface le cookie
}
rediriger('connexion.php');
