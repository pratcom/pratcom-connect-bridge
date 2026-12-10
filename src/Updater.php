<?php

namespace Pratcom\Connect\Bridge;

/**
 * Plugin Update Checker (YahnisElsts/plugin-update-checker v5) branche sur
 * les releases GitHub (tags) du repo pratcom/pratcom-connect-bridge, avec
 * l'asset .zip de la release (enableReleaseAssets).
 *
 * Cette classe ne fait que setup le checker, il s'auto-active a chaque admin
 * page load WP.
 */
class Updater
{
    /** E-28 : seul asset que PUC installe (nom exact du zip de release.yml). */
    public const MOTIF_ASSET = '/^pratcom-connect-bridge\.zip$/';

    public static function init(): void
    {
        $puc_path = PRATCOM_CONNECT_BRIDGE_DIR . 'vendor/yahnis-elsts/plugin-update-checker/plugin-update-checker.php';
        if (!file_exists($puc_path)) {
            // puc pas installe (composer install pas fait). En dev local sans build,
            // skip silencieusement plutot que de planter.
            return;
        }
        require_once $puc_path;

        if (!class_exists('YahnisElsts\\PluginUpdateChecker\\v5\\PucFactory')) {
            return;
        }

        $checker = \YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker(
            'https://github.com/pratcom/pratcom-connect-bridge/',
            PRATCOM_CONNECT_BRIDGE_FILE,
            'pratcom-connect-bridge'
        );

        // E-28 / E-34 : seul release.yml joint pratcom-connect-bridge.zip
        // a une release en brouillon, verifie son empreinte puis la publie.
        // build-org.yml garde pratcom-connect-org.zip comme artefact Actions,
        // jamais comme asset de release. Le motif exact reste une defense
        // contre un asset inattendu. REQUIRE (valeur 2 de PUC 5.7) :
        // tant que le zip premium n'est pas joint, aucune mise a jour n'est
        // proposee, plutot que l'archive source sans vendor/.
        if (method_exists($checker, 'getVcsApi')) {
            $exiger = defined('\\YahnisElsts\\PluginUpdateChecker\\v5p7\\Vcs\\Api::REQUIRE_RELEASE_ASSETS')
                ? \YahnisElsts\PluginUpdateChecker\v5p7\Vcs\Api::REQUIRE_RELEASE_ASSETS
                : 2;
            $checker->getVcsApi()->enableReleaseAssets(self::MOTIF_ASSET, $exiger);
        }

        // Mises a jour par releases (tags). PUC v5 traite `main` comme
        // `master` : avec l'ancien setBranch('main'), il lisait DEJA la
        // derniere release GitHub, puis le dernier tag, et ne tombait sur la
        // tete de `main` qu'en l'absence de toute release et de tout tag (cas
        // qui n'existe pas dans ce depot). Retirer setBranch('main') ne
        // corrige donc rien : c'est une clarification, l'intention (releases
        // seulement) se lit sans connaitre ce detail de PUC.
    }
}
