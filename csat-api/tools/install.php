<?php
declare(strict_types=1);

/**
 * Installation : crée les tables, le contenu par défaut (maquette CSAT), la campagne CSAT-2026 et le premier administrateur.
 *
 *   php tools/install.php --admin=prenom.nom --password="un mot de passe de 12+ caractères"
 *
 * Idempotent : peut être relancé sans effacer les données existantes.
 */
if (PHP_SAPI !== 'cli') {
    exit("CLI uniquement.\n");
}
require __DIR__ . '/../src/boot.php';

$opts = getopt('', ['admin::', 'password::', 'campaign::', 'campaign-name::']);

$schema = file_get_contents(CSAT_ROOT . '/sql/schema.' . Db::driver() . '.sql');
foreach (array_filter(array_map('trim', preg_split('/;\s*\n/', preg_replace('/^--.*$/m', '', $schema)))) as $stmt) {
    Db::pdo()->exec($stmt);
}
echo "Tables prêtes (" . Db::driver() . ").\n";
foreach (Migrations::run() as $line) {
    echo $line . "\n";
}

if (!Db::one('SELECT setting_key FROM csat_settings WHERE setting_key = ?', ['survey'])) {
    Settings::saveSurvey(Settings::defaults(), null);
    echo "Contenu du questionnaire CSAT enregistré.\n";
}

$code = $opts['campaign'] ?? 'CSAT-2026';
if (!Db::one('SELECT id FROM csat_campaigns WHERE code = ?', [$code])) {
    Db::insert('csat_campaigns', [
        'code'       => $code,
        'name'       => $opts['campaign-name'] ?? 'CSAT projets 2026',
        'is_active'  => Db::one('SELECT id FROM csat_campaigns WHERE is_active = 1') ? 0 : 1,
        'created_at' => Db::now(),
    ]);
    echo "Campagne $code créée.\n";
}

if (!empty($opts['admin'])) {
    try {
        $u = Auth::createUser(['username' => $opts['admin'], 'password' => (string)($opts['password'] ?? ''), 'role' => 'admin']);
        echo "Administrateur {$u['username']} créé.\n";
    } catch (HttpError $e) {
        echo 'Administrateur non créé : ' . $e->getMessage() . "\n";
        exit(1);
    }
} elseif (!Db::one('SELECT id FROM csat_admins LIMIT 1')) {
    echo "Aucun compte : relancer avec --admin=… --password=… pour créer le premier administrateur.\n";
}
echo "Terminé.\n";
