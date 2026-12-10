<?php

namespace Pratcom\Connect\Bridge\Admin;

use Pratcom\Connect\Bridge\Plugin;
use Pratcom\Connect\Bridge\ApiKeyStore;
use Pratcom\Connect\Bridge\Suspension;

class Notices
{
    public function __construct()
    {
        add_action('admin_notices', [$this, 'render']);
    }

    public function render(): void
    {
        if (!current_user_can('manage_options')) return;

        if (Plugin::is_connected() && Suspension::est_suspendu()) {
            ?>
            <div class="notice notice-warning">
                <p>
                    <strong><?php esc_html_e('Pratcom Connect : site suspendu.', 'pratcom-connect'); ?></strong>
                    <?php esc_html_e('Les modules Connect ne sont plus affichés aux visiteurs. Communiquez avec Pratcom Média pour rétablir le service.', 'pratcom-connect'); ?>
                </p>
            </div>
            <?php
        }

        $status = get_option(Plugin::OPTION_STATUS);
        if ($status === 'connected' || $status === 'disconnected') return;

        $last_error = ApiKeyStore::redact((string) get_option(Plugin::OPTION_LAST_ERROR, ''));
        $settings_url = admin_url('options-general.php?page=pratcom-connect');

        if ($status === 'revoked') {
            ?>
            <div class="notice notice-error">
                <p>
                    <strong><?php esc_html_e('Pratcom Connect : cle revoquee.', 'pratcom-connect'); ?></strong><br>
                    <?php echo esc_html($last_error ?: __('La cle API n\'est plus valide. Le loader Pratcom Connect ne se charge plus sur le site.', 'pratcom-connect')); ?><br>
                    <a href="<?php echo esc_url($settings_url); ?>"><?php esc_html_e('Reglages > Pratcom Connect', 'pratcom-connect'); ?></a>
                </p>
            </div>
            <?php
        } elseif ($status === 'error') {
            ?>
            <div class="notice notice-warning">
                <p>
                    <strong><?php esc_html_e('Pratcom Connect : erreur de connexion.', 'pratcom-connect'); ?></strong>
                    <?php echo esc_html($last_error); ?>
                    <a href="<?php echo esc_url($settings_url); ?>"><?php esc_html_e('Reverifier la connexion', 'pratcom-connect'); ?></a>
                </p>
            </div>
            <?php
        }
    }
}
