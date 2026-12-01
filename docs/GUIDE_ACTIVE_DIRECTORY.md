# Guide : brancher BTSInventory sur un Active Directory

Objectif : les utilisateurs (élèves, professeurs, admin) ne sont plus saisis dans le site. Ils se connectent avec
leur **compte du domaine**, et leur niveau d'accès dépend de leur **groupe AD**.

> Le code PHP de la connexion LDAP (`includes/ad.php`) est écrit mais n'a pas pu être testé contre un vrai AD
> au moment de sa rédaction (la logique autour a été testée avec un AD simulé). Le premier vrai test, c'est
> l'étape 7 de ce guide : en cas d'erreur, le détail est dans le journal d'erreurs d'Apache.

## 1. Architecture à monter

```
   Postes de la salle (membres du domaine)          inf3-01, inf3-02, ...
        │  navigateur : http://inf3-web/
        ▼
   VM « serveur web »  : Apache + PHP (+ extension ldap) + MySQL + le site BTSInventory
        │  LDAP (389, ou 636 en LDAPS)
        ▼
   VM « contrôleur de domaine » : Windows Server 2022 + AD DS + DNS     domaine : inf3.local
```

| Machine | Rôle | Exemple d'IP |
|---|---|---|
| `inf3-dc` | Contrôleur de domaine + DNS | 192.168.20.10 |
| `inf3-web` | Serveur web (Apache, PHP, MySQL) | 192.168.20.20 |
| `inf3-01`, `inf3-02`… | Postes élèves, membres du domaine | 192.168.20.11, .12… |

Les 3 machines doivent être sur le **même réseau** (réseau interne ou « réseau privé hôte » de VirtualBox / Hyper-V / VMware).
Les adresses ci-dessus sont des exemples : prenez celles de votre plan d'adressage, et **mettez les mêmes IP dans la
base** (champ « Adresse IP » des machines), c'est ce qui permet de reconnaître le poste d'un élève.

## 2. Créer le contrôleur de domaine (VM Windows Server 2022)

PowerShell **en administrateur** sur la VM `inf3-dc` (adapter le nom de la carte réseau avec `Get-NetAdapter`) :

```powershell
# Nom et adresse IP fixe (le DNS pointe sur la machine elle-même)
Rename-Computer -NewName "inf3-dc"
New-NetIPAddress -InterfaceAlias "Ethernet" -IPAddress 192.168.20.10 -PrefixLength 24
Set-DnsClientServerAddress -InterfaceAlias "Ethernet" -ServerAddresses 127.0.0.1
Restart-Computer
```

Après le redémarrage : installer le rôle AD DS et créer la forêt.

```powershell
Install-WindowsFeature AD-Domain-Services -IncludeManagementTools
Install-ADDSForest -DomainName "inf3.local" -DomainNetbiosName "INF3" -InstallDns `
    -SafeModeAdministratorPassword (Read-Host -AsSecureString "Mot de passe de restauration (DSRM)")
```

La machine redémarre toute seule. Vérification : `Get-ADDomain` doit afficher `inf3.local`.

## 3. Unités d'organisation, groupes et comptes de test

```powershell
$base = "DC=inf3,DC=local"
New-ADOrganizationalUnit -Name "BTSInventory" -Path $base
New-ADOrganizationalUnit -Name "Groupes"      -Path "OU=BTSInventory,$base"
New-ADOrganizationalUnit -Name "Utilisateurs" -Path "OU=BTSInventory,$base"

# Les 3 groupes lus par l'application (noms à garder identiques à config/config.php)
foreach ($g in "BTSInventory-Eleves","BTSInventory-Profs","BTSInventory-Admins") {
    New-ADGroup -Name $g -GroupScope Global -GroupCategory Security -Path "OU=Groupes,OU=BTSInventory,$base"
}

# Un compte de chaque niveau (mot de passe : au moins 8 caractères avec majuscule, minuscule, chiffre / symbole)
function Nouveau-Compte($prenom, $nom, $login, $groupe) {
    New-ADUser -Name "$prenom $nom" -GivenName $prenom -Surname $nom `
        -SamAccountName $login -UserPrincipalName "$login@inf3.local" `
        -AccountPassword (Read-Host -AsSecureString "Mot de passe de $login") -Enabled $true `
        -Path "OU=Utilisateurs,OU=BTSInventory,$base"
    Add-ADGroupMember -Identity $groupe -Members $login
}
Nouveau-Compte "Alice" "Martin"  "alice.martin"  "BTSInventory-Eleves"
Nouveau-Compte "Pierre" "Tanguy" "pierre.tanguy" "BTSInventory-Profs"
Nouveau-Compte "Admin" "Parc"    "admin.parc"    "BTSInventory-Admins"
```

### Importer les vrais comptes de la classe

Le dossier `scripts/` contient `utilisateurs.csv` (24 comptes : nom;prenom;login;niveau) et `Importer-Utilisateurs-AD.ps1`.
Sur le contrôleur de domaine, en administrateur :

```powershell
.\Importer-Utilisateurs-AD.ps1 -Simulation   # montre ce qui serait créé, n'écrit rien
.\Importer-Utilisateurs-AD.ps1               # crée OU, groupes et comptes
```

Le script demande **un** mot de passe provisoire (non enregistré) ; chaque utilisateur le change à sa première session.
Il peut être relancé : ce qui existe déjà est ignoré. Un administrateur est ajouté aussi au groupe Profs (niveaux cumulatifs).
Les identifiants (`goarant-l`…) sont identiques à ceux de `03_utilisateurs_reels.sql` : à la 1re connexion AD, la ligne existante est reprise
(source → Active Directory, mot de passe local effacé), sans doublon. **Script non testé sur un vrai AD** : lancer d'abord `-Simulation`.

**Important** : ajoutez chaque utilisateur **directement** dans le groupe `BTSInventory-xxx` (l'application ne lit pas
les groupes imbriqués). Un compte du domaine qui n'est dans aucun de ces groupes est refusé.

## 4. Joindre les postes au domaine

Sur chaque poste (`inf3-01`, `inf3-02`…), en PowerShell administrateur :

```powershell
Set-DnsClientServerAddress -InterfaceAlias "Ethernet" -ServerAddresses 192.168.20.10   # le DNS = le contrôleur de domaine
Add-Computer -DomainName "inf3.local" -Credential "INF3\Administrator" -Restart
```

Pour que le site reconnaisse un poste par son **nom** (en plus de son IP), le DNS doit savoir faire la résolution
inverse. Sur `inf3-dc` :

```powershell
Add-DnsServerPrimaryZone -NetworkId "192.168.20.0/24" -ReplicationScope "Domain"
```

Contrôle depuis un poste : `nslookup 192.168.20.11` doit répondre `inf3-01.inf3.local`.
Si ça ne marche pas, ce n'est pas bloquant : l'adresse IP enregistrée dans l'inventaire suffit.

## 5. Serveur web : activer l'extension PHP « ldap »

- **XAMPP (Windows)** : dans `php.ini`, enlevez le `;` devant `extension=ldap`, puis redémarrez Apache.
- **Linux** : `sudo apt install php-ldap && sudo systemctl restart apache2`

Vérification : `php -m` doit contenir `ldap`.
Le serveur web doit aussi avoir comme DNS `192.168.20.10` pour résoudre `inf3.local` (sinon utilisez l'IP dans `uri`).

## 6. Configurer l'application

Dans `config/config.php` :

```php
'auth_mode' => 'ldap',
'ad' => [
    'uri'       => 'ldap://192.168.20.10',
    'start_tls' => false,
    'domain'    => 'inf3.local',
    'base_dn'   => 'DC=inf3,DC=local',
    'groupes'   => ['admin' => 'BTSInventory-Admins', 'prof' => 'BTSInventory-Profs', 'eleve' => 'BTSInventory-Eleves'],
],
'poste_force' => null,
```

Puis (base neuve conseillée) réimportez `database/01_schema.sql` et `02_donnees.sql`.
Les comptes de démonstration locaux ne fonctionnent plus en mode `ldap`.

## 7. Tester, étape par étape

1. **Depuis le serveur web**, vérifier que l'AD répond : `Test-NetConnection 192.168.20.10 -Port 389` (Windows)
   ou `nc -zv 192.168.20.10 389` (Linux).
2. Optionnel (Linux) : `ldapsearch -x -H ldap://192.168.20.10 -D "goarant-l@inf3.local" -W -b "DC=inf3,DC=local" "(sAMAccountName=goarant-l)" memberOf`
3. Se connecter au site avec `goarant-l` : l'élève arrive sur la fiche de **son** poste.
4. Se connecter avec `piton-c` (prof) et `quimerch-g` (admin) : vérifier le menu de chacun.
5. Page **Utilisateurs** (admin) : les comptes apparaissent après leur première connexion, source « Active Directory ».
6. Cas d'erreur à tester : mauvais mot de passe, compte sans groupe BTSInventory, AD éteint.

| Symptôme | Cause probable |
|---|---|
| « Extension PHP ldap non activée » (journal Apache) | Étape 5 non faite, ou Apache pas redémarré |
| « L'Active Directory est injoignable » | IP / port / pare-feu / VM éteinte ; le code d'erreur est dans le journal Apache |
| « Identifiant ou mot de passe incorrect » alors que le mot de passe est bon | `domain` de `config.php` différent du suffixe UPN du compte ; compte désactivé ou expiré dans l'AD |
| « aucun groupe BTSInventory » | Utilisateur non ajouté **directement** au groupe, ou nom du groupe différent de `config.php` |
| « Votre poste n'est pas reconnu » | L'IP du poste n'est pas celle enregistrée dans l'inventaire (voir étape 4) |

## 8. Sécurité

- Avec `ldap://` (port 389), le mot de passe traverse le réseau **en clair** : acceptable sur un réseau de TP isolé,
  pas en production. Utilisez `ldaps://inf3-dc.inf3.local` (port 636, certificat sur le contrôleur de domaine)
  ou `start_tls => true`.
- L'application ne stocke **aucun mot de passe** des comptes du domaine.
- La reconnaissance du poste se base sur l'adresse IP vue par le serveur web. Derrière un proxy inverse, il faudrait
  lire `X-Forwarded-For` (uniquement depuis un proxy de confiance), sinon tous les élèves auraient l'IP du proxy.
- `poste_force` doit rester à `null` en dehors du développement.
