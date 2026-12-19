<?php
declare(strict_types=1);

/**
 * Flouricia.id — Konfigurasi Koneksi MySQL (PDO) + Auto-Migrasi Skema
 *
 * Untuk hosting: buat file `includes/db.config.php` berisi:
 * <?php
 * define('DB_HOST', 'localhost');
 * define('DB_PORT', '3306');
 * define('DB_NAME', 'nama_db_hosting');
 * define('DB_USER', 'user_db_hosting');
 * define('DB_PASS', 'password_db_hosting');
 */

$localConfig = __DIR__ . '/db.config.php';
if (file_exists($localConfig)) {
    require_once $localConfig;
}

if (!defined('DB_HOST')) define('DB_HOST', '127.0.0.1');
if (!defined('DB_PORT')) define('DB_PORT', '3306');
if (!defined('DB_NAME')) define('DB_NAME', 'flouricia_db');
if (!defined('DB_USER')) define('DB_USER', 'root');
if (!defined('DB_PASS')) define('DB_PASS', '');

require_once __DIR__ . '/migrator.php';

function ensure_db_schema(PDO $pdo): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;
    run_pending_migrations($pdo);
}

function get_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    try {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        ensure_db_schema($pdo);
        return $pdo;
    } catch (PDOException $e) {
        http_response_code(500);
        exit('Koneksi database gagal. Periksa konfigurasi di includes/db.php atau buat includes/db.config.php untuk kredensial MySQL hosting. Detail: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
    }
}
