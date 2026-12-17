<?php
/* =====================================================================
   admin10.php - Ajouter un client : l'enregistrement
   Défi 3 : incluse par index.php AVANT le HTML, uniquement en POST.
   Après l'INSERT on redirige (Post/Redirect/Get) : si on appuie sur F5,
   le navigateur recharge la page d'arrivée en GET, pas le formulaire
   => plus de doublon.
   ===================================================================== */

$nom    = trim($_POST['nom'] ?? '');
$prenom = trim($_POST['prenom'] ?? '');
$image  = trim($_POST['image'] ?? '');

if ($nom == '' || $prenom == '') {
    rediriger('?id=10', 'erreur', 'Veuillez saisir un nom et un prénom !');
}
if (mb_strlen($nom) > 45 || mb_strlen($prenom) > 45) {
    rediriger('?id=10', 'erreur', 'Le nom et le prénom ne doivent pas dépasser 45 caractères.');
}
if (!in_array($image, liste_images('eleve'))) {
    $image = null;
}
$nom = mb_strtoupper($nom, 'UTF-8');

$Req = $bdd->prepare("INSERT INTO ELEVE (NomEleve, PrenomEleve, ImageEleve) VALUES (?, ?, ?)");
$Req->execute([$nom, $prenom, $image]);
$nouveau = (int) $bdd->lastInsertId();

rediriger('?id=10', 'succes', 'Le client ' . $prenom . ' ' . $nom . ' a été enregistré (n° ' . $nouveau . ').');
