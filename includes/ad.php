<?php
/**
 * Authentification sur l'Active Directory (LDAP).
 *
 * ad_authenticate() :
 *   - retourne null si l'identifiant ou le mot de passe est refusé ;
 *   - retourne ['login', 'nom', 'prenom', 'groupes'] si l'utilisateur est authentifié ;
 *   - lève une exception si l'AD est injoignable ou mal configuré.
 *
 * Seuls les groupes DIRECTS de l'utilisateur (attribut memberOf) sont lus :
 * il faut donc ajouter l'utilisateur lui-même au groupe BTSInventory-xxx.
 */
function ad_authenticate(string $login, string $password): ?array
{
    $c = config()['ad'];

    if (!function_exists('ldap_connect')) {
        throw new RuntimeException('Extension PHP « ldap » non activée (voir docs/GUIDE_ACTIVE_DIRECTORY.md).');
    }
    // Un mot de passe vide ferait un « bind anonyme » accepté par certains serveurs : on le refuse d'emblée.
    if ($password === '' || !preg_match('/^[A-Za-z0-9._-]{1,64}$/', $login)) {
        return null;
    }

    $conn = ldap_connect($c['uri']);
    if ($conn === false) {
        throw new RuntimeException('URI LDAP invalide : ' . $c['uri']);
    }
    ldap_set_option($conn, LDAP_OPT_PROTOCOL_VERSION, 3);
    ldap_set_option($conn, LDAP_OPT_REFERRALS, 0);          // indispensable avec un AD
    ldap_set_option($conn, LDAP_OPT_NETWORK_TIMEOUT, 5);
    if (!empty($c['start_tls']) && !@ldap_start_tls($conn)) {
        throw new RuntimeException('StartTLS impossible : ' . ldap_error($conn));
    }

    // Authentification : l'AD accepte le format utilisateur@domaine (UPN)
    if (!@ldap_bind($conn, $login . '@' . $c['domain'], $password)) {
        $errno = ldap_errno($conn);
        ldap_close($conn);
        if ($errno === 49) {                                  // 49 = identifiants invalides
            return null;
        }
        throw new RuntimeException('Connexion à l’AD impossible (code ' . $errno . ')');
    }

    // Lecture du nom, du prénom et des groupes de l'utilisateur
    $filter = '(&(objectClass=user)(objectCategory=person)(sAMAccountName=' . ldap_escape($login, '', LDAP_ESCAPE_FILTER) . '))';
    $search = @ldap_search($conn, $c['base_dn'], $filter, ['sAMAccountName', 'givenName', 'sn', 'memberOf']);
    $entries = $search ? ldap_get_entries($conn, $search) : ['count' => 0];
    ldap_close($conn);

    if (($entries['count'] ?? 0) < 1) {
        throw new RuntimeException('Utilisateur authentifié mais introuvable sous ' . $c['base_dn']);
    }
    $e = $entries[0];

    $groupes = [];
    foreach (($e['memberof'] ?? []) as $k => $dn) {
        if ($k === 'count') {
            continue;
        }
        // "CN=BTSInventory-Eleves,OU=Groupes,DC=inf3,DC=local" -> "BTSInventory-Eleves"
        if (preg_match('/^CN=((?:\\\\.|[^,\\\\])+)/i', $dn, $m)) {
            $groupes[] = preg_replace('/\\\\(.)/', '$1', $m[1]);
        }
    }

    return [
        'login'   => strtolower($e['samaccountname'][0] ?? $login),
        'prenom'  => $e['givenname'][0] ?? '',
        'nom'     => $e['sn'][0] ?? '',
        'groupes' => $groupes,
    ];
}
