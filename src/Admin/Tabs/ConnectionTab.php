<?php

namespace Pratcom\Connect\Bridge\Admin\Tabs;

use Pratcom\Connect\Bridge\Plugin;
use Pratcom\Connect\Bridge\ApiKeyStore;
use Pratcom\Connect\Bridge\Http\ApiClient;
use Pratcom\Connect\Bridge\HealthCheck;
use Pratcom\Connect\Bridge\Hotes;
use Pratcom\Connect\Bridge\Suspension;

/**
 * Onglet Connexion : liaison du site au workspace Pratcom Connect (cle pck_).
 * Contenu + handlers admin_post iso-fonctionnels au monolithe (O0).
 * Propriete : chantier Plugin .org.
 */
class ConnectionTab extends AbstractTab
{
    public const PAGE_SLUG = 'pratcom-connect-connection';

    private const NONCE_CONNECT = 'pratcom_connect_bridge_connect';
    private const NONCE_DISCONNECT = 'pratcom_connect_bridge_disconnect';
    private const NONCE_CHECK = 'pratcom_connect_bridge_check_now';

    public function slug(): string
    {
        return self::PAGE_SLUG;
    }

    public function label(): string
    {
        return __('Compte', 'pratcom-connect');
    }

    public function icon(): string
    {
        return 'admin-network';
    }

    public function register(): void
    {
        add_action('admin_post_pratcom_connect_bridge_connect', [$this, 'handle_connect']);
        add_action('admin_post_pratcom_connect_bridge_disconnect', [$this, 'handle_disconnect']);
        add_action('admin_post_pratcom_connect_bridge_check_now', [$this, 'handle_check_now']);
    }

    public function render(): void
    {
        $status = (string) get_option(Plugin::OPTION_STATUS, 'disconnected');
        $api_key = Plugin::get_api_key();
        $last_four = $api_key !== null ? substr($api_key, -4) : '';
        $workspace_slug = (string) get_option(Plugin::OPTION_WORKSPACE_SLUG, '');
        $workspace_id = (string) get_option(Plugin::OPTION_WORKSPACE_ID, '');
        $last_handshake = (string) get_option(Plugin::OPTION_LAST_HANDSHAKE, '');
        $last_error = ApiKeyStore::redact((string) get_option(Plugin::OPTION_LAST_ERROR, ''), $api_key);
        $connected = Plugin::is_connected();
        $has_key = $api_key !== null;
        ?>
        <h1 class="pc-content__title"><?php esc_html_e('Compte', 'pratcom-connect'); ?></h1>
        <p class="pc-content__subtitle">
            <?php esc_html_e('Gérez la liaison entre ce site et votre compte Pratcom Connect.', 'pratcom-connect'); ?>
        </p>

        <?php if ($connected): ?>
            <div class="pc-card">
                <h2 class="pc-card__title"><?php esc_html_e('Connexion active', 'pratcom-connect'); ?></h2>
                <div class="pc-card__row">
                    <span class="pc-card__label"><?php esc_html_e('Workspace', 'pratcom-connect'); ?></span>
                    <span class="pc-card__value"><?php echo esc_html($workspace_slug); ?></span>
                </div>
                <div class="pc-card__row">
                    <span class="pc-card__label"><?php esc_html_e('Workspace ID', 'pratcom-connect'); ?></span>
                    <span class="pc-card__value"><?php echo esc_html($workspace_id); ?></span>
                </div>
                <div class="pc-card__row">
                    <span class="pc-card__label"><?php esc_html_e('Clé API', 'pratcom-connect'); ?></span>
                    <span class="pc-card__value">&hellip;<?php echo esc_html($last_four); ?></span>
                </div>
                <div class="pc-card__row">
                    <span class="pc-card__label"><?php esc_html_e('Dernier handshake', 'pratcom-connect'); ?></span>
                    <span class="pc-card__value"><?php echo esc_html($last_handshake !== '' ? $last_handshake : __('Jamais', 'pratcom-connect')); ?></span>
                </div>

                <div class="pc-actions">
                    <a href="<?php echo esc_url(Hotes::base('app') . '/?utm_source=wp-plugin&utm_medium=account-tab'); ?>" target="_blank" rel="noopener" class="pc-btn pc-btn--primary">
                        <?php esc_html_e('Ouvrir mon portail Pratcom Connect', 'pratcom-connect'); ?>
                    </a>
                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:inline;">
                        <input type="hidden" name="action" value="pratcom_connect_bridge_check_now" />
                        <?php wp_nonce_field(self::NONCE_CHECK); ?>
                        <button type="submit" class="pc-btn pc-btn--secondary">
                            <?php esc_html_e('Vérifier maintenant', 'pratcom-connect'); ?>
                        </button>
                    </form>
                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:inline;">
                        <input type="hidden" name="action" value="pratcom_connect_bridge_disconnect" />
                        <?php wp_nonce_field(self::NONCE_DISCONNECT); ?>
                        <button type="submit" class="pc-btn pc-btn--danger"
                            onclick="return confirm('<?php echo esc_js(__('Confirmer la déconnexion ?', 'pratcom-connect')); ?>')">
                            <?php esc_html_e('Se déconnecter', 'pratcom-connect'); ?>
                        </button>
                    </form>
                </div>
            </div>
        <?php elseif ($has_key && in_array($status, ['error', 'revoked'], true)): ?>
            <div class="pc-card" style="border-left: 4px solid var(--pc-danger);">
                <h2 class="pc-card__title">
                    <?php echo esc_html($status === 'revoked'
                        ? __('Clé révoquée', 'pratcom-connect')
                        : __('Erreur de connexion', 'pratcom-connect')); ?>
                </h2>
                <p style="color: var(--pc-text-muted);"><?php echo esc_html($last_error); ?></p>
                <p><span class="pc-card__value">&hellip;<?php echo esc_html($last_four); ?></span></p>
                <div class="pc-actions">
                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:inline;">
                        <input type="hidden" name="action" value="pratcom_connect_bridge_check_now" />
                        <?php wp_nonce_field(self::NONCE_CHECK); ?>
                        <button type="submit" class="pc-btn pc-btn--primary">
                            <?php esc_html_e('Réessayer', 'pratcom-connect'); ?>
                        </button>
                    </form>
                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:inline;">
                        <input type="hidden" name="action" value="pratcom_connect_bridge_disconnect" />
                        <?php wp_nonce_field(self::NONCE_DISCONNECT); ?>
                        <button type="submit" class="pc-btn pc-btn--danger">
                            <?php esc_html_e('Effacer la clé', 'pratcom-connect'); ?>
                        </button>
                    </form>
                </div>
            </div>
        <?php else: ?>
            <div class="pc-card">
                <h2 class="pc-card__title"><?php esc_html_e('Connecter ce site', 'pratcom-connect'); ?></h2>
                <p style="color: var(--pc-text-muted); margin: 0 0 16px 0;">
                    <?php esc_html_e('Collez la clé API fournie par Pratcom Média. Format : pck_workspace_xxxx (48 caractères).', 'pratcom-connect'); ?>
                </p>
                <?php if ($last_error !== '' && in_array($status, ['error', 'revoked'], true)): ?>
                    <p style="color: var(--pc-danger); margin: 0 0 16px 0;"><?php echo esc_html($last_error); ?></p>
                <?php endif; ?>

                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                    <input type="hidden" name="action" value="pratcom_connect_bridge_connect" />
                    <?php wp_nonce_field(self::NONCE_CONNECT); ?>

                    <div class="pc-form-field">
                        <label for="pratcom_api_key" class="pc-form-label">
                            <?php esc_html_e('Clé API', 'pratcom-connect'); ?>
                        </label>
                        <input type="password" id="pratcom_api_key" name="pratcom_api_key" class="pc-form-input"
                            placeholder="pck_workspace-slug_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
                            autocomplete="off" required />
                        <p class="pc-form-help">
                            <?php esc_html_e('Cette clé est stockée localement et utilisée uniquement pour authentifier ce site auprès de l\'API Pratcom Connect.', 'pratcom-connect'); ?>
                        </p>
                    </div>

                    <div class="pc-actions">
                        <button type="submit" class="pc-btn pc-btn--primary">
                            <?php esc_html_e('Connecter', 'pratcom-connect'); ?>
                        </button>
                        <a href="<?php echo esc_url(self::url_obtenir_cle()); ?>" target="_blank" rel="noopener" class="pc-btn pc-btn--secondary">
                            <?php esc_html_e('Obtenir votre clé', 'pratcom-connect'); ?>
                        </a>
                    </div>
                </form>
            </div>
        <?php endif; ?>
        <?php
    }

    /**
     * Adresse de « Obtenir votre cle » : l'ecran Installer du CRM, ou le client
     * inscrit l'adresse de son site puis copie sa cle.
     *
     * Avant la premiere connexion, le site ne connait pas son espace. Le lien
     * passe donc par l'entree du CRM, qui retrouve l'espace du compte connecte
     * et continue vers Installer. Un espace deja connu (cle a saisir de nouveau
     * apres un changement de sels, par exemple) est nomme dans le lien.
     *
     * `site` ne porte que l'origine (schema, hote, port) : le CRM la propose,
     * le client la confirme. Aucune cle ni donnee de compte ne part dans le lien.
     */
    public static function url_obtenir_cle(): string
    {
        $parametres = ['vers' => 'installer'];

        $parties = wp_parse_url(home_url());
        if (is_array($parties) && !empty($parties['scheme']) && !empty($parties['host'])) {
            $parametres['site'] = $parties['scheme'] . '://' . $parties['host']
                . (isset($parties['port']) ? ':' . $parties['port'] : '');
        }

        $espace = (string) get_option(Plugin::OPTION_WORKSPACE_SLUG, '');
        if ($espace !== '') {
            $parametres['espace'] = $espace;
        }

        return Hotes::base('app') . '/crm?' . http_build_query($parametres, '', '&', PHP_QUERY_RFC3986);
    }

    public function handle_connect(): void
    {
        if (!current_user_can('manage_options')) wp_die('forbidden', 403);
        check_admin_referer(self::NONCE_CONNECT);

        $raw_key = isset($_POST['pratcom_api_key']) ? trim(sanitize_text_field(wp_unslash($_POST['pratcom_api_key']))) : '';
        if (!preg_match('/^pck_[a-z0-9-]+_[A-Za-z0-9]{32}$/', $raw_key)) {
            $this->redirect_with_notice(self::PAGE_SLUG, 'error', __('Format de clé invalide.', 'pratcom-connect'));
        }

        $domain = wp_parse_url(home_url(), PHP_URL_HOST);
        $client = new ApiClient();
        $res = $client->handshake($raw_key, $domain);

        if (!($res['ok'] ?? false)) {
            $err = $res['error'] ?? 'http_error';
            $msg = sprintf('%s (HTTP %s)', $err, $res['http_code'] ?? '?');
            update_option(Plugin::OPTION_STATUS, 'error');
            update_option(Plugin::OPTION_LAST_ERROR, $msg);
            $this->redirect_with_notice(self::PAGE_SLUG, 'error', $msg);
        }

        if (!self::enregistrer_connexion($raw_key, $res)) {
            $this->redirect_with_notice(self::PAGE_SLUG, 'error', __('Erreur de connexion', 'pratcom-connect'));
            return;
        }
        $this->redirect_with_notice(DashboardTab::PAGE_SLUG, 'connected', '');
    }

    /**
     * Enregistre une connexion reussie. Hotes et suspension sont appliques
     * tout de suite, comme au handshake horaire : un site suspendu qui se
     * connecte ne sert ni loader ni codes courts en attendant le cron.
     * Le cron horaire est programme AVANT d'appliquer la reponse : la
     * reverification a `next_check_at` se compare a lui.
     *
     * @param array<string, mixed> $res Reponse reussie du handshake.
     */
    public static function enregistrer_connexion(string $raw_key, array $res): bool
    {
        if (!ApiKeyStore::save($raw_key)) {
            return false;
        }

        delete_option(Plugin::OPTION_KEY_PREFIX);
        update_option(Plugin::OPTION_KEY_LAST_FOUR, substr($raw_key, -4));
        update_option(Plugin::OPTION_WORKSPACE_ID, $res['workspace_id'] ?? '');
        update_option(Plugin::OPTION_WORKSPACE_SLUG, $res['workspace_slug'] ?? '');

        // Le handshake de la connexion vient d'avoir lieu : prochain passage
        // dans une heure, meme si l'activation en avait programme un dans la
        // minute (decaler le repousse).
        HealthCheck::schedule(HOUR_IN_SECONDS);
        HealthCheck::decaler();
        HealthCheck::appliquer($res);
        return true;
    }

    public function handle_disconnect(): void
    {
        if (!current_user_can('manage_options')) wp_die('forbidden', 403);
        check_admin_referer(self::NONCE_DISCONNECT);

        self::purger_connexion();
        $this->redirect_with_notice(self::PAGE_SLUG, 'disconnected', '');
    }

    /**
     * Efface la connexion, hotes et suspension compris, et deprogramme les
     * deux crons : un site reconnecte a un autre espace repart propre.
     */
    public static function purger_connexion(): void
    {
        delete_option(Plugin::OPTION_API_KEY);
        delete_option(Plugin::OPTION_KEY_PREFIX);
        delete_option(Plugin::OPTION_KEY_LAST_FOUR);
        delete_option(Plugin::OPTION_WORKSPACE_ID);
        delete_option(Plugin::OPTION_WORKSPACE_SLUG);
        delete_option(Plugin::OPTION_FEATURE_PACKS);
        delete_option(Plugin::OPTION_LAST_HANDSHAKE);
        delete_option(Plugin::OPTION_LAST_ERROR);
        delete_option(Hotes::OPTION);
        delete_option(Suspension::OPTION);
        delete_option(Suspension::OPTION_PROCHAINE);
        update_option(Plugin::OPTION_STATUS, 'disconnected');

        HealthCheck::unschedule();
        Suspension::deprogrammer();
    }

    public function handle_check_now(): void
    {
        if (!current_user_can('manage_options')) wp_die('forbidden', 403);
        check_admin_referer(self::NONCE_CHECK);

        $hc = new HealthCheck();
        $res = $hc->run();
        $this->redirect_with_notice(self::PAGE_SLUG, 'checked', $res['status'] ?? 'unknown');
    }
}
