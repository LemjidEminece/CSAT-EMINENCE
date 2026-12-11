<?php
declare(strict_types=1);

/**
 * Contenu du questionnaire CSAT, modifiable depuis le back-office.
 * Les valeurs par défaut reprennent mot pour mot la maquette « Eminence_CSAT_White.html ».
 *
 * Parcours : note globale (1-5) → 4 critères (1-5 ou Non applicable) → commentaire + case témoignage.
 */
final class Settings
{
    /** Critères notés : clés fixes (colonnes en base et propriétés HubSpot), libellés modifiables. */
    public const CRITERIA = ['understanding', 'deliverables', 'communication', 'deadlines'];

    /** Clés de texte obligatoires dans chaque langue. */
    public const TEXT_KEYS = [
        'title', 'tagline', 'introTitle',
        'projectLabel', 'projectPlaceholder', 'projectFallback', 'description',
        'ratingBefore', 'ratingAfter', 'label1', 'label2', 'label3', 'label4', 'label5', 'na',
        'criteriaTitle', 'criteriaColumn', 'commentTitle',
        'placeholder', 'validate', 'submit', 'back', 'question', 'error', 'errorRating',
        'consent',
        'thanksTitle', 'thanksText', 'sending', 'sendError', 'captchaError',
        'alreadyTitle', 'alreadyText', 'invalidTitle', 'invalidText', 'closedTitle', 'closedText',
        'previewNotice', 'footerAddress1', 'footerAddress2', 'footerPhone', 'footerCopy',
    ];

    /** Textes pouvant rester vides. */
    private const OPTIONAL_KEYS = ['footerAddress2', 'footerPhone', 'tagline', 'ratingAfter'];

    /** Morceaux de phrase dont les espaces en début / fin comptent. */
    private const UNTRIMMED_KEYS = ['ratingBefore', 'ratingAfter'];

    public static function defaults(): array
    {
        return [
            'version'          => '2026-csat-v2',
            'default_language' => 'en',
            'languages'        => ['fr', 'en'],
            // Segments de la note globale : 1-2 insatisfait · 3 neutre · 4-5 satisfait.
            'thresholds'       => ['dissatisfied_max' => 2, 'neutral_max' => 3],
            // Case « J'autorise Eminence Group à publier … » sous le commentaire (tous les clients).
            'consent'          => ['enabled' => true],
            'texts' => [
                'fr' => [
                    'title'              => 'Eminence Group — CSAT',
                    'tagline'            => 'The intelligence that transforms',
                    'introTitle'         => 'Votre avis sur votre projet avec Eminence',
                    'projectLabel'       => 'Nom du projet',
                    'projectPlaceholder' => 'Saisissez le nom du projet',
                    'projectFallback'    => 'Nom du projet',
                    'description'        => 'Votre retour nous aidera à comprendre ce qui a bien fonctionné et à améliorer nos prochains projets.',
                    'ratingBefore'       => 'Dans l’ensemble, quel est votre niveau de satisfaction concernant le projet « ',
                    'ratingAfter'        => ' » réalisé avec Eminence ?',
                    'label1'             => 'Très insatisfait(e)',
                    'label2'             => 'Insatisfait(e)',
                    'label3'             => 'Ni satisfait(e) ni insatisfait(e)',
                    'label4'             => 'Satisfait(e)',
                    'label5'             => 'Très satisfait(e)',
                    'na'                 => 'Non applicable',
                    'criteriaTitle'      => 'Pour ce projet, quel est votre niveau de satisfaction concernant chacun des aspects suivants ?',
                    'criteriaColumn'     => 'Critères',
                    'commentTitle'       => 'En repensant à ce projet, qu’avez-vous particulièrement apprécié ou que pourrions-nous améliorer ?',
                    'placeholder'        => 'Votre réponse…',
                    'validate'           => 'Valider',
                    'submit'             => 'Envoyer mon avis',
                    'back'               => 'Précédent',
                    'question'           => 'Question',
                    'error'              => 'Merci de renseigner ce champ.',
                    'errorRating'        => 'Merci de sélectionner une note ou Non applicable.',
                    'consent'            => 'J’autorise Eminence Group à publier tout ou partie de mon commentaire comme témoignage client sur son site internet et ses réseaux sociaux, avec mon nom et celui de mon entreprise. Tout extrait publié respectera le sens de mon commentaire.',
                    'thanksTitle'        => 'Merci pour votre retour.',
                    'thanksText'         => 'Votre avis nous aide à améliorer nos prochains projets.',
                    'sending'            => 'Envoi en cours…',
                    'sendError'          => "Votre avis n'a pas pu être enregistré. Vérifiez votre connexion puis cliquez à nouveau sur Envoyer mon avis.",
                    'captchaError'       => "La vérification anti-robot n'a pas abouti. Désactivez un éventuel bloqueur de publicité, rechargez la page puis cliquez à nouveau sur Envoyer mon avis.",
                    'alreadyTitle'       => 'Vous avez déjà répondu.',
                    'alreadyText'        => 'Votre avis sur ce projet a bien été enregistré. Merci pour le temps que vous nous avez accordé.',
                    'invalidTitle'       => 'Ce lien n’est pas valide.',
                    'invalidText'        => 'Utilisez le lien personnel reçu par email. Si le problème persiste, contactez votre interlocuteur Eminence Group.',
                    'closedTitle'        => 'Cette enquête est terminée.',
                    'closedText'         => 'Merci de votre intérêt. Les réponses ne sont plus acceptées pour cette campagne.',
                    'previewNotice'      => 'Mode aperçu : aucune réponse ne sera enregistrée.',
                    'footerAddress1'     => 'Rue du Grand-Pré 64/66',
                    'footerAddress2'     => '1202 Genève',
                    'footerPhone'        => '+41 22 731 10 76',
                    'footerCopy'         => '2026 Eminence-group . All rights reserved',
                    'criteria' => [
                        'understanding' => 'La compréhension de vos enjeux par notre équipe',
                        'deliverables'  => 'La qualité des livrables',
                        'communication' => 'La clarté de nos échanges tout au long du projet',
                        'deadlines'     => 'Le respect des délais convenus',
                    ],
                ],
                'en' => [
                    'title'              => 'Eminence Group — CSAT',
                    'tagline'            => 'The intelligence that transforms',
                    'introTitle'         => 'Your feedback on your project with Eminence',
                    'projectLabel'       => 'Project name',
                    'projectPlaceholder' => 'Enter the project name',
                    'projectFallback'    => 'Project Name',
                    'description'        => 'Your feedback will help us understand what worked well and improve our future projects.',
                    'ratingBefore'       => 'Overall, how satisfied are you with the “',
                    'ratingAfter'        => '” project carried out with Eminence?',
                    'label1'             => 'Very dissatisfied',
                    'label2'             => 'Dissatisfied',
                    'label3'             => 'Neither satisfied nor dissatisfied',
                    'label4'             => 'Satisfied',
                    'label5'             => 'Very satisfied',
                    'na'                 => 'Not applicable',
                    'criteriaTitle'      => 'For this project, how satisfied are you with each of the following aspects?',
                    'criteriaColumn'     => 'Criteria',
                    'commentTitle'       => 'Looking back on this project, what did you particularly appreciate, or what could we improve?',
                    'placeholder'        => 'Your answer…',
                    'validate'           => 'Confirm',
                    'submit'             => 'Submit my feedback',
                    'back'               => 'Previous',
                    'question'           => 'Question',
                    'error'              => 'Please complete this field.',
                    'errorRating'        => 'Please select a rating or Not applicable.',
                    'consent'            => 'I authorize Eminence Group to publish all or part of my comment as a customer testimonial on its website and social media, including my name and my company’s name. Any published excerpt will accurately reflect the meaning of my comment.',
                    'thanksTitle'        => 'Thank you for your feedback.',
                    'thanksText'         => 'Your feedback helps us improve our future projects.',
                    'sending'            => 'Sending…',
                    'sendError'          => 'Your feedback could not be saved. Check your connection, then click Submit my feedback again.',
                    'captchaError'       => 'The anti-robot check did not succeed. Disable any ad blocker, reload the page, then click Submit my feedback again.',
                    'alreadyTitle'       => 'You have already answered.',
                    'alreadyText'        => 'Your feedback on this project has been recorded. Thank you for your time.',
                    'invalidTitle'       => 'This link is not valid.',
                    'invalidText'        => 'Please use the personal link you received by email. If the problem persists, contact your Eminence Group representative.',
                    'closedTitle'        => 'This survey is closed.',
                    'closedText'         => 'Thank you for your interest. Answers are no longer accepted for this campaign.',
                    'previewNotice'      => 'Preview mode: no answer will be saved.',
                    'footerAddress1'     => 'Rue du Grand-Pré 64/66',
                    'footerAddress2'     => '1202 Geneva',
                    'footerPhone'        => '+41 22 731 10 76',
                    'footerCopy'         => '2026 Eminence-group . All rights reserved',
                    'criteria' => [
                        'understanding' => 'Our team’s understanding of your challenges',
                        'deliverables'  => 'The quality of the deliverables',
                        'communication' => 'The clarity of our communication throughout the project',
                        'deadlines'     => 'Adherence to agreed-upon deadlines',
                    ],
                ],
            ],
        ];
    }

    public static function survey(): array
    {
        $row = Db::one('SELECT setting_value FROM csat_settings WHERE setting_key = ?', ['survey']);
        if (!$row) {
            return self::defaults();
        }
        $data = json_decode($row['setting_value'], true);
        return is_array($data) ? self::complete($data) : self::defaults();
    }

    /** Complète un contenu enregistré avec les réglages et textes apparus depuis, sans toucher au reste. */
    private static function complete(array $data): array
    {
        $def = self::defaults();
        // Contenu enregistré avec le premier questionnaire (livrable, rappel, questions par segment) :
        // on repart des textes de la nouvelle maquette en gardant langues et seuils.
        if (!isset($data['texts']['fr']['criteria'])) {
            foreach (['languages', 'default_language', 'thresholds'] as $k) {
                if (isset($data[$k])) {
                    $def[$k] = $data[$k];
                }
            }
            return $def;
        }
        foreach (['consent', 'thresholds'] as $k) {
            if (!isset($data[$k]) || !is_array($data[$k])) {
                $data[$k] = $def[$k];
            }
        }
        foreach (['fr', 'en'] as $lang) {
            foreach (self::TEXT_KEYS as $k) {
                if (!isset($data['texts'][$lang][$k]) || ($data['texts'][$lang][$k] === '' && !in_array($k, self::OPTIONAL_KEYS, true))) {
                    $data['texts'][$lang][$k] = $def['texts'][$lang][$k];
                }
            }
            foreach (self::CRITERIA as $c) {
                if (empty($data['texts'][$lang]['criteria'][$c])) {
                    $data['texts'][$lang]['criteria'][$c] = $def['texts'][$lang]['criteria'][$c];
                }
            }
        }
        return $data;
    }

    public static function saveSurvey(array $data, ?int $adminId): array
    {
        $clean = self::validate($data);
        $json = json_encode($clean, JSON_UNESCAPED_UNICODE);
        $exists = Db::one('SELECT setting_key FROM csat_settings WHERE setting_key = ?', ['survey']);
        if ($exists) {
            Db::update('csat_settings', ['setting_value' => $json, 'updated_at' => Db::now(), 'updated_by' => $adminId], 'setting_key = :k', [':k' => 'survey']);
        } else {
            Db::insert('csat_settings', ['setting_key' => 'survey', 'setting_value' => $json, 'updated_at' => Db::now(), 'updated_by' => $adminId]);
        }
        return $clean;
    }

    /** Valide et normalise le contenu ; lève 422 avec un message lisible en cas d'erreur. */
    public static function validate(array $d): array
    {
        $fail = fn(string $m) => throw new HttpError(422, 'invalid_settings', $m);

        $version = trim((string)($d['version'] ?? ''));
        if ($version === '' || mb_strlen($version) > 40) {
            $fail('La version du questionnaire est obligatoire (40 caractères maximum).');
        }
        $dm = $d['thresholds']['dissatisfied_max'] ?? null;
        $nm = $d['thresholds']['neutral_max'] ?? null;
        if (!is_int($dm) || !is_int($nm) || $dm < 1 || $nm <= $dm || $nm > 4) {
            $fail('Seuils invalides : il faut 1 ≤ fin des insatisfaits < fin des neutres ≤ 4.');
        }
        $languages = array_values(array_intersect(['fr', 'en'], (array)($d['languages'] ?? [])));
        if (!$languages) {
            $fail('Au moins une langue doit être active.');
        }
        $default = in_array($d['default_language'] ?? '', $languages, true) ? $d['default_language'] : $languages[0];

        $texts = [];
        foreach (['fr', 'en'] as $lang) {
            $src = $d['texts'][$lang] ?? null;
            if (!is_array($src)) {
                $fail("Textes manquants pour la langue $lang.");
            }
            foreach (self::TEXT_KEYS as $k) {
                $raw = (string)($src[$k] ?? '');
                $v = in_array($k, self::UNTRIMMED_KEYS, true) ? $raw : trim($raw);
                if (trim($v) === '' && !in_array($k, self::OPTIONAL_KEYS, true)) {
                    $fail("Texte « $k » vide en $lang.");
                }
                if (mb_strlen($v) > 1000) {
                    $fail("Texte « $k » trop long en $lang (1000 caractères maximum).");
                }
                $texts[$lang][$k] = $v;
            }
            foreach (self::CRITERIA as $c) {
                $v = trim((string)($src['criteria'][$c] ?? ''));
                if ($v === '' || mb_strlen($v) > 300) {
                    $fail("Le libellé du critère « $c » en $lang est obligatoire (300 caractères maximum).");
                }
                $texts[$lang]['criteria'][$c] = $v;
            }
        }

        return [
            'version'          => $version,
            'default_language' => $default,
            'languages'        => $languages,
            'thresholds'       => ['dissatisfied_max' => $dm, 'neutral_max' => $nm],
            'consent'          => ['enabled' => (bool)($d['consent']['enabled'] ?? true)],
            'texts'            => $texts,
        ];
    }
}
