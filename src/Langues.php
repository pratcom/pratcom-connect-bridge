<?php

namespace Pratcom\Connect\Bridge;

/** Langues du plugin, independantes de celles declarees par WPML/Polylang. */
final class Langues
{
    public const PRISES_EN_CHARGE = ['fr', 'en'];
    /** Dictionnaires prepares, sans autoriser leur diffusion au public. */
    public const DICTIONNAIRES = [...self::PRISES_EN_CHARGE, 'es'];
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

        $langues = $inclure_inactives ? self::DICTIONNAIRES : self::PRISES_EN_CHARGE;
        return in_array($lang, $langues, true) ? $lang : $repli;
    }

    /**
     * Contrat local des langues effectivement servies par l'espace.
     * Le handshake ne fournit pas encore ce reglage : repli sur la liste
     * declaree du Bridge. Le filtre recoit une liste deja attribuee ET prete,
     * jamais la liste de langues du site WPML/Polylang ni DICTIONNAIRES.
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
            if (self::dictionnaire_disponible($lang) && !in_array($lang, $langues, true)) {
                $langues[] = $lang;
            }
        }
        $default = $config['defaut'] ?? $defaut;
        if (!self::dictionnaire_disponible($default)) {
            $default = $defaut;
        }
        if (!self::dictionnaire_disponible($default)) {
            $default = self::PAR_DEFAUT;
        }
        // L'original doit rester accessible meme si la liste l'a omis.
        if (!in_array($default, $langues, true)) {
            $langues[] = $default;
        }
        return ['langues' => $langues, 'defaut' => $default];
    }

    private static function dictionnaire_disponible($lang): bool
    {
        return is_string($lang) && in_array($lang, self::DICTIONNAIRES, true);
    }

    /**
     * Langues servies aux visiteurs, selon le reglage de l'espace. Une langue
     * preparee (DICTIONNAIRES) mais non activee n'y figure jamais, pas plus
     * que la liste WPML/Polylang du site. La configuration exclut les langues
     * sans dictionnaire, y compris au defaut. Sans activation : FR/EN, comme avant.
     *
     * @return array<int, string>
     */
    public static function servies(): array
    {
        return self::configuration_espace()['langues'];
    }

    /** Vrai si l'espace sert une langue au-dela de FR/EN. */
    public static function optionnelle_active(): bool
    {
        return array_diff(self::servies(), self::PRISES_EN_CHARGE) !== [];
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
