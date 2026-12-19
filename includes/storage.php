<?php
declare(strict_types=1);

/**
 * Flouricia.id — MySQL Storage (PDO) & Round-Trip (Jarak PP) Shipping Fee Engine
 * Seluruh data disimpan di database MySQL `flouricia_db` (dapat dikelola lewat phpMyAdmin).
 */

require_once __DIR__ . '/db.php';

define('LEGACY_JSON_PATH', __DIR__ . '/../data/store.json');
define('UPLOAD_PRODUCTS_DIR', __DIR__ . '/../uploads/products');

/**
 * Escape HTML untuk keamanan output (XSS prevention).
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Format angka menjadi Rupiah (contoh: Rp350.000).
 */
function format_rupiah(int|float $amount): string
{
    return 'Rp' . number_format((float) $amount, 0, ',', '.');
}

/**
 * Hitung jarak lurus (Haversine) dalam km antara 2 titik koordinat,
 * lalu dikalikan faktor jalan (default 1.25) agar mendekati jarak rute sebenarnya.
 */
function calculate_distance_km(float $lat1, float $lng1, float $lat2, float $lng2, float $roadFactor = 1.25): float
{
    $earthRadius = 6371.0; // km
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);

    $a = sin($dLat / 2) * sin($dLat / 2)
        + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
        * sin($dLng / 2) * sin($dLng / 2);

    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    return round($earthRadius * $c * $roadFactor, 1);
}

/**
 * Daftar 9 tier tarif Jarak PP default (Workshop -> Tujuan -> Workshop)
 * sesuai tabel Upah Trip + BBM = Total.
 */
function get_default_shipping_tiers(): array
{
    return [
        ['label' => '1–15 km',  'min_km' => 1.0,  'max_km' => 15.0, 'trip_fee' => 20000, 'fuel_fee' => 10000, 'fee' => 30000,  'eta' => '30–45 menit',  'note' => ''],
        ['label' => '16–25 km', 'min_km' => 16.0, 'max_km' => 25.0, 'trip_fee' => 30000, 'fuel_fee' => 10000, 'fee' => 40000,  'eta' => '45–60 menit',  'note' => ''],
        ['label' => '26–35 km', 'min_km' => 26.0, 'max_km' => 35.0, 'trip_fee' => 35000, 'fuel_fee' => 10000, 'fee' => 45000,  'eta' => '60–75 menit',  'note' => ''],
        ['label' => '36–45 km', 'min_km' => 36.0, 'max_km' => 45.0, 'trip_fee' => 45000, 'fuel_fee' => 10000, 'fee' => 55000,  'eta' => '75–90 menit',  'note' => ''],
        ['label' => '46–50 km', 'min_km' => 46.0, 'max_km' => 50.0, 'trip_fee' => 55000, 'fuel_fee' => 10000, 'fee' => 65000,  'eta' => '90–105 menit', 'note' => ''],
        ['label' => '51–55 km', 'min_km' => 51.0, 'max_km' => 55.0, 'trip_fee' => 65000, 'fuel_fee' => 10000, 'fee' => 75000,  'eta' => '90–120 menit', 'note' => ''],
        ['label' => '56–65 km', 'min_km' => 56.0, 'max_km' => 65.0, 'trip_fee' => 75000, 'fuel_fee' => 15000, 'fee' => 90000,  'eta' => '120 menit',    'note' => ''],
        ['label' => '66–75 km', 'min_km' => 66.0, 'max_km' => 75.0, 'trip_fee' => 85000, 'fuel_fee' => 15000, 'fee' => 100000, 'eta' => '120–150 menit','note' => ''],
        ['label' => '76–90 km', 'min_km' => 76.0, 'max_km' => 90.0, 'trip_fee' => 95000, 'fuel_fee' => 15000, 'fee' => 110000, 'eta' => '150+ menit',   'note' => '*'],
    ];
}

/**
 * Data bawaan (seed) jika database masih kosong.
 */
function get_default_store_data(): array
{
    return [
        'shop' => [
            'brand_name' => 'Flouricia.id',
            'tagline' => 'Boutique Florist',
            'workshop_name' => 'Workshop & Kantor Flouricia.id',
            'announcement_enabled' => true,
            'announcement_text' => 'Fresh Flowers, Made with Love • Gratis kartu ucapan untuk setiap pemesanan • Pesan hari ini, kirim bunga untuk orang tersayang',
            'whatsapp' => '628xxxxxxxxxx',
            'whatsapp_display' => '08xxxxxxxxxx',
            'instagram' => '@flouricia.id',
            'instagram_url' => 'https://instagram.com/flouricia.id',
            'tiktok' => '@flouricia.id',
            'tiktok_url' => 'https://tiktok.com/@flouricia.id',
            'email' => 'hello@flouricia.id',
            'address' => 'Alamat workshop / kantor Flouricia.id dapat diisi di sini',
            'operating_hours' => 'Senin–Sabtu, 08.00–17.00',
            'maps_embed_url' => 'https://www.google.com/maps?q=-6.200000,106.816666&output=embed',
            'store_lat' => -6.200000,
            'store_lng' => 106.816666,
        ],
        'shipping' => [
            'enabled' => true,
            'mode' => 'tiered',
            'is_round_trip' => true,
            'road_factor' => 1.25,
            'base_fee' => 20000,
            'base_distance_km' => 15.0,
            'price_per_km' => 2000,
            'max_distance_km' => 90.0,
            'free_shipping_min_order' => 0,
            'same_day_fee' => 0,
            'night_delivery_fee' => 0,
            'heavy_item_fee' => 0,
            'packaging_fee' => 0,
            'pickup_enabled' => true,
            'notes' => 'Jarak PP: workshop → seluruh titik tujuan → kembali ke workshop. Biaya pengiriman terdiri dari Upah trip + BBM.',
            'tiers' => get_default_shipping_tiers(),
        ],
        'order_settings' => [
            'free_greeting_card' => true,
            'min_preorder_hours' => 2,
            'payment_methods' => 'Transfer Bank (BCA / Mandiri), QRIS, E-Wallet',
            'bank_info' => 'BCA 1234567890 a.n. Flouricia.id (contoh, silakan ganti)',
            'wa_greeting' => 'Halo Flouricia.id, saya ingin memesan karangan bunga.',
            'wa_order_template' => "Halo {nama_toko}, saya ingin memesan karangan bunga:\n\n• Produk: {produk} ({kategori})\n• Jumlah: {qty}x ({harga_produk})\n• Subtotal Produk: {subtotal}\n• Metode Pengiriman: {metode_kirim}\n• Alamat Tujuan: {alamat_tujuan}\n• Jarak PP (Workshop ↔ Tujuan): {jarak_pp} km\n• Rincian Ongkir: Upah trip {upah_trip} + BBM {bbm} = {ongkir}\n• Estimasi Total Bayar: {total_bayar}\n• Catatan / Ucapan: {catatan}\n{link_maps}\nMohon konfirmasi ketersediaannya ya. Terima kasih!",
        ],
        'products' => [
            [
                'id' => 'sweet-pink-bouquet',
                'name' => 'Sweet Pink Bouquet',
                'category' => 'Hand Bouquet',
                'price' => 350000,
                'badge' => 'Best Seller',
                'image' => 'https://images.unsplash.com/photo-1790148573996-c10485ab07be?auto=format&fit=crop&w=800&q=80',
                'description' => 'Perpaduan mawar merah muda dan putih yang lembut dengan balutan kertas premium, cocok untuk ulang tahun, wisuda, maupun kejutan manis.',
                'featured' => true,
                'needs_car' => false,
                'active' => true,
            ],
            [
                'id' => 'sunshine-delight',
                'name' => 'Sunshine Delight',
                'category' => 'Hand Bouquet',
                'price' => 425000,
                'badge' => 'Popular',
                'image' => 'https://images.unsplash.com/photo-1629386255808-c3ceb405173c?auto=format&fit=crop&w=800&q=80',
                'description' => 'Buket bunga matahari cerah yang menghadirkan energi hangat dan senyum seketika bagi siapa pun yang menerimanya.',
                'featured' => true,
                'needs_car' => false,
                'active' => true,
            ],
            [
                'id' => 'elegant-white-bouquet',
                'name' => 'Elegant White Bouquet',
                'category' => 'Bunga Meja',
                'price' => 475000,
                'badge' => 'New',
                'image' => 'https://images.unsplash.com/photo-1644792305050-20983cf22c51?auto=format&fit=crop&w=800&q=80',
                'description' => 'Rangkaian bunga putih bersih berpadu daun eucalyptus segar yang menghadirkan kesan tenang, elegan, dan timeless.',
                'featured' => true,
                'needs_car' => false,
                'active' => true,
            ],
            [
                'id' => 'blooming-romance-box',
                'name' => 'Blooming Romance Box',
                'category' => 'Flower Box',
                'price' => 550000,
                'badge' => 'Best Seller',
                'image' => 'https://images.unsplash.com/photo-1771085417618-c69f6209e540?auto=format&fit=crop&w=800&q=80',
                'description' => 'Rangkaian mawar pilihan dalam kotak hadiah eksklusif yang praktis, mewah, dan tahan lebih lama dengan floral foam lembap.',
                'featured' => true,
                'needs_car' => false,
                'active' => true,
            ],
            [
                'id' => 'grand-celebration-stand',
                'name' => 'Grand Celebration Stand',
                'category' => 'Standing Flower',
                'price' => 850000,
                'badge' => 'Popular',
                'image' => 'https://images.unsplash.com/photo-1630817596502-f511fd2941b4?auto=format&fit=crop&w=800&q=80',
                'description' => 'Karangan bunga berdiri berukuran megah untuk grand opening, peresmian kantor, pernikahan, dan acara formal lainnya.',
                'featured' => true,
                'needs_car' => true,
                'active' => true,
            ],
            [
                'id' => 'classic-congratulations',
                'name' => 'Classic Congratulations',
                'category' => 'Papan Bunga',
                'price' => 1250000,
                'badge' => 'Popular',
                'image' => 'https://images.unsplash.com/photo-1717620378082-b2b48c2a8b93?auto=format&fit=crop&w=800&q=80',
                'description' => 'Papan bunga ucapan berdesain rapi dan elegan dengan bunga segar pilihan untuk menyampaikan selamat & sukses secara berkesan.',
                'featured' => true,
                'needs_car' => true,
                'active' => true,
            ],
            [
                'id' => 'pastel-tulip-custom',
                'name' => 'Pastel Tulip Custom',
                'category' => 'Custom Arrangement',
                'price' => 600000,
                'badge' => 'New',
                'image' => 'https://images.unsplash.com/photo-1558099306-1ff99ef7c26b?auto=format&fit=crop&w=800&q=80',
                'description' => 'Rangkaian bunga pastel bergaya boutique yang dapat disesuaikan jenis bunga, warna pita, dan pesan pribadinya.',
                'featured' => false,
                'needs_car' => false,
                'active' => true,
            ],
            [
                'id' => 'serene-table-bloom',
                'name' => 'Serene Table Bloom',
                'category' => 'Bunga Meja',
                'price' => 390000,
                'badge' => 'New',
                'image' => 'https://images.unsplash.com/photo-1584811599202-911c0aeaba93?auto=format&fit=crop&w=800&q=80',
                'description' => 'Bunga meja dalam vas kaca bening minimalis untuk mempercantik ruang tamu, meja kerja, maupun resepsionis kantor.',
                'featured' => false,
                'needs_car' => false,
                'active' => true,
            ],
        ],
        'categories' => [
            'Hand Bouquet',
            'Flower Box',
            'Standing Flower',
            'Papan Bunga',
            'Bunga Meja',
            'Custom Arrangement',
        ],
        'admin' => [
            'username' => 'admin',
            'password_hash' => password_hash('admin123', PASSWORD_DEFAULT),
        ],
    ];
}

/**
 * Muat seluruh data toko dari database MySQL.
 * Jika tabel masih kosong, otomatis melakukan migrasi dari data/store.json atau seed bawaan.
 */
function load_store_data(): array
{
    $pdo = get_db();
    $shopRow = $pdo->query('SELECT * FROM shop_settings WHERE id = 1')->fetch();

    if (!$shopRow) {
        $seed = get_default_store_data();
        if (file_exists(LEGACY_JSON_PATH)) {
            $jsonRaw = file_get_contents(LEGACY_JSON_PATH);
            $decoded = json_decode((string) $jsonRaw, true);
            if (is_array($decoded)) {
                $seed = [
                    'shop' => array_merge($seed['shop'], $decoded['shop'] ?? []),
                    'shipping' => array_merge($seed['shipping'], $decoded['shipping'] ?? []),
                    'order_settings' => array_merge($seed['order_settings'], $decoded['order_settings'] ?? []),
                    'products' => isset($decoded['products']) && is_array($decoded['products']) ? $decoded['products'] : $seed['products'],
                    'admin' => array_merge($seed['admin'], $decoded['admin'] ?? []),
                ];
            }
        }
        save_store_data($seed);
        return $seed;
    }

    $shippingRow = $pdo->query('SELECT * FROM shipping_settings WHERE id = 1')->fetch() ?: [];
    $orderRow = $pdo->query('SELECT * FROM order_settings WHERE id = 1')->fetch() ?: [];
    $tierRows = $pdo->query('SELECT * FROM shipping_tiers ORDER BY min_km ASC, id ASC')->fetchAll();
    $productRows = $pdo->query('SELECT * FROM products ORDER BY created_at ASC, name ASC')->fetchAll();
    $adminRow = $pdo->query('SELECT * FROM admins ORDER BY id ASC LIMIT 1')->fetch() ?: [];

    // Muat atau seed kategori produk
    $catRows = $pdo->query('SELECT name FROM categories ORDER BY sort_order ASC, id ASC')->fetchAll(PDO::FETCH_COLUMN);
    if (empty($catRows)) {
        $defaultsCats = get_default_store_data()['categories'];
        foreach ($productRows as $pr) {
            $cName = trim((string) ($pr['category'] ?? ''));
            if ($cName !== '' && !in_array($cName, $defaultsCats, true)) {
                $defaultsCats[] = $cName;
            }
        }
        $stmtCatSeed = $pdo->prepare('INSERT IGNORE INTO categories (name, sort_order) VALUES (:name, :sort_order)');
        foreach ($defaultsCats as $idx => $cName) {
            $stmtCatSeed->execute([':name' => $cName, ':sort_order' => $idx + 1]);
        }
        $catRows = $defaultsCats;
    }

    $defaults = get_default_store_data();

    return [
        'shop' => [
            'brand_name' => (string) ($shopRow['brand_name'] ?? $defaults['shop']['brand_name']),
            'tagline' => (string) ($shopRow['tagline'] ?? $defaults['shop']['tagline']),
            'workshop_name' => (string) ($shopRow['workshop_name'] ?? $defaults['shop']['workshop_name']),
            'announcement_enabled' => (bool) ($shopRow['announcement_enabled'] ?? true),
            'announcement_text' => (string) ($shopRow['announcement_text'] ?? ''),
            'whatsapp' => (string) ($shopRow['whatsapp'] ?? '628xxxxxxxxxx'),
            'whatsapp_display' => (string) ($shopRow['whatsapp_display'] ?? '08xxxxxxxxxx'),
            'instagram' => (string) ($shopRow['instagram'] ?? ''),
            'instagram_url' => (string) ($shopRow['instagram_url'] ?? ''),
            'tiktok' => (string) ($shopRow['tiktok'] ?? '@flouricia.id'),
            'tiktok_url' => (string) ($shopRow['tiktok_url'] ?? 'https://tiktok.com/@flouricia.id'),
            'email' => (string) ($shopRow['email'] ?? ''),
            'address' => (string) ($shopRow['address'] ?? ''),
            'operating_hours' => (string) ($shopRow['operating_hours'] ?? ''),
            'maps_embed_url' => (string) ($shopRow['maps_embed_url'] ?? ''),
            'store_lat' => (float) ($shopRow['store_lat'] ?? -6.2),
            'store_lng' => (float) ($shopRow['store_lng'] ?? 106.816666),
        ],
        'shipping' => [
            'enabled' => (bool) ($shippingRow['enabled'] ?? true),
            'mode' => (string) ($shippingRow['mode'] ?? 'tiered'),
            'is_round_trip' => (bool) ($shippingRow['is_round_trip'] ?? true),
            'road_factor' => (float) ($shippingRow['road_factor'] ?? 1.25),
            'base_fee' => (int) ($shippingRow['base_fee'] ?? 20000),
            'base_distance_km' => (float) ($shippingRow['base_distance_km'] ?? 15.0),
            'price_per_km' => (int) ($shippingRow['price_per_km'] ?? 2000),
            'max_distance_km' => (float) ($shippingRow['max_distance_km'] ?? 90.0),
            'free_shipping_min_order' => (int) ($shippingRow['free_shipping_min_order'] ?? 0),
            'same_day_fee' => (int) ($shippingRow['same_day_fee'] ?? 0),
            'night_delivery_fee' => (int) ($shippingRow['night_delivery_fee'] ?? 0),
            'heavy_item_fee' => (int) ($shippingRow['heavy_item_fee'] ?? 0),
            'packaging_fee' => (int) ($shippingRow['packaging_fee'] ?? 0),
            'pickup_enabled' => (bool) ($shippingRow['pickup_enabled'] ?? true),
            'notes' => (string) ($shippingRow['notes'] ?? ''),
            'tiers' => array_map(static function (array $t): array {
                $trip = (int) ($t['trip_fee'] ?? 0);
                $fuel = (int) ($t['fuel_fee'] ?? 0);
                return [
                    'label' => (string) $t['label'],
                    'min_km' => (float) $t['min_km'],
                    'max_km' => (float) $t['max_km'],
                    'trip_fee' => $trip,
                    'fuel_fee' => $fuel,
                    'fee' => $trip + $fuel,
                    'eta' => (string) ($t['eta'] ?? '45–60 menit'),
                    'note' => (string) ($t['note'] ?? ''),
                ];
            }, $tierRows),
        ],
        'order_settings' => [
            'free_greeting_card' => (bool) ($orderRow['free_greeting_card'] ?? true),
            'min_preorder_hours' => (int) ($orderRow['min_preorder_hours'] ?? 2),
            'payment_methods' => (string) ($orderRow['payment_methods'] ?? ''),
            'bank_info' => (string) ($orderRow['bank_info'] ?? ''),
            'wa_greeting' => (string) ($orderRow['wa_greeting'] ?? ''),
            'wa_order_template' => (string) ($orderRow['wa_order_template'] ?? $defaults['order_settings']['wa_order_template']),
        ],
        'products' => array_map(static function (array $p): array {
            $decodedImages = [];
            if (!empty($p['images'])) {
                $parsed = json_decode((string) $p['images'], true);
                if (is_array($parsed)) {
                    $decodedImages = $parsed;
                }
            }
            $images = normalize_product_images($decodedImages, (string) ($p['image'] ?? ''));
            return [
                'id' => (string) $p['id'],
                'name' => (string) $p['name'],
                'category' => (string) $p['category'],
                'price' => (int) $p['price'],
                'discount_percent' => max(0, min(99, (int) ($p['discount_percent'] ?? 0))),
                'badge' => (string) ($p['badge'] ?? ''),
                'image' => $images[0] ?? '',
                'images' => $images,
                'description' => (string) ($p['description'] ?? ''),
                'featured' => (bool) ($p['featured'] ?? false),
                'needs_car' => (bool) ($p['needs_car'] ?? false),
                'active' => (bool) ($p['active'] ?? true),
            ];
        }, $productRows),
        'categories' => array_values(array_map('strval', $catRows)),
        'admin' => [
            'username' => (string) ($adminRow['username'] ?? $defaults['admin']['username']),
            'password_hash' => (string) ($adminRow['password_hash'] ?? $defaults['admin']['password_hash']),
        ],
    ];
}

/**
 * Simpan seluruh data toko ke database MySQL dalam 1 transaksi aman.
 */
function save_store_data(array $data): bool
{
    $pdo = get_db();

    try {
        $pdo->beginTransaction();

        // 1. shop_settings
        $shop = $data['shop'] ?? [];
        $stmtShop = $pdo->prepare('
            INSERT INTO shop_settings (
                id, brand_name, tagline, workshop_name, announcement_enabled, announcement_text,
                whatsapp, whatsapp_display, instagram, instagram_url, tiktok, tiktok_url, email, address,
                operating_hours, maps_embed_url, store_lat, store_lng
            ) VALUES (
                1, :brand_name, :tagline, :workshop_name, :announcement_enabled, :announcement_text,
                :whatsapp, :whatsapp_display, :instagram, :instagram_url, :tiktok, :tiktok_url, :email, :address,
                :operating_hours, :maps_embed_url, :store_lat, :store_lng
            )
            ON DUPLICATE KEY UPDATE
                brand_name = VALUES(brand_name),
                tagline = VALUES(tagline),
                workshop_name = VALUES(workshop_name),
                announcement_enabled = VALUES(announcement_enabled),
                announcement_text = VALUES(announcement_text),
                whatsapp = VALUES(whatsapp),
                whatsapp_display = VALUES(whatsapp_display),
                instagram = VALUES(instagram),
                instagram_url = VALUES(instagram_url),
                tiktok = VALUES(tiktok),
                tiktok_url = VALUES(tiktok_url),
                email = VALUES(email),
                address = VALUES(address),
                operating_hours = VALUES(operating_hours),
                maps_embed_url = VALUES(maps_embed_url),
                store_lat = VALUES(store_lat),
                store_lng = VALUES(store_lng)
        ');
        $stmtShop->execute([
            ':brand_name' => (string) ($shop['brand_name'] ?? 'Flouricia.id'),
            ':tagline' => (string) ($shop['tagline'] ?? 'Boutique Florist'),
            ':workshop_name' => (string) ($shop['workshop_name'] ?? 'Workshop & Kantor Flouricia.id'),
            ':announcement_enabled' => !empty($shop['announcement_enabled']) ? 1 : 0,
            ':announcement_text' => (string) ($shop['announcement_text'] ?? ''),
            ':whatsapp' => (string) ($shop['whatsapp'] ?? '628xxxxxxxxxx'),
            ':whatsapp_display' => (string) ($shop['whatsapp_display'] ?? '08xxxxxxxxxx'),
            ':instagram' => (string) ($shop['instagram'] ?? ''),
            ':instagram_url' => (string) ($shop['instagram_url'] ?? ''),
            ':tiktok' => (string) ($shop['tiktok'] ?? ''),
            ':tiktok_url' => (string) ($shop['tiktok_url'] ?? ''),
            ':email' => (string) ($shop['email'] ?? ''),
            ':address' => (string) ($shop['address'] ?? ''),
            ':operating_hours' => (string) ($shop['operating_hours'] ?? ''),
            ':maps_embed_url' => (string) ($shop['maps_embed_url'] ?? ''),
            ':store_lat' => (float) ($shop['store_lat'] ?? -6.2),
            ':store_lng' => (float) ($shop['store_lng'] ?? 106.816666),
        ]);

        // 2. shipping_settings
        $ship = $data['shipping'] ?? [];
        $stmtShip = $pdo->prepare('
            INSERT INTO shipping_settings (
                id, enabled, mode, is_round_trip, road_factor, base_fee, base_distance_km,
                price_per_km, max_distance_km, free_shipping_min_order, same_day_fee,
                night_delivery_fee, heavy_item_fee, packaging_fee, pickup_enabled, notes
            ) VALUES (
                1, :enabled, :mode, :is_round_trip, :road_factor, :base_fee, :base_distance_km,
                :price_per_km, :max_distance_km, :free_shipping_min_order, :same_day_fee,
                :night_delivery_fee, :heavy_item_fee, :packaging_fee, :pickup_enabled, :notes
            )
            ON DUPLICATE KEY UPDATE
                enabled = VALUES(enabled),
                mode = VALUES(mode),
                is_round_trip = VALUES(is_round_trip),
                road_factor = VALUES(road_factor),
                base_fee = VALUES(base_fee),
                base_distance_km = VALUES(base_distance_km),
                price_per_km = VALUES(price_per_km),
                max_distance_km = VALUES(max_distance_km),
                free_shipping_min_order = VALUES(free_shipping_min_order),
                same_day_fee = VALUES(same_day_fee),
                night_delivery_fee = VALUES(night_delivery_fee),
                heavy_item_fee = VALUES(heavy_item_fee),
                packaging_fee = VALUES(packaging_fee),
                pickup_enabled = VALUES(pickup_enabled),
                notes = VALUES(notes)
        ');
        $stmtShip->execute([
            ':enabled' => !empty($ship['enabled']) ? 1 : 0,
            ':mode' => ($ship['mode'] ?? 'tiered') === 'per_km' ? 'per_km' : 'tiered',
            ':is_round_trip' => !empty($ship['is_round_trip']) ? 1 : 0,
            ':road_factor' => (float) ($ship['road_factor'] ?? 1.25),
            ':base_fee' => (int) ($ship['base_fee'] ?? 20000),
            ':base_distance_km' => (float) ($ship['base_distance_km'] ?? 15.0),
            ':price_per_km' => (int) ($ship['price_per_km'] ?? 2000),
            ':max_distance_km' => (float) ($ship['max_distance_km'] ?? 90.0),
            ':free_shipping_min_order' => (int) ($ship['free_shipping_min_order'] ?? 0),
            ':same_day_fee' => (int) ($ship['same_day_fee'] ?? 0),
            ':night_delivery_fee' => (int) ($ship['night_delivery_fee'] ?? 0),
            ':heavy_item_fee' => (int) ($ship['heavy_item_fee'] ?? 0),
            ':packaging_fee' => (int) ($ship['packaging_fee'] ?? 0),
            ':pickup_enabled' => !empty($ship['pickup_enabled']) ? 1 : 0,
            ':notes' => (string) ($ship['notes'] ?? ''),
        ]);

        // 3. shipping_tiers (replace all cleanly)
        $pdo->exec('DELETE FROM shipping_tiers');
        $stmtTier = $pdo->prepare('
            INSERT INTO shipping_tiers (label, min_km, max_km, trip_fee, fuel_fee, fee, eta, note)
            VALUES (:label, :min_km, :max_km, :trip_fee, :fuel_fee, :fee, :eta, :note)
        ');
        foreach (($ship['tiers'] ?? []) as $t) {
            $trip = (int) ($t['trip_fee'] ?? $t['fee'] ?? 0);
            $fuel = (int) ($t['fuel_fee'] ?? 0);
            $stmtTier->execute([
                ':label' => (string) ($t['label'] ?? ''),
                ':min_km' => (float) ($t['min_km'] ?? 0),
                ':max_km' => (float) ($t['max_km'] ?? 0),
                ':trip_fee' => $trip,
                ':fuel_fee' => $fuel,
                ':fee' => $trip + $fuel,
                ':eta' => (string) ($t['eta'] ?? '45–60 menit'),
                ':note' => (string) ($t['note'] ?? ''),
            ]);
        }

        // 4. order_settings
        $ord = $data['order_settings'] ?? [];
        $stmtOrd = $pdo->prepare('
            INSERT INTO order_settings (
                id, free_greeting_card, min_preorder_hours, payment_methods, bank_info, wa_greeting, wa_order_template
            ) VALUES (
                1, :free_greeting_card, :min_preorder_hours, :payment_methods, :bank_info, :wa_greeting, :wa_order_template
            )
            ON DUPLICATE KEY UPDATE
                free_greeting_card = VALUES(free_greeting_card),
                min_preorder_hours = VALUES(min_preorder_hours),
                payment_methods = VALUES(payment_methods),
                bank_info = VALUES(bank_info),
                wa_greeting = VALUES(wa_greeting),
                wa_order_template = VALUES(wa_order_template)
        ');
        $stmtOrd->execute([
            ':free_greeting_card' => !empty($ord['free_greeting_card']) ? 1 : 0,
            ':min_preorder_hours' => (int) ($ord['min_preorder_hours'] ?? 2),
            ':payment_methods' => (string) ($ord['payment_methods'] ?? ''),
            ':bank_info' => (string) ($ord['bank_info'] ?? ''),
            ':wa_greeting' => (string) ($ord['wa_greeting'] ?? ''),
            ':wa_order_template' => (string) ($ord['wa_order_template'] ?? ''),
        ]);

        // 5. products (sync all)
        $pdo->exec('DELETE FROM products');
        $stmtProd = $pdo->prepare('
            INSERT INTO products (id, name, category, price, discount_percent, badge, image, images, description, featured, needs_car, active)
            VALUES (:id, :name, :category, :price, :discount_percent, :badge, :image, :images, :description, :featured, :needs_car, :active)
        ');
        foreach (($data['products'] ?? []) as $p) {
            $images = normalize_product_images($p['images'] ?? [], (string) ($p['image'] ?? ''));
            $stmtProd->execute([
                ':id' => (string) $p['id'],
                ':name' => (string) $p['name'],
                ':category' => (string) $p['category'],
                ':price' => (int) $p['price'],
                ':discount_percent' => max(0, min(99, (int) ($p['discount_percent'] ?? 0))),
                ':badge' => (string) ($p['badge'] ?? ''),
                ':image' => $images[0] ?? '',
                ':images' => json_encode($images, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ':description' => (string) ($p['description'] ?? ''),
                ':featured' => !empty($p['featured']) ? 1 : 0,
                ':needs_car' => !empty($p['needs_car']) ? 1 : 0,
                ':active' => !empty($p['active']) ? 1 : 0,
            ]);
        }

        // 6. admins
        $adm = $data['admin'] ?? [];
        if (!empty($adm['username']) && !empty($adm['password_hash'])) {
            $existingAdmin = $pdo->query('SELECT id FROM admins ORDER BY id ASC LIMIT 1')->fetch();
            if ($existingAdmin) {
                $stmtAdm = $pdo->prepare('UPDATE admins SET username = :username, password_hash = :password_hash WHERE id = :id');
                $stmtAdm->execute([
                    ':username' => (string) $adm['username'],
                    ':password_hash' => (string) $adm['password_hash'],
                    ':id' => (int) $existingAdmin['id'],
                ]);
            } else {
                $stmtAdm = $pdo->prepare('INSERT INTO admins (username, password_hash) VALUES (:username, :password_hash)');
                $stmtAdm->execute([
                    ':username' => (string) $adm['username'],
                    ':password_hash' => (string) $adm['password_hash'],
                ]);
            }
        }

        $pdo->commit();
        return true;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return false;
    }
}

/**
 * Unggah foto produk dari perangkat lokal (laptop/HP) ke folder uploads/products/.
 * Mengembalikan ['ok' => true, 'path' => 'uploads/products/...'] atau ['ok' => false, 'error' => '...'].
 */
function handle_product_image_upload(array $file): array
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'path' => null];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Gagal mengunggah file gambar (kode error: ' . $file['error'] . ').'];
    }

    $maxBytes = 5 * 1024 * 1024; // 5 MB
    if (($file['size'] ?? 0) > $maxBytes) {
        return ['ok' => false, 'error' => 'Ukuran gambar maksimal 5 MB.'];
    }

    $tmpPath = (string) ($file['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        return ['ok' => false, 'error' => 'File unggahan tidak valid.'];
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo ? finfo_file($finfo, $tmpPath) : '';
    if ($finfo) {
        finfo_close($finfo);
    }

    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    if (!isset($allowedMimes[$mime])) {
        return ['ok' => false, 'error' => 'Format gambar harus JPG, PNG, WEBP, atau GIF.'];
    }

    if (!is_dir(UPLOAD_PRODUCTS_DIR)) {
        mkdir(UPLOAD_PRODUCTS_DIR, 0755, true);
    }

    $filename = 'prod_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $allowedMimes[$mime];
    $destPath = UPLOAD_PRODUCTS_DIR . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($tmpPath, $destPath)) {
        return ['ok' => false, 'error' => 'Gagal menyimpan file gambar ke server.'];
    }

    return ['ok' => true, 'path' => 'uploads/products/' . $filename];
}

/**
 * Normalisasi array gambar produk menjadi daftar string unik yang tidak kosong.
 */
function normalize_product_images(mixed $images, string $fallbackImage = ''): array
{
    $result = [];
    if (is_array($images)) {
        foreach ($images as $item) {
            $clean = trim((string) $item);
            if ($clean !== '' && !in_array($clean, $result, true)) {
                $result[] = $clean;
            }
        }
    }
    $fallback = trim($fallbackImage);
    if (empty($result) && $fallback !== '') {
        $result[] = $fallback;
    }
    return $result;
}

/**
 * Unggah beberapa foto produk sekaligus dari input name="image_files[]".
 * Mengembalikan ['ok' => true, 'paths' => [...]] atau ['ok' => false, 'error' => '...'].
 */
function handle_product_images_upload(array $files): array
{
    if (!isset($files['name']) || !is_array($files['name'])) {
        return ['ok' => true, 'paths' => []];
    }

    $paths = [];
    $count = count($files['name']);
    for ($i = 0; $i < $count; $i++) {
        $single = [
            'name' => $files['name'][$i] ?? '',
            'type' => $files['type'][$i] ?? '',
            'tmp_name' => $files['tmp_name'][$i] ?? '',
            'error' => $files['error'][$i] ?? UPLOAD_ERR_NO_FILE,
            'size' => $files['size'][$i] ?? 0,
        ];
        $res = handle_product_image_upload($single);
        if (empty($res['ok'])) {
            return ['ok' => false, 'error' => $res['error'] ?? 'Gagal mengunggah gambar.'];
        }
        if (!empty($res['path'])) {
            $paths[] = (string) $res['path'];
        }
    }

    return ['ok' => true, 'paths' => $paths];
}

/**
 * Hitung estimasi biaya pengiriman berdasarkan Jarak PP (Pulang-Pergi):
 * Jarak PP = workshop -> titik tujuan -> kembali ke workshop.
 * Mengembalikan rincian Upah trip + BBM = Total + biaya layanan tambahan (jika ada).
 */
function calculate_shipping_fee(
    array $shipping,
    float $distancePpKm,
    int $orderSubtotal = 0,
    bool $isSameDay = false,
    bool $isNightDelivery = false,
    bool $needsCar = false,
    bool $extraPackaging = false
): array {
    if (empty($shipping['enabled'])) {
        return [
            'available' => false,
            'message' => 'Layanan pengiriman sedang tidak aktif. Silakan ambil langsung di workshop.',
            'distance_pp_km' => round($distancePpKm, 1),
            'trip_fee' => 0,
            'fuel_fee' => 0,
            'distance_fee' => 0,
            'original_distance_fee' => 0,
            'surcharges' => [],
            'total_fee' => 0,
            'is_free_shipping' => false,
            'eta' => '-',
            'zone_label' => '-',
            'note' => '',
        ];
    }

    $distancePpKm = max(0.0, round($distancePpKm, 1));
    $maxDistance = (float) ($shipping['max_distance_km'] ?? 90.0);

    if ($distancePpKm > $maxDistance) {
        return [
            'available' => false,
            'message' => sprintf(
                'Jarak PP %.1f km melebihi batas maksimal pengiriman (%.1f km). Silakan konsultasi langsung via WhatsApp untuk tarif khusus.',
                $distancePpKm,
                $maxDistance
            ),
            'distance_pp_km' => $distancePpKm,
            'trip_fee' => 0,
            'fuel_fee' => 0,
            'distance_fee' => 0,
            'original_distance_fee' => 0,
            'surcharges' => [],
            'total_fee' => 0,
            'is_free_shipping' => false,
            'eta' => '-',
            'zone_label' => 'Di luar jangkauan',
            'note' => '',
        ];
    }

    $mode = $shipping['mode'] ?? 'tiered';
    $tripFee = 0;
    $fuelFee = 0;
    $distanceFee = 0;
    $zoneLabel = '';
    $eta = '45–90 menit';
    $note = '';

    if ($mode === 'per_km') {
        $baseFee = (int) ($shipping['base_fee'] ?? 20000);
        $baseDist = (float) ($shipping['base_distance_km'] ?? 15.0);
        $perKm = (int) ($shipping['price_per_km'] ?? 2000);

        $extraKm = max(0.0, ceil($distancePpKm - $baseDist));
        $tripFee = $baseFee + (int) ($extraKm * $perKm);
        $fuelFee = 0;
        $distanceFee = $tripFee;
        $zoneLabel = sprintf('Tarif Per Km (PP %.1f km)', $distancePpKm);
        $eta = $distancePpKm <= 15 ? '30–45 menit' : ($distancePpKm <= 45 ? '45–90 menit' : '90–150 menit');
    } else {
        $tiers = $shipping['tiers'] ?? [];
        $matched = null;
        $roundedKm = ceil($distancePpKm);
        if ($roundedKm < 1 && $distancePpKm >= 0) {
            $roundedKm = 1;
        }

        foreach ($tiers as $tier) {
            $min = (float) ($tier['min_km'] ?? 0);
            $max = (float) ($tier['max_km'] ?? 0);
            if ($roundedKm >= $min && $roundedKm <= $max) {
                $matched = $tier;
                break;
            }
        }

        if ($matched === null && !empty($tiers)) {
            foreach ($tiers as $tier) {
                if ($distancePpKm <= (float) ($tier['max_km'] ?? 0)) {
                    $matched = $tier;
                    break;
                }
            }
            if ($matched === null) {
                $matched = end($tiers);
            }
        }

        if ($matched !== null) {
            $tripFee = (int) ($matched['trip_fee'] ?? $matched['fee'] ?? 0);
            $fuelFee = (int) ($matched['fuel_fee'] ?? 0);
            $distanceFee = $tripFee + $fuelFee;
            $zoneLabel = (string) ($matched['label'] ?? ($matched['min_km'] . '–' . $matched['max_km'] . ' km'));
            $eta = (string) ($matched['eta'] ?? '45–60 menit');
            $note = (string) ($matched['note'] ?? '');
        }
    }

    $minFree = (int) ($shipping['free_shipping_min_order'] ?? 0);
    $isFreeShipping = ($minFree > 0 && $orderSubtotal >= $minFree);
    $effectiveDistanceFee = $isFreeShipping ? 0 : $distanceFee;

    $surcharges = [];
    $surchargeTotal = 0;

    if ($isSameDay && (int) ($shipping['same_day_fee'] ?? 0) > 0) {
        $fee = (int) $shipping['same_day_fee'];
        $surcharges[] = ['label' => 'Layanan Same-Day / Ekspres', 'amount' => $fee];
        $surchargeTotal += $fee;
    }

    if ($isNightDelivery && (int) ($shipping['night_delivery_fee'] ?? 0) > 0) {
        $fee = (int) $shipping['night_delivery_fee'];
        $surcharges[] = ['label' => 'Pengiriman Malam (> 18.00)', 'amount' => $fee];
        $surchargeTotal += $fee;
    }

    if ($needsCar && (int) ($shipping['heavy_item_fee'] ?? 0) > 0) {
        $fee = (int) $shipping['heavy_item_fee'];
        $surcharges[] = ['label' => 'Armada Mobil (Standing / Papan Bunga)', 'amount' => $fee];
        $surchargeTotal += $fee;
    }

    if ($extraPackaging && (int) ($shipping['packaging_fee'] ?? 0) > 0) {
        $fee = (int) $shipping['packaging_fee'];
        $surcharges[] = ['label' => 'Kemasan Pelindung Khusus', 'amount' => $fee];
        $surchargeTotal += $fee;
    }

    return [
        'available' => true,
        'message' => $isFreeShipping
            ? 'Selamat! Pesanan Anda memenuhi syarat gratis ongkir dasar.'
            : 'Estimasi ongkir Jarak PP berhasil dihitung.',
        'distance_pp_km' => $distancePpKm,
        'trip_fee' => $isFreeShipping ? 0 : $tripFee,
        'fuel_fee' => $isFreeShipping ? 0 : $fuelFee,
        'original_distance_fee' => $distanceFee,
        'distance_fee' => $effectiveDistanceFee,
        'surcharges' => $surcharges,
        'total_fee' => $effectiveDistanceFee + $surchargeTotal,
        'is_free_shipping' => $isFreeShipping,
        'eta' => $eta,
        'zone_label' => $zoneLabel,
        'note' => $note,
    ];
}

function get_effective_product_price(array $product): int
{
    $price = max(0, (int) ($product['price'] ?? 0));
    $discountPercent = max(0, min(99, (int) ($product['discount_percent'] ?? 0)));
    if ($discountPercent <= 0) {
        return $price;
    }
    return (int) round($price * (100 - $discountPercent) / 100);
}
