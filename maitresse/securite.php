<?php
/* =====================================================================
 * SÉCURITÉ DE L'ESPACE VENDEUR (défis 1 à 3)
 * Ce fichier est inclus en tout premier par index.php, connexion.php
 * et deconnexion.php, AVANT tout affichage HTML : session_start() et
 * header() ne fonctionnent que si rien n'a encore été envoyé au navigateur.
 * ===================================================================== */

/* Les comptes du vendeur sont dans la table MAITRESSE de la base
 * (Login + empreinte du mot de passe). Voir connexion.php. */

/* La session (cookie httponly + samesite Strict), rediriger() et
 * afficher_message() sont dans session.php */
require_once __DIR__ . '/session.php';

/* Le vendeur est-elle connectée ? */
function est_connectee(): bool
{
    return !empty($_SESSION['maitresse']);
}

/* Jeton anti-CSRF : un nombre aléatoire rangé dans la session et recopié
 * dans chaque formulaire. Un autre site ne le connaît pas : il ne peut donc
 * pas envoyer un formulaire à la place du vendeur. */
function jeton(): string
{
    if (empty($_SESSION['jeton'])) {
        $_SESSION['jeton'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['jeton'];
}

function champ_jeton(): string
{
    return '<input type="hidden" name="jeton" value="' . jeton() . '">';
}

function jeton_valide(): bool
{
    return hash_equals(jeton(), (string) ($_POST['jeton'] ?? ''));
}

