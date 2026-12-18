<?php
/* MODIFIER UN CLIENT - étape 3 : enregistrement des modifications */
$nom    = trim($_POST['nom'] ?? '');
$prenom = trim($_POST['prenom'] ?? '');
$image  = trim($_POST['image'] ?? '');
$email  = trim($_POST['email'] ?? '');

/* Le client existe-t-il ? */
$Req = $bdd->prepare("SELECT COUNT(*) FROM ELEVE WHERE IdELEVE = ?");
$Req->execute([$el]);
if ($Req->fetchColumn() == 0) {
    echo '<p class="message erreur">Ce client n\'existe pas.</p>';
    echo '<p><a class="bouton" href="?id=14">‹ Revenir à la liste</a></p>';
    return;
}

/* Mêmes vérifications que pour l'ajout (admin10.php) */
if ($nom == '' || $prenom == '') {
    echo '<p class="message erreur">Veuillez saisir un nom et un prénom !</p>';
    echo '<p><a class="bouton" href="?id=14&el=' . $el . '">‹ Revenir au formulaire</a></p>';
    return;
}
if (mb_strlen($nom) > 45 || mb_strlen($prenom) > 45) {
    echo '<p class="message erreur">Le nom et le prénom ne doivent pas dépasser 45 caractères.</p>';
    echo '<p><a class="bouton" href="?id=14&el=' . $el . '">‹ Revenir au formulaire</a></p>';
    return;
}
if (!in_array($image, liste_images('eleve'))) {
    $image = null;
}
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo '<p class="message erreur">L\'adresse e-mail n\'est pas valide.</p>';
    echo '<p><a class="bouton" href="?id=14&el=' . $el . '">‹ Revenir au formulaire</a></p>';
    return;
}
$nom = mb_strtoupper($nom, 'UTF-8');

/* UPDATE : on modifie la ligne de ce client seulement (WHERE IdELEVE = ?)
 * Sans WHERE, TOUS les clients prendraient ce nom ! */
try {
    $Req = $bdd->prepare("UPDATE ELEVE
                          SET NomEleve = ?, PrenomEleve = ?, ImageEleve = ?, Email = ?
                          WHERE IdELEVE = ?");
    $Req->execute([$nom, $prenom, $image, $email === '' ? null : $email, $el]);
} catch (PDOException $e) {
    if ($e->getCode() != '23000') {
        throw $e;
    }
    echo '<p class="message erreur">Cette adresse e-mail est déjà utilisée par un autre client.</p>';
    echo '<p><a class="bouton" href="?id=14&el=' . $el . '">‹ Revenir au formulaire</a></p>';
    return;
}

/* rowCount() = 0 : rien n'a changé (on a enregistré les mêmes valeurs), ce n'est pas une erreur */
$message = $Req->rowCount() == 0 ? 'Aucune modification : les informations étaient déjà à jour.'
                                 : 'Le client <b>' . h($prenom . ' ' . $nom) . '</b> a été modifié.';

echo '<section class="resultat ajout">';
echo '<figure class="fiche">';
echo '<img src="' . h(chemin_image('eleve', $image)) . '" alt="">';
echo '<figcaption>' . h($prenom . ' ' . $nom) . '</figcaption>';
echo '</figure>';
echo '<p class="message succes">' . $message . '</p>';
echo '<p><a class="bouton" href="?id=14">Modifier un autre client</a></p>';
echo '</section>';
