<?php

namespace Pratcom\Connect\Bridge\Privacy;

use Pratcom\Connect\Bridge\Langues;
use Pratcom\Connect\Bridge\Hotes;
use Pratcom\Connect\Bridge\FeaturePacks;
use Pratcom\Connect\Bridge\Plugin;

/**
 * Declaration de temoins autonome, style Cookiebot, shortcode
 * [pratcom_cookie_declaration lang="" heading="none"] (Privacy Free, spec legal pages org).
 *
 * Rend des CARTES GROUPEES PAR CATEGORIE (necessaires, preferences,
 * fonctionnels, statistiques, marketing) : chaque categorie a un en-tete +
 * une courte description, puis une grille de cartes (CookieCards) Nom ·
 * Fournisseur · Finalite · Duree, le tout bilingue (fr/en). La categorie « non classes » n'est JAMAIS
 * rendue sur la page publique (cf. grouped_rows_public) ; elle reste visible
 * cote admin pour classement.
 *
 * SOURCE des lignes = CookieScan::grouped_rows_public() : fusion dedupliquee
 * des presets selectionnes + liste manuelle (LocalPolicy::OPTION_COOKIES) +
 * noms detectes par le mini-scan local, sans la categorie non classee. Point
 * unique de fusion partage avec le tableau integre a la politique.
 *
 * LOCAL-FIRST (miroir de PolicyShortcode) : si le site est connecte ET que le
 * pack privacy est actif, on PEUT tenter le fragment serveur ; sinon (et par
 * defaut en gratuit) rendu 100 % local, zero appel serveur (exigence WP.org).
 *
 * Attribut heading="none|h1|h2" (defaut « none ») : aligne sur PolicyShortcode :
 * normalise le premier <h1> du fragment pour eviter un double <h1> avec le
 * titre de page du theme (cf. PolicyHeading). Le rendu LOCAL utilise deja un
 * <h2> pour son titre ; l'attribut agit surtout sur un fragment serveur qui
 * emettrait un <h1>.
 *
 * Zone chantier Privacy. Ne touche pas le shell admin ni le canal connecte.
 */
class CookieDeclaration
{
    private const TRANSIENT_PREFIX = 'pratcom_cookiedecl_html_';
    private const CACHE_TTL = HOUR_IN_SECONDS;

    public function __construct()
    {
        add_shortcode('pratcom_cookie_declaration', [$this, 'render']);
    }

    private function privacy_pack_active(): bool
    {
        return FeaturePacks::is_active('privacy');
    }

    /**
     * @param array<string, string>|string $atts
     */
    public function render($atts): string
    {
        $atts = shortcode_atts(['lang' => '', 'heading' => PolicyHeading::DEFAULT_MODE, 'appearance' => 'auto'], $atts, 'pratcom_cookie_declaration');

        $requested = PolicyLanguage::resolve((string) $atts['lang'], determine_locale());
        $lang = PolicyLanguage::render_language($requested);
        $notice = PolicyLanguage::fallback_notice($requested, $lang);

        $heading = PolicyHeading::sanitize_mode($atts['heading']);
        $appearance = CookieCards::sanitize_mode($atts['appearance']);

        // Connecte, le serveur fait foi : une langue qu'il ne publie pas (es)
        // montre l'original qu'il publie, comme la page de la langue originale.
        if (Plugin::is_connected() && $this->privacy_pack_active()) {
            $server_lang = PolicyLanguage::server_language($lang);
            $html = $this->fetch_remote($server_lang);
            if ($html !== null) {
                return PolicyLanguage::fallback_notice($requested, $server_lang) . PolicyHeading::apply($html, $heading);
            }
        }

        return $notice . PolicyHeading::apply(self::render_local($lang, $appearance), $heading);
    }

    /**
     * Rendu LOCAL de la declaration complete (titre + intro + tableaux par
     * categorie + note de mise a jour). Aucun appel serveur. Seules les
     * categories CLASSEES sont affichees (pas de « non classes » en public).
     */
    public static function render_local(string $lang, string $appearance = 'auto'): string
    {
        $lang = Langues::normaliser($lang, code_exact: true, inclure_inactives: true);
        $groups = CookieScan::grouped_rows_public($lang);

        $titles = ['fr' => 'Déclaration relative aux témoins', 'en' => 'Cookie Declaration', 'es' => 'Declaración de cookies'];
        $intros = [
            'fr' => 'Cette déclaration présente les témoins (cookies) et technologies similaires utilisés sur ce site, regroupés par catégorie. Les témoins non nécessaires sont bloqués tant que vous n\'avez pas donné votre consentement au moyen de la fenêtre de gestion des témoins.',
            'en' => 'This declaration lists the cookies and similar technologies used on this website, grouped by category. Non-necessary cookies are blocked until you give your consent through the cookie management window.',
            'es' => 'Esta declaración presenta las cookies y tecnologías similares utilizadas en este sitio, agrupadas por categoría. Las cookies no necesarias se bloquean hasta que usted dé su consentimiento mediante la ventana de gestión de cookies.',
        ];
        $updated_labels = ['fr' => 'Dernière mise à jour : ', 'en' => 'Last updated: ', 'es' => 'Última actualización: '];
        $title = $titles[$lang];
        $intro = $intros[$lang];
        $updated = $updated_labels[$lang] . date_i18n(PolicyLanguage::date_format($lang));

        $out  = '<div class="pratcom-cookie-declaration" lang="' . esc_attr($lang) . '">';
        $out .= PolicyLanguage::notice($lang, 'cookie');
        $out .= '<h2 class="pratcom-cookiedecl-title">' . esc_html($title) . '</h2>';
        $out .= '<p class="pratcom-cookiedecl-intro">' . esc_html($intro) . '</p>';

        if (!count($groups)) {
            $empty_labels = [
                'fr' => 'Aucun témoin n\'a encore été déclaré. Sélectionnez les presets correspondant aux outils que vous utilisez, ou ajoutez-les manuellement, depuis les réglages de confidentialité Pratcom Connect.',
                'en' => 'No cookies have been declared yet. Select the presets matching the tools you use, or add them manually, from the Pratcom Connect privacy settings.',
                'es' => 'Aún no se ha declarado ninguna cookie. Seleccione los ajustes predefinidos que correspondan a las herramientas que utiliza o agregue las cookies manualmente desde los ajustes de privacidad de Pratcom Connect.',
            ];
            $empty = $empty_labels[$lang];
            $out .= '<p class="pratcom-cookiedecl-empty"><em>' . esc_html($empty) . '</em></p>';
            $out .= '</div>';
            return $out;
        }

        $out .= self::render_groups($groups, $lang, $appearance);
        $out .= '<p class="pratcom-cookiedecl-updated"><small><em>' . esc_html($updated) . '</em></small></p>';
        $out .= '</div>';
        return $out;
    }

    /**
     * Rend les sections par categorie (en-tete + description + tableau).
     * Reutilisable : meme balisage que le tableau integre a la politique.
     *
     * @param array<string, array<int, array{name:string, provider:string, purpose:string, expiry:string, category:string}>> $groups
     */
    public static function render_groups(array $groups, string $lang, string $appearance = 'auto'): string
    {
        $lang = Langues::normaliser($lang, code_exact: true, inclure_inactives: true);
        $labels = self::category_labels($lang);
        $descs  = self::category_descriptions($lang);

        $out = '';
        foreach ($groups as $cat => $list) {
            if (!is_array($list) || !count($list)) {
                continue;
            }
            $label = $labels[$cat] ?? ucfirst((string) $cat);
            $desc  = $descs[$cat] ?? '';

            $out .= '<section class="pratcom-cookiedecl-group pratcom-cookiedecl-group--' . esc_attr((string) $cat) . '">';
            $out .= '<h3 class="pratcom-cookiedecl-cat">' . esc_html($label) . '</h3>';
            if ($desc !== '') {
                $out .= '<p class="pratcom-cookiedecl-catdesc">' . esc_html($desc) . '</p>';
            }
            $out .= CookieCards::render($list, $lang, $appearance, false);
            $out .= '</section>';
        }
        return $out;
    }

    /** Libelles locaux de la traduction de courtoisie, sans modifier le scan. */
    public static function category_labels(string $lang): array
    {
        $translations = [
            'es' => [
                'necessary' => 'Estrictamente necesarias',
                'preferences' => 'Preferencias',
                'functional' => 'Funcionales',
                'statistics' => 'Estadísticas',
                'marketing' => 'Marketing',
                'unclassified' => 'Sin clasificar',
            ],
        ];
        return $translations[$lang] ?? CookieScan::category_label($lang);
    }

    private static function category_descriptions(string $lang): array
    {
        $translations = [
            'es' => [
                'necessary' => 'Estas cookies son indispensables para el funcionamiento del sitio y no se pueden desactivar. Generalmente se instalan en respuesta a sus acciones (inicio de sesión, llenado de un formulario).',
                'preferences' => 'Estas cookies permiten que el sitio recuerde sus elecciones (como su idioma) para ofrecerle una experiencia más personalizada.',
                'functional' => 'Estas cookies activan funciones adicionales, como el chat en vivo o el contenido integrado. Pueden ser instaladas por nosotros o por proveedores terceros.',
                'statistics' => 'Estas cookies nos ayudan a comprender cómo los visitantes utilizan el sitio al recopilar información de forma anónima para mejorarlo.',
                'marketing' => 'Estas cookies sirven para seguir a los visitantes de un sitio a otro con el fin de mostrar publicidad pertinente y atractiva.',
                'unclassified' => 'Estas cookies se han detectado en el sitio, pero aún no se han clasificado en una categoría.',
            ],
        ];
        return $translations[$lang] ?? CookieScan::category_description($lang);
    }

    /** Base des endpoints publics Privacy (alignee sur PolicyShortcode). */
    public static function endpoint_base(): string
    {
        return (string) apply_filters(
            'pratcom_connect_policy_base_url',
            Hotes::base('chat')
        );
    }

    /** Fragment HTML du serveur, cache transient 1 h. null = indisponible. */
    private function fetch_remote(string $lang): ?string
    {
        $slug = (string) get_option(Plugin::OPTION_WORKSPACE_SLUG, '');
        if ($slug === '') {
            return null;
        }

        $key = self::TRANSIENT_PREFIX . md5($slug . '|' . $lang . '|' . PRATCOM_CONNECT_BRIDGE_VERSION);
        $cached = get_transient($key);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $url = self::endpoint_base()
            . '/api/privacy/' . rawurlencode($slug)
            . '/cookies?lang=' . rawurlencode($lang) . '&format=html';
        $response = wp_remote_get($url, [
            'timeout'    => 8,
            'headers'    => ['Accept' => 'text/html'],
            'user-agent' => 'PratcomConnectBridge/' . PRATCOM_CONNECT_BRIDGE_VERSION . ' (+' . Hotes::base('app') . ')',
        ]);
        if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
            return null;
        }

        $body = (string) wp_remote_retrieve_body($response);
        if ($body === '') {
            return null;
        }

        // Un CDN devant le serveur peut injecter un script anti-bot et masquer
        // les courriels : wp_kses_post en garderait le texte. On nettoie
        // d'abord (FragmentDistant), puis on assainit (défense en profondeur ;
        // wp_kses_post conserve sections/titres/tableaux).
        $body = FragmentDistant::nettoyer($body);
        if ($body === '') {
            return null;
        }
        $html = wp_kses_post($body);
        set_transient($key, $html, self::CACHE_TTL);
        return $html;
    }
}
