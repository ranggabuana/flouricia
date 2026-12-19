<?php
declare(strict_types=1);

return [
    'description' => 'Tambah tabel categories untuk manajemen kategori produk dinamis',
    'up' => static function (PDO $pdo): void {
        $pdo->exec('
            CREATE TABLE IF NOT EXISTS `categories` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `name` VARCHAR(80) NOT NULL UNIQUE,
                `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ');
    },
];
