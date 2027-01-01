<?php

namespace Pratcom\Connect\Bridge;

use Pratcom\Connect\Bridge\Http\ApiClient;

/**
 * Health check periodique via WP cron.
 *
 * - WP cron 'pratcom_connect_bridge_check' toutes les heures
 * - Re-fait handshake avec la cle stockee
 * - Si 401 (cle revoquee) : status -> 'revoked' + last_error stocke
 * - Sinon : refresh feature_packs + last_handshake, hotes (`hosts`),
 *   suspension, et reverification a `next_check_at` si elle tombe avant le
 *   prochain passage horaire (un seul handshake par heure)
 *
 * La connexion (ConnectionTab) applique la meme reponse par appliquer() :
 * un site suspendu qui se connecte ne sert rien, sans attendre le cron.
 */
class HealthCheck
{
    public const CRON_HOOK = 'pratcom_connect_bridge_check';

    public function __construct()
    {
        add_action(self::CRON_HOOK, [$this, 'run']);
    }

    /**
     * Programme le cron horaire s'il ne l'est pas. Premier passage dans la
     * minute par defaut (activation : le site est verifie des l'installation),
     * puis toutes les heures. La connexion passe HOUR_IN_SECONDS : son
     * handshake vient d'avoir lieu.
     */
    public static function schedule(int $premier = MINUTE_IN_SECONDS): void
    {
        if (!wp_next_scheduled(self::CRON_HOOK)) {
            wp_schedule_event(time() + $premier, 'hourly', self::CRON_HOOK);
        }
    }

    /**
     * Repousse le passage horaire d'une heure. Appele quand la reverification
     * a `next_check_at` fait un handshake : le cron horaire n'en refait pas
     * un dans la foulee.
     */
    public static function decaler(): void
    {
        $ts = wp_next_scheduled(self::CRON_HOOK);
        if (!$ts) {
            return;
        }
        wp_unschedule_event($ts, self::CRON_HOOK);
        wp_schedule_event(time() + HOUR_IN_SECONDS, 'hourly', self::CRON_HOOK);
    }

    /**
     * Applique une reponse de handshake reussie : modules, hotes, suspension
     * (et sa reverification), horodatage, statut.
     *
     * @param array<string, mixed> $res
     */
    public static function appliquer(array $res): void
    {
        $privacy_avant = FeaturePacks::is_active('privacy');
        update_option(Plugin::OPTION_FEATURE_PACKS, $res['feature_packs'] ?? []);
        Hotes::enregistrer($res['hosts'] ?? null);
        Suspension::enregistrer($res['suspension'] ?? null, $res['next_check_at'] ?? null);
        update_option(Plugin::OPTION_LAST_HANDSHAKE, current_time('mysql'));
        update_option(Plugin::OPTION_STATUS, 'connected');
        delete_option(Plugin::OPTION_LAST_ERROR);
        if (!$privacy_avant && FeaturePacks::is_active('privacy')) {
            Privacy\Acces::a_l_activation_du_module();
        }
    }

    /**
     * Retire le passage horaire ET la reverification de suspension (E-9) :
     * la desactivation n'appelle que cette methode.
     */
    public static function unschedule(): void
    {
        $ts = wp_next_scheduled(self::CRON_HOOK);
        if ($ts) {
            wp_unschedule_event($ts, self::CRON_HOOK);
        }
        Suspension::deprogrammer();
    }

    /** Message enregistre quand l'option existe mais ne se dechiffre plus. */
    public const ERREUR_CLE_ILLISIBLE = 'Cle Connect illisible : les sels WordPress ont change ou la base vient d\'un autre site. Saisir de nouveau la cle dans l\'onglet Compte.';

    /**
     * F16 : une option presente mais indechiffrable (rotation des sels, copie
     * de staging vers live) ne doit pas laisser `connected` : l'admin verrait
     * Connexion active sans cle utilisable. Le statut passe a `error` avec un
     * message qui demande une nouvelle saisie. Ecritures seulement au
     * changement. Rend true si la cle est illisible.
     */
    public static function signaler_cle_illisible(): bool
    {
        if (!ApiKeyStore::unreadable()) {
            return false;
        }
        if (get_option(Plugin::OPTION_STATUS) !== 'error') {
            update_option(Plugin::OPTION_STATUS, 'error');
        }
        if (get_option(Plugin::OPTION_LAST_ERROR) !== self::ERREUR_CLE_ILLISIBLE) {
            update_option(Plugin::OPTION_LAST_ERROR, self::ERREUR_CLE_ILLISIBLE);
        }
        return true;
    }

    /** I-25 : reseau (code 0), 429, 5xx, ou 2xx dont le corps n'est pas du JSON. */
    public static function echec_passager(int $http, string $err): bool
    {
        return $http === 0 || $http === 429 || $http >= 500 || $err === 'invalid_json';
    }

    /**
     * Execute le handshake et update le status local.
     * @return array{ok: bool, status: string, error?: string}
     */
    public function run(): array
    {
        $api_key = Plugin::get_api_key();
        if (!$api_key) {
            if (self::signaler_cle_illisible()) {
                return ['ok' => false, 'status' => 'error', 'error' => 'api_key_unreadable'];
            }
            return ['ok' => false, 'status' => 'disconnected', 'error' => 'no_api_key'];
        }

        $domain = wp_parse_url(home_url(), PHP_URL_HOST);
        $client = new ApiClient();
        $res = $client->handshake($api_key, $domain);

        if ($res['ok'] ?? false) {
            self::appliquer($res);
            return ['ok' => true, 'status' => 'connected'];
        }

        $http = (int) ($res['http_code'] ?? 0);
        $err = (string) ($res['error'] ?? 'http_error');

        // 401 = cle invalide ou revoquee
        if ($http === 401) {
            // E-9 : plus de reverification programmee pour une cle revoquee.
            Suspension::deprogrammer();
            update_option(Plugin::OPTION_STATUS, 'revoked');
            update_option(Plugin::OPTION_LAST_ERROR, 'Cle revoquee ou invalide. Contacter Pratcom Media pour une nouvelle cle.');
            return ['ok' => false, 'status' => 'revoked', 'error' => $err];
        }

        // I-25 : un echec passager (reseau, 429, 5xx, 2xx sans JSON) sur un
        // site connecte garde `connected` : sans cela is_connected() tombe,
        // Module::synchroniser_regles vide les regles et lance
        // flush_rewrite_rules, et les fiches d'offres passent en 404 jusqu'au
        // handshake suivant. Seule l'erreur est notee. Les autres 4xx
        // marquent le site en erreur, comme avant.
        if (self::echec_passager($http, $err) && get_option(Plugin::OPTION_STATUS) === 'connected') {
            update_option(Plugin::OPTION_LAST_ERROR, sprintf('%s (HTTP %s)', $err, $http));
            return ['ok' => false, 'status' => 'connected', 'error' => $err];
        }

        update_option(Plugin::OPTION_STATUS, 'error');
        update_option(Plugin::OPTION_LAST_ERROR, sprintf('%s (HTTP %s)', $err, $http));
        return ['ok' => false, 'status' => 'error', 'error' => $err];
    }
}
