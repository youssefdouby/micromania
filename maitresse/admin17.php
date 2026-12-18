<?php
/* =====================================================================
   admin17.php - CHANGER MON MOT DE PASSE, l'enregistrement
   1. password_verify : l'ancien mot de passe est-il le bon ?
   2. password_hash   : on enregistre l'EMPREINTE du nouveau.
   ===================================================================== */
if (!jeton_valide()) {
    rediriger('?id=17', 'erreur', 'Formulaire expiré : veuillez recommencer.');
}
$ancien       = $_POST['ancien'] ?? '';
$nouveau      = $_POST['nouveau'] ?? '';
$confirmation = $_POST['confirmation'] ?? '';

/* Le compte connecté (rangé dans la session à la connexion) */
$Req = $bdd->prepare("SELECT MotDePasse FROM MAITRESSE WHERE IdMAITRESSE = ?");
$Req->execute([(int) ($_SESSION['id_maitresse'] ?? 0)]);
$empreinte = $Req->fetchColumn();

if ($empreinte === false || !password_verify($ancien, $empreinte)) {
    rediriger('?id=17', 'erreur', 'Le mot de passe actuel est incorrect.');
}
if (mb_strlen($nouveau) < 8) {
    rediriger('?id=17', 'erreur', 'Le nouveau mot de passe doit faire 8 caractères au moins.');
}
if ($nouveau !== $confirmation) {
    rediriger('?id=17', 'erreur', 'Les deux nouveaux mots de passe ne sont pas identiques.');
}
if (password_verify($nouveau, $empreinte)) {
    rediriger('?id=17', 'erreur', 'Le nouveau mot de passe doit être différent de l\'ancien.');
}

$Req = $bdd->prepare("UPDATE MAITRESSE SET MotDePasse = ? WHERE IdMAITRESSE = ?");
$Req->execute([password_hash($nouveau, PASSWORD_DEFAULT), (int) $_SESSION['id_maitresse']]);

/* Par sécurité, nouvel identifiant de session après un changement de mot de passe */
session_regenerate_id(true);
rediriger('?id=17', 'succes', 'Votre mot de passe a été changé. Utilisez-le à la prochaine connexion.');
