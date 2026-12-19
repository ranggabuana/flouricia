<?php
declare(strict_types=1);

return [
    'description' => 'Tambah kolom tiktok dan tiktok_url pada tabel shop_settings',
    'up' => static function (PDO $pdo): void {
        $cols = $pdo->query('SHOW COLUMNS FROM `shop_settings`')->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('tiktok', $cols, true)) {
            $pdo->exec("ALTER TABLE `shop_settings` ADD COLUMN `tiktok` VARCHAR(80) NOT NULL DEFAULT '@flouricia.id' AFTER `instagram_url`");
        }
        if (!in_array('tiktok_url', $cols, true)) {
            $pdo->exec("ALTER TABLE `shop_settings` ADD COLUMN `tiktok_url` VARCHAR(255) NOT NULL DEFAULT 'https://tiktok.com/@flouricia.id' AFTER `tiktok`");
        }
    },
];
