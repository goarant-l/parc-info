<?php
/**
 * Reconnaissance du poste depuis lequel l'utilisateur consulte le site.
 * Un élève ne voit QUE ce poste (fiche + signalement de panne).
 *
 * Ordre de recherche dans l'inventaire :
 *   1. adresse IP du client = champ « ip » d'une machine
 *   2. nom d'hôte (DNS inverse) = champ « nom » d'une machine (domaine retiré)
 *   3. 'poste_force' de config.php (développement uniquement)
 *
 * REMARQUE : on se fie à REMOTE_ADDR (adresse vue par le serveur web). Derrière un
 * proxy inverse, cette adresse serait celle du proxy : il faudrait alors lire
 * X-Forwarded-For, uniquement si la requête vient d'un proxy de confiance.
 */
function client_ip(): string
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    return strpos($ip, '::ffff:') === 0 ? substr($ip, 7) : $ip;   // IPv4 encapsulée dans IPv6
}

function poste_courant(): ?array
{
    static $resolu = false, $poste = null;
    if ($resolu) {
        return $poste;
    }
    $resolu = true;
    $pdo = db();
    $ip = client_ip();

    if ($ip !== '') {
        $stmt = $pdo->prepare('SELECT * FROM machines WHERE ip = ? LIMIT 1');
        $stmt->execute([$ip]);
        $poste = $stmt->fetch() ?: null;

        if ($poste === null) {
            $hote = @gethostbyaddr($ip);
            if (is_string($hote) && $hote !== '' && $hote !== $ip) {
                $court = strtolower(explode('.', $hote)[0]);
                $stmt = $pdo->prepare('SELECT * FROM machines WHERE LOWER(nom) = ? LIMIT 1');
                $stmt->execute([$court]);
                $poste = $stmt->fetch() ?: null;
            }
        }
    }

    $force = config()['poste_force'] ?? null;
    if ($poste === null && is_string($force) && $force !== '') {
        $stmt = $pdo->prepare('SELECT * FROM machines WHERE LOWER(nom) = ? LIMIT 1');
        $stmt->execute([strtolower($force)]);
        $poste = $stmt->fetch() ?: null;
    }
    return $poste;
}
