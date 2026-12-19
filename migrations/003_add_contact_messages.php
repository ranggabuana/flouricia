<?php
declare(strict_types=1);

return [
    'description' => 'Tambah tabel contact_messages untuk menyimpan pesan form Hubungi Kami',
    'up' => static function (PDO $pdo): void {
        $pdo->exec('
            CREATE TABLE IF NOT EXISTS `contact_messages` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `name` VARCHAR(120) NOT NULL,
                `contact_info` VARCHAR(150) NOT NULL,
                `message` TEXT NOT NULL,
                `is_read` TINYINT(1) NOT NULL DEFAULT 0,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ');
    },
];
