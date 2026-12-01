# BTSInventory — Inventaire du parc informatique (V0.4)

Projet BTS SIO – Bloc 1 (méthode ScrumBan, un sprint = une version).
Site web dynamique en **HTML / CSS / PHP / JavaScript + MySQL** qui affiche la configuration matérielle,
les composants système et l'environnement logiciel des ordinateurs d'une salle.

Les utilisateurs ne sont pas saisis dans le site : ils viennent de l'**Active Directory** du domaine
(voir `docs/GUIDE_ACTIVE_DIRECTORY.md`). Le plan du prochain sprint est dans `docs/SPRINT2.md`.

## Installation en local (XAMPP / WAMP / MAMP)

1. Copier le dossier `parc-info` dans `htdocs` (XAMPP) ou `www` (WAMP).
2. Dans **phpMyAdmin** → *Importer*, dans cet ordre :
   1. `database/01_schema.sql` (crée la base `parc_info` et les tables, efface l'ancienne)
   2. `database/02_donnees.sql` (jeu de données fictives : « Salle Info 03 », 8 postes `inf3-01` à `inf3-08`, 3 comptes de démo ; les réservations de démo sont datées par rapport au jour de l'import)
   3. `database/03_utilisateurs_reels.sql` (**facultatif**) : les 24 comptes de la classe (15 élèves, 8 professeurs, 1 administrateur). Identifiant = `nom-initiale` (ex. `goarant-l`). Mots de passe provisoires dans `comptes_provisoires.csv`, remis séparément.
3. Vérifier `config/config.php` (hôte, utilisateur, mot de passe MySQL).
4. Ouvrir <http://localhost/parc-info/login.php>.

Prérequis : PHP 8.0 ou plus, extension `pdo_mysql` (et `ldap` pour l'Active Directory), MySQL 8 / MariaDB 10.4 ou plus.

## Deux modes de connexion (`auth_mode` dans `config/config.php`)

| Mode | Usage | Comptes |
|---|---|---|
| `'local'` (par défaut) | Développement et démonstration, sans AD | Comptes de la table `utilisateurs` (ci-dessous) |
| `'ldap'` | Production / VM du projet | Comptes du domaine ; niveau = groupe AD |

Comptes de démonstration (mode `local`) :

| Niveau | Identifiant | Mot de passe |
|---|---|---|
| 1 – Élève | eleve | eleve123 |
| 2 – Professeur | prof | prof1234 |
| 3 – Administrateur | admin | admin123 |

En mode `ldap`, le niveau vient de l'appartenance à un groupe AD : `BTSInventory-Eleves` (1),
`BTSInventory-Profs` (2), `BTSInventory-Admins` (3). La fiche utilisateur est créée à la première
connexion, sans mot de passe, et rafraîchie à chaque connexion.

## Le poste de l'élève

Un élève n'a **pas de poste attribué** : il peut s'asseoir devant n'importe quel PC et ouvrir sa session de domaine.
Le site lui montre **le PC depuis lequel il consulte** le site, et seulement celui-là (aucune liste, aucune attribution
poste ↔ élève à saisir). Le site le reconnaît (`includes/poste.php`) :
1. par l'**adresse IP** du navigateur = champ « Adresse IP » d'une machine de l'inventaire ;
2. sinon par le **nom d'hôte** (DNS inverse) = nom d'une machine ;
3. sinon par `poste_force` de `config.php` (développement sur un seul PC, à laisser à `null` en production).

Si rien ne correspond (par exemple un téléphone ou un PC personnel), l'élève voit « Votre poste n'est pas reconnu ».
Il faut que le serveur web voie l'adresse IP réelle du PC (pas de NAT ni de proxy entre les deux).
Ses signalements passés sur d'autres PC restent visibles dans « Mes signalements », sans lien vers ces fiches.
Pour tester en local avec XAMPP, mettez par exemple `'poste_force' => 'inf3-01'`.

## Droits par niveau (cumulatifs)

| Fonctionnalité | Élève (1) | Prof. (2) | Admin (3) |
|---|:-:|:-:|:-:|
| Se connecter (compte du domaine) | ✔ | ✔ | ✔ |
| Consulter la fiche d'une machine | son poste seulement | sa salle | toutes |
| Suivre sa salle (page « Ma salle » : poste, état, pannes) | | sa salle | toutes les salles |
| Tableau de bord, liste des machines, recherche | | sa salle | tout le parc |
| Signaler une panne (avec urgence) | sur son poste | ✔ | ✔ |
| Voir ses propres signalements | ✔ | ✔ | ✔ |
| Voir les signalements de sa salle, valider / rejeter / résoudre | | ✔ | ✔ |
| Ajouter / modifier une machine | | dans sa salle | ✔ |
| Réserver du matériel (machine, date, durée), annuler ses réservations | | ✔ | ✔ |
| Annuler les réservations des autres | | | ✔ |
| Supprimer une machine | | | ✔ |
| Page Utilisateurs : voir, attribuer une salle, bloquer / rétablir | | | ✔ |

**Professeur et salle** : un professeur rattaché à une salle (page Utilisateurs, par l'admin) ne voit que les machines de cette salle ;
sans salle attribuée il voit tout, comme l'admin. Le rattachement et le blocage d'un compte s'appliquent **immédiatement**
(le niveau, la salle et l'état du compte sont relus à chaque page : un compte bloqué est déconnecté sans attendre).

Les droits sont vérifiés **côté serveur** à chaque page (`require_level()` dans `includes/auth.php`) :
masquer un bouton ne suffit pas, l'accès direct à l'URL est refusé (erreur 403).

## Structure du projet

```
parc-info/
├── index.php            Tableau de bord (professeur / admin) ; l'élève est renvoyé vers son poste
├── login.php / logout.php
├── mon_poste.php        Redirige vers la fiche du poste de l'utilisateur, sinon « poste non reconnu »
├── ma_salle.php         « Suivre sa salle » : postes, état, pannes (professeur : sa salle, admin : toutes)
├── machines.php         Liste + recherche + filtre par statut (niveau 2+)
├── machine.php          Fiche (Matériel / Système / Logiciels / Signalements) + signalement de panne
├── machine_form.php     Ajout et modification (niveau 2+)
├── machine_delete.php   Suppression (niveau 3)
├── signalements.php     Suivi et traitement des pannes
├── reservations.php     Réservation de matériel : machine, date, heure de début, durée (niveaux 2 et 3)
├── comptes.php          Utilisateurs (niveau 3) : lecture, salle, blocage
├── includes/            bootstrap, db (PDO), ad (LDAP), auth (droits), poste, functions, header, footer
├── config/config.php    Mode d'authentification, paramètres AD, base de données
├── database/            01_schema.sql, 02_donnees.sql, 03_utilisateurs_reels.sql
├── scripts/             utilisateurs.csv + Importer-Utilisateurs-AD.ps1 (création des comptes dans l'AD)
├── docs/                GUIDE_ACTIVE_DIRECTORY.md, SPRINT2.md
└── assets/              css/style.css, js/app.js
```

## Modèle de données

`salles` ← `machines` → `machine_logiciel` ← `logiciels` ; `utilisateurs` ; `signalements` (→ machine, → utilisateur, avec urgence) ;
`reservations` (→ machine, → utilisateur).
Cycle d'un signalement : `ouvert` → `valide` (machine « en panne ») → `resolu` (machine « en service »), ou `ouvert` → `rejete`.
Urgence : `important` / `moyen` / `faible`.

## Sécurité mise en place

- Aucun mot de passe du domaine stocké ; mots de passe locaux de démonstration hachés (`password_hash`)
- Requêtes SQL **préparées** (PDO) → pas d'injection SQL ; identifiant filtré et échappé avant la requête LDAP
- Mot de passe vide refusé (évite le « bind anonyme » LDAP)
- Sortie HTML échappée (`e()`) → pas de XSS
- Jeton **CSRF** sur tous les formulaires qui modifient des données
- `session_regenerate_id()` à la connexion, cookie de session `HttpOnly` + `SameSite`
- Un élève ne voit pas le nom des autres utilisateurs sur la fiche de son poste
- Dossiers `includes/`, `config/`, `database/`, `docs/` : à interdire d'accès direct (`.htaccess` fournis pour Apache)

## Tests réalisés

Suites automatisées sur une base SQLite équivalente, avec l'Active Directory **simulé** (la couche LDAP de
`includes/ad.php` n'a pas pu être testée contre un vrai AD : c'est l'objet de l'étape 7 du guide AD) :
- Connexion, déconnexion, CSRF, injections SQL / XSS / LDAP, mots de passe vides ou erronés
- Élève : poste reconnu par IP, par nom d'hôte, poste inconnu, `poste_force` ; accès refusé aux autres fiches, à la liste et aux réservations
- Signalements avec urgence (valeurs valides et invalides), vue élève sans noms d'autres utilisateurs, validation / résolution / rejet
- Machines : ajout, modification, suppression, champs invalides, cascade
- Réservations : droits, durée (liste fixe, pas de dépassement de minuit), chevauchements, créneaux passés, annulation
- Salles : « Ma salle » (compteurs, pannes), professeur limité à sa salle (liste, fiche, formulaire, tableau de bord, signalements), admin sur toutes les salles, rattachement et blocage appliqués sans reconnexion
- Comptes réels : 24 comptes importés (niveaux, salle des profs, hashs bcrypt, réimport sans doublon), connexion locale, page Utilisateurs filtrée par niveau, reprise des comptes par l'AD sans doublon
- Mode AD simulé : compte créé à la première connexion, niveau d'après les groupes (casse ignorée, niveau le plus élevé retenu), compte sans groupe refusé, AD injoignable, changement de groupe pris en compte, blocage / rétablissement, salle conservée

## Comptes de la classe et données personnelles

`database/03_utilisateurs_reels.sql` et `scripts/utilisateurs.csv` contiennent de vrais noms : **ne les publiez pas sur un dépôt GitHub public**
(ajoutez-les au `.gitignore` ou gardez le dépôt privé). `comptes_provisoires.csv` (mots de passe en clair) ne doit jamais être versionné ni
rester sur le serveur : à distribuer, puis à supprimer.
En mode `local`, le mot de passe provisoire ne peut pas être changé par l'utilisateur (pas de fonction « changer mon mot de passe ») : c'est le rôle de l'AD.

## Mise en ligne

1. Hébergement avec PHP + MySQL (+ extension `ldap` si l'AD est utilisé) : VPS Linux (Apache/Nginx + PHP-FPM + MariaDB) ou mutualisé.
2. Importer la base, créer un **utilisateur MySQL dédié** (pas `root`) et le renseigner dans `config/config.php`.
3. Activer **HTTPS** (Let's Encrypt) : le cookie de session passe alors automatiquement en `Secure`.
4. Un site hébergé sur Internet n'atteint pas l'AD du réseau local : prévoir un accès réseau (VPN) ou garder le mode `local`
   avec des comptes dédiés pour la démonstration en ligne, en supprimant les comptes de démo.
5. Sous Nginx, reproduire l'interdiction d'accès aux dossiers `includes/`, `config/`, `database/` et `docs/`
   (les `.htaccess` ne fonctionnent que sous Apache).
