<?php

namespace Pratcom\Connect\Bridge\Privacy;

use Pratcom\Connect\Bridge\Langues;
use Pratcom\Connect\Bridge\FeaturePacks;
use Pratcom\Connect\Bridge\Plugin;
use Pratcom\Connect\Bridge\Suspension;

/**
 * Bannière Privacy Free, mode 100 % LOCAL (spec .org §1/§4, O3).
 *
 * Enqueue privacy.js en mode local (data-mode="local") avec une config
 * inline construite depuis les presets sélectionnés : aucune requête vers
 * Pratcom en runtime. Les consentements sont POSTés au REST local
 * (LocalRegistry). Nécessite privacy.js >= v0.4 (mode local, PR
 * connect-chat jumelle).
 *
 * Actif seulement si : option activée ET pas déjà en tier Connect (le
 * Loader connecté charge déjà la bannière via loader.js, jamais les deux).
 */
class FreeBanner
{
    public const OPTION_ENABLED = 'pratcom_connect_privacy_free_enabled';
    public const OPTION_BADGE_ENABLED = 'pratcom_connect_privacy_free_badge';
    public const HANDLE = 'pratcom-connect-privacy-free';

    /** Catégorie « Analytiques » d'un site sans les statistiques de Connect. */
    private const TEXTE_STATISTIQUES = [
        'fr' => 'Nous aident à comprendre comment le site est utilisé afin de l’améliorer. Données agrégées.',
        'en' => 'Help us understand how the site is used so we can improve it. Aggregated data.',
        'es' => 'Nos ayudan a comprender cómo se utiliza el sitio para mejorarlo. Datos agregados.',
    ];

    public function __construct()
    {
        add_action('wp_enqueue_scripts', [$this, 'maybe_enqueue'], 1);
        // wp_head 1 : juste apres wp_enqueue_scripts, avant les autres balises.
        add_action('wp_head', [$this, 'imprimer'], 1);
    }

    public static function is_active(): bool
    {
        if (!get_option(self::OPTION_ENABLED)) {
            return false;
        }
        // Tier Connect : la bannière vient du loader connecté, pas du mode Free.
        // Si l'abonnement privacy est coupé, on RETOMBE sur la bannière Free :
        // sinon un site désabonné n'afficherait plus aucune bannière témoins.
        // Même chose pour un site SUSPENDU : le loader n'est plus inséré, la
        // bannière Connect ne vient donc plus.
        return !self::privacy_connect_servie();
    }

    /**
     * La bannière Privacy de Connect est-elle servie (par le loader) ?
     * Site connecté, pack `privacy` actif (FeaturePacks, source unique) et
     * site non suspendu (le loader n'est pas inséré quand il l'est).
     */
    public static function privacy_connect_servie(): bool
    {
        return Plugin::is_connected()
            && FeaturePacks::is_active('privacy')
            && !Suspension::est_suspendu();
    }

    /**
     * URL de privacy.js, asset LOCAL embarqué par défaut (chemin gratuit
     * WordPress.org : 0 script externe). Toujours filtrable via
     * `pratcom_connect_privacy_script_url` pour qu'un site avancé puisse
     * repasser sur le CDN (https://cdn.pratcom.net/privacy.js).
     */
    public static function script_url(): string
    {
        return (string) apply_filters(
            'pratcom_connect_privacy_script_url',
            plugins_url('assets/js/privacy.js', PRATCOM_CONNECT_BRIDGE_FILE)
        );
    }

    public function maybe_enqueue(): void
    {
        if (!self::is_active()) {
            return;
        }

        wp_enqueue_script(self::HANDLE, self::script_url(), [], PRATCOM_CONNECT_BRIDGE_VERSION, false);
        // Jamais `defer` ni `async` : une balise de mesure placee dans la page
        // s'executerait avant la banniere, et reposerait ses temoins apres un retrait.

        $policy = PolicyPage::status();
        $config = [
            'version'  => (int) get_option(LocalRegistry::OPTION_BANNER_VERSION, 1),
            'texts'    => (object) [], // défauts FR/EN de privacy.js
            'settings' => [
                'categories'      => ['statistics', 'marketing', 'preferences'],
                'reconsentMonths' => 12,
                'policyUrl'       => $policy['linked'] ? $policy['url'] : '',
                'defaultLang'     => Langues::depuis_locale(get_locale()),
            ],
            'theme'    => Plugin::get_theme() ?: null,
            'trackers' => Presets::trackers_for_banner(),
        ];

        // Langues que le site sert vraiment (FR/EN sans attribution).
        $config['settings']['langues'] = Langues::servies();

        // privacy.js décrit les statistiques détaillées de Connect (parcours
        // relié au dossier). Sans le loader de Connect, elles n'existent pas :
        // texte simple, et le oui donné sous ce texte ne les couvre pas.
        $statistiques_connect = Plugin::is_connected() && !Suspension::est_suspendu();
        if (!$statistiques_connect) {
            $config['texts'] = array_map(
                static fn(string $texte): array => ['categories' => ['statistics' => ['desc' => $texte]]],
                self::TEXTE_STATISTIQUES
            );
        }

        // Google Consent Mode v2 (Privacy v2), couplage local. Si activé, la
        // config locale porte consentModeV2 pour que privacy.js émette les
        // `consent update` ; le snippet inline ConsentMode pose le `default`
        // (avant GTM). Sans ce couplage, privacy.js n'émettrait aucun update.
        if (ConsentMode::is_enabled()) {
            $config['settings']['consentModeV2'] = true;
        }

        // Badge « Propulsé par Pratcom Connect » (spec Badge §5.4), affiché par
        // défaut, retirable via la case de l'onglet Confidentialité OU le filtre
        // pratcom_connect_branding (conformité guideline WP.org : retrait
        // documenté, voir readme « Attribution Notice »). privacy.js lit
        // config.showBadge.privacy (=== false pour masquer) et config.showBadge.url
        // (cible du lien du badge dans le chemin gratuit).
        $badge_enabled = get_option(self::OPTION_BADGE_ENABLED, '1') === '1';
        $show_badge = (bool) apply_filters('pratcom_connect_branding', $badge_enabled, 'privacy', null);
        // Lien du badge → page produit publique (filtrable, échappé).
        $badge_url = (string) apply_filters(
            'pratcom_connect_branding_url',
            'https://pratcom.net/connect/'
        );
        $config['showBadge'] = [
            'privacy' => $show_badge,
            'url'     => esc_url_raw($badge_url),
        ];

        $local = [
            'config'          => $config,
            'consentEndpoint' => rest_url('pratcom-connect/v1/consent'),
        ];
        if (!$statistiques_connect) {
            $local['revisionStatistiques'] = 1;
        }

        wp_add_inline_script(
            self::HANDLE,
            'window.__pratcomPrivacyLocal = ' . wp_json_encode($local) . ';',
            'before'
        );
        add_filter('script_loader_tag', [$this, 'filter_tag'], 10, 2);
    }

    /** Imprime privacy.js tout de suite ; WordPress ne le reimprime pas ensuite. */
    public function imprimer(): void
    {
        if (wp_script_is(self::HANDLE, 'enqueued')) {
            wp_print_scripts([self::HANDLE]);
        }
    }

    /** Ajoute data-mode="local" + data-client sur le tag de privacy.js. */
    public function filter_tag(string $tag, string $handle): string
    {
        if ($handle !== self::HANDLE || strpos($tag, 'data-mode=') !== false) {
            return $tag;
        }
        $site = sanitize_title((string) get_bloginfo('name'));
        return str_replace(
            ' src=',
            ' data-mode="local" data-client="' . esc_attr($site !== '' ? $site : 'local') . '" src=',
            $tag
        );
    }
}
