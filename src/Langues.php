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
     * Langues servies aux visiteurs : FR/EN toujours, plus chaque langue
     * preparee (DICTIONNAIRES) que l'espace active cote Connect. Le handshake
     * ne transmet pas encore ce reglage : seul le filtre
     * pratcom_connect_langues_espace peut l'activer, jamais la liste des
     * langues WPML/Polylang du site. Sans activation : FR/EN, comme avant.
     *
     * @return array<int, string>
     */
    public static function servies(): array
    {
        $base = ['langues' => self::PRISES_EN_CHARGE, 'defaut' => self::PAR_DEFAUT];
        $config = apply_filters('pratcom_connect_langues_espace', $base);
        $activees = is_array($config) && is_array($config['langues'] ?? null) ? $config['langues'] : [];
        $servies = self::PRISES_EN_CHARGE;
        foreach (self::DICTIONNAIRES as $lang) {
            if (!in_array($lang, $servies, true) && in_array($lang, $activees, true)) {
                $servies[] = $lang;
            }
        }
        return $servies;
    }

    /** Vrai si une langue preparee au-dela de FR/EN est activee pour l'espace. */
    public static function optionnelle_active(): bool
    {
        return self::servies() !== self::PRISES_EN_CHARGE;
    }

    /** Les locales WordPress gardent leur ancien test de prefixe sensible a la casse. */
    public static function depuis_locale(?string $locale): string
    {
        return self::normaliser(substr((string) $locale, 0, 2), code_exact: true);
    }
}
