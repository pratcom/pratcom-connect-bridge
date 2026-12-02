<?php

namespace Pratcom\Connect\Bridge\Privacy;

use Pratcom\Connect\Bridge\Langues;

/** Langue des politiques et acces explicite a leur version originale locale. */
final class PolicyLanguage
{
    public const ORIGINAL_QUERY = 'pratcom_policy_original';

    /**
     * Les liens de courtoisie peuvent forcer une version de reference. Sans
     * langue optionnelle activee, aucun lien de ce genre n'existe : le
     * parametre est ignore et les pages FR/EN restent celles d'avant.
     * Il choisit seulement la langue, jamais la source (serveur ou local).
     */
    public static function requested_original(): string
    {
        if (!Langues::optionnelle_active()) {
            return '';
        }
        $value = $_GET[self::ORIGINAL_QUERY] ?? '';
        return is_string($value)
            ? Langues::normaliser($value, code_exact: true, repli: '')
            : '';
    }

    public static function resolve(string $attribute, string $locale): string
    {
        $original = self::requested_original();
        if ($original !== '') {
            return $original;
        }
        $lang = Langues::normaliser(strtolower($attribute), code_exact: true, repli: '', inclure_inactives: true);
        // Une langue preparee mais non activee pour l'espace (ex. la page es
        // creee par WPML/Polylang) suit la locale comme avant : francais.
        // Une locale espagnole seule n'active pas non plus la traduction.
        return $lang !== '' && in_array($lang, Langues::servies(), true)
            ? $lang
            : Langues::depuis_locale($locale);
    }

    /**
     * Langue demandee au serveur. Il publie l'original FR/EN ; une traduction
     * de courtoisie qu'il ne fournit pas montre l'original qu'il publie, plutot
     * qu'un gabarit local incomplet.
     */
    public static function server_language(string $lang): string
    {
        return Langues::normaliser($lang, code_exact: true, repli: '') !== ''
            ? $lang
            : self::original_language();
    }

    public static function date_format(string $lang): string
    {
        // Le format numerique espagnol ne depend pas de la locale WP installee.
        $formats = ['fr' => 'j F Y', 'en' => 'F j, Y', 'es' => 'd/m/Y'];
        return $formats[$lang] ?? $formats[Langues::PAR_DEFAUT];
    }

    /**
     * En gratuit, le site est la source locale de la langue par defaut.
     * Le filtre permet de fournir celle de l'espace si elle est connue.
     * Sans WPML/Polylang, get_locale() et non WPLANG : WordPress laisse
     * WPLANG vide pour en_US, ce qui donnait fr a tort a un site anglais.
     */
    public static function original_language(): string
    {
        $default = Multilang::default_language();
        if ($default === '') {
            $default = (string) get_locale();
        }
        $default = apply_filters('pratcom_connect_policy_original_language', $default);
        return Langues::normaliser(is_string($default) ? $default : '');
    }

    public static function notice(string $lang, string $role = 'privacy'): string
    {
        $notices = [
            'es' => 'Esta es una traducción de cortesía. En caso de discrepancia, prevalece la versión original en %s: ',
        ];
        if (!isset($notices[$lang])) {
            return '';
        }
        $original = self::original_language();
        $names = ['fr' => 'francés', 'en' => 'inglés'];
        $page_class = $role === 'cookie' ? CookiePolicyPage::class : PolicyPage::class;
        $ids = get_option($page_class::OPTION_PAGE_IDS_BY_LANG, []);
        $id = is_array($ids) ? (int) ($ids[$original] ?? 0) : 0;
        if ($id <= 0) {
            $source_id = (int) get_option($page_class::OPTION_PAGE_ID, 0);
            $id = Multilang::translation_id($source_id, $original);
        }
        // Sans page originale distincte, le meme shortcode rend la reference.
        $url = $id > 0 ? get_permalink($id) : get_permalink();
        $url = is_string($url) && $url !== '' ? $url : home_url('/');
        $url = add_query_arg(self::ORIGINAL_QUERY, $original, $url);

        return '<aside class="pratcom-policy-translation" lang="' . esc_attr($lang) . '"><p><strong>'
            . esc_html(sprintf($notices[$lang], $names[$original])) . '</strong>'
            . '<a href="' . esc_url($url) . '" hreflang="' . esc_attr($original) . '">'
            . esc_html('Ver la versión original') . '</a></p></aside>';
    }
}
