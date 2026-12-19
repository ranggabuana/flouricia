<?php
declare(strict_types=1);

return [
    'name' => '005_add_product_discount',
    'description' => 'Memperbesar tipe kolom harga produk (BIGINT) dan menambahkan kolom discount_percent',
    'up' => static function (PDO $pdo): void {
        $pdo->exec('ALTER TABLE `products` MODIFY COLUMN `price` BIGINT UNSIGNED NOT NULL DEFAULT 0');

        $col = $pdo->query("SHOW COLUMNS FROM `products` LIKE 'discount_percent'")->fetch();
        if (!$col) {
            $pdo->exec('ALTER TABLE `products` ADD COLUMN `discount_percent` TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER `price`');
        }
    },
];
