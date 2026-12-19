<?php
declare(strict_types=1);

/**
 * Flouricia.id — Native PHP Versioned Database Migrator
 * Mencatat migrasi yang sudah dijalankan di tabel `migrations` agar aman saat git pull ke hosting.
 */

define('MIGRATIONS_DIR', __DIR__ . '/../migrations');

function ensure_migrations_table(PDO $pdo): void
{
    $pdo->exec('
        CREATE TABLE IF NOT EXISTS `migrations` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            `migration` VARCHAR(191) NOT NULL UNIQUE,
            `batch` INT UNSIGNED NOT NULL DEFAULT 1,
            `executed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ');
}

function get_migration_files(): array
{
    if (!is_dir(MIGRATIONS_DIR)) {
        return [];
    }
    $files = glob(MIGRATIONS_DIR . DIRECTORY_SEPARATOR . '*.php') ?: [];
    sort($files, SORT_STRING);
    return $files;
}

function get_migration_status(PDO $pdo): array
{
    ensure_migrations_table($pdo);

    $rows = $pdo->query('SELECT migration, batch, executed_at FROM `migrations`')->fetchAll();
    $appliedMap = [];
    foreach ($rows as $row) {
        $appliedMap[$row['migration']] = $row;
    }

    $list = [];
    foreach (get_migration_files() as $filePath) {
        $name = basename($filePath, '.php');
        $def = require $filePath;
        $applied = $appliedMap[$name] ?? null;

        $list[] = [
            'name' => $name,
            'description' => is_array($def) ? (string) ($def['description'] ?? '-') : '-',
            'status' => $applied ? 'applied' : 'pending',
            'batch' => $applied ? (int) $applied['batch'] : null,
            'executed_at' => $applied ? (string) $applied['executed_at'] : null,
        ];
    }

    return $list;
}

function run_pending_migrations(PDO $pdo): array
{
    ensure_migrations_table($pdo);

    $appliedNames = $pdo->query('SELECT migration FROM `migrations`')->fetchAll(PDO::FETCH_COLUMN);
    $appliedLookup = array_flip($appliedNames);

    $files = get_migration_files();
    $pending = [];
    foreach ($files as $filePath) {
        $name = basename($filePath, '.php');
        if (!isset($appliedLookup[$name])) {
            $pending[$name] = $filePath;
        }
    }

    if (empty($pending)) {
        return ['ran' => [], 'errors' => []];
    }

    $maxBatch = (int) $pdo->query('SELECT COALESCE(MAX(batch), 0) FROM `migrations`')->fetchColumn();
    $nextBatch = $maxBatch + 1;

    $ran = [];
    $errors = [];
    $stmtInsert = $pdo->prepare('INSERT INTO `migrations` (migration, batch) VALUES (:migration, :batch)');

    foreach ($pending as $name => $filePath) {
        $def = require $filePath;
        if (!is_array($def) || !is_callable($def['up'] ?? null)) {
            $errors[] = "File migrasi {$name} tidak valid.";
            continue;
        }

        try {
            $def['up']($pdo);
            $stmtInsert->execute([':migration' => $name, ':batch' => $nextBatch]);
            $ran[] = $name;
        } catch (Throwable $e) {
            $errors[] = "{$name}: " . $e->getMessage();
            break;
        }
    }

    return ['ran' => $ran, 'errors' => $errors];
}
