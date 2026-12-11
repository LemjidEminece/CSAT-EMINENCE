<?php
declare(strict_types=1);

/**
 * Mises à jour de structure pour une base déjà installée.
 * Idempotent : chaque colonne n'est ajoutée que si elle manque, et retirée seulement si elle existe.
 * Lancé par tools/install.php et tools/migrate.php.
 */
final class Migrations
{
    /** table => [colonne => [type MySQL, type SQLite]] */
    private const COLUMNS = [
        // Questionnaire v2 (maquette « Eminence_CSAT_White ») : 4 critères notés + un commentaire.
        'csat_responses' => [
            'crit_understanding' => ['TINYINT UNSIGNED NULL', 'INTEGER NULL'],
            'crit_deliverables'  => ['TINYINT UNSIGNED NULL', 'INTEGER NULL'],
            'crit_communication' => ['TINYINT UNSIGNED NULL', 'INTEGER NULL'],
            'crit_deadlines'     => ['TINYINT UNSIGNED NULL', 'INTEGER NULL'],
            'comment_question'   => ['TEXT NULL', 'TEXT NULL'],
            'comment'            => ['TEXT NULL', 'TEXT NULL'],
            // Réponses rattachées au deal HubSpot (le contact devient facultatif).
            'hubspot_deal_id'    => ["VARCHAR(32) NOT NULL DEFAULT ''", "TEXT NOT NULL DEFAULT ''"],
            'deal_name'          => ['VARCHAR(190) NULL', 'TEXT NULL'],
        ],
    ];

    /**
     * Colonnes de la première version (livrable, rappel, questions par segment) : plus utilisées.
     * Certaines sont NOT NULL et bloqueraient l'enregistrement des nouvelles réponses.
     */
    private const DROPPED = [
        'csat_responses' => ['deliverable', 'project_manager', 'callback_requested', 'questions_json', 'answers_json', 'consent_mode'],
    ];

    public static function run(): array
    {
        $log = [];
        $mysql = Db::driver() === 'mysql';
        foreach (self::COLUMNS as $table => $cols) {
            $existing = self::columns($table);
            foreach ($cols as $col => [$typeMysql, $typeSqlite]) {
                if (in_array($col, $existing, true)) {
                    continue;
                }
                Db::pdo()->exec("ALTER TABLE $table ADD COLUMN $col " . ($mysql ? $typeMysql : $typeSqlite));
                $log[] = "Colonne $table.$col ajoutée.";
            }
        }
        foreach (self::DROPPED as $table => $cols) {
            $existing = self::columns($table);
            foreach ($cols as $col) {
                if (!in_array($col, $existing, true)) {
                    continue;
                }
                Db::pdo()->exec("ALTER TABLE $table DROP COLUMN $col");
                $log[] = "Colonne $table.$col retirée (ancienne version du questionnaire).";
            }
        }
        $log = array_merge($log, self::dealUniqueKey());
        return $log;
    }

    /**
     * Unicité « une réponse par deal (+ contact), campagne et référence » au lieu de « par contact ».
     * MySQL : remplacement de l'index. SQLite : l'ancienne contrainte est dans la table, qui est reconstruite.
     */
    private static function dealUniqueKey(): array
    {
        if (Db::driver() === 'mysql') {
            $log = [];
            $idx = array_unique(array_column(Db::all('SHOW INDEX FROM csat_responses'), 'Key_name'));
            // Le nouvel index est créé AVANT de retirer l'ancien : la clé étrangère sur campaign_id
            // s'appuie sur un index qui commence par campaign_id (erreur MySQL 1553 sinon).
            if (!in_array('uq_csat_response_deal', $idx, true)) {
                Db::pdo()->exec("ALTER TABLE csat_responses MODIFY COLUMN hubspot_contact_id VARCHAR(32) NOT NULL DEFAULT ''");
                Db::pdo()->exec('ALTER TABLE csat_responses ADD UNIQUE KEY uq_csat_response_deal (campaign_id, hubspot_deal_id, hubspot_contact_id, delivery_ref)');
                $log[] = 'Index unique par deal ajouté.';
            }
            if (in_array('uq_csat_response_contact', $idx, true)) {
                Db::pdo()->exec('ALTER TABLE csat_responses DROP INDEX uq_csat_response_contact');
                $log[] = 'Ancien index unique (contact) retiré.';
            }
            if (!in_array('ix_csat_response_deal_id', $idx, true)) {
                Db::pdo()->exec('ALTER TABLE csat_responses ADD KEY ix_csat_response_deal_id (hubspot_deal_id)');
            }
            return $log;
        }
        $sql = (string)(Db::one("SELECT sql FROM sqlite_master WHERE type = 'table' AND name = 'csat_responses'")['sql'] ?? '');
        if ($sql === '' || strpos($sql, 'hubspot_deal_id, hubspot_contact_id') !== false) {
            return [];
        }
        // Reconstruction : nouvelle table d'après le schéma, copie des colonnes communes.
        $schema = (string) file_get_contents(__DIR__ . '/../sql/schema.sqlite.sql');
        if (!preg_match('/CREATE TABLE IF NOT EXISTS csat_responses \(.*?\n\);/s', $schema, $m)) {
            return ['Schéma SQLite introuvable : table csat_responses non reconstruite.'];
        }
        $old = self::columns('csat_responses');
        $pdo = Db::pdo();
        $pdo->beginTransaction();
        $pdo->exec('ALTER TABLE csat_responses RENAME TO csat_responses_before_deals');
        $pdo->exec($m[0]);
        $common = implode(', ', array_intersect(self::columns('csat_responses'), $old));
        $pdo->exec("INSERT INTO csat_responses ($common) SELECT $common FROM csat_responses_before_deals");
        $pdo->exec('DROP TABLE csat_responses_before_deals');
        $pdo->exec('CREATE INDEX IF NOT EXISTS ix_csat_response_created ON csat_responses(created_at)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS ix_csat_response_deal_id ON csat_responses(hubspot_deal_id)');
        $pdo->commit();
        return ['Table csat_responses reconstruite : une réponse par deal (+ contact), campagne et référence.'];
    }

    private static function columns(string $table): array
    {
        if (Db::driver() === 'mysql') {
            return array_column(Db::all("SHOW COLUMNS FROM $table"), 'Field');
        }
        return array_column(Db::all("PRAGMA table_info($table)"), 'name');
    }
}
