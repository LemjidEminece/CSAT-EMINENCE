<?php
declare(strict_types=1);

/** Partie publique : configuration du questionnaire, état du lien, enregistrement d'une réponse. */
final class Survey
{
    public const SEGMENT_KEYS = ['low' => 'dissatisfied', 'mid' => 'neutral', 'high' => 'satisfied'];

    /** Longueur maximale du nom du projet. */
    public const CONTEXT_MAX = 120;

    public static function segmentKey(int $score, array $thresholds): string
    {
        if ($score <= $thresholds['dissatisfied_max']) {
            return 'low';
        }
        return $score <= $thresholds['neutral_max'] ? 'mid' : 'high';
    }

    public static function testimonialLabel(?string $choice): string
    {
        return ['accepted' => 'Autorise la publication', 'not_accepted' => 'N’a pas autorisé'][(string)$choice] ?? '';
    }

    /** Colonne en base d'un critère. */
    public static function criterionColumn(string $key): string
    {
        return 'crit_' . $key;
    }

    /** Notes des critères d'une réponse : [clé => 1..5 ou null (Non applicable)]. */
    public static function criteria(array $r): array
    {
        $out = [];
        foreach (Settings::CRITERIA as $c) {
            $v = $r[self::criterionColumn($c)] ?? null;
            $out[$c] = $v === null || $v === '' ? null : (int)$v;
        }
        return $out;
    }

    /** Question ouverte et réponse : [['question' => …, 'answer' => …]]. */
    public static function qa(array $r): array
    {
        return [['question' => (string)($r['comment_question'] ?? ''), 'answer' => (string)($r['comment'] ?? '')]];
    }

    /** Signature du lien : calculée sur l'ID du deal (propriété deal hubspot.signature_property). */
    public static function signature(string $dealId): string
    {
        return substr(hash_hmac('sha256', 'csat|' . $dealId, (string) Config::get('app_secret')), 0, 24);
    }

    /** ID du contact facultatif passé dans le lien (&contact=…) : '' si absent, null si invalide. */
    public static function contactParam($v): ?string
    {
        $v = trim(is_string($v) ? $v : '');
        return preg_match('/^[0-9]{0,20}$/', $v) ? $v : null;
    }

    /** Référence du projet / de la livraison passée dans le lien (&ref=…) : vide si absente, null si invalide. */
    public static function deliveryRef($ref): ?string
    {
        $ref = trim(is_string($ref) ? $ref : '');
        return preg_match('/^[A-Za-z0-9_.:-]{0,64}$/', $ref) ? $ref : null;
    }

    /** Configuration publique : uniquement les textes et la logique d'affichage. */
    public static function publicConfig(): array
    {
        $s = Settings::survey();
        return [
            'version'          => $s['version'],
            'languages'        => $s['languages'],
            'default_language' => $s['default_language'],
            'consent'          => $s['consent'],
            'criteria'         => Settings::CRITERIA,
            'texts'            => array_intersect_key($s['texts'], array_flip($s['languages'])),
            'allow_preview'    => (bool) Config::get('survey.allow_preview', false),
            // Protection anti-robot (reCAPTCHA v3) : null si désactivée.
            'captcha'          => Captcha::publicConfig(),
        ];
    }

    public static function activeCampaign(?string $code = null): ?array
    {
        if ($code !== null && $code !== '') {
            $c = Db::one('SELECT * FROM csat_campaigns WHERE code = ?', [$code]);
        } else {
            $c = Db::one('SELECT * FROM csat_campaigns WHERE is_active = 1 ORDER BY id DESC LIMIT 1');
        }
        return $c ?: null;
    }

    private static function isOpen(array $campaign): bool
    {
        $now = Db::now();
        return (int)$campaign['is_active'] === 1
            && (empty($campaign['starts_at']) || $campaign['starts_at'] <= $now)
            && (empty($campaign['ends_at']) || $campaign['ends_at'] >= $now);
    }

    /** Vérifie le format de l'ID du deal HubSpot et la signature éventuelle. */
    private static function checkLink(string $id, ?string $sig): void
    {
        if (!preg_match('/^[0-9]{1,20}$/', $id)) {
            throw new HttpError(400, 'invalid_link');
        }
        if (Config::get('survey.require_signature')) {
            if (!is_string($sig) || !hash_equals(self::signature($id), $sig)) {
                throw new HttpError(403, 'invalid_link');
            }
        }
    }

    /** État du lien, sans aucune donnée de réponse : open | answered | closed | invalid. */
    public static function status(array $q): array
    {
        RateLimit::hit('status:' . Http::ipHash(), 120, 3600);
        try {
            self::checkLink((string)($q['id'] ?? ''), $q['sig'] ?? null);
        } catch (HttpError $e) {
            return ['state' => 'invalid'];
        }
        $ref = self::deliveryRef($q['ref'] ?? '');
        $contact = self::contactParam($q['contact'] ?? '');
        if ($ref === null || $contact === null) {
            return ['state' => 'invalid'];
        }
        $campaign = self::activeCampaign($q['c'] ?? null);
        if (!$campaign || !self::isOpen($campaign)) {
            return ['state' => 'closed'];
        }
        $done = Db::one(
            'SELECT id FROM csat_responses WHERE campaign_id = ? AND hubspot_deal_id = ? AND hubspot_contact_id = ? AND delivery_ref = ?',
            [$campaign['id'], (string)$q['id'], $contact, $ref]
        );
        return ['state' => $done ? 'answered' : 'open'];
    }

    public static function submit(array $b): array
    {
        RateLimit::hit('submit:' . Http::ipHash(), (int) Config::get('survey.rate_limit_per_hour', 30), 3600);

        $id = (string)($b['dealId'] ?? '');
        self::checkLink($id, $b['sig'] ?? null);
        Captcha::verifySubmission($b['captchaToken'] ?? null);
        $ref = self::deliveryRef($b['ref'] ?? '');
        $contact = self::contactParam($b['contactId'] ?? '');
        if ($ref === null || $contact === null) {
            throw new HttpError(400, 'invalid_link');
        }

        $campaign = self::activeCampaign($b['campaign'] ?? null);
        if (!$campaign || !self::isOpen($campaign)) {
            throw new HttpError(410, 'campaign_closed');
        }

        $s = Settings::survey();
        $lang = in_array($b['language'] ?? '', $s['languages'], true) ? $b['language'] : $s['default_language'];

        $score = $b['score'] ?? null;
        if (!is_int($score) || $score < 1 || $score > 5) {
            throw new HttpError(422, 'invalid_score');
        }
        $segKey = self::segmentKey($score, $s['thresholds']);

        // Nom du projet : obligatoire (pré-rempli par le lien ou saisi par le client).
        $project = trim(preg_replace('/\s+/u', ' ', is_string($b['project'] ?? null) ? $b['project'] : '') ?? '');
        if ($project === '' || mb_strlen($project) > self::CONTEXT_MAX) {
            throw new HttpError(422, 'invalid_project');
        }

        // Critères : chacun noté 1 à 5 ou « na » (Non applicable, enregistré vide).
        $given = $b['criteria'] ?? null;
        if (!is_array($given)) {
            throw new HttpError(422, 'invalid_criteria');
        }
        $criteria = [];
        foreach (Settings::CRITERIA as $c) {
            $v = $given[$c] ?? null;
            if ($v === 'na') {
                $criteria[self::criterionColumn($c)] = null;
            } elseif (is_int($v) && $v >= 1 && $v <= 5) {
                $criteria[self::criterionColumn($c)] = $v;
            } else {
                throw new HttpError(422, 'invalid_criteria');
            }
        }

        $comment = trim(is_string($b['comment'] ?? null) ? $b['comment'] : '');
        if ($comment === '' || mb_strlen($comment) > (int) Config::get('survey.max_answer_length', 5000)) {
            throw new HttpError(422, 'invalid_comment');
        }

        // Case « J'autorise Eminence Group à publier … ».
        $testimonial = null;
        if (!empty($s['consent']['enabled'])) {
            $testimonial = !empty($b['testimonialChecked']) ? 'accepted' : 'not_accepted';
        }

        // Le deal doit exister dans HubSpot ; le contact éventuel doit être associé à ce deal.
        // (Ancien nom de l'option, verify_contact_in_hubspot, encore accepté.)
        $verify = Config::get('survey.verify_deal_in_hubspot', Config::get('survey.verify_contact_in_hubspot', true));
        if (HubSpot::enabled() && $verify) {
            try {
                $deal = HubSpot::getDeal($id);
                if ($deal === null || ($contact !== '' && !in_array($contact, $deal['contacts'], true))) {
                    throw new HttpError(403, 'invalid_link');
                }
            } catch (RuntimeException $e) {
                // HubSpot indisponible : la réponse est gardée et sera synchronisée plus tard.
                if ($e instanceof HttpError) {
                    throw $e;
                }
            }
        }

        $publicId = bin2hex(random_bytes(16));
        try {
            $responseId = Db::insert('csat_responses', [
                'public_id'           => $publicId,
                'campaign_id'         => (int)$campaign['id'],
                'hubspot_deal_id'     => $id,
                'hubspot_contact_id'  => $contact,
                'delivery_ref'        => $ref,
                'language'            => $lang,
                'score'               => $score,
                'segment'             => self::SEGMENT_KEYS[$segKey],
                'project'             => $project,
            ] + $criteria + [
                'comment_question'    => $s['texts'][$lang]['commentTitle'],
                'comment'             => $comment,
                'testimonial_choice'  => $testimonial,
                'survey_version'      => $s['version'],
                'hubspot_sync_status' => HubSpot::enabled() ? 'pending' : 'disabled',
                'ip_hash'             => Http::ipHash(),
                'user_agent'          => mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
                'created_at'          => Db::now(),
            ]);
        } catch (PDOException $e) {
            if (Db::isUniqueViolation($e)) {
                throw new HttpError(409, 'already_answered');
            }
            throw $e;
        }

        // La réponse est enregistrée : la synchronisation HubSpot ne peut plus la faire échouer.
        if (HubSpot::enabled()) {
            HubSpot::syncResponse($responseId);
        }
        return ['status' => 'saved', 'responseId' => $publicId];
    }
}
