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
        return $log;
    }

    private static function columns(string $table): array
    {
        if (Db::driver() === 'mysql') {
            return array_column(Db::all("SHOW COLUMNS FROM $table"), 'Field');
        }
        return array_column(Db::all("PRAGMA table_info($table)"), 'name');
    }
}
