<?php
declare(strict_types=1);

return [
    'name' => '006_add_product_images',
    'description' => 'Menambahkan kolom images (JSON) pada tabel products untuk mendukung multi-gambar produk',
    'up' => static function (PDO $pdo): void {
        $col = $pdo->query("SHOW COLUMNS FROM `products` LIKE 'images'")->fetch();
        if (!$col) {
            $pdo->exec('ALTER TABLE `products` ADD COLUMN `images` LONGTEXT NULL AFTER `image`');
        }
    },
];
