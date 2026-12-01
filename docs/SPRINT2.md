# Sprint 2 (version V1) — BTSInventory

## Pourquoi ce sprint

Retours du professeur sur la maquette :

1. **L'élève ne voit que son poste**, pas une liste de PC dans laquelle il faudrait chercher.
   Il n'a pas de poste attribué : il s'assoit devant n'importe quel PC, ouvre sa session de domaine, et le site lui
   montre **le PC où il est** (reconnu par son adresse IP ou son nom).
2. **On ne saisit pas les utilisateurs** : en situation réelle ils sont dans un domaine → **Active Directory**.
   Dans notre cas : une VM avec un AD (+ DNS, serveur web et postes joints au domaine).

**Objectif du sprint** : *un élève se connecte avec son compte du domaine depuis son poste, voit uniquement ce poste
et peut y signaler une panne ; les professeurs et l'admin ont leurs droits d'après leurs groupes AD.*

## Ce qui est déjà codé dans le site (à recetter, pas à refaire)

- Connexion par Active Directory (`auth_mode = 'ldap'`), niveau d'accès d'après les groupes `BTSInventory-Eleves / -Profs / -Admins`
- Création automatique de la fiche utilisateur à la première connexion (sans mot de passe)
- Reconnaissance du poste d'un élève par IP, puis par nom d'hôte ; l'élève n'accède qu'à ce poste
- Niveau d'urgence (Important / Moyen / Faible) dans « Signaler une panne », comme sur la maquette
- Page « Utilisateurs » : lecture seule des comptes AD, salle d'un professeur, blocage / rétablissement (appliqués tout de suite, même à une session ouverte)
- Page **« Ma salle »** (*Suivre sa salle* de la maquette) : postes, état, pannes en cours ; un professeur ne voit que **sa** salle, l'admin toutes les salles
- Réservation de matériel pour professeurs et admin, avec les champs de la maquette : **machine, date, durée** (+ heure de début)
- Suppression de la création manuelle de comptes

## Backlog du sprint

| # | Qui | User story / tâche | Fait quand… |
|---|---|---|---|
| S2-01 | SISR | **VM contrôleur de domaine** : Windows Server 2022, IP fixe, rôle AD DS + DNS, domaine `inf3.local` | `Get-ADDomain` répond, la VM redémarre sans erreur |
| S2-02 | SISR | **OU, groupes et comptes** : `BTSInventory-Eleves / -Profs / -Admins`, import des 24 comptes de la classe avec `scripts/Importer-Utilisateurs-AD.ps1` + 1 compte de test sans groupe | 15 élèves, 8 profs, 1 admin dans le bon groupe (`Get-ADGroupMember`) ; connexion possible avec le mot de passe provisoire puis changement forcé |
| S2-03 | SISR | **Joindre 2 postes au domaine** (`inf3-01`, `inf3-02`), DNS pointant sur le DC, zone de recherche inversée | On ouvre une session avec un compte du domaine ; `nslookup <IP>` renvoie le nom |
| S2-04 | SISR | **VM serveur web** : Apache + PHP + extension `ldap` + MySQL, import de la base, site joignable depuis les postes | `http://inf3-web/` s'affiche depuis `inf3-01` |
| S2-05 | SLAM | **Connexion AD** : renseigner `config.php`, tester élève / prof / admin / sans groupe / mauvais mot de passe / AD éteint | Les 6 cas se comportent comme prévu (voir plan de test ci-dessous) |
| S2-06 | SLAM | **Élève = le PC où il est assis** : IP des machines de l'inventaire alignées sur les VM ; **le même compte** testé depuis `inf3-01` puis depuis `inf3-02` (il voit à chaque fois le PC où il est) ; poste inconnu | Chaque élève voit uniquement son poste ; une autre fiche renvoie « accès refusé » |
| S2-07 | SLAM | **Urgence des signalements** : recette côté élève et côté prof (affichage, validation, refus) | Un signalement « Important » apparaît avec son badge chez le prof |
| S2-08 | SLAM | **Page Utilisateurs et Ma salle** : recette avec les vrais comptes AD, rattacher le professeur à sa salle, blocage | Le professeur ne voit que sa salle, l'admin toutes ; un compte bloqué est déconnecté et ne peut plus se connecter |
| S2-09 | Tous | **Mettre à jour les livrables** : use case (Élève : « Consulter son poste » ; Professeur : « Suivre sa salle » et « Réserver du matériel » ; Admin : « Gérer les comptes » devient « Consulter / bloquer les comptes (AD) » ; ajouter l'acteur *Active Directory*), maquette (écran élève sans liste, plus de création de compte), schéma réseau | Documents à jour et cohérents avec le site |
| S2-10 | Tous | **Recette et démonstration au professeur** : scénario ci-dessous, compte rendu de sprint, rétrospective | Démo déroulée de bout en bout sans intervention manuelle |

Détail pas à pas : `docs/GUIDE_ACTIVE_DIRECTORY.md`.

### Ordre conseillé

`S2-01 → S2-02 → S2-03 et S2-04 (en parallèle) → S2-05 → S2-06 / S2-07 / S2-08 → S2-09 → S2-10`
Les SLAM peuvent commencer S2-07 et S2-08 tout de suite en mode `local` (sans attendre l'AD). S2-09 peut démarrer dès maintenant.

### Plan de test (S2-05 / S2-10)

1. `goarant-l` (élève) depuis `inf3-01` : arrive sur la fiche d'`inf3-01`, aucun menu « Machines », impossible d'ouvrir `inf3-02`.
2. Elle signale une panne « Important » : le professeur la voit avec son badge et la valide / la refuse.
3. `piton-c` (prof) : « Ma salle » (uniquement ses postes), ajout d'une machine dans sa salle, réservation d'un poste (machine, date, durée).
   Une machine d'une autre salle lui est refusée.
4. `quimerch-g` (admin) : « Salles » (toutes les salles), suppression d'une machine, page Utilisateurs, blocage d'un compte (le compte bloqué est déconnecté aussitôt).
5. Compte sans groupe BTSInventory : accès refusé. Mauvais mot de passe : refusé. VM AD éteinte : message clair.
6. Un poste qui n'est pas dans l'inventaire : message « poste non reconnu ».

## Tableau ScrumBan

Colonnes : **Backlog → Sprint 2 (à faire) → En cours (max 3) → Test / recette → Fait**.
Mettre les 10 cartes en « Sprint 2 », ne tirer une carte « En cours » que s'il y a moins de 3 cartes dedans.

## Hors sprint (à garder au backlog)

- Hébergement en ligne du site (sprint 3) : le site tourne ici sur le réseau local, l'AD n'est pas joignable depuis Internet
  (à réfléchir avec le professeur : VPN, ou AD de démonstration dans la même infrastructure)
- Remplissage automatique de l'inventaire : script de collecte sur les postes (PowerShell → JSON) ou import depuis `Get-ADComputer`
- Réservation : durée au lieu de l'heure de fin (comme sur la maquette), calendrier visuel
- Rapports (pannes, parc, réservations) et déploiement de paquets du use case Admin
