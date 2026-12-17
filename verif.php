<?php
/*
 * Page de vérification : http://localhost/PartieWWW/verif.php
 * Elle contrôle que PHP 8 et la base "micromania" sont prêts pour l'application.
 */
include "connection.php";
$ok = true;

function ligne($bon, $texte)
{
    echo '<li class="' . ($bon ? 'ok' : 'erreur') . '">' . $texte . '</li>';
    return $bon;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Vérification</title>
<link rel="stylesheet" href="styles.css">
<link rel="icon" href="images/accueil.png">
</head>
<body>
<main id="verification">
<h1>Vérification de l'installation</h1>
<ul class="controles">
<?php
$ok &= ligne(PHP_MAJOR_VERSION >= 8, 'version de PHP : ' . PHP_VERSION);
$ok &= ligne(true, 'connexion à la base "micromania" : ' . $bdd->getAttribute(PDO::ATTR_SERVER_VERSION));

/* Nombre de lignes attendues dans chaque table après l'import de Ecole.sql */
foreach (['ETAT' => 3, 'ELEVE' => 10, 'LIVRE' => 24] as $table => $attendu) {
    try {
        $nb = $bdd->query("SELECT COUNT(*) FROM $table")->fetchColumn();
        $ok &= ligne($nb >= $attendu, "table $table : $nb ligne(s) ($attendu attendues)");
    } catch (PDOException $e) {
        $ok &= ligne(false, "table $table absente : réimporte Ecole.sql");
    }
}
try {
    $nb = $bdd->query("SELECT COUNT(*) FROM EMPRUNT")->fetchColumn();
    ligne(true, "table EMPRUNT : $nb emprunt(s)");
} catch (PDOException $e) {
    $ok &= ligne(false, 'table EMPRUNT absente : réimporte Ecole.sql');
}

/* Le site utilise les états 1 (Disponible) et 2 (Emprunté) */
$etats = $bdd->query("SELECT CdETAT FROM ETAT WHERE CdETAT IN (1, 2)")->fetchAll(PDO::FETCH_COLUMN);
$ok &= ligne(count($etats) == 2, 'états 1 (Disponible) et 2 (Emprunté) présents dans ETAT');

/* Les clés étrangères ne fonctionnent qu'avec le moteur InnoDB */
$moteur = $bdd->query("SELECT ENGINE FROM information_schema.TABLES
                       WHERE TABLE_SCHEMA = 'micromania' AND UPPER(TABLE_NAME) = 'EMPRUNT'")->fetchColumn();
$ok &= ligne(strtoupper((string) $moteur) == 'INNODB', 'moteur de la table EMPRUNT : ' . $moteur);

$ok &= ligne(file_exists(__DIR__ . '/eleve/image1.png') && file_exists(__DIR__ . '/livre/liv1.png'),
             'images des clients et des jeux présentes');
?>
</ul>
<p class="bilan <?php echo $ok ? 'ok' : 'erreur'; ?>"><?php echo $ok ? 'Tout est prêt : <a href="index.php">lancer l\'application</a>' : 'Corrige les erreurs ci-dessus.'; ?></p>
</main>
</body>
</html>
