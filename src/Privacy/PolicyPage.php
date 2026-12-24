<?php

namespace Pratcom\Connect\Bridge\Privacy;

/**
 * « Créer la page », génère (ou détecte) la page WP contenant
 * [pratcom_privacy_policy], l'enregistre dans le réglage WP natif
 * « Page de politique de confidentialité » et expose un statut pour le
 * crochet vert des réglages (P4b, spec §6b).
 *
 * W5, pages légales bilingues : si WPML ou Polylang est actif, ensure_page()
 * crée + lie automatiquement une page dans CHAQUE langue active (l'admin ne
 * fait rien). Repli inchangé : 1 page si aucun plugin multilingue. Toute la
 * logique multilingue est déléguée à Multilang (défensif, zéro dépendance
 * dure).
 *
 * Le rendu du bouton (render_admin_section) est conçu pour être appelé par
 * l'onglet Confidentialité du shell admin (refactor O0, chantier Plugin
 * .org), cette classe ne touche PAS SettingsPage.php. Le handler
 * admin_post est autonome (enregistré ici), donc fonctionnel dès que le
 * bouton est affiché.
 */
class PolicyPage
{
    public const OPTION_PAGE_ID = 'pratcom_connect_privacy_policy_page_id';
    // Map code_langue => post_id des pages traduites (WPML / Polylang).
    // OPTION_PAGE_ID reste la page de la langue par défaut.
    public const OPTION_PAGE_IDS_BY_LANG = 'pratcom_connect_privacy_policy_page_ids';
    public const ACTION = 'pratcom_privacy_create_page';
    public const SHORTCODE = 'pratcom_privacy_policy';

    public function __construct()
    {
        add_action('admin_post_' . self::ACTION, [$this, 'handle_create']);
    }

    /**
     * Le contenu porte-t-il ce shortcode ? has_shortcode() répond toujours non
     * pendant l'activation : l'extension est chargée après `plugins_loaded`,
     * ses shortcodes ne sont pas encore enregistrés. Chaque réactivation créait
     * donc une page de plus.
     */
    public static function contient(string $contenu, string $shortcode): bool
    {
        return preg_match('/(?<!\[)\[' . preg_quote($shortcode, '/') . '(?![\w-])/', $contenu) === 1;
    }

    /** Page liée (option, sinon détection par contenu). null si absente. */
    public static function find_page(): ?\WP_Post
    {
        $saved = (int) get_option(self::OPTION_PAGE_ID, 0);
        if ($saved) {
            $page = get_post($saved);
            if ($page instanceof \WP_Post
                && $page->post_type === 'page'
                && $page->post_status !== 'trash'
                && self::contient($page->post_content, self::SHORTCODE)
            ) {
                return $page;
            }
        }

        $pages = get_pages(['number' => 200, 'post_status' => 'publish,draft']);
        foreach ($pages as $page) {
            if (self::contient($page->post_content, self::SHORTCODE)) {
                update_option(self::OPTION_PAGE_ID, $page->ID);
                return $page;
            }
        }
        return null;
    }

    /**
     * I-26 : la page de politique que le site a choisie dans WordPress
     * (Réglages > Confidentialité) et qui n'est pas la nôtre. null si aucune,
     * si elle est à la corbeille, si elle porte notre shortcode, ou si c'est
     * le brouillon d'exemple de WordPress resté tel quel. Un brouillon en
     * cours d'écriture est une page du site.
     */
    public static function page_du_site(): ?\WP_Post
    {
        $id = (int) get_option('wp_page_for_privacy_policy', 0);
        $page = $id > 0 ? get_post($id) : null;
        if (!$page instanceof \WP_Post
            || $page->post_type !== 'page'
            || in_array($page->post_status, ['trash', 'auto-draft'], true)
            || self::contient($page->post_content, self::SHORTCODE)
            || self::est_exemple_intact($page)
        ) {
            return null;
        }
        return $page;
    }

    /**
     * Le brouillon posé par l'installation de WordPress, jamais modifié. Lui
     * seul est un brouillon avec une date GMT : WordPress la laisse à zéro
     * pour un brouillon créé à la main, et change post_modified à la première
     * modification.
     */
    private static function est_exemple_intact(\WP_Post $page): bool
    {
        return $page->post_status === 'draft'
            && $page->post_date_gmt !== '0000-00-00 00:00:00'
            && $page->post_modified_gmt === $page->post_date_gmt;
    }

    /**
     * I-26 : une page du site qui a l'air d'une politique de confidentialité
     * d'après son titre ou son adresse, sans être choisie dans Réglages >
     * Confidentialité. Une page publiée passe avant une autre. En cas d'erreur
     * sur le nom, rien n'est créé à l'activation et le bouton reste offert.
     */
    public static function page_au_nom_de_politique(): ?\WP_Post
    {
        $pages = get_posts([
            'post_type'        => 'page',
            'post_status'      => ['publish', 'private', 'draft', 'pending', 'future'],
            'numberposts'      => -1,
            'orderby'          => 'ID',
            'order'            => 'ASC',
            'suppress_filters' => true, // WPML : pages de toutes les langues.
            'lang'             => '',   // Polylang : idem.
        ]);
        $trouvee = null;
        foreach ($pages as $page) {
            if (!$page instanceof \WP_Post
                || self::contient($page->post_content, self::SHORTCODE)
                || self::contient($page->post_content, CookiePolicyPage::SHORTCODE)
                || self::est_exemple_intact($page)
                || !(self::nom_de_politique($page->post_name) || self::nom_de_politique(sanitize_title($page->post_title)))
            ) {
                continue;
            }
            if ($page->post_status === 'publish') {
                return $page;
            }
            $trouvee = $trouvee ?? $page;
        }
        return $trouvee;
    }

    /** $nom : titre ou adresse de page, sans accents, mots séparés par « - ». */
    private static function nom_de_politique(string $nom): bool
    {
        return preg_match(
            '/^(confidentialite|vie-privee|loi-25|privacy|privacidad)(-\d+)?$'
            . '|(^|-)(politique|declaration|avis|charte|protection)-([a-z0-9]+-){0,8}(confidentialite|vie-privee|(renseignements|donnees)-personnel(le)?s)(-|$)'
            . '|(^|-)privacy-(policy|notice|statement)(-|$)'
            . '|(^|-)(politica|aviso|declaracion)-([a-z0-9]+-){0,3}(privacidad|datos-personales)(-|$)/',
            $nom
        ) === 1;
    }

    /**
     * À l'activation : crée et lie notre page, sauf si le site a déjà la
     * sienne. Dans ce cas rien n'est créé, publié ni remplacé ; le bouton de
     * l'onglet Confidentialité reste offert. Notre page déjà là n'est ni
     * publiée ni dépubliée : son statut est le choix du site.
     */
    public static function a_l_activation(): void
    {
        if (self::page_du_site() !== null) {
            return;
        }
        $notre = self::find_page();
        $liee = $notre && (int) get_option('wp_page_for_privacy_policy', 0) === $notre->ID;
        if ($liee || self::page_au_nom_de_politique() === null) {
            self::ensure_page(false);
        }
    }

    /**
     * Le visiteur lirait-il « [à compléter] » sur une page qui a ce contenu ?
     * On regarde le vrai rendu : sur un site connecté, il peut venir du serveur.
     */
    private static function a_completer(string $contenu): bool
    {
        if (LocalPolicy::porte_a_completer($contenu)) {
            return true;
        }
        preg_match_all('/(?<!\[)\[' . self::SHORTCODE . '(?![\w-])[^\]]*/', $contenu, $codes);
        foreach ($codes[0] as $code) {
            $lang = preg_match('/\slang=["\']?([a-z]+)/i', $code, $m) === 1 ? $m[1] : '';
            if (LocalPolicy::porte_a_completer((new PolicyShortcode())->render(['lang' => $lang]))) {
                return true;
            }
        }
        return false;
    }

    /** Insère notre page : publiée si elle est complète, sinon en brouillon. 0 si échec. */
    private static function inserer(string $titre, string $contenu): int
    {
        $page_id = wp_insert_post([
            'post_type'    => 'page',
            'post_status'  => self::a_completer($contenu) ? 'draft' : 'publish',
            'post_title'   => $titre,
            'post_content' => $contenu,
        ]);
        return (!is_wp_error($page_id) && $page_id) ? (int) $page_id : 0;
    }

    /** Publie notre page, sauf si elle porte encore « [à compléter] ». */
    private static function publier_si_complete(int $page_id): void
    {
        $page = get_post($page_id);
        if ($page instanceof \WP_Post && $page->post_status !== 'publish' && !self::a_completer($page->post_content)) {
            wp_update_post(['ID' => $page_id, 'post_status' => 'publish']);
        }
    }

    /**
     * Enregistre notre page dans le réglage WP natif (Réglages > Confidentialité).
     * Un brouillon ne prend jamais la place de la page choisie par le site.
     */
    private static function lier(int $page_id): void
    {
        $page = get_post($page_id);
        if ($page instanceof \WP_Post && ($page->post_status === 'publish' || self::page_du_site() === null)) {
            update_option('wp_page_for_privacy_policy', $page_id);
        }
    }

    /** Adresse de la politique pour la bannière : la nôtre si liée, sinon celle du site si publiée. */
    public static function url_publique(): string
    {
        $status = self::status();
        if ($status['linked']) {
            return $status['url'];
        }
        $page = self::page_du_site();
        return $page && $page->post_status === 'publish' ? (string) get_permalink($page) : '';
    }

    /**
     * Statut pour le crochet vert : linked = page publiée ET enregistrée
     * dans le réglage WP natif wp_page_for_privacy_policy.
     *
     * @return array{page_id: int, published: bool, linked: bool, url: string}
     */
    public static function status(): array
    {
        $page = self::find_page();
        if (!$page) {
            return ['page_id' => 0, 'published' => false, 'linked' => false, 'url' => ''];
        }
        $published = $page->post_status === 'publish';
        $linked = (int) get_option('wp_page_for_privacy_policy', 0) === $page->ID;
        return [
            'page_id'   => $page->ID,
            'published' => $published,
            'linked'    => $published && $linked,
            'url'       => (string) get_permalink($page),
        ];
    }

    /**
     * Cree (ou publie) la page de politique si nécessaire ET l'enregistre
     * comme page de politique de confidentialité native de WordPress.
     * Idempotent : ne duplique jamais une page contenant déjà le shortcode.
     * Jamais publiée par nous tant qu'elle porte « [à compléter] ».
     *
     * $publier : publier aussi notre brouillon existant, une fois complet
     * (bouton de l'onglet). Faux à l'activation.
     *
     * Multilingue (WPML / Polylang) : crée + lie une page dans CHAQUE langue
     * active ; OPTION_PAGE_ID = page de la langue par défaut. Repli mono-page
     * sinon. Renvoie l'ID de la page (langue par défaut) ou 0. Sert au
     * handler admin-post ET à l'auto-création à l'activation du plugin.
     */
    public static function ensure_page(bool $publier = true): int
    {
        if (Multilang::is_active()) {
            $default_id = self::ensure_multilingual($publier);
            if ($default_id > 0) {
                self::lier($default_id);
            }
            return $default_id;
        }

        $page = self::find_page();
        $page_id = $page ? (int) $page->ID : 0;
        if ($page_id === 0) {
            $page_id = self::inserer(
                __('Politique de confidentialité', 'pratcom-connect'),
                '<!-- wp:shortcode -->[' . self::SHORTCODE . ']<!-- /wp:shortcode -->'
            );
            if ($page_id > 0) {
                update_option(self::OPTION_PAGE_ID, $page_id);
            }
        } elseif ($publier) {
            self::publier_si_complete($page_id);
        }

        if ($page_id > 0) {
            self::lier($page_id);
        }
        return $page_id;
    }

    /**
     * Cree / détecte / lie une page par langue active (WPML ou Polylang).
     * Idempotent : ne recrée jamais une page déjà présente dans une langue
     * (détection par traduction puis par shortcode+langue). Renvoie l'ID de
     * la page de la langue PAR DÉFAUT (ou 0).
     *
     * Appelé uniquement quand Multilang::is_active() est vrai.
     */
    private static function ensure_multilingual(bool $publier): int
    {
        $languages = Multilang::languages();
        $default   = Multilang::default_language();

        if (empty($languages)) {
            return 0;
        }
        if ($default === '' || !in_array($default, $languages, true)) {
            $default = (string) reset($languages);
        }

        // 1) Page de la langue par défaut d'abord (source des traductions).
        $ordered = array_merge([$default], array_values(array_diff($languages, [$default])));

        $by_lang   = [];
        $source_id = 0;

        foreach ($ordered as $lang) {
            $existing = self::find_page_for_lang($lang, $source_id);
            if ($existing > 0) {
                if ($publier) {
                    self::publier_si_complete($existing);
                }
                $page_id = $existing;
            } else {
                $page_id = self::insert_lang_page($lang);
            }

            if ($page_id > 0) {
                $by_lang[$lang] = $page_id;
                if ($lang === $default) {
                    $source_id = $page_id;
                }
            }
        }

        // 2) Assigner langue + lier le groupe de traduction (idempotent).
        foreach ($by_lang as $lang => $page_id) {
            Multilang::link_translation($page_id, $lang, $by_lang, $default, $source_id);
        }

        if (!empty($by_lang)) {
            update_option(self::OPTION_PAGE_IDS_BY_LANG, array_map('intval', $by_lang));
        }

        $default_id = isset($by_lang[$default]) ? (int) $by_lang[$default] : 0;
        if ($default_id > 0) {
            update_option(self::OPTION_PAGE_ID, $default_id);
        }
        return $default_id;
    }

    /**
     * Détecte une page existante pour une langue donnée (idempotence).
     * Ordre : traduction liée à la source (si connue) -> page publiée /
     * brouillon portant le shortcode ET déjà assignée à cette langue.
     * 0 si aucune.
     */
    private static function find_page_for_lang(string $lang, int $source_id): int
    {
        // a) Via le lien de traduction depuis la page source.
        if ($source_id > 0) {
            $tid = Multilang::translation_id($source_id, $lang);
            if ($tid > 0) {
                $post = get_post($tid);
                if ($post instanceof \WP_Post
                    && $post->post_type === 'page'
                    && $post->post_status !== 'trash'
                    && self::contient($post->post_content, self::SHORTCODE)
                ) {
                    return (int) $tid;
                }
            }
        }

        // b) Balayage : page portant le shortcode déjà rattachée à $lang.
        $pages = get_pages(['number' => 200, 'post_status' => 'publish,draft']);
        foreach ($pages as $page) {
            if (!self::contient($page->post_content, self::SHORTCODE)) {
                continue;
            }
            if (Multilang::post_language((int) $page->ID) === $lang) {
                return (int) $page->ID;
            }
        }
        return 0;
    }

    /** Insère une page pour une langue ; shortcode forcé sur $lang. */
    private static function insert_lang_page(string $lang): int
    {
        return self::inserer(
            Multilang::page_title('privacy', $lang),
            '<!-- wp:shortcode -->[' . self::SHORTCODE . ' lang="' . esc_attr($lang) . '"]<!-- /wp:shortcode -->'
        );
    }

    /** Handler admin-post (cap manage_options + nonce). */
    public function handle_create(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Permission refusée.', 'pratcom-connect'));
        }
        check_admin_referer(self::ACTION);

        $page_id = self::ensure_page();

        $redirect = add_query_arg(
            ['page' => 'pratcom-connect', 'pratcom-policy-created' => $page_id ? '1' : '0'],
            admin_url('admin.php')
        );
        wp_safe_redirect($redirect);
        exit;
    }

    /**
     * Bloc « Politique de confidentialité » de l'onglet Confidentialité :
     * à appeler par le shell admin (O0). Autonome : formulaire admin-post.
     */
    public static function render_admin_section(): void
    {
        $status = self::status();
        $notre = self::find_page();
        $a_completer = self::a_completer($notre ? $notre->post_content : '[' . self::SHORTCODE . ']');
        echo '<h2>' . esc_html__('Page de politique de confidentialité', 'pratcom-connect') . '</h2>';

        if ($status['linked']) {
            echo '<p style="color:#1a7f37;font-weight:600;">✓ '
                . esc_html__('Page publiée et liée, la bannière y pointe automatiquement.', 'pratcom-connect')
                . ' <a href="' . esc_url($status['url']) . '" target="_blank" rel="noopener">'
                . esc_html__('Voir la page', 'pratcom-connect') . '</a></p>';
            if ($a_completer) {
                self::render_a_completer(__('Cette page publiée contient encore « [à compléter] ».', 'pratcom-connect'));
            }
            return;
        }

        $du_site = self::page_du_site();
        $nommee = $du_site || $notre ? null : self::page_au_nom_de_politique();
        // Pas de bouton sans effet : incomplète, notre page ne serait ni publiée, ni liée à la place de celle du site.
        $bouton = !$a_completer || $status['published'] || (!$notre && !$du_site);
        if ($du_site) {
            /* translators: %s: title of the privacy policy page chosen in WordPress */
            echo '<p>' . esc_html(sprintf(__('WordPress utilise déjà votre page « %s ». Pratcom Connect ne la remplace pas.', 'pratcom-connect'), get_the_title($du_site))) . '</p>';
            if ($bouton) {
                echo '<p>' . esc_html__('Le bouton ci-dessous met la page de Pratcom Connect à sa place ; votre page reste dans WordPress.', 'pratcom-connect') . '</p>';
            }
        } elseif ($nommee) {
            /* translators: %s: title of a page of the site that looks like a privacy policy */
            echo '<p>' . esc_html(sprintf(__('Votre site a déjà une page « %s ». Si c\'est votre politique, choisissez-la dans Réglages, Confidentialité. Sinon, utilisez le bouton ci-dessous.', 'pratcom-connect'), get_the_title($nommee))) . '</p>';
        } elseif ($status['page_id'] && !$status['published']) {
            echo '<p style="color:#9a6700;">⚠ '
                . esc_html__('Une page contenant le shortcode existe mais n\'est pas publiée.', 'pratcom-connect') . '</p>';
        } elseif ($status['page_id'] && !$status['linked']) {
            echo '<p style="color:#9a6700;">⚠ '
                . esc_html__('La page existe mais n\'est pas enregistrée comme page de politique de confidentialité de WordPress.', 'pratcom-connect') . '</p>';
        } else {
            echo '<p>' . esc_html__('Aucune page de politique de confidentialité détectée.', 'pratcom-connect') . '</p>';
        }

        if ($a_completer) {
            self::render_a_completer($status['published']
                ? __('Cette page publiée contient encore « [à compléter] ».', 'pratcom-connect')
                : __('Pratcom Connect ne publie pas sa page tant qu\'elle contient « [à compléter] ».', 'pratcom-connect'));
        }
        if (!$bouton) {
            return;
        }

        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        echo '<input type="hidden" name="action" value="' . esc_attr(self::ACTION) . '" />';
        wp_nonce_field(self::ACTION);
        submit_button(
            $status['page_id']
                ? __('Publier et lier la page', 'pratcom-connect')
                : __('Créer la page', 'pratcom-connect'),
            'secondary',
            'submit',
            false
        );
        echo '</form>';
        echo '<p class="description">'
            . esc_html__('La page contient le shortcode [pratcom_privacy_policy] : contenu généré automatiquement, tableau des témoins inclus, mis à jour sans intervention.', 'pratcom-connect')
            . '</p>';
    }

    /** Avertissement « [à compléter] » et champs à remplir, s'il en manque. */
    private static function render_a_completer(string $constat): void
    {
        echo '<p style="color:#9a6700;">⚠ ' . esc_html($constat);
        $champs = LocalPolicy::champs_manquants();
        if ($champs !== []) {
            /* translators: %s: comma-separated list of the company fields left empty */
            echo ' ' . esc_html(sprintf(__('À remplir dans « Informations de l\'entreprise », plus haut : %s.', 'pratcom-connect'), implode(', ', $champs)));
        }
        echo '</p>';
    }
}
