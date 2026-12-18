# Micromania – application de prêt de jeux (atelier « Bibliothèque », BTS SIO SLAM)

Application web PHP 8 / MySQL : des clients empruntent et rendent des jeux,
un vendeur gère les clients et le catalogue depuis un espace protégé.

## Fonctionnalités
- **Partie clients** : emprunter et rendre un jeu ; catalogue paginé (12 jeux par page)
  avec recherche par titre et filtres par état, genre et plateforme ; fiche d'un jeu
  (image, état, genre, plateforme, année, PEGI, description, date de retour prévue,
  historique des emprunts).
- **Espace vendeur** (`maitresse/`) :
  - connexion avec la table `MAITRESSE` (`password_verify` + session), blocage
    5 minutes après 5 erreurs, déconnexion ;
  - tableau de bord (jeux par état, retards via la vue `V_EMPRUNTS_EN_RETARD`,
    classements avec `COUNT` / `GROUP BY`) ;
  - clients et jeux : ajouter, modifier, supprimer, changer l'état d'un jeu,
    envoyer une image PNG vérifiée avec `finfo` ;
  - mon compte : changer son mot de passe, gérer les comptes vendeur.

## Base de données
7 tables et 1 vue : `ETAT`, `GENRE`, `PLATEFORME`, `ELEVE` (clients), `LIVRE` (jeux),
`EMPRUNT` (historique, clé primaire IdELEVE + IdLIVRE + DateDebut), `MAITRESSE`
(comptes vendeur), vue `V_EMPRUNTS_EN_RETARD`. Clés étrangères, contraintes
`CHECK` (dates, PEGI, année), `UNIQUE` (libellés, e-mail, login).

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
