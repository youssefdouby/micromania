# Micromania – application de prêt de jeux (atelier « Bibliothèque », BTS SIO SLAM)

Application web PHP 8 / MySQL : des clients empruntent et rendent des jeux,
un vendeur gère les clients et le catalogue depuis un espace protégé.

## Fonctionnalités
- **Partie clients** : emprunter et rendre un jeu, catalogue des jeux
  (recherche par titre, filtre par état), fiche d'un jeu (titre, image,
  état, date de retour prévue).
- **Espace vendeur** (`maitresse/`) : connexion avec la table `MAITRESSE`
  (`password_verify` + session), consultation des emprunts, ajout /
  modification / suppression de clients et de jeux, changement d'état d'un jeu.

## Installation en local (WampServer)
1. Copier le dossier dans `C:\wamp64\www\Micromania`.
2. Dans phpMyAdmin, importer `micromania.sql` (base, tables, clés étrangères,
   jeu d'essai, compte vendeur).
3. Créer l'utilisateur MySQL de l'application (voir `installation_locale.sql`,
   fichier non publié) ou utiliser un compte existant.
4. Copier `config.exemple.php` en `config.php` et le remplir.
5. Ouvrir http://localhost/Micromania/

## Organisation du code
| Couche | Fichiers |
|---|---|
| Configuration (non publiée) | `config.php` (modèle : `config.exemple.php`) |
| Connexion PDO (un seul fichier) | `connection.php` |
| Fonctions communes | `fonction.php` |
| Pages clients | `index.php` (aiguillage) + `accueil.php`, `catalogue.php`, `fiche.php`, `eleve*.php`, `livre*.php`, `emprunt1.php`, `retour2.php` |
| Espace vendeur | `maitresse/index.php` (aiguillage + contrôle d'accès) + pages `admin*`, `confirm*`, `form*` |
| Sécurité | `maitresse/session.php`, `maitresse/securite.php`, `maitresse/connexion.php`, `maitresse/deconnexion.php` |
| Présentation | `styles.css`, `script.js` |

## Sécurité
- Requêtes préparées (`prepare` + `execute`) pour toute valeur venant de l'utilisateur.
- Affichage protégé par `h()` (= `htmlspecialchars`).
- Mots de passe hachés (`password_hash` / `password_verify`), jamais en clair.
- Actions qui modifient la base en POST uniquement, puis redirection (Post/Redirect/Get).
- `config.php` est dans `.gitignore` : aucun mot de passe sur GitHub.
