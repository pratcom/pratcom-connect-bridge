<?php

namespace Pratcom\Connect\Bridge\Privacy;

use Pratcom\Connect\Bridge\Langues;
use Pratcom\Connect\Bridge\Plugin;

/**
 * Template LOCAL de la politique de confidentialité (tier Free / fallback).
 *
 * Miroir PHP du template serveur (connect-chat src/lib/privacy/
 * policy-template.ts), mêmes 11 sections Loi 25, même version. Mis à jour
 * via les mises à jour du plugin (modèle Complianz gratuit, spec §6b).
 * ⚠️ Toute modification de contenu doit être faite EN PAIRE avec le
 * template serveur + bump de TEMPLATE_VERSION des deux côtés.
 * Les textes de reference FR/EN restent inchanges ; ES les traduit a titre
 * de courtoisie. Leur version reste celle du gabarit de reference.
 *
 * Variables : option OPTION_VARS (legalName, websiteUrl, contactEmail,
 * contactPhone, address, officerName, officerEmail), défauts raisonnables
 * tirés du site. Témoins : option OPTION_COOKIES (liste manuelle, lignes
 * {name, provider, purpose, expiry, category}), l'UI d'édition arrive avec
 * l'onglet Confidentialité (O0/O3).
 *
 * ⚠️ Textes V1 provisoires (best-effort sans avocat), disclaimer inclus.
 */
class LocalPolicy
{
    public const TEMPLATE_VERSION = '2026-06-09.1';
    public const OPTION_VARS = 'pratcom_connect_privacy_policy_vars';
    public const OPTION_COOKIES = 'pratcom_connect_privacy_cookies';

    /** Texte affiché à la place d'un renseignement manquant, par langue. */
    public const A_COMPLETER = ['fr' => '[à compléter]', 'en' => '[to be completed]', 'es' => '[por completar]'];

    /** Le texte porte-t-il encore « [à compléter] », dans une langue ou l'autre ? */
    public static function porte_a_completer(string $texte): bool
    {
        foreach (self::A_COMPLETER as $marque) {
            if (strpos($texte, $marque) !== false) {
                return true;
            }
        }
        return false;
    }

    /**
     * Champs de « Informations de l'entreprise » encore vides et sans valeur
     * de repli : ceux que variables() remplace par « [à compléter] ».
     *
     * @return array<int, string> libellés de l'onglet Confidentialité
     */
    public static function champs_manquants(): array
    {
        $libelles = [
            'contactPhone' => __('Téléphone de contact', 'pratcom-connect'),
            'address'      => __('Adresse postale', 'pratcom-connect'),
            'officerName'  => __('Responsable de la protection des renseignements', 'pratcom-connect'),
        ];
        $variables = self::variables('fr');
        $manquants = array_values(array_filter(
            $libelles,
            static fn(string $cle): bool => $variables[$cle] === self::A_COMPLETER['fr'],
            ARRAY_FILTER_USE_KEY
        ));
        // Site connecté : le texte local ne sert que si le courriel est saisi
        // lui aussi (has_company_info), sinon celui du serveur reste affiché.
        $saisies = get_option(self::OPTION_VARS, []);
        if (Plugin::is_connected() && trim((string) (is_array($saisies) ? $saisies['contactEmail'] ?? '' : '')) === '') {
            array_unshift($manquants, __('Courriel de contact', 'pratcom-connect'));
        }
        return $manquants;
    }

    /**
     * Les informations d'entreprise locales (option OPTION_VARS) ont-elles été
     * saisies par l'administrateur ?
     *
     * Sert au tier CONNECTÉ (pro) : quand l'admin a rempli l'éditeur
     * « Informations de l'entreprise » de l'onglet Confidentialité, le rendu
     * LOCAL (champs remplis + tableau des témoins enrichi par les presets/scan)
     * est plus complet que le rendu serveur, qui n'interpole que legalName.
     * PolicyShortcode::render() bascule alors sur LocalPolicy::render().
     *
     * On lit l'option BRUTE : le handler admin ne stocke que les clés vraiment
     * renseignées (cf. PrivacyTab::handle_save_company → array_filter), donc
     * sans les valeurs de repli calculées par variables(). Signal = les trois
     * champs identitaires clés (responsable, courriel, adresse) présents et non
     * vides.
     */
    public static function has_company_info(): bool
    {
        $saved = get_option(self::OPTION_VARS, []);
        if (!is_array($saved)) {
            return false;
        }
        $filled = static function (string $key) use ($saved): bool {
            return isset($saved[$key]) && is_string($saved[$key]) && trim($saved[$key]) !== '';
        };
        return $filled('officerName') && $filled('contactEmail') && $filled('address');
    }

    /** @return array<string, string> */
    private static function variables(string $lang): array
    {
        $missing = self::A_COMPLETER[$lang];
        $saved = get_option(self::OPTION_VARS, []);
        if (!is_array($saved)) {
            $saved = [];
        }
        $get = static function (string $k, string $fallback) use ($saved): string {
            return (isset($saved[$k]) && is_string($saved[$k]) && trim($saved[$k]) !== '')
                ? trim($saved[$k])
                : $fallback;
        };
        $email = $get('contactEmail', (string) get_option('admin_email', $missing));
        return [
            'legalName'       => $get('legalName', (string) get_bloginfo('name')),
            'websiteUrl'      => $get('websiteUrl', (string) home_url('/')),
            'contactEmail'    => $email,
            'contactPhone'    => $get('contactPhone', $missing),
            'address'         => $get('address', $missing),
            'officerName'     => $get('officerName', $missing),
            'officerEmail'    => $get('officerEmail', $email),
            'reconsentMonths' => '12',
            'updatedDate'     => date_i18n(PolicyLanguage::date_format($lang)),
        ];
    }

    private static function interpolate(string $text, array $vars): string
    {
        return preg_replace_callback(
            '/\\{\\{(\\w+)\\}\\}/',
            static function (array $m) use ($vars): string {
                return isset($vars[$m[1]]) ? (string) $vars[$m[1]] : $m[0];
            },
            $text
        );
    }

    /**
     * Sections de reference FR/EN, miroir du template serveur 2026-06-09.1.
     * ES est une traduction de courtoisie de FR, sans changement de reference.
     * @return array<int, array{title: array<string,string>, paragraphs: array<int, array<string,string>>}>
     */
    private static function sections(): array
    {
        return [
            [
                'title' => [
                    'fr' => 'Qui nous sommes et qui est responsable',
                    'en' => 'Who we are and who is in charge',
                    'es' => 'Quiénes somos y quién es responsable',
                ],
                'paragraphs' => [
                    [
                        'fr' => '{{legalName}} (« nous ») exploite le site {{websiteUrl}}. La présente politique décrit quels renseignements personnels nous recueillons, pourquoi nous les recueillons, comment nous les utilisons, les communiquons et les protégeons, ainsi que vos droits. Elle est rédigée pour répondre aux exigences de la Loi 25 (Québec) et, le cas échéant, des autres lois applicables en matière de protection des renseignements personnels.',
                        'en' => '{{legalName}} (“we”) operates the website {{websiteUrl}}. This policy describes what personal information we collect, why we collect it, how we use, disclose and protect it, and what your rights are. It is written to meet the requirements of Quebec\'s Law 25 and, where applicable, other applicable privacy laws.',
                        'es' => '{{legalName}} («nosotros») opera el sitio {{websiteUrl}}. Esta política describe qué información personal recopilamos, por qué la recopilamos, cómo la utilizamos, comunicamos y protegemos, así como sus derechos. Está redactada para satisfacer los requisitos de la Ley 25 de Quebec y, cuando corresponda, de las demás leyes aplicables en materia de protección de la información personal.',
                    ],
                    [
                        'fr' => 'La personne responsable de la protection des renseignements personnels est {{officerName}}. Vous pouvez la joindre par courriel à {{officerEmail}}.',
                        'en' => 'The person in charge of the protection of personal information is {{officerName}}. You can reach them by email at {{officerEmail}}.',
                        'es' => 'La persona responsable de la protección de la información personal es {{officerName}}. Usted puede comunicarse con ella por correo electrónico a {{officerEmail}}.',
                    ],
                ],
            ],
            [
                'title' => [
                    'fr' => 'Renseignements que nous recueillons',
                    'en' => 'Information we collect',
                    'es' => 'Información que recopilamos',
                ],
                'paragraphs' => [
                    [
                        'fr' => 'Nous recueillons uniquement les renseignements nécessaires aux fins décrites dans la présente politique : les renseignements que vous nous fournissez volontairement (par exemple au moyen d\'un formulaire de contact) et certaines données techniques liées à votre visite (type de navigateur, pages consultées, selon vos choix de consentement).',
                        'en' => 'We only collect the information necessary for the purposes described in this policy: information you voluntarily provide to us (for example through a contact form) and certain technical data related to your visit (browser type, pages viewed, depending on your consent choices).',
                        'es' => 'Solo recopilamos la información necesaria para los fines descritos en esta política: la información que usted nos proporciona voluntariamente (por ejemplo, mediante un formulario de contacto) y ciertos datos técnicos relacionados con su visita (tipo de navegador, páginas consultadas, según sus opciones de consentimiento).',
                    ],
                ],
            ],
            [
                'title' => ['fr' => 'Pourquoi nous les utilisons', 'en' => 'Why we use it', 'es' => 'Por qué la utilizamos'],
                'paragraphs' => [
                    [
                        'fr' => 'Nous utilisons vos renseignements pour : répondre à vos demandes et vous fournir nos services; assurer le fonctionnement, la sécurité et l\'amélioration du site; respecter nos obligations légales; et, uniquement avec votre consentement, mesurer l\'audience du site ou réaliser des activités de marketing. Nous ne vendons jamais vos renseignements personnels.',
                        'en' => 'We use your information to: respond to your requests and provide our services; ensure the operation, security and improvement of the site; comply with our legal obligations; and, only with your consent, measure site traffic or carry out marketing activities. We never sell your personal information.',
                        'es' => 'Utilizamos su información para: responder a sus solicitudes y brindarle nuestros servicios; asegurar el funcionamiento, la seguridad y la mejora del sitio; cumplir con nuestras obligaciones legales; y, únicamente con su consentimiento, medir la audiencia del sitio o realizar actividades de marketing. Nunca vendemos su información personal.',
                    ],
                ],
            ],
            [
                'title' => ['fr' => 'Témoins (cookies)', 'en' => 'Cookies', 'es' => 'Cookies'],
                'paragraphs' => [
                    [
                        'fr' => 'Le site utilise des témoins (cookies) et technologies similaires. Les témoins non nécessaires sont bloqués tant que vous n\'avez pas donné votre consentement par catégorie au moyen de la fenêtre de gestion des témoins. Le tableau ci-dessous présente les témoins utilisés sur ce site.',
                        'en' => 'The site uses cookies and similar technologies. Non-necessary cookies are blocked until you give your consent per category through the cookie management window. The table below lists the cookies used on this site.',
                        'es' => 'El sitio utiliza cookies y tecnologías similares. Las cookies no necesarias se bloquean hasta que usted dé su consentimiento por categoría mediante la ventana de gestión de cookies. La tabla a continuación presenta las cookies utilizadas en este sitio.',
                    ],
                ],
            ],
            [
                'title' => [
                    'fr' => 'Votre consentement et son retrait',
                    'en' => 'Your consent and how to withdraw it',
                    'es' => 'Su consentimiento y cómo retirarlo',
                ],
                'paragraphs' => [
                    [
                        'fr' => 'À votre première visite, une fenêtre vous permet d\'accepter, de refuser ou de personnaliser les témoins par catégorie, refuser est aussi simple qu\'accepter, sans pénalité. Votre choix est conservé pendant {{reconsentMonths}} mois, après quoi il vous sera demandé de nouveau. Vous pouvez modifier ou retirer votre consentement à tout moment au moyen de l\'icône flottante de gestion des témoins affichée sur le site.',
                        'en' => 'On your first visit, a window lets you accept, decline or customize cookies by category, declining is as easy as accepting, with no penalty. Your choice is kept for {{reconsentMonths}} months, after which you will be asked again. You can change or withdraw your consent at any time using the floating cookie management icon displayed on the site.',
                        'es' => 'En su primera visita, una ventana le permite aceptar, rechazar o personalizar las cookies por categoría; rechazar es tan sencillo como aceptar, sin penalización. Su elección se conserva durante {{reconsentMonths}} meses, después de los cuales se le solicitará de nuevo. Usted puede modificar o retirar su consentimiento en cualquier momento mediante el ícono flotante de gestión de cookies que se muestra en el sitio.',
                    ],
                ],
            ],
            [
                'title' => ['fr' => 'Conservation', 'en' => 'Retention', 'es' => 'Conservación'],
                'paragraphs' => [
                    [
                        'fr' => 'Nous conservons vos renseignements personnels uniquement le temps nécessaire à la réalisation des fins pour lesquelles ils ont été recueillis, ou le temps requis par la loi. Lorsque ces fins sont accomplies, les renseignements sont détruits ou anonymisés de façon sécuritaire.',
                        'en' => 'We keep your personal information only as long as necessary to fulfill the purposes for which it was collected, or as required by law. Once these purposes are fulfilled, the information is securely destroyed or anonymized.',
                        'es' => 'Conservamos su información personal únicamente durante el tiempo necesario para cumplir los fines para los que fue recopilada, o durante el tiempo que exija la ley. Una vez cumplidos esos fines, la información se destruye o se anonimiza de forma segura.',
                    ],
                ],
            ],
            [
                'title' => [
                    'fr' => 'Communication à des tiers et hébergement',
                    'en' => 'Disclosure to third parties and hosting',
                    'es' => 'Comunicación a terceros y alojamiento',
                ],
                'paragraphs' => [
                    [
                        'fr' => 'Nous ne communiquons vos renseignements qu\'aux fournisseurs de services nécessaires à l\'exploitation du site (hébergement, envoi de courriels, outils de mesure d\'audience selon vos consentements), qui sont tenus contractuellement de les protéger, ou lorsque la loi l\'exige. Certains fournisseurs peuvent traiter des données à l\'extérieur du Québec ou du Canada; dans ce cas, la communication n\'a lieu qu\'après une évaluation tenant compte de la sensibilité des renseignements et des protections offertes.',
                        'en' => 'We only disclose your information to service providers necessary to operate the site (hosting, email delivery, audience measurement tools according to your consents), who are contractually required to protect it, or where required by law. Some providers may process data outside Quebec or Canada; in such cases, disclosure occurs only after an assessment taking into account the sensitivity of the information and the protections offered.',
                        'es' => 'Solo comunicamos su información a los proveedores de servicios necesarios para el funcionamiento del sitio (alojamiento, envío de correos electrónicos, herramientas de medición de audiencia según sus consentimientos), quienes están obligados contractualmente a protegerla, o cuando la ley lo exige. Algunos proveedores pueden tratar datos fuera de Quebec o de Canadá; en ese caso, la comunicación solo se realiza después de una evaluación que tenga en cuenta la sensibilidad de la información y las protecciones ofrecidas.',
                    ],
                ],
            ],
            [
                'title' => ['fr' => 'Vos droits', 'en' => 'Your rights', 'es' => 'Sus derechos'],
                'paragraphs' => [
                    [
                        'fr' => 'Vous avez le droit de demander l\'accès aux renseignements personnels que nous détenons à votre sujet, d\'en demander la rectification, de retirer votre consentement à leur utilisation ou communication, et de demander la cessation de leur diffusion dans les cas prévus par la loi. Pour exercer ces droits, écrivez à {{officerEmail}}. Nous répondrons dans les 30 jours. Si vous êtes insatisfait de notre réponse, vous pouvez déposer une plainte auprès de la Commission d\'accès à l\'information du Québec (CAI).',
                        'en' => 'You have the right to request access to the personal information we hold about you, to request its rectification, to withdraw your consent to its use or disclosure, and to request that its dissemination cease in the cases provided by law. To exercise these rights, write to {{officerEmail}}. We will respond within 30 days. If you are dissatisfied with our response, you may file a complaint with the Commission d\'accès à l\'information du Québec (CAI).',
                        'es' => 'Usted tiene derecho a solicitar el acceso a la información personal que tenemos sobre usted, solicitar su rectificación, retirar su consentimiento para su uso o comunicación y solicitar el cese de su difusión en los casos previstos por la ley. Para ejercer estos derechos, escriba a {{officerEmail}}. Responderemos en un plazo de 30 días. Si usted no está satisfecho con nuestra respuesta, puede presentar una queja ante la Commission d’accès à l’information du Québec (CAI).',
                    ],
                ],
            ],
            [
                'title' => ['fr' => 'Sécurité', 'en' => 'Security', 'es' => 'Seguridad'],
                'paragraphs' => [
                    [
                        'fr' => 'Nous appliquons des mesures de sécurité raisonnables et proportionnées à la sensibilité des renseignements : chiffrement des communications (TLS), contrôle des accès et minimisation des données. Aucun système n\'est toutefois infaillible; en cas d\'incident de confidentialité présentant un risque de préjudice sérieux, nous vous en informerons ainsi que la CAI, conformément à la loi.',
                        'en' => 'We apply security measures that are reasonable and proportionate to the sensitivity of the information: encrypted communications (TLS), access controls and data minimization. No system is infallible, however; in the event of a confidentiality incident presenting a risk of serious injury, we will notify you and the CAI as required by law.',
                        'es' => 'Aplicamos medidas de seguridad razonables y proporcionales a la sensibilidad de la información: cifrado de las comunicaciones (TLS), control de acceso y minimización de los datos. Sin embargo, ningún sistema es infalible; en caso de un incidente de confidencialidad que presente un riesgo de perjuicio grave, se lo notificaremos a usted y a la CAI, de acuerdo con la ley.',
                    ],
                ],
            ],
            [
                'title' => [
                    'fr' => 'Modifications de la présente politique',
                    'en' => 'Changes to this policy',
                    'es' => 'Modificaciones de esta política',
                ],
                'paragraphs' => [
                    [
                        'fr' => 'Nous pouvons mettre à jour la présente politique de temps à autre, notamment lorsque les lois ou nos pratiques changent. La date de la dernière mise à jour figure en haut de la page. En cas de changement important touchant le traitement de vos renseignements, votre consentement sera demandé de nouveau lorsque la loi l\'exige.',
                        'en' => 'We may update this policy from time to time, in particular when laws or our practices change. The date of the last update appears at the top of the page. In the event of a significant change affecting the processing of your information, your consent will be requested again where required by law.',
                        'es' => 'Podemos actualizar esta política de vez en cuando, en particular cuando cambien las leyes o nuestras prácticas. La fecha de la última actualización figura en la parte superior de la página. En caso de un cambio importante que afecte el tratamiento de su información, se le solicitará nuevamente su consentimiento cuando la ley lo exija.',
                    ],
                ],
            ],
            [
                'title' => ['fr' => 'Nous joindre', 'en' => 'Contact us', 'es' => 'Cómo contactarnos'],
                'paragraphs' => [
                    [
                        'fr' => 'Pour toute question concernant la présente politique ou vos renseignements personnels : {{legalName}}, {{address}}. Courriel : {{contactEmail}}. Téléphone : {{contactPhone}}.',
                        'en' => 'For any question about this policy or your personal information: {{legalName}}, {{address}}. Email: {{contactEmail}}. Phone: {{contactPhone}}.',
                        'es' => 'Para cualquier pregunta sobre esta política o su información personal: {{legalName}}, {{address}}. Correo electrónico: {{contactEmail}}. Teléfono: {{contactPhone}}.',
                    ],
                ],
            ],
        ];
    }

    public static function render(string $lang, string $appearance = 'auto'): string
    {
        $lang = Langues::normaliser($lang, code_exact: true, inclure_inactives: true);
        $vars = self::variables($lang);

        $titles = ['fr' => 'Politique de confidentialité', 'en' => 'Privacy Policy', 'es' => 'Política de privacidad'];
        $updated_labels = ['fr' => 'Dernière mise à jour : ', 'en' => 'Last updated: ', 'es' => 'Última actualización: '];
        $title = $titles[$lang];
        $updated = $updated_labels[$lang] . $vars['updatedDate'];
        $disclaimers = [
            'fr' => 'Ce document est généré à partir d\'un modèle fourni à titre informatif par Pratcom Média inc. et ne constitue pas un avis juridique. ' . $vars['legalName'] . ' demeure responsable de la conformité de ses pratiques et de l\'exactitude des renseignements présentés. Pour toute question juridique, consultez un conseiller qualifié.',
            'en' => 'This document is generated from a template provided for informational purposes by Pratcom Média inc. and does not constitute legal advice. ' . $vars['legalName'] . ' remains responsible for the compliance of its practices and the accuracy of the information presented. For any legal question, consult a qualified advisor.',
            'es' => 'Este documento se genera a partir de una plantilla proporcionada con fines informativos por Pratcom Média inc. y no constituye asesoría jurídica. ' . $vars['legalName'] . ' sigue siendo responsable de la conformidad de sus prácticas y de la exactitud de la información presentada. Para cualquier consulta jurídica, consulte a un asesor calificado.',
        ];
        $disclaimer = $disclaimers[$lang];

        $out  = '<article class="pratcom-policy" lang="' . esc_attr($lang) . '">';
        $out .= PolicyLanguage::notice($lang);
        $out .= '<h1 class="pratcom-policy-title">' . esc_html($title) . '</h1>';
        $out .= '<p class="pratcom-policy-updated"><em>' . esc_html($updated) . '</em></p>';

        $cookie_section_index = 3; // section « Témoins »
        $sections = self::sections();
        // Contenu personnalise insere AVANT les 2 sections de cloture
        // (Modifications de la politique + Nous joindre), c.-a-d. juste apres Securite.
        $custom_before_index = count($sections) - 2;
        foreach ($sections as $i => $section) {
            if ($i === $custom_before_index) {
                $out .= CustomContent::render_section($lang);
            }
            $out .= '<section><h2>' . esc_html($section['title'][$lang]) . '</h2>';
            foreach ($section['paragraphs'] as $p) {
                $out .= '<p>' . esc_html(self::interpolate($p[$lang], $vars)) . '</p>';
            }
            if ($i === $cookie_section_index) {
                $out .= self::render_cookie_table($lang, $appearance);
            }
            $out .= '</section>';
        }

        $out .= '<hr class="pratcom-policy-sep" /><p class="pratcom-policy-disclaimer"><small>'
            . esc_html($disclaimer) . '</small></p>';
        $out .= '</article>';
        return $out;
    }

    /**
     * Témoins intégrés à la politique, DYNAMIQUE, rendu en cartes (CookieCards).
     *
     * Source = CookieScan::merged_rows($lang) : fusion dédupliquée des presets
     * sélectionnés (Presets::cookie_rows) + liste manuelle (OPTION_COOKIES) +
     * noms détectés par le mini-scan local. Les entrées manuelles sont
     * conservées (jamais écrasées). 100 % local, zéro appel serveur.
     *
     * ⚠️ RENDU PUBLIC : les témoins « non classés » (unclassified) sont exclus
     * de ce tableau, ils ne doivent jamais paraître côté visiteur. Ils restent
     * visibles dans l'onglet d'administration pour être classés.
     */
    private static function render_cookie_table(string $lang, string $appearance = 'auto'): string
    {
        $cookies = array_values(array_filter(
            CookieScan::merged_rows($lang),
            static function ($c): bool {
                return is_array($c) && (string) ($c['category'] ?? '') !== 'unclassified';
            }
        ));
        if (!count($cookies)) {
            $messages = [
                'fr' => 'La liste des témoins n\'a pas encore été remplie. Elle peut être complétée depuis les réglages Pratcom Connect (presets, liste manuelle ou scan local).',
                'en' => 'The cookie list has not been completed yet. It can be filled in from the Pratcom Connect settings (presets, manual list or local scan).',
                'es' => 'La lista de cookies aún no se ha completado. Puede completarse desde los ajustes de Pratcom Connect (ajustes predefinidos, lista manual o escaneo local).',
            ];
            $msg = $messages[$lang];
            return '<p class="pratcom-policy-cookies-empty"><em>' . esc_html($msg) . '</em></p>';
        }

        return CookieCards::render($cookies, $lang, $appearance, true);
    }
}
