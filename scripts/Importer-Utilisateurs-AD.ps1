<#
  BTSInventory - import des comptes de la classe dans l'Active Directory.
  À exécuter sur le contrôleur de domaine, en administrateur (PowerShell).

  Crée : OU "BTSInventory" (sous-OU Groupes et Utilisateurs), les 3 groupes
  BTSInventory-Eleves / -Profs / -Admins, puis les comptes de utilisateurs.csv
  (colonnes : nom;prenom;login;niveau). Niveau 1 = Élèves, 2 = Profs, 3 = Admins
  (un niveau 3 est ajouté aussi au groupe Profs, les niveaux sont cumulatifs).

  Un SEUL mot de passe provisoire est demandé (non écrit dans un fichier) ;
  chaque utilisateur devra le changer à sa première ouverture de session.
  Relançable sans risque : ce qui existe déjà est ignoré.

  Usage :  .\Importer-Utilisateurs-AD.ps1
           .\Importer-Utilisateurs-AD.ps1 -Csv .\utilisateurs.csv -Simulation
#>
[CmdletBinding()]
param(
    [string]$Csv = (Join-Path $PSScriptRoot 'utilisateurs.csv'),
    [switch]$Simulation
)

Import-Module ActiveDirectory -ErrorAction Stop
$ErrorActionPreference = 'Stop'

$domaine = Get-ADDomain
$racine  = $domaine.DistinguishedName
$dns     = $domaine.DNSRoot
Write-Host "Domaine : $dns ($racine)"

# --- mot de passe provisoire -------------------------------------------------
$mdp = Read-Host -AsSecureString "Mot de passe provisoire commun (respecter la politique du domaine)"
if (-not $Simulation -and $mdp.Length -lt 8) { throw "Mot de passe trop court." }

function Assurer-OU($nom, $parent) {
    $dn = "OU=$nom,$parent"
    if (-not (Get-ADOrganizationalUnit -Filter "DistinguishedName -eq '$dn'" -ErrorAction SilentlyContinue)) {
        Write-Host "  + OU $nom"
        if (-not $Simulation) { New-ADOrganizationalUnit -Name $nom -Path $parent -ProtectedFromAccidentalDeletion $false }
    }
    return $dn
}

$ouRacine = Assurer-OU 'BTSInventory' $racine
$ouGroupes = Assurer-OU 'Groupes' $ouRacine
$ouUsers   = Assurer-OU 'Utilisateurs' $ouRacine

$groupes = @{ 1 = 'BTSInventory-Eleves'; 2 = 'BTSInventory-Profs'; 3 = 'BTSInventory-Admins' }
foreach ($g in $groupes.Values) {
    if (-not (Get-ADGroup -Filter "SamAccountName -eq '$g'" -ErrorAction SilentlyContinue)) {
        Write-Host "  + groupe $g"
        if (-not $Simulation) { New-ADGroup -Name $g -SamAccountName $g -GroupScope Global -GroupCategory Security -Path $ouGroupes }
    }
}

# --- utilisateurs -----------------------------------------------------------
$lignes = Import-Csv -Path $Csv -Delimiter ';' -Encoding UTF8
$crees = 0; $existants = 0
foreach ($l in $lignes) {
    $login = $l.login.Trim()
    $niveau = [int]$l.niveau
    if ($login -notmatch '^[a-z0-9-]{1,20}$') { Write-Warning "Identifiant invalide ignoré : $login"; continue }
    if (-not $groupes.ContainsKey($niveau))    { Write-Warning "Niveau invalide pour $login"; continue }

    $nomAffiche = "$($l.prenom) $($l.nom)"
    if (Get-ADUser -Filter "SamAccountName -eq '$login'" -ErrorAction SilentlyContinue) {
        $existants++
    } else {
        Write-Host "  + $login ($nomAffiche) niveau $niveau"
        if (-not $Simulation) {
            New-ADUser -Name $nomAffiche -GivenName $l.prenom -Surname $l.nom -DisplayName $nomAffiche `
                -SamAccountName $login -UserPrincipalName "$login@$dns" -Path $ouUsers `
                -AccountPassword $mdp -Enabled $true -ChangePasswordAtLogon $true
        }
        $crees++
    }

    # niveaux cumulatifs : un admin est aussi professeur ; un groupe par niveau atteint
    if (-not $Simulation) {
        $cibles = @($groupes[$niveau])
        if ($niveau -eq 3) { $cibles += $groupes[2] }
        foreach ($g in $cibles) { Add-ADGroupMember -Identity $g -Members $login -ErrorAction SilentlyContinue }
    }
}

Write-Host ""
Write-Host "Terminé : $crees créé(s), $existants déjà existant(s)$(if ($Simulation) { ' (SIMULATION, rien n''a été écrit)' })."
