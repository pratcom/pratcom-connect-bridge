<?php

namespace Pratcom\Connect\Bridge;

/** Langues du plugin, independantes de celles declarees par WPML/Polylang. */
final class Langues
{
    public const PRISES_EN_CHARGE = ['fr', 'en'];
    // Traductions disponibles sur demande, sans activation dans les modules.
    public const DISPONIBLES = [...self::PRISES_EN_CHARGE, 'es'];
    public const PAR_DEFAUT = 'fr';

    /**
     * Normalise une langue ou une locale comme le faisait Emplois.
     *
     * code_exact conserve les contrats des rendus et des attributs de
     * shortcode : ni decoupe de locale, ni casse, ni espaces corriges.
     * L'appelant choisit un repli vide quand l'absence de langue est utile
     * (Forms delegue alors le choix au renderer). inclure_inactives est
     * reserve aux rendus explicitement demandes, sans activation globale.
     */
    public static function normaliser(
        ?string $lang,
        bool $code_exact = false,
        string $repli = self::PAR_DEFAUT,
        bool $inclure_inactives = false
    ): string {
        if (!$code_exact) {
            $lang = strtolower(substr(trim((string) $lang), 0, 2));
        }

        $langues = $inclure_inactives ? self::DISPONIBLES : self::PRISES_EN_CHARGE;
        return in_array($lang, $langues, true) ? $lang : $repli;
    }

    /**
     * Contrat local des langues effectivement servies par l'espace.
     * Le handshake ne fournit pas encore ce reglage : repli sur la liste
     * declaree du Bridge. Le filtre recoit une liste deja attribuee ET prete,
     * jamais la liste de langues du site WPML/Polylang ni DISPONIBLES.
     * Il n'active donc aucune langue optionnelle par sa seule declaration.
     *
     * @return array{langues: array<int, string>, defaut: string}
     */
    public static function configuration_espace(string $defaut = self::PAR_DEFAUT): array
    {
        $base = ['langues' => self::PRISES_EN_CHARGE, 'defaut' => $defaut];
        $config = apply_filters('pratcom_connect_langues_espace', $base);
        if (!is_array($config)) {
            $config = $base;
        }
        $langues = [];
        foreach (is_array($config['langues'] ?? null) ? $config['langues'] : $base['langues'] as $lang) {
            if (self::code_valide($lang) && !in_array($lang, $langues, true)) {
                $langues[] = $lang;
            }
        }
        $default = $config['defaut'] ?? $defaut;
        if (!self::code_valide($default)) {
            $default = $defaut;
        }
        if (!self::code_valide($default)) {
            $default = self::PAR_DEFAUT;
        }
        // L'original doit rester accessible meme si la liste l'a omis.
        if (!in_array($default, $langues, true)) {
            $langues[] = $default;
        }
        return ['langues' => $langues, 'defaut' => $default];
    }

    private static function code_valide($lang): bool
    {
        return is_string($lang) && preg_match('/^[a-z]{2,3}$/D', $lang) === 1;
    }

    /** Les locales WordPress gardent leur ancien prefixe sensible a la casse. */
    public static function depuis_locale(?string $locale): string
    {
        $config = self::configuration_espace();
        $lang = preg_match('/^([a-z]{2,3})(?:[_-]|$)/', (string) $locale, $match) === 1
            ? $match[1]
            : substr((string) $locale, 0, 2);
        return in_array($lang, $config['langues'], true) ? $lang : $config['defaut'];
    }
}
