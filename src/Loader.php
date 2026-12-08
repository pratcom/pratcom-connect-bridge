<?php

namespace Pratcom\Connect\Bridge;

/**
 * Injection du loader Pratcom Connect dans le <head>.
 *
 * Pattern V2 :
 *   1. Inline script window.__pratcomConnect = { workspaceId, workspaceSlug, featurePacks, theme }
 *   2. <script src="{hote app}/loader.js" defer> (Hotes, par defaut connect.pratcom.net)
 *
 * Le loader.js cote serveur lit window.__pratcomConnect au boot et charge
 * dynamiquement les bundles selon les feature_packs actifs (chat, privacy, etc.).
 * `theme` (palette de marque) est lu par privacy.js (+ futurs modules) pour
 * harmoniser les couleurs avec celles du client, presentation uniquement.
 */
class Loader
{
    public function __construct()
    {
        add_action('wp_head', [$this, 'inject_loader'], 5);
    }

    public function inject_loader(): void
    {
        // Site suspendu (handshake) : plus de loader, rien cote visiteur.
        if (!Plugin::is_connected() || Suspension::est_suspendu()) {
            return;
        }

        $workspace_id = Plugin::get_workspace_id();
        $workspace_slug = get_option(Plugin::OPTION_WORKSPACE_SLUG, '');
        $feature_packs = get_option(Plugin::OPTION_FEATURE_PACKS, []);
        if (!is_array($feature_packs)) {
            $feature_packs = [];
        }
        $theme = Plugin::get_theme();

        $config = [
            'workspaceId' => $workspace_id,
            'workspaceSlug' => $workspace_slug,
            'featurePacks' => $feature_packs,
        ];
        if (!empty($theme['primary'])) {
            $config['theme'] = $theme;
        }
        // Le filtre de retrait concerne uniquement Privacy Connect. Sans
        // retrait explicite, le loader conserve sa configuration serveur.
        if (FeaturePacks::is_active('privacy')
            && !(bool) apply_filters('pratcom_connect_branding', true, 'privacy', $workspace_id)
        ) {
            $config['showBadge'] = ['privacy' => false];
        }
        $config_json = wp_json_encode($config, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

        $loader_url = Hotes::base('app') . '/loader.js';
        $w = esc_attr($workspace_id);

        wp_print_inline_script_tag('window.__pratcomConnect=' . $config_json . ';');
        wp_print_script_tag([
            'src'         => esc_url($loader_url),
            'data-client' => $w,
            'defer'       => true,
        ]);
    }
}
