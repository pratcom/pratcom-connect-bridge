<?php

namespace Pratcom\Connect\Bridge\Privacy;

/**
 * Adresse du visiteur derrière un CDN ou un mandataire (I-27, F47).
 *
 * Derrière un mandataire, REMOTE_ADDR est l'adresse du mandataire : tous les
 * visiteurs la partagent. L'en-tête X-Forwarded-For porte la vraie adresse,
 * mais n'importe quel client peut l'écrire. Règle :
 *
 * - il n'est lu que si REMOTE_ADDR est un mandataire de confiance : réseau
 *   privé ou local (mandataire de l'hébergeur), Cloudflare, ou plage ajoutée
 *   par le filtre `pratcom_connect_registre_mandataires` ;
 * - il est lu de droite à gauche, en sautant les mandataires de confiance :
 *   la première autre adresse est celle que le dernier mandataire a vue. Ce
 *   que le visiteur a écrit lui-même est plus à gauche, donc jamais retenu ;
 * - sinon l'adresse reste REMOTE_ADDR, et `partagee` dit si plusieurs
 *   visiteurs peuvent se trouver derrière.
 */
class AdresseVisiteur
{
    /** Réseaux privés, locaux et de liaison : mandataire sur la même infrastructure. */
    private const RESEAUX_LOCAUX = [
        '127.0.0.0/8', '10.0.0.0/8', '172.16.0.0/12', '192.168.0.0/16', '169.254.0.0/16',
        '100.64.0.0/10', '::1/128', 'fc00::/7', 'fe80::/10',
    ];

    /**
     * Plages publiées par Cloudflare (https://www.cloudflare.com/ips/, lues le
     * 24/12/2026). Une plage neuve absente d'ici n'est pas une panne : son
     * adresse est alors traitée comme partagée.
     */
    private const CLOUDFLARE = [
        '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22',
        '141.101.64.0/18', '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20',
        '197.234.240.0/22', '198.41.128.0/17', '162.158.0.0/15', '104.16.0.0/13',
        '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
        '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32',
        '2405:8100::/32', '2a06:98c0::/29', '2c0f:f248::/32',
    ];

    /** En-têtes qui trahissent un mandataire (présence seulement, jamais crus). */
    private const TRACES = [
        'HTTP_X_FORWARDED_FOR', 'HTTP_FORWARDED', 'HTTP_VIA', 'HTTP_X_REAL_IP', 'HTTP_CF_CONNECTING_IP',
    ];

    /** Maillons lus au plus dans X-Forwarded-For, depuis la droite. */
    private const MAILLONS_MAX = 10;

    /**
     * @param array<string, mixed> $serveur $_SERVER, déjà passé par wp_unslash()
     * @return array{ip: string, partagee: bool} ip : '' si REMOTE_ADDR est absent ou invalide
     */
    public static function lire(array $serveur): array
    {
        $directe = self::normaliser($serveur['REMOTE_ADDR'] ?? '');
        if ($directe === '') {
            return ['ip' => '', 'partagee' => true];
        }

        $mandataires = self::mandataires();
        if (!self::dans($directe, $mandataires)) {
            $trace = false;
            foreach (self::TRACES as $entete) {
                $trace = $trace || !empty($serveur[$entete]);
            }
            return ['ip' => $directe, 'partagee' => $trace];
        }

        $chaine = $serveur['HTTP_X_FORWARDED_FOR'] ?? '';
        $maillons = is_string($chaine) ? array_reverse(explode(',', $chaine)) : [];
        foreach (array_slice($maillons, 0, self::MAILLONS_MAX) as $maillon) {
            $ip = self::normaliser($maillon);
            if ($ip === '') {
                break; // maillon illisible : rien de ce qui est plus à gauche n'est sûr.
            }
            if (!self::dans($ip, $mandataires)) {
                return ['ip' => $ip, 'partagee' => false];
            }
        }
        return ['ip' => $directe, 'partagee' => true];
    }

    /**
     * Ce qui compte comme un même visiteur pour une limite de débit : l'adresse
     * en IPv4, le bloc /64 en IPv6 (un abonné y change d'adresse à volonté).
     */
    public static function groupe(string $ip): string
    {
        $bin = $ip === '' ? false : inet_pton($ip);
        if ($bin === false || strlen($bin) !== 16) {
            return $ip;
        }
        return inet_ntop(substr($bin, 0, 8) . str_repeat("\0", 8)) . '/64';
    }

    /**
     * Adresse canonique, ou '' si ce n'en est pas une. Accepte un port
     * (`192.0.2.1:443`, `[2001:db8::1]:443`) et ramène une IPv4 écrite en IPv6
     * (`::ffff:192.0.2.1`) à sa forme IPv4.
     *
     * @param mixed $valeur
     */
    public static function normaliser($valeur): string
    {
        if (!is_string($valeur)) {
            return '';
        }
        $v = trim($valeur);
        if (preg_match('/^\[([0-9a-f:.]+)\](?::\d+)?$/i', $v, $m) || preg_match('/^(\d+\.\d+\.\d+\.\d+):\d+$/', $v, $m)) {
            $v = $m[1];
        }
        if (filter_var($v, FILTER_VALIDATE_IP) === false) {
            return '';
        }
        $bin = (string) inet_pton($v);
        if (strlen($bin) === 16 && strncmp($bin, str_repeat("\0", 10) . "\xff\xff", 12) === 0) {
            $bin = substr($bin, 12);
        }
        return (string) inet_ntop($bin);
    }

    /** @return array<int, mixed> plages CIDR ou adresses seules */
    private static function mandataires(): array
    {
        $ajout = apply_filters('pratcom_connect_registre_mandataires', []);
        return array_merge(self::RESEAUX_LOCAUX, self::CLOUDFLARE, is_array($ajout) ? array_values($ajout) : []);
    }

    /** @param array<int, mixed> $plages une plage mal écrite est ignorée */
    private static function dans(string $ip, array $plages): bool
    {
        $bin = (string) inet_pton($ip);
        foreach ($plages as $plage) {
            if (!is_string($plage)) {
                continue;
            }
            $parts = explode('/', trim($plage), 2);
            $reseau = self::normaliser($parts[0]);
            if ($reseau === '') {
                continue;
            }
            $base = (string) inet_pton($reseau);
            $max = strlen($base) * 8;
            $bits = $parts[1] ?? (string) $max;
            if (strlen($base) !== strlen($bin) || !ctype_digit($bits) || (int) $bits > $max) {
                continue;
            }
            $octets = intdiv((int) $bits, 8);
            $reste = (int) $bits % 8;
            if (strncmp($bin, $base, $octets) !== 0) {
                continue;
            }
            $masque = (0xff << (8 - $reste)) & 0xff;
            if ($reste === 0 || (ord($bin[$octets]) & $masque) === (ord($base[$octets]) & $masque)) {
                return true;
            }
        }
        return false;
    }
}
