<?php
declare(strict_types=1);

/**
 * Client HubSpot minimal (API CRM v3, jeton de Private App).
 * Le jeton ne quitte jamais le serveur.
 */
final class HubSpot
{
    private const BASE = 'https://api.hubapi.com';
    /** Types d'association HubSpot « note → contact » et « note → deal ». */
    private const NOTE_TO_CONTACT = 202;
    private const NOTE_TO_DEAL = 214;

    public static function enabled(): bool
    {
        return (bool) Config::get('hubspot.enabled') && Config::get('hubspot.access_token') !== '';
    }

    /** @return array{0:int,1:array} statut HTTP et corps décodé */
    public static function request(string $method, string $path, ?array $body = null): array
    {
        // Tests locaux uniquement : en développement, l'API HubSpot peut pointer vers un faux serveur.
        $base = Config::isDev() ? (string) Config::get('hubspot.base_url', self::BASE) : self::BASE;
        $ch = curl_init($base . $path);
        $headers = [
            'Authorization: Bearer ' . Config::get('hubspot.access_token'),
            'Accept: application/json',
        ];
        if ($body !== null) {
            $headers[] = 'Content-Type: application/json';
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE));
        }
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => (int) Config::get('hubspot.timeout', 8),
            CURLOPT_CONNECTTIMEOUT => 5,
        ]);
        $raw = curl_exec($ch);
        if ($raw === false) {
            $err = curl_error($ch);
            throw new RuntimeException('HubSpot injoignable : ' . $err);
        }
        // Pas de curl_close() : sans effet depuis PHP 8.0 et obsolète en PHP 8.5.
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $data = json_decode((string)$raw, true);
        return [$status, is_array($data) ? $data : []];
    }

    /** Renvoie le contact ou null s'il n'existe pas. */
    public static function getContact(string $contactId): ?array
    {
        [$status, $data] = self::request('GET', '/crm/v3/objects/contacts/' . rawurlencode($contactId)
            . '?properties=email,firstname,lastname,company,hubspot_owner_id');
        if ($status === 404) {
            return null;
        }
        if ($status >= 300) {
            throw new RuntimeException('Lecture du contact HubSpot impossible (HTTP ' . $status . ') : ' . ($data['message'] ?? ''));
        }
        return $data['properties'] ?? [];
    }

    /**
     * Renvoie le deal (propriétés + IDs des contacts et entreprises associés) ou null s'il n'existe pas.
     * @return array{properties:array,contacts:string[],companies:string[]}|null
     */
    public static function getDeal(string $dealId): ?array
    {
        [$status, $data] = self::request('GET', '/crm/v3/objects/deals/' . rawurlencode($dealId)
            . '?properties=dealname,hubspot_owner_id&associations=contacts,companies');
        if ($status === 404) {
            return null;
        }
        if ($status >= 300) {
            throw new RuntimeException('Lecture du deal HubSpot impossible (HTTP ' . $status . ') : ' . ($data['message'] ?? ''));
        }
        $ids = fn(string $type) => array_values(array_unique(array_map(
            fn($a) => (string)($a['toObjectId'] ?? $a['id'] ?? ''),
            $data['associations'][$type]['results'] ?? []
        )));
        return ['properties' => $data['properties'] ?? [], 'contacts' => $ids('contacts'), 'companies' => $ids('companies')];
    }

    /** Nom d'une entreprise HubSpot (null si introuvable). */
    private static function companyName(string $companyId): ?string
    {
        [$status, $data] = self::request('GET', '/crm/v3/objects/companies/' . rawurlencode($companyId) . '?properties=name');
        return $status < 300 ? ($data['properties']['name'] ?? null) : null;
    }

    /**
     * Écrit la réponse dans le deal (propriétés csat_*) et ajoute une note sur sa timeline
     * (et sur celle du contact s'il est dans le lien).
     * Met à jour le statut de synchronisation de la réponse. Ne lève pas d'exception.
     */
    public static function syncResponse(int $responseId): bool
    {
        $r = Db::one('SELECT r.*, c.code AS campaign_code FROM csat_responses r JOIN csat_campaigns c ON c.id = r.campaign_id WHERE r.id = ?', [$responseId]);
        if (!$r) {
            return false;
        }
        if (!self::enabled()) {
            Db::update('csat_responses', ['hubspot_sync_status' => 'disabled', 'hubspot_sync_error' => null], 'id = :id', [':id' => $responseId]);
            return false;
        }
        try {
            if ((string)$r['hubspot_deal_id'] === '') {
                throw new RuntimeException('Réponse reçue avant le passage aux deals : aucun deal HubSpot à mettre à jour.');
            }
            $deal = self::getDeal($r['hubspot_deal_id']);
            if ($deal === null) {
                throw new RuntimeException('Deal HubSpot ' . $r['hubspot_deal_id'] . ' introuvable.');
            }
            $contact = [];
            if ((string)$r['hubspot_contact_id'] !== '') {
                $contact = self::getContact($r['hubspot_contact_id']) ?? [];
            }
            $company = $contact['company'] ?? null;
            if (!$company && $deal['companies']) {
                $company = self::companyName($deal['companies'][0]);
            }
            $props = self::buildProperties($r);
            $path = '/crm/v3/objects/deals/' . rawurlencode($r['hubspot_deal_id']);
            [$status, $data] = self::request('PATCH', $path, ['properties' => $props]);
            // Une propriété absente ou mal typée dans HubSpot ne doit pas bloquer tout l'envoi :
            // on réessaie une fois sans les propriétés refusées, et on le note.
            $skipped = [];
            if ($status === 400) {
                $detail = (string)($data['message'] ?? '') . ' ' . json_encode($data['errors'] ?? [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
                $skipped = self::rejectedProperties(stripslashes($detail), array_keys($props));
                if ($skipped && count($skipped) < count($props)) {
                    [$status, $data] = self::request('PATCH', $path, ['properties' => array_diff_key($props, array_flip($skipped))]);
                }
            }
            if ($status >= 300) {
                throw new RuntimeException('Écriture HubSpot refusée (HTTP ' . $status . ') : ' . ($data['message'] ?? ''));
            }
            $noteId = $r['hubspot_note_id'];
            $r['contact_firstname'] = $contact['firstname'] ?? $r['contact_firstname'];
            $r['contact_lastname'] = $contact['lastname'] ?? $r['contact_lastname'];
            if (Config::get('hubspot.create_note', true) && !$noteId) {
                $noteId = self::createNote($r);
            }
            Db::update('csat_responses', [
                'hubspot_sync_status' => 'success',
                'hubspot_sync_error'  => $skipped ? 'Propriétés refusées par HubSpot (ignorées) : ' . implode(', ', $skipped) : null,
                'hubspot_synced_at'   => Db::now(),
                'hubspot_note_id'     => $noteId,
                'deal_name'           => self::cut($deal['properties']['dealname'] ?? null, 190),
                'contact_email'       => self::cut($contact['email'] ?? null, 190),
                'contact_firstname'   => self::cut($contact['firstname'] ?? null, 120),
                'contact_lastname'    => self::cut($contact['lastname'] ?? null, 120),
                'company_name'        => self::cut($company, 190),
                // Propriétaire du deal (commercial / chef de projet).
                'owner_id'            => self::cut($deal['properties']['hubspot_owner_id'] ?? null, 32),
            ], 'id = :id', [':id' => $responseId]);
            return true;
        } catch (Throwable $e) {
            Db::update('csat_responses', [
                'hubspot_sync_status' => 'error',
                'hubspot_sync_error'  => self::cut($e->getMessage(), 1000),
            ], 'id = :id', [':id' => $responseId]);
            return false;
        }
    }

    /** Noms de propriétés cités dans un message d'erreur de validation HubSpot. */
    private static function rejectedProperties(string $message, array $names): array
    {
        return array_values(array_filter($names, fn($n) => strpos($message, '"' . $n . '"') !== false));
    }

    /**
     * Propriétés du DEAL écrites à chaque réponse : valeurs de la dernière réponse reçue pour ce deal,
     * plus le nombre de réponses et la moyenne des notes du deal. Chaque réponse a aussi sa note sur la
     * timeline du deal. Remplaçables par hubspot.properties dans config.php.
     */
    public const DEFAULT_PROPERTIES = [
        'score'         => 'csat_score',
        'segment'       => 'csat_segment',
        'language'      => 'csat_language',
        'project'       => 'csat_project',
        'understanding' => 'csat_understanding',
        'deliverables'  => 'csat_deliverables_quality',
        'communication' => 'csat_communication',
        'deadlines'     => 'csat_deadlines',
        'comment'       => 'csat_comment',
        'testimonial'   => 'csat_testimonial_consent',
        'submitted_at'  => 'csat_submitted_at',
        'campaign'      => 'csat_campaign',
        'response_id'   => 'csat_response_id',
        'responses_count' => 'csat_responses_count',
        'score_average'   => 'csat_score_average',
    ];

    private static function propertyMap(): array
    {
        $custom = (array) Config::get('hubspot.properties', []);
        // Seules les propriétés connues sont écrites, même si config.php en cite d'autres.
        return array_merge(self::DEFAULT_PROPERTIES, array_intersect_key($custom, self::DEFAULT_PROPERTIES));
    }

    public static function buildProperties(array $r): array
    {
        $map = self::propertyMap();
        $values = [
            'score'        => (string) $r['score'],
            'segment'      => $r['segment'],
            'language'     => $r['language'],
            'project'      => $r['project'] ?? '',
        ];
        // Critères : note 1 à 5, vide si « Non applicable ».
        foreach (Survey::criteria($r) as $key => $v) {
            $values[$key] = $v === null ? '' : (string) $v;
        }
        $values += [
            'comment'      => mb_substr((string)($r['comment'] ?? ''), 0, 65000),
            'testimonial'  => $r['testimonial_choice'] ?? '',
            'submitted_at' => gmdate('Y-m-d\TH:i:s\Z', strtotime($r['created_at'] . ' UTC')),
            'campaign'     => $r['campaign_code'],
            'response_id'  => $r['public_id'],
        ];
        // Synthèse de toutes les réponses du deal (plusieurs contacts, plusieurs campagnes).
        if ((string)($r['hubspot_deal_id'] ?? '') !== '') {
            $agg = Db::one('SELECT COUNT(*) AS n, AVG(score) AS avg FROM csat_responses WHERE hubspot_deal_id = ?', [$r['hubspot_deal_id']]);
            $values['responses_count'] = (string)(int)$agg['n'];
            $values['score_average'] = $agg['avg'] !== null ? (string)round((float)$agg['avg'], 2) : '';
        }
        $props = [];
        foreach ($values as $logical => $value) {
            if (!empty($map[$logical])) {
                $props[$map[$logical]] = $value;
            }
        }
        return $props;
    }

    private static function createNote(array $r): ?string
    {
        $labels = Admin::SEGMENT_LABELS;
        $html = '<p><strong>CSAT ' . htmlspecialchars($r['campaign_code']) . ' — note globale ' . (int)$r['score'] . '/5 ('
            . ($labels[$r['segment']] ?? $r['segment']) . ')</strong></p>';
        $html .= '<p>Projet : ' . htmlspecialchars((string)($r['project'] ?: '—')) . '</p>';
        $who = trim(($r['contact_firstname'] ?? '') . ' ' . ($r['contact_lastname'] ?? ''));
        if ((string)$r['hubspot_contact_id'] !== '') {
            $html .= '<p>Répondant : ' . htmlspecialchars($who !== '' ? $who : 'contact ' . $r['hubspot_contact_id']) . '</p>';
        }
        $criteria = '';
        foreach (Survey::criteria($r) as $key => $v) {
            $criteria .= '<li>' . htmlspecialchars(Admin::CRITERIA_LABELS[$key]) . ' : ' . ($v === null ? 'Non applicable' : $v . '/5') . '</li>';
        }
        $html .= '<ul>' . $criteria . '</ul>';
        foreach (Survey::qa($r) as $x) {
            $html .= '<p><em>' . htmlspecialchars($x['question']) . '</em><br>' . nl2br(htmlspecialchars($x['answer'])) . '</p>';
        }
        if ($r['testimonial_choice']) {
            $html .= '<p>Témoignage : ' . htmlspecialchars(Survey::testimonialLabel($r['testimonial_choice'])) . '</p>';
        }
        // Note sur la timeline du deal, et du contact s'il est dans le lien.
        $assoc = [[
            'to'    => ['id' => $r['hubspot_deal_id']],
            'types' => [['associationCategory' => 'HUBSPOT_DEFINED', 'associationTypeId' => self::NOTE_TO_DEAL]],
        ]];
        if ((string)$r['hubspot_contact_id'] !== '') {
            $assoc[] = [
                'to'    => ['id' => $r['hubspot_contact_id']],
                'types' => [['associationCategory' => 'HUBSPOT_DEFINED', 'associationTypeId' => self::NOTE_TO_CONTACT]],
            ];
        }
        [$status, $data] = self::request('POST', '/crm/v3/objects/notes', [
            'properties' => [
                'hs_timestamp' => gmdate('Y-m-d\TH:i:s\Z', strtotime($r['created_at'] . ' UTC')),
                'hs_note_body' => $html,
            ],
            'associations' => $assoc,
        ]);
        if ($status >= 300) {
            throw new RuntimeException('Création de la note HubSpot refusée (HTTP ' . $status . ') : ' . ($data['message'] ?? ''));
        }
        return isset($data['id']) ? (string)$data['id'] : null;
    }

    /** Crée le groupe et les propriétés du DEAL s'ils n'existent pas. Retourne un journal lisible. */
    public static function setupProperties(): array
    {
        $log = [];
        $group = Config::get('hubspot.property_group', 'csat_eminence');
        [$s] = self::request('POST', '/crm/v3/properties/deals/groups', ['name' => $group, 'label' => Config::get('hubspot.property_group_label', 'CSAT Eminence')]);
        $log[] = "Groupe $group : " . ($s < 300 ? 'créé' : ($s === 409 ? 'existe déjà' : "erreur HTTP $s"));

        $opt = fn(array $pairs) => array_map(fn($v, $l) => ['value' => $v, 'label' => $l], array_keys($pairs), array_values($pairs));
        $defs = [
            'score'        => ['label' => 'CSAT — Note (1-5)', 'type' => 'number', 'fieldType' => 'number'],
            'segment'      => ['label' => 'CSAT — Segment', 'type' => 'enumeration', 'fieldType' => 'select',
                               'options' => $opt(Admin::SEGMENT_LABELS)],
            'language'     => ['label' => 'CSAT — Langue', 'type' => 'enumeration', 'fieldType' => 'select',
                               'options' => $opt(['fr' => 'Français', 'en' => 'English'])],
            'project'      => ['label' => 'CSAT — Projet', 'type' => 'string', 'fieldType' => 'text'],
            'understanding' => ['label' => 'CSAT — Compréhension des enjeux (1-5)', 'type' => 'number', 'fieldType' => 'number'],
            'deliverables' => ['label' => 'CSAT — Qualité des livrables (1-5)', 'type' => 'number', 'fieldType' => 'number'],
            'communication' => ['label' => 'CSAT — Clarté des échanges (1-5)', 'type' => 'number', 'fieldType' => 'number'],
            'deadlines' => ['label' => 'CSAT — Respect des délais (1-5)', 'type' => 'number', 'fieldType' => 'number'],
            'comment'      => ['label' => 'CSAT — Commentaire', 'type' => 'string', 'fieldType' => 'textarea'],
            'testimonial'  => ['label' => 'CSAT — Autorisation témoignage', 'type' => 'enumeration', 'fieldType' => 'select',
                               'options' => $opt([
                                   'accepted'     => 'Autorise la publication',
                                   'not_accepted' => 'N’a pas autorisé',
                               ])],
            'submitted_at' => ['label' => 'CSAT — Date de réponse', 'type' => 'datetime', 'fieldType' => 'date'],
            'campaign'     => ['label' => 'CSAT — Campagne', 'type' => 'string', 'fieldType' => 'text'],
            'response_id'  => ['label' => 'CSAT — ID réponse', 'type' => 'string', 'fieldType' => 'text'],
            'responses_count' => ['label' => 'CSAT — Nombre de réponses', 'type' => 'number', 'fieldType' => 'number'],
            'score_average'   => ['label' => 'CSAT — Note moyenne du deal (1-5)', 'type' => 'number', 'fieldType' => 'number'],
        ];
        $wanted = self::propertyMap();
        if (Config::get('hubspot.signature_property')) {
            $wanted['signature'] = Config::get('hubspot.signature_property');
            $defs['signature'] = ['label' => 'CSAT — Signature du lien', 'type' => 'string', 'fieldType' => 'text'];
        }
        foreach ($wanted as $logical => $name) {
            if (!$name || !isset($defs[$logical])) {
                continue;
            }
            $payload = ['name' => $name, 'groupName' => $group] + $defs[$logical];
            [$s, $d] = self::request('POST', '/crm/v3/properties/deals', $payload);
            $log[] = "Propriété $name : " . ($s < 300 ? 'créée' : ($s === 409 ? 'existe déjà' : "erreur HTTP $s " . ($d['message'] ?? '')));
        }
        return $log;
    }

    private static function cut(?string $v, int $len): ?string
    {
        return $v === null || $v === '' ? null : mb_substr($v, 0, $len);
    }
}
