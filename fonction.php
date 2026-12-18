<?php
/* ====================================================================
 * Fonctions utilisées dans plusieurs pages du site
 * ==================================================================== */

/* Nombre maximum de jeux qu'un client peut avoir en même temps */
const MAX_EMPRUNTS = 2;

/* Fonction donnant le mois en français (1 => janvier)
 * match est une nouveauté de PHP 8 : il remplace un switch et renvoie directement une valeur */
function mois_fr($mois)
{
    return match ((int) $mois) {
        1  => 'janvier',
        2  => 'février',
        3  => 'mars',
        4  => 'avril',
        5  => 'mai',
        6  => 'juin',
        7  => 'juillet',
        8  => 'août',
        9  => 'septembre',
        10 => 'octobre',
        11 => 'novembre',
        12 => 'décembre',
        default => '',
    };
}

/* Fonction donnant le jour de la semaine en français (0 => dimanche) */
function jour_fr($jour)
{
    return match ((int) $jour) {
        0 => 'dimanche',
        1 => 'lundi',
        2 => 'mardi',
        3 => 'mercredi',
        4 => 'jeudi',
        5 => 'vendredi',
        6 => 'samedi',
        default => '',
    };
}

/* Fonction donnant la date sous la forme suivante : 2 mai 2011
 * $val_date est au format anglais : aaaa-mm-jj */
function date_fr($val_date)
{
    list($annee, $mois, $jour) = explode('-', $val_date);
    return (int) $jour . ' ' . mois_fr($mois) . ' ' . $annee;
}

/* Fonction donnant la date sous la forme suivante : lundi 2 mai 2011
 * $val_date est au format aaaa-mm-jj-w (w = numéro du jour de la semaine) */
function jourdate_fr($val_date)
{
    list($annee, $mois, $jour, $nb_jour) = explode('-', $val_date);
    return jour_fr($nb_jour) . ' ' . (int) $jour . ' ' . mois_fr($mois) . ' ' . $annee;
}

/* Fonction transformant une date française (jj/mm/aaaa) en date anglaise (aaaa-mm-jj) */
function datefr2en($val_date)
{
    $date = DateTime::createFromFormat('d/m/Y', $val_date);
    return $date ? $date->format('Y-m-d') : '';
}

/* Fonction protégeant un texte avant de l'afficher dans la page HTML
 * (évite qu'un nom contenant < ou > casse la page) */
function h($texte)
{
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
}

/* Fonction donnant le chemin de l'image d'un client ou d'un jeu
 * $dossier : "eleve" ou "livre"
 * $nom     : valeur de la colonne ImageEleve ou ImageLivre (ex : IMAGE1 => eleve/image1.png)
 * Si l'image n'existe pas, on affiche l'image SANS_IMAGE.png du dossier */
function chemin_image($dossier, $nom)
{
    $chemin = $dossier . '/' . strtolower((string) $nom) . '.png';
    if (empty($nom) || !file_exists(__DIR__ . '/' . $chemin)) {
        $chemin = $dossier . '/SANS_IMAGE.png';
    }
    /* RACINE est définie dans maitresse/index.php ('../') :
     * depuis le dossier maitresse, les images sont un dossier plus haut */
    return racine() . $chemin;
}

/* Fonction donnant le chemin vers la racine du site :
 * '' pour les pages clients, '../' pour les pages du dossier maitresse */
function racine()
{
    return defined('RACINE') ? RACINE : '';
}

/* Fonction créant le lien (image + texte) d'un client ou d'un jeu dans la grille
 * $lien    : adresse de la page suivante (ex : ?id=1&el=3)
 * $dossier : "eleve" ou "livre"
 * $image   : nom de l'image (peut être vide)
 * $texte   : texte affiché sous l'image
 * $detail  : (facultatif) petite ligne affichée sous le texte, ex : la date de retour prévue
 * $classe  : (facultatif) classe CSS ajoutée au lien, ex : "en-retard" pour l'afficher en rouge */
function case_grille($lien, $dossier, $image, $texte, $detail = '', $classe = '')
{
    $petit = $detail !== '' ? '<small class="detail">' . h($detail) . '</small>' : '';
    $plus  = $classe !== '' ? ' ' . h($classe) : '';
    /* S'il n'y a pas d'image, le texte est écrit plus gros (classe lien2) */
    if (empty($image)) {
        return '<a class="lien2' . $plus . '" href="' . h($lien) . '"><span>' . h($texte) . '</span>' . $petit . '</a>';
    }
    /* loading="lazy" : le navigateur charge l'image seulement quand elle devient visible */
    return '<a class="lien1' . $plus . '" href="' . h($lien) . '">'
         . '<img src="' . h(chemin_image($dossier, $image)) . '" alt="" loading="lazy">'
         . '<span>' . h($texte) . '</span>' . $petit . '</a>';
}

/* Fonction donnant l'adresse de l'étape précédente du parcours client
 *   liste des clients (el = 0)      => accueil
 *   liste des jeux (li = 0)      => liste des clients
 *   confirmation (el et li donnés) => liste des jeux du même client */
function etape_precedente($id, $el, $li)
{
    if ($id == 0) {
        return '';                  // déjà sur l'accueil : pas de bouton
    }
    if ($el == 0) {
        return '?';
    }
    if ($li == 0) {
        return '?id=' . $id;
    }
    return '?id=' . $id . '&el=' . $el;
}

/* Fonction affichant une liste de cases dans un tableau de $NbrCol colonnes
 * S'il n'y a rien à afficher, on affiche l'image "vide" */
function afficher_grille($tableau, $NbrCol = 7, $confirmer = '')
{
    if (count($tableau) == 0) {
        echo '<div class="vide"><img src="' . racine() . 'images/vide.gif" alt="Aucun résultat"></div>';
        return;
    }

    /* La grille est faite de blocs <div> mis en forme par CSS Grid (voir styles.css).
     * --colonnes transmet le nombre de colonnes à la feuille de style. */
    /* $confirmer (facultatif) : question posée par script.js avant d'ouvrir le lien
     * (utilisé par la maîtresse pour les suppressions) */
    $attribut = $confirmer ? ' data-confirmer="' . h($confirmer) . '"' : '';
    echo '<div class="grille" style="--colonnes: ' . (int) $NbrCol . '"' . $attribut . '>';
    /* array_chunk découpe le tableau en lignes de $NbrCol cases */
    foreach (array_chunk($tableau, $NbrCol) as $ligne) {
        echo '<div class="ligne">';
        foreach ($ligne as $case) {
            echo '<div class="case">' . $case . '</div>';
        }
        /* Complète la dernière ligne avec des cases vides */
        for ($i = count($ligne); $i < $NbrCol; $i++) {
            echo '<div class="case case-vide"></div>';
        }
        echo '</div>';
    }
    echo '</div>';
}

/* Fonction donnant la liste des images d'un dossier ("eleve" ou "livre")
 * sous la forme utilisée dans la base : image1.png => IMAGE1
 * Elle sert à remplir les listes déroulantes de la maîtresse. */
function liste_images($dossier)
{
    $images = [];
    foreach (glob(__DIR__ . '/' . $dossier . '/*.png') as $fichier) {
        $nom = strtoupper(basename($fichier, '.png'));
        if ($nom != 'SANS_IMAGE') {
            $images[] = $nom;
        }
    }
    /* natsort : tri "naturel" (IMAGE2 avant IMAGE10) */
    natsort($images);
    return array_values($images);
}

/* Fonction affichant la liste déroulante des images d'un dossier
 * $nom_champ : nom du champ du formulaire
 * $utilisees : images déjà attribuées (elles sont signalées dans la liste)
 * $choisie   : (facultatif) image sélectionnée au départ, pour un formulaire de modification */
function select_images($dossier, $nom_champ, $utilisees = [], $choisie = '')
{
    echo '<select name="' . h($nom_champ) . '" id="' . h($nom_champ) . '" data-apercu="apercu-' . h($nom_champ) . '">';
    echo '<option value="" data-src="' . h(chemin_image($dossier, '')) . '">(pas d\'image)</option>';
    foreach (liste_images($dossier) as $image) {
        /* L'image actuelle du client n'est pas signalée comme "déjà utilisée" */
        $deja   = in_array($image, $utilisees) && $image !== $choisie ? ' (déjà utilisée)' : '';
        $select = $image === $choisie ? ' selected' : '';
        echo '<option value="' . h($image) . '" data-src="' . h(chemin_image($dossier, $image)) . '"' . $select . '>'
           . h(strtolower($image) . '.png' . $deja) . '</option>';
    }
    echo '</select>';
}

/* =====================================================================
 * DÉTAILS D'UN JEU (genre, plateforme, année, PEGI, description)
 * Utilisés par les formulaires d'ajout (12) et de modification (15).
 * ===================================================================== */

/* Valeurs PEGI officielles (même liste que la contrainte CHECK de la base) */
const PEGI = [3, 7, 12, 16, 18];

/* Affiche les champs de détail d'un jeu, préremplis avec $val (tableau d'une ligne LIVRE) */
function champs_details_jeu(PDO $bdd, array $val = []): void
{
    $genres = $bdd->query("SELECT CdGENRE, LibGenre FROM GENRE ORDER BY LibGenre")->fetchAll();
    $plateformes = $bdd->query("SELECT CdPLATEFORME, LibPlateforme FROM PLATEFORME ORDER BY LibPlateforme")->fetchAll();
    $liste = function (string $nom, string $libelle, array $lignes, string $cle, string $texte, $choisi) {
        echo '<label for="' . $nom . '">' . $libelle . '</label><select id="' . $nom . '" name="' . $nom . '">';
        echo '<option value="">(non renseigné)</option>';
        foreach ($lignes as $l) {
            $sel = (string) $l[$cle] === (string) $choisi ? ' selected' : '';
            echo '<option value="' . (int) $l[$cle] . '"' . $sel . '>' . h($l[$texte]) . '</option>';
        }
        echo '</select>';
    };
    $liste('genre', 'Genre', $genres, 'CdGENRE', 'LibGenre', $val['CdGENRE'] ?? '');
    $liste('plateforme', 'Plateforme', $plateformes, 'CdPLATEFORME', 'LibPlateforme', $val['CdPLATEFORME'] ?? '');

    echo '<label for="annee">Année de sortie</label>';
    echo '<input type="number" id="annee" name="annee" min="1970" max="2100" value="' . h((string) ($val['AnneeSortie'] ?? '')) . '">';

    echo '<label for="pegi">PEGI (âge minimum)</label><select id="pegi" name="pegi"><option value="">(non renseigné)</option>';
    foreach (PEGI as $p) {
        $sel = (string) $p === (string) ($val['Pegi'] ?? '') ? ' selected' : '';
        echo '<option value="' . $p . '"' . $sel . '>PEGI ' . $p . '</option>';
    }
    echo '</select>';

    echo '<label for="description">Description (255 caractères au plus)</label>';
    echo '<textarea id="description" name="description" maxlength="255" rows="3">' . h((string) ($val['Description'] ?? '')) . '</textarea>';
}

/* Lit et vérifie les détails envoyés en POST.
 * Retourne [genre, plateforme, annee, pegi, description] (NULL = non renseigné). */
function lire_details_jeu(): array
{
    $entier = fn($cle) => ($_POST[$cle] ?? '') === '' ? null : (int) $_POST[$cle];
    $annee = $entier('annee');
    $pegi  = $entier('pegi');
    $description = trim($_POST['description'] ?? '');
    return [
        $entier('genre'),
        $entier('plateforme'),
        ($annee !== null && $annee >= 1970 && $annee <= 2100) ? $annee : null,
        in_array($pegi, PEGI, true) ? $pegi : null,
        $description === '' ? null : mb_substr($description, 0, 255),
    ];
}

/* =====================================================================
 * ENVOI D'UNE IMAGE DE JEU (formulaire d'ajout)
 * On ne fait JAMAIS confiance au nom ni à l'extension du fichier envoyé :
 * finfo lit les premiers octets du fichier pour connaître son vrai type.
 * Retourne le nom de l'image (ex : LIV26), null si aucun fichier,
 * ou lève une RuntimeException avec un message pour l'utilisateur.
 * ===================================================================== */
const TAILLE_MAX_IMAGE = 2 * 1024 * 1024;   // 2 Mo

function enregistrer_image_jeu(string $champ): ?string
{
    $f = $_FILES[$champ] ?? null;
    if ($f === null || $f['error'] === UPLOAD_ERR_NO_FILE) {
        return null;                                   // pas de fichier : ce n'est pas une erreur
    }
    if ($f['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('L\'envoi de l\'image a échoué (code ' . $f['error'] . ').');
    }
    if ($f['size'] > TAILLE_MAX_IMAGE) {
        throw new RuntimeException('L\'image dépasse 2 Mo.');
    }
    /* finfo : le VRAI type du fichier, lu dans son contenu */
    $type = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if ($type !== 'image/png') {
        throw new RuntimeException('Seules les images PNG sont acceptées (fichier reçu : ' . $type . ').');
    }
    /* Nouveau nom choisi par le serveur : livN.png (jamais le nom envoyé) */
    $max = 0;
    foreach (liste_images('livre') as $nom) {
        if (preg_match('/^LIV(\d+)$/', $nom, $m)) {
            $max = max($max, (int) $m[1]);
        }
    }
    $nom = 'LIV' . ($max + 1);
    if (!move_uploaded_file($f['tmp_name'], __DIR__ . '/livre/' . strtolower($nom) . '.png')) {
        throw new RuntimeException('Impossible d\'enregistrer l\'image sur le serveur.');
    }
    return $nom;
}
