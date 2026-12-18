<?php
/* =====================================================================
   admin18.php - COMPTES VENDEUR : ajouter ou supprimer (POST uniquement)
   Inclus par index.php avant le HTML, se termine par rediriger().
   ===================================================================== */
if (!jeton_valide()) {
    rediriger('?id=18', 'erreur', 'Formulaire expiré : veuillez recommencer.');
}
$action = $_POST['action'] ?? '';

if ($action === 'ajouter') {
    $login        = trim($_POST['login'] ?? '');
    $mdp          = $_POST['mdp'] ?? '';
    $confirmation = $_POST['confirmation'] ?? '';

    if (!preg_match('/^[A-Za-z0-9._\-]{3,45}$/', $login)) {
        rediriger('?id=18', 'erreur', 'Identifiant invalide : 3 à 45 caractères (lettres, chiffres, point, tiret).');
    }
    if (mb_strlen($mdp) < 8 || $mdp !== $confirmation) {
        rediriger('?id=18', 'erreur', 'Mot de passe trop court (8 caractères) ou confirmation différente.');
    }
    try {
        /* Toujours l'EMPREINTE, jamais le mot de passe en clair */
        $Req = $bdd->prepare("INSERT INTO MAITRESSE (Login, MotDePasse) VALUES (?, ?)");
        $Req->execute([$login, password_hash($mdp, PASSWORD_DEFAULT)]);
    } catch (PDOException $e) {
        /* 23000 = violation de contrainte : ici la clé UNIQUE sur Login */
        if ($e->getCode() == '23000') {
            rediriger('?id=18', 'erreur', 'L\'identifiant ' . $login . ' existe déjà.');
        }
        throw $e;
    }
    rediriger('?id=18', 'succes', 'Le compte ' . $login . ' a été créé.');
}

if ($action === 'supprimer') {
    $compte = (int) ($_POST['compte'] ?? 0);
    if ($compte === (int) ($_SESSION['id_maitresse'] ?? 0)) {
        rediriger('?id=18', 'erreur', 'Vous ne pouvez pas supprimer votre propre compte.');
    }
    $Req = $bdd->prepare("DELETE FROM MAITRESSE WHERE IdMAITRESSE = ?");
    $Req->execute([$compte]);
    rediriger('?id=18', $Req->rowCount() ? 'succes' : 'erreur',
              $Req->rowCount() ? 'Le compte a été supprimé.' : 'Ce compte n\'existe pas.');
}

rediriger('?id=18', 'erreur', 'Action inconnue.');
