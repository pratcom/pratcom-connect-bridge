<?php

namespace Pratcom\Connect\Bridge\Admin;

use Pratcom\Connect\Bridge\Langues;
use Pratcom\Connect\Bridge\Hotes;
use Pratcom\Connect\Bridge\Plugin;
use Pratcom\Connect\Bridge\ApiKeyStore;
use Pratcom\Connect\Bridge\Admin\Tabs\AbstractTab;
use Pratcom\Connect\Bridge\Admin\Tabs\AppearanceTab;
use Pratcom\Connect\Bridge\Admin\Tabs\ChatTab;
use Pratcom\Connect\Bridge\Admin\Tabs\ConnectionTab;
use Pratcom\Connect\Bridge\Admin\Tabs\DashboardTab;
use Pratcom\Connect\Bridge\Admin\Tabs\FormsTab;
use Pratcom\Connect\Bridge\Admin\Tabs\HelpTab;
use Pratcom\Connect\Bridge\Admin\Tabs\JobsTab;
use Pratcom\Connect\Bridge\Admin\Tabs\ModulesTab;
use Pratcom\Connect\Bridge\Admin\Tabs\PrivacyTab;

/**
 * Shell admin mince : menu, chrome (header / sidebar / notices) et dispatch
 * vers les classes d'onglet (src/Admin/Tabs/*). Aucune logique metier ici.
 *
 * Propriete : chantier Plugin .org. Le CONTENU des onglets appartient aux
 * chantiers respectifs (Apparence = Privacy, Formulaires = Forms, Chat =
 * Chatbot). Refactor O0 - remplace le monolithe SettingsPage.php.
 */
class AdminShell
{
    public const SLUG = 'pratcom-connect';

    /** @var array<string, AbstractTab> Onglets indexes par slug ; l'ordre = la sidebar. */
    private array $tabs = [];

    public function __construct()
    {
        foreach ($this->make_tabs() as $tab) {
            $this->tabs[$tab->slug()] = $tab;
            $tab->register();
        }

        add_action('admin_menu', [$this, 'register_menu']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_assets']);
    }

    /** @return AbstractTab[] */
    private function make_tabs(): array
    {
        return [
            new DashboardTab(),
            new PrivacyTab(),
            new ModulesTab(),
            new AppearanceTab(),
            new FormsTab(),
            new JobsTab(),
            new ChatTab(),
            new ConnectionTab(),
            new HelpTab(),
        ];
    }

    /**
     * Langue servie correspondant a la locale admin, sinon defaut de l'espace.
     * Utilise pour aiguiller les liens
     * marketing vers la bonne variante linguistique du site Pratcom.
     */
    public static function admin_lang(): string
    {
        $locale = function_exists('get_user_locale') ? get_user_locale() : determine_locale();
        return Langues::depuis_locale((string) $locale);
    }

    /**
     * Construit une URL vers le site marketing Pratcom Connect, dans la langue
     * de l'admin. FR : https://pratcom.net/connect/<path>, EN :
     * https://pratcom.net/en/connect/<path>. Le segment $path peut etre vide
     * (page modules/prix) ou une ancre (ex. '#chat').
     */
    public static function marketing_url(string $path = ''): string
    {
        $base = self::admin_lang() === 'en'
            ? 'https://pratcom.net/en/connect/'
            : 'https://pratcom.net/connect/';
        return $base . ltrim($path, '/');
    }

    public function register_menu(): void
    {
        add_menu_page(
            __('Pratcom Connect', 'pratcom-connect'),
            __('Pratcom Connect', 'pratcom-connect'),
            'manage_options',
            self::SLUG,
            [$this, 'render_current'],
            'dashicons-randomize',
            80
        );

        foreach ($this->tabs as $slug => $tab) {
            add_submenu_page(
                self::SLUG,
                $tab->label(),
                $tab->label(),
                'manage_options',
                $slug,
                [$this, 'render_current']
            );
        }
    }

    public function enqueue_assets(string $hook): void
    {
        if (strpos($hook, 'pratcom-connect') === false) return;

        wp_enqueue_style(
            'pratcom-connect-bridge-admin',
            PRATCOM_CONNECT_BRIDGE_URL . 'assets/css/admin.css',
            [],
            PRATCOM_CONNECT_BRIDGE_VERSION
        );

        // Styles additifs O2 (vitrine + onglet Formulaires), fichier separe
        // pour ne jamais reecrire admin.css au complet (lecon #4).
        wp_enqueue_style(
            'pratcom-connect-bridge-admin-o2',
            PRATCOM_CONNECT_BRIDGE_URL . 'assets/css/admin-o2.css',
            ['pratcom-connect-bridge-admin'],
            PRATCOM_CONNECT_BRIDGE_VERSION
        );

        // Styles additifs O5 (iframes mirror sessions), fichier separe (lecon #4).
        wp_enqueue_style(
            'pratcom-connect-bridge-admin-o5',
            PRATCOM_CONNECT_BRIDGE_URL . 'assets/css/admin-o5.css',
            ['pratcom-connect-bridge-admin'],
            PRATCOM_CONNECT_BRIDGE_VERSION
        );

        // JS additif O5b : états de chargement UX (spinner anti double-clic).
        wp_enqueue_script(
            'pratcom-connect-bridge-admin-feedback',
            PRATCOM_CONNECT_BRIDGE_URL . 'assets/js/admin-feedback.js',
            [],
            PRATCOM_CONNECT_BRIDGE_VERSION,
            true // footer
        );
        wp_localize_script(
            'pratcom-connect-bridge-admin-feedback',
            'pratcomFeedback',
            ['processing' => __('Traitement…', 'pratcom-connect')]
        );

        // Coquille iframe integree (canal PREMIUM uniquement) : recepteur du
        // contrat postMessage 'resize'/'changed' emis par les pages embed du
        // service. JAMAIS charge sur le canal .org (qui n'affiche aucune iframe :
        // OrgManagePanel + liens sortants). Garde dure : === 'premium'.
        if (PRATCOM_CONNECT_BRIDGE_CHANNEL === 'premium') {
            wp_enqueue_script(
                'pratcom-connect-bridge-admin-o5',
                PRATCOM_CONNECT_BRIDGE_URL . 'assets/js/admin-o5.js',
                [],
                PRATCOM_CONNECT_BRIDGE_VERSION,
                true // footer
            );
            wp_localize_script(
                'pratcom-connect-bridge-admin-o5',
                'pratcomEmbed',
                ['origins' => self::embed_origins()]
            );
        }
    }

    /**
     * Origines autorisees pour la validation postMessage cote recepteur.
     * Derivees des hotes de service (Hotes : role `app` +
     * hote de l'API), les iframes d'embed sont servies depuis ces hotes.
     *
     * @return array<int, string> bases app et api (Hotes)
     */
    private static function embed_origins(): array
    {
        $origins = [];
        foreach ([Hotes::base('app'), Hotes::base('api')] as $url) {
            $scheme = wp_parse_url($url, PHP_URL_SCHEME);
            $host   = wp_parse_url($url, PHP_URL_HOST);
            if ($scheme && $host) {
                $origin = $scheme . '://' . $host;
                if (!in_array($origin, $origins, true)) {
                    $origins[] = $origin;
                }
            }
        }
        return $origins;
    }

    /** Callback unique de rendu : resout l'onglet courant puis rend le chrome. */
    public function render_current(): void
    {
        if (!current_user_can('manage_options')) return;

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- lecture seule du slug d'onglet pour l'affichage.
        $slug = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : self::SLUG;
        $tab = $this->tabs[$slug] ?? $this->tabs[self::SLUG];

        $this->render_chrome($tab);
    }

    private function render_chrome(AbstractTab $current): void
    {
        $status = get_option(Plugin::OPTION_STATUS, 'disconnected');
        $logo_url = PRATCOM_CONNECT_BRIDGE_URL . 'assets/img/logo-pratcom-connect.svg';

        $status_labels = [
            'connected' => __('Connecté', 'pratcom-connect'),
            'disconnected' => __('Non connecté', 'pratcom-connect'),
            'error' => __('Erreur', 'pratcom-connect'),
            'revoked' => __('Clé révoquée', 'pratcom-connect'),
        ];
        ?>
        <div class="wrap pc-admin-wrap">
            <header class="pc-header">
                <img src="<?php echo esc_url($logo_url); ?>" alt="Pratcom Connect" class="pc-header__logo" />
                <span class="pc-header__version">v<?php echo esc_html(PRATCOM_CONNECT_BRIDGE_VERSION); ?></span>
                <span class="pc-header__status pc-header__status--<?php echo esc_attr($status); ?>">
                    <?php echo esc_html($status_labels[$status] ?? ucfirst($status)); ?>
                </span>
            </header>

            <div class="pc-body">
                <nav class="pc-sidebar">
                    <ul class="pc-sidebar__nav">
                        <?php foreach ($this->tabs as $slug => $tab): ?>
                            <li class="pc-sidebar__item">
                                <a href="<?php echo esc_url(admin_url('admin.php?page=' . $slug)); ?>"
                                   class="pc-sidebar__link <?php echo $slug === $current->slug() ? 'is-active' : ''; ?>">
                                    <span class="dashicons dashicons-<?php echo esc_attr($tab->icon()); ?>"></span>
                                    <span><?php echo esc_html($tab->label()); ?></span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </nav>

                <main class="pc-content">
                    <?php $this->render_notices(); ?>
                    <?php $current->render(); ?>
                </main>
            </div>
        </div>
        <?php
    }

    private function render_notices(): void
    {
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- lecture seule de parametres de notice (affichage).
        $notice = isset($_GET['pratcom_notice']) ? sanitize_key(wp_unslash($_GET['pratcom_notice'])) : '';
        $msg = isset($_GET['pratcom_msg']) ? sanitize_text_field(wp_unslash($_GET['pratcom_msg'])) : '';
        $msg = ApiKeyStore::redact($msg);
        // phpcs:enable WordPress.Security.NonceVerification.Recommended
        if (!$notice) return;

        $map = [
            'connected'    => ['success', __('Connecté avec succès.', 'pratcom-connect')],
            'disconnected' => ['info', __('Plugin déconnecté. La clé API a été retirée localement.', 'pratcom-connect')],
            'checked'      => [
                'success',
                sprintf(
                    /* translators: %s: connection status returned by the API. */
                    __('Vérification effectuée. Statut : %s', 'pratcom-connect'),
                    $msg
                ),
            ],
            'theme_saved'  => ['success', __('Couleurs enregistrées et synchronisées.', 'pratcom-connect')],
            'forms_refreshed' => ['success', __('Liste des formulaires actualisée.', 'pratcom-connect')],
            'error'        => [
                'error',
                sprintf(
                    /* translators: %s: error message. */
                    __('Erreur : %s', 'pratcom-connect'),
                    $msg
                ),
            ],
        ];
        if (!isset($map[$notice])) return;
        [$type, $text] = $map[$notice];
        ?>
        <div class="pc-notice pc-notice--<?php echo esc_attr($type); ?>"><?php echo esc_html($text); ?></div>
        <?php
    }

    /** Redirige vers un onglet avec une notice. Utilise par les onglets. */
    public static function redirect_with_notice(string $page_slug, string $notice, string $msg): void
    {
        $url = add_query_arg([
            'page'           => $page_slug,
            'pratcom_notice' => $notice,
            'pratcom_msg'    => ApiKeyStore::redact($msg),
        ], admin_url('admin.php'));
        wp_safe_redirect($url);
        exit;
    }
}
