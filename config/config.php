<?php
/**
 * Configuration de l'application BTSInventory.
 * Adapter ces valeurs à votre environnement (XAMPP, VM, hébergeur…).
 */
return [
    'app_name' => 'BTSInventory',

    /*
     * Mode d'authentification :
     *   'local' : comptes de démonstration de la table utilisateurs (développement, avant l'AD)
     *   'ldap'  : authentification sur l'Active Directory (production / VM du projet)
     */
    'auth_mode' => 'local',

    /* Paramètres de l'Active Directory (utilisés seulement si auth_mode = 'ldap') */
    'ad' => [
        'uri'       => 'ldap://192.168.50.10',  // IP ou nom du contrôleur de domaine ; ldaps://… recommandé hors réseau de test
        'start_tls' => false,                   // true pour chiffrer une connexion ldap:// (certificat du DC requis)
        'domain'    => 'inf3.local',            // suffixe UPN : l'utilisateur se connecte avec login@inf3.local
        'base_dn'   => 'DC=inf3,DC=local',
        // Le niveau d'accès vient de l'appartenance à ces groupes AD (le plus élevé l'emporte)
        'groupes'   => [
            'admin' => 'BTSInventory-Admins',   // niveau 3
            'prof'  => 'BTSInventory-Profs',    // niveau 2
            'eleve' => 'BTSInventory-Eleves',   // niveau 1
        ],
    ],

    /*
     * Reconnaissance du poste d'un élève : par adresse IP du client, puis par nom d'hôte (DNS inverse).
     * 'poste_force' : nom d'une machine (ex. 'inf3-01') à utiliser si rien n'est reconnu.
     * Réservé au développement sur un seul PC (XAMPP) : laisser null en production.
     */
    'poste_force' => null,

    'db' => [
        'host'    => 'localhost',
        'name'    => 'parc_info',
        'user'    => 'adminer',   // en production : un utilisateur dédié, jamais root
        'pass'    => 'Admin123',
        'charset' => 'utf8mb4',
    ],
];
