<?php

namespace Pratcom\Connect\Bridge\Privacy;

use Pratcom\Connect\Bridge\Langues;

/** Langue des politiques et acces explicite a leur version originale locale. */
final class PolicyLanguage
{
    public const ORIGINAL_QUERY = 'pratcom_policy_original';

    /** Les liens de courtoisie peuvent forcer une version de reference. */
    public static function requested_original(): string
    {
        $value = $_GET[self::ORIGINAL_QUERY] ?? '';
        if (is_string($value) && $value === self::original_language()) {
            return $value;
        }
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
        $lang = self::language_attribute(strtolower($attribute));
        // Une locale optionnelle seule n'active pas une langue de l'espace.
        return $lang !== '' ? $lang : Langues::depuis_locale($locale);
    }

    /** Preserve les attributs explicites de la base et accepte les langues servies. */
    public static function language_attribute(string $attribute): string
    {
        $known = Langues::normaliser($attribute, code_exact: true, repli: '', inclure_inactives: true);
        $config = Langues::configuration_espace();
        return $known !== '' || in_array($attribute, $config['langues'], true) ? $attribute : '';
    }

    /** Le filtre peut retirer une traduction absente, jamais inventer son texte. */
    public static function has_translation(string $lang): bool
    {
        $available = Langues::normaliser($lang, code_exact: true, repli: '', inclure_inactives: true) !== '';
        return $available && (bool) apply_filters('pratcom_connect_policy_translation_available', true, $lang);
    }

    public static function render_language(string $requested): string
    {
        if (self::has_translation($requested)) {
            return $requested;
        }
        return Langues::normaliser(self::original_language(), code_exact: true, inclure_inactives: true);
    }

    /** Ne jamais etiqueter un original avec le code de la traduction manquante. */
    public static function fallback_notice(string $requested, string $rendered): string
    {
        if ($requested === $rendered) {
            return '';
        }
        $messages = [
            'fr' => 'La traduction demandée (%s) est indisponible. Le texte est affiché en %s.',
            'en' => 'The requested translation (%s) is unavailable. The text is shown in %s.',
            'es' => 'La traducción solicitada (%s) no está disponible. El texto se muestra en %s.',
        ];
        $lang = isset($messages[$requested]) ? $requested : $rendered;
        $message = $messages[$lang] ?? $messages[Langues::PAR_DEFAUT];
        return '<aside class="pratcom-policy-translation-unavailable" lang="' . esc_attr($lang) . '"><p>'
            . esc_html(sprintf($message, $requested, $rendered)) . '</p></aside>';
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
     */
    public static function original_language(): string
    {
        $default = Multilang::default_language();
        if ($default === '') {
            $default = (string) get_option('WPLANG', Langues::PAR_DEFAUT);
        }
        $default = apply_filters('pratcom_connect_policy_original_language', $default);
        $legacy = Langues::normaliser(is_string($default) ? $default : '');
        return Langues::configuration_espace($legacy)['defaut'];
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
            . esc_html(sprintf($notices[$lang], $names[$original] ?? $original)) . '</strong>'
            . '<a href="' . esc_url($url) . '" hreflang="' . esc_attr($original) . '">'
            . esc_html('Ver la versión original') . '</a></p></aside>';
    }
}
