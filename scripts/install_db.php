<?php
/**
 * First-run database setup for a fresh host (e.g. Railway). Run on every start; it only acts when needed:
 *   - database empty (no `users` table): creates every table from sql/schema.sql and the starter data from sql/seed.sql
 *   - ADMIN_EMAIL + ADMIN_PASSWORD set and no account with that email: creates that admin
 * The sql/migrate_*.sql files are for upgrading an older local database and are not needed here:
 * schema.sql already contains every table and column.
 * Usage: php scripts/install_db.php
 */
if (PHP_SAPI !== 'cli') exit('Run this from the command line.');
require __DIR__ . '/../app/bootstrap.php';

/** Runs a .sql file statement by statement; drops CREATE DATABASE / USE because the host gives us its own database. */
function run_sql_file(string $file): int
{
    $sql = str_replace("\r\n", "\n", file_get_contents($file));
    $sql = preg_replace(['/^\s*--.*$/m', '/^\s*(CREATE DATABASE|USE)\b[^;]*;\s*$/mi'], '', $sql);
    $n = 0;
    foreach (preg_split('/;\s*$/m', $sql) as $stmt) {
        if (($stmt = trim($stmt)) === '') continue;
        Database::pdo()->exec($stmt);
        $n++;
    }
    return $n;
}

// the database container may still be starting: wait up to ~60 s
for ($try = 1; ; $try++) {
    try { Database::pdo(); break; }
    catch (Throwable $e) {
        $db = config('db');
        $where = "host={$db['host']} port={$db['port']} database={$db['name']} user={$db['user']} password=" . ($db['pass'] === '' ? '(empty)' : '(set)');
        if ($try >= 30) { fwrite(STDERR, "Database not reachable ($where): " . $e->getMessage() . "\n"); exit(1); }
        // say why on the first try, so a wrong variable shows at once (never prints the password)
        echo "Waiting for the database ($try)..." . ($try === 1 ? " [$where] " . $e->getMessage() : '') . "\n";
        sleep(2);
    }
}

if (!Database::one("SHOW TABLES LIKE 'users'")) {
    echo 'Creating tables: ' . run_sql_file(APP_ROOT . '/sql/schema.sql') . " statements\n";
    echo 'Adding starter data: ' . run_sql_file(APP_ROOT . '/sql/seed.sql') . " statements\n";
} else {
    echo "Tables already exist; nothing to create.\n";
    // columns added after the first Railway deploy (MySQL has no ADD COLUMN IF NOT EXISTS)
    $added = [
        ['assignment_submissions', 'feedback_draft', 'ALTER TABLE assignment_submissions ADD COLUMN feedback_draft TEXT NULL AFTER feedback'],
    ];
    foreach ($added as [$table, $column, $sql]) {
        if (!Database::value('SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?', [$table, $column])) {
            Database::pdo()->exec($sql);
            echo "Added column $table.$column\n";
        }
    }
}

$email = trim((string)getenv('ADMIN_EMAIL'));
$password = (string)getenv('ADMIN_PASSWORD');
if ($email !== '' && $password !== '') {
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
        fwrite(STDERR, "ADMIN_EMAIL must be a valid email and ADMIN_PASSWORD at least 8 characters; admin not created.\n");
    } elseif (User::findByEmail($email)) {
        echo "Admin account already exists.\n";
    } else {
        User::create(trim((string)getenv('ADMIN_NAME')) ?: 'Admin', $email, password_hash($password, PASSWORD_DEFAULT), 'admin', 'active');
        echo "Admin account created for $email.\n";
    }
}
