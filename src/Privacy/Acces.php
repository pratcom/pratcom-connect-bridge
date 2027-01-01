<?php

namespace Pratcom\Connect\Bridge\Privacy;

use Pratcom\Connect\Bridge\FeaturePacks;
use Pratcom\Connect\Bridge\Plugin;

/**
 * Qui a droit aux outils locaux de Confidentialité.
 *
 * Décision du 1er janvier 2027 : la bannière locale sans compte n'est plus
 * offerte. Un site qui s'en sert déjà la GARDE : FreeBanner n'est pas
 * modifiée, elle s'affiche tant que son option est allumée. Cette classe ne
 * décide que de ce que l'administration propose, jamais de ce que le visiteur
 * voit.
 *
 * Une installation d'avant ce retrait se reconnaît à ses pages légales
 * (créées d'office à l'activation jusque-là) ou à ses réglages enregistrés.
 */
final class Acces
{
    /** '1' dès qu'un site qui avait la bannière locale enregistre ses réglages. */
    public const OPTION_BANNIERE_ACQUISE = 'pratcom_connect_privacy_banniere_acquise';

    /**
     * Le site a-t-il déjà la bannière locale ? L'éteindre ne fait pas perdre
     * le droit de la rallumer : noter_banniere() le retient.
     */
    public static function banniere_locale(): bool
    {
        return (bool) get_option(FreeBanner::OPTION_ENABLED)
            || get_option(self::OPTION_BANNIERE_ACQUISE) === '1';
    }

    /** À appeler AVANT d'écrire FreeBanner::OPTION_ENABLED. */
    public static function noter_banniere(): void
    {
        if (self::banniere_locale()) {
            update_option(self::OPTION_BANNIERE_ACQUISE, '1');
        }
    }

    /** Les pages légales de ce site ont-elles déjà été créées ou repérées ? */
    public static function pages_legales_connues(): bool
    {
        return (int) get_option(PolicyPage::OPTION_PAGE_ID, 0) > 0
            || (int) get_option(CookiePolicyPage::OPTION_PAGE_ID, 0) > 0;
    }

    /** Installation d'avant le retrait, ou site qui a eu Privacy Connect. */
    public static function installation_existante(): bool
    {
        if (self::banniere_locale() || self::pages_legales_connues()) {
            return true;
        }
        foreach ([
            LocalPolicy::OPTION_VARS,
            LocalPolicy::OPTION_COOKIES,
            Presets::OPTION_SELECTED,
            CustomContent::OPTION_BLOCKS,
        ] as $option) {
            if (!empty(get_option($option, []))) {
                return true;
            }
        }
        return false;
    }

    /** Presets, pages légales, liste de témoins et registre sont-ils proposés ? */
    public static function ouvert(): bool
    {
        return (Plugin::is_connected() && FeaturePacks::is_active('privacy'))
            || self::installation_existante();
    }

    /**
     * Privacy Connect vient de s'activer : crée les pages légales, comme
     * l'activation de l'extension le faisait. Un site qui les a déjà eues n'est
     * pas touché, même s'il les a retirées depuis.
     */
    public static function a_l_activation_du_module(): void
    {
        if (!self::pages_legales_connues()) {
            self::creer_pages_legales();
        }
    }

    public static function creer_pages_legales(): void
    {
        PolicyPage::ensure_page();
        CookiePolicyPage::ensure_page();
    }
}
