<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_admin_auth();

$store = load_store_data();
$allowedTabs = ['dashboard', 'shipping', 'shop', 'products', 'categories', 'orders', 'messages', 'migrations', 'account'];
$tab = $_GET['tab'] ?? 'dashboard';
if (!in_array($tab, $allowedTabs, true)) {
    $tab = 'dashboard';
}

$flashSuccess = $_SESSION['flash_success'] ?? '';
$flashError = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$categories = $store['categories'] ?? [];

// ============================================================================
// HANDLE POST ACTIONS (CSRF PROTECTED)
// ============================================================================
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    $action = $_POST['action'] ?? '';
    $redirectTab = $_POST['redirect_tab'] ?? $tab;
    if (!in_array($redirectTab, $allowedTabs, true)) {
        $redirectTab = 'dashboard';
    }

    if (!verify_csrf_token($csrf)) {
        $_SESSION['flash_error'] = 'Token keamanan tidak valid. Silakan muat ulang halaman dan coba lagi.';
        header('Location: index.php?tab=' . urlencode($redirectTab));
        exit;
    }

    // 1a. Simpan Lokasi Workshop / Kantor Flouricia.id
    if ($action === 'save_workshop_location') {
        $lat = (float) ($_POST['store_lat'] ?? -6.200000);
        $lng = (float) ($_POST['store_lng'] ?? 106.816666);
        $workshopName = trim((string) ($_POST['workshop_name'] ?? 'Workshop & Kantor Flouricia.id'));
        $address = trim((string) ($_POST['address'] ?? ''));

        $store['shop']['workshop_name'] = $workshopName !== '' ? $workshopName : 'Workshop & Kantor Flouricia.id';
        if ($address !== '') {
            $store['shop']['address'] = $address;
        }
        $store['shop']['store_lat'] = $lat;
        $store['shop']['store_lng'] = $lng;
        $store['shop']['maps_embed_url'] = sprintf('https://www.google.com/maps?q=%.6f,%.6f&output=embed', $lat, $lng);

        if (save_store_data($store)) {
            $_SESSION['flash_success'] = 'Lokasi Workshop / Kantor ' . $store['shop']['brand_name'] . ' berhasil diperbarui.';
        } else {
            $_SESSION['flash_error'] = 'Gagal menyimpan lokasi workshop.';
        }
    }

    // 1. Simpan Pengaturan Umum Pengiriman & Biaya Layanan
    elseif ($action === 'save_shipping') {
        $mode = ($_POST['mode'] ?? 'tiered') === 'per_km' ? 'per_km' : 'tiered';

        $store['shipping'] = [
            'enabled' => !empty($_POST['enabled']),
            'pickup_enabled' => !empty($_POST['pickup_enabled']),
            'mode' => $mode,
            'base_fee' => max(0, (int) ($_POST['base_fee'] ?? 15000)),
            'base_distance_km' => max(0.0, (float) ($_POST['base_distance_km'] ?? 3.0)),
            'price_per_km' => max(0, (int) ($_POST['price_per_km'] ?? 4000)),
            'max_distance_km' => max(1.0, (float) ($_POST['max_distance_km'] ?? 30.0)),
            'free_shipping_min_order' => max(0, (int) ($_POST['free_shipping_min_order'] ?? 0)),
            'same_day_fee' => max(0, (int) ($_POST['same_day_fee'] ?? 0)),
            'night_delivery_fee' => max(0, (int) ($_POST['night_delivery_fee'] ?? 0)),
            'heavy_item_fee' => max(0, (int) ($_POST['heavy_item_fee'] ?? 0)),
            'packaging_fee' => max(0, (int) ($_POST['packaging_fee'] ?? 0)),
            'notes' => trim((string) ($_POST['notes'] ?? '')),
            'tiers' => $store['shipping']['tiers'] ?? [],
        ];

        if (save_store_data($store)) {
            $_SESSION['flash_success'] = 'Pengaturan pengiriman & biaya layanan berhasil disimpan.';
        } else {
            $_SESSION['flash_error'] = 'Gagal menyimpan pengaturan pengiriman.';
        }
    }

    // 1b. Tambah / Edit Tarif Jarak PP (Upah trip + BBM = Total) via Modal
    elseif ($action === 'save_tier') {
        $tierIndex = isset($_POST['tier_index']) && $_POST['tier_index'] !== '' ? (int) $_POST['tier_index'] : -1;
        $minKm = max(0.0, (float) ($_POST['min_km'] ?? 1));
        $maxKm = max(0.0, (float) ($_POST['max_km'] ?? 15));
        $label = trim((string) ($_POST['label'] ?? ''));
        if ($label === '') {
            $label = rtrim(rtrim(number_format($minKm, 1, '.', ''), '0'), '.') . '–' . rtrim(rtrim(number_format($maxKm, 1, '.', ''), '0'), '.') . ' km';
        }
        $tripFee = max(0, (int) ($_POST['trip_fee'] ?? 0));
        $fuelFee = max(0, (int) ($_POST['fuel_fee'] ?? 0));
        $totalFee = $tripFee + $fuelFee;
        $eta = trim((string) ($_POST['eta'] ?? '45–60 menit'));
        $note = trim((string) ($_POST['note'] ?? ''));

        if ($maxKm < $minKm) {
            $_SESSION['flash_error'] = 'Jarak maksimal PP tidak boleh lebih kecil dari jarak minimal PP.';
        } else {
            $tiers = $store['shipping']['tiers'] ?? [];
            $entry = [
                'label' => $label,
                'min_km' => $minKm,
                'max_km' => $maxKm,
                'trip_fee' => $tripFee,
                'fuel_fee' => $fuelFee,
                'fee' => $totalFee,
                'eta' => $eta !== '' ? $eta : '45–60 menit',
                'note' => $note,
            ];

            if ($tierIndex >= 0 && isset($tiers[$tierIndex])) {
                $tiers[$tierIndex] = $entry;
                $msg = 'Tarif Jarak PP "' . $label . '" berhasil diperbarui.';
            } else {
                $tiers[] = $entry;
                $msg = 'Tarif Jarak PP baru "' . $label . '" berhasil ditambahkan.';
            }

            usort($tiers, static fn(array $a, array $b): int => $a['min_km'] <=> $b['min_km']);
            $store['shipping']['tiers'] = array_values($tiers);

            if (save_store_data($store)) {
                $_SESSION['flash_success'] = $msg;
            } else {
                $_SESSION['flash_error'] = 'Gagal menyimpan tarif Jarak PP.';
            }
        }
    }

    // 1c. Hapus Zona Jarak
    elseif ($action === 'delete_tier') {
        $tierIndex = isset($_POST['tier_index']) ? (int) $_POST['tier_index'] : -1;
        $tiers = $store['shipping']['tiers'] ?? [];
        if (count($tiers) <= 1) {
            $_SESSION['flash_error'] = 'Minimal harus ada 1 zona pengiriman yang tersisa.';
        } elseif (isset($tiers[$tierIndex])) {
            $removedLabel = $tiers[$tierIndex]['label'] ?? 'Zona';
            array_splice($tiers, $tierIndex, 1);
            $store['shipping']['tiers'] = array_values($tiers);
            if (save_store_data($store)) {
                $_SESSION['flash_success'] = 'Zona "' . $removedLabel . '" berhasil dihapus.';
            } else {
                $_SESSION['flash_error'] = 'Gagal menghapus zona pengiriman.';
            }
        } else {
            $_SESSION['flash_error'] = 'Zona pengiriman tidak ditemukan.';
        }
    }

    // 2. Simpan Profil & Kontak Toko
    elseif ($action === 'save_shop') {
        $waRaw = preg_replace('/[^0-9]/', '', (string) ($_POST['whatsapp'] ?? ''));
        $store['shop'] = [
            'brand_name' => trim((string) ($_POST['brand_name'] ?? 'Flouricia.id')) ?: 'Flouricia.id',
            'tagline' => trim((string) ($_POST['tagline'] ?? 'Boutique Florist')),
            'workshop_name' => $store['shop']['workshop_name'] ?? 'Workshop & Kantor Flouricia.id',
            'announcement_enabled' => !empty($_POST['announcement_enabled']),
            'announcement_text' => trim((string) ($_POST['announcement_text'] ?? '')),
            'whatsapp' => $waRaw !== '' ? $waRaw : '628xxxxxxxxxx',
            'whatsapp_display' => trim((string) ($_POST['whatsapp_display'] ?? '08xxxxxxxxxx')),
            'instagram' => trim((string) ($_POST['instagram'] ?? '@flouricia.id')),
            'instagram_url' => trim((string) ($_POST['instagram_url'] ?? 'https://instagram.com/flouricia.id')),
            'tiktok' => trim((string) ($_POST['tiktok'] ?? '@flouricia.id')),
            'tiktok_url' => trim((string) ($_POST['tiktok_url'] ?? 'https://tiktok.com/@flouricia.id')),
            'email' => trim((string) ($_POST['email'] ?? 'hello@flouricia.id')),
            'address' => trim((string) ($_POST['address'] ?? '')),
            'operating_hours' => trim((string) ($_POST['operating_hours'] ?? 'Senin–Sabtu, 08.00–17.00')),
            'maps_embed_url' => trim((string) ($_POST['maps_embed_url'] ?? '')),
            'store_lat' => (float) ($_POST['store_lat'] ?? -6.200000),
            'store_lng' => (float) ($_POST['store_lng'] ?? 106.816666),
        ];

        if (save_store_data($store)) {
            $_SESSION['flash_success'] = 'Profil dan informasi kontak toko berhasil diperbarui.';
        } else {
            $_SESSION['flash_error'] = 'Gagal menyimpan profil toko.';
        }
    }

    // 3. Simpan Pengaturan Pemesanan & Pembayaran (termasuk Template Pesan WhatsApp)
    elseif ($action === 'save_orders') {
        $defaults = get_default_store_data()['order_settings'];
        $waTemplate = trim((string) ($_POST['wa_order_template'] ?? ''));
        $store['order_settings'] = [
            'free_greeting_card' => !empty($_POST['free_greeting_card']),
            'min_preorder_hours' => max(0, (int) ($_POST['min_preorder_hours'] ?? 2)),
            'payment_methods' => trim((string) ($_POST['payment_methods'] ?? '')),
            'bank_info' => trim((string) ($_POST['bank_info'] ?? '')),
            'wa_greeting' => trim((string) ($_POST['wa_greeting'] ?? '')),
            'wa_order_template' => $waTemplate !== '' ? $waTemplate : $defaults['wa_order_template'],
        ];

        if (save_store_data($store)) {
            $_SESSION['flash_success'] = 'Pengaturan pemesanan & template kalimat WhatsApp berhasil disimpan.';
        } else {
            $_SESSION['flash_error'] = 'Gagal menyimpan pengaturan pemesanan.';
        }
    }

    // 4. Tambah / Edit Produk via Modal (Mendukung Upload Foto Lokal + URL)
    elseif ($action === 'save_product') {
        $productId = trim((string) ($_POST['product_id'] ?? ''));
        $name = trim((string) ($_POST['name'] ?? ''));
        $category = trim((string) ($_POST['category'] ?? 'Hand Bouquet'));
        $rawPrice = preg_replace('/\D+/', '', (string) ($_POST['price'] ?? ''));
        $price = $rawPrice !== '' ? (int) $rawPrice : 0;
        $rawDiscount = preg_replace('/\D+/', '', (string) ($_POST['discount_percent'] ?? ''));
        $discountPercent = max(0, min(99, $rawDiscount !== '' ? (int) $rawDiscount : 0));
        $badge = trim((string) ($_POST['badge'] ?? ''));
        $existingImages = is_array($_POST['existing_images'] ?? null) ? $_POST['existing_images'] : [];
        $rawImageUrls = trim((string) ($_POST['image_urls'] ?? ''));
        $extraUrls = $rawImageUrls !== '' ? preg_split('/[\r\n,]+/', $rawImageUrls) : [];
        $description = trim((string) ($_POST['description'] ?? ''));
        $featured = !empty($_POST['featured']);
        $needsCar = !empty($_POST['needs_car']);
        $active = !empty($_POST['active']);

        if ($name === '' || $price <= 0) {
            $_SESSION['flash_error'] = 'Nama produk dan harga (lebih dari 0) wajib diisi.';
        } else {
            $uploadResult = handle_product_images_upload($_FILES['image_files'] ?? []);
            if (empty($uploadResult['ok'])) {
                $_SESSION['flash_error'] = (string) ($uploadResult['error'] ?? 'Gagal mengunggah gambar.');
                header('Location: index.php?tab=' . urlencode($redirectTab));
                exit;
            }

            $images = normalize_product_images(array_merge(
                $existingImages,
                $uploadResult['paths'] ?? [],
                is_array($extraUrls) ? $extraUrls : []
            ));

            if (empty($images)) {
                $images = ['https://images.unsplash.com/photo-1654672058458-b4acb0d7eb2c?auto=format&fit=crop&w=800&q=80'];
            }
            $image = $images[0];

            if ($productId === '') {
                $slug = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $name), '-'));
                $productId = ($slug !== '' ? $slug : 'produk') . '-' . substr(bin2hex(random_bytes(3)), 0, 6);
                $store['products'][] = [
                    'id' => $productId,
                    'name' => $name,
                    'category' => $category,
                    'price' => $price,
                    'discount_percent' => $discountPercent,
                    'badge' => $badge,
                    'image' => $image,
                    'images' => $images,
                    'description' => $description,
                    'featured' => $featured,
                    'needs_car' => $needsCar,
                    'active' => $active,
                ];
                $msg = 'Produk baru "' . $name . '" berhasil ditambahkan ke katalog.';
            } else {
                foreach ($store['products'] as &$p) {
                    if ($p['id'] === $productId) {
                        $p['name'] = $name;
                        $p['category'] = $category;
                        $p['price'] = $price;
                        $p['discount_percent'] = $discountPercent;
                        $p['badge'] = $badge;
                        $p['image'] = $image;
                        $p['images'] = $images;
                        $p['description'] = $description;
                        $p['featured'] = $featured;
                        $p['needs_car'] = $needsCar;
                        $p['active'] = $active;
                        break;
                    }
                }
                unset($p);
                $msg = 'Produk "' . $name . '" berhasil diperbarui.';
            }

            if (save_store_data($store)) {
                $_SESSION['flash_success'] = $msg;
            } else {
                $_SESSION['flash_error'] = 'Gagal menyimpan perubahan produk.';
            }
        }
    }

    // 5. Hapus Produk
    elseif ($action === 'delete_product') {
        $deleteId = trim((string) ($_POST['product_id'] ?? ''));
        $removedName = 'Produk';
        foreach ($store['products'] as $p) {
            if (($p['id'] ?? '') === $deleteId) {
                $removedName = $p['name'] ?? 'Produk';
                break;
            }
        }
        $store['products'] = array_values(array_filter(
            $store['products'],
            static fn(array $p): bool => ($p['id'] ?? '') !== $deleteId
        ));

        if (save_store_data($store)) {
            $_SESSION['flash_success'] = '"' . $removedName . '" berhasil dihapus dari katalog.';
        } else {
            $_SESSION['flash_error'] = 'Gagal menghapus produk.';
        }
    }

    // 6. Ubah Akun Admin
    elseif ($action === 'save_account') {
        $newUsername = trim((string) ($_POST['new_username'] ?? ''));
        $currentPassword = (string) ($_POST['current_password'] ?? '');
        $newPassword = (string) ($_POST['new_password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        if (!password_verify($currentPassword, (string) ($store['admin']['password_hash'] ?? ''))) {
            $_SESSION['flash_error'] = 'Password saat ini tidak cocok.';
        } elseif ($newUsername === '' || strlen($newUsername) < 3) {
            $_SESSION['flash_error'] = 'Username minimal 3 karakter.';
        } elseif ($newPassword !== '' && strlen($newPassword) < 6) {
            $_SESSION['flash_error'] = 'Password baru minimal 6 karakter.';
        } elseif ($newPassword !== $confirmPassword) {
            $_SESSION['flash_error'] = 'Konfirmasi password baru tidak sesuai.';
        } else {
            $store['admin']['username'] = $newUsername;
            if ($newPassword !== '') {
                $store['admin']['password_hash'] = password_hash($newPassword, PASSWORD_DEFAULT);
            }
            $_SESSION['admin_username'] = $newUsername;

            if (save_store_data($store)) {
                $_SESSION['flash_success'] = 'Pengaturan akun admin berhasil diperbarui.';
            } else {
                $_SESSION['flash_error'] = 'Gagal menyimpan perubahan akun admin.';
            }
        }
    }

    // 7. Tandai Pesan Hubungi Kami Sudah Dibaca
    elseif ($action === 'mark_message_read') {
        $msgId = (int) ($_POST['message_id'] ?? 0);
        if ($msgId > 0) {
            $stmt = get_db()->prepare('UPDATE contact_messages SET is_read = 1 WHERE id = :id');
            $stmt->execute([':id' => $msgId]);
            $_SESSION['flash_success'] = 'Pesan ditandai sudah dibaca.';
        }
    }

    // 8. Tandai Semua Pesan Sudah Dibaca
    elseif ($action === 'mark_all_messages_read') {
        get_db()->exec('UPDATE contact_messages SET is_read = 1 WHERE is_read = 0');
        $_SESSION['flash_success'] = 'Semua pesan ditandai sudah dibaca.';
    }

    // 9. Hapus Pesan Hubungi Kami
    elseif ($action === 'delete_message') {
        $msgId = (int) ($_POST['message_id'] ?? 0);
        if ($msgId > 0) {
            $stmt = get_db()->prepare('DELETE FROM contact_messages WHERE id = :id');
            $stmt->execute([':id' => $msgId]);
            $_SESSION['flash_success'] = 'Pesan berhasil dihapus.';
        }
    }

    // 10. Tambah / Edit Kategori Produk
    elseif ($action === 'save_category') {
        $catId = (int) ($_POST['category_id'] ?? 0);
        $catName = trim((string) ($_POST['name'] ?? ''));
        $sortOrder = max(0, (int) ($_POST['sort_order'] ?? 0));

        if ($catName === '') {
            $_SESSION['flash_error'] = 'Nama kategori wajib diisi.';
        } else {
            $pdo = get_db();
            try {
                $pdo->beginTransaction();
                if ($catId > 0) {
                    $oldStmt = $pdo->prepare('SELECT name FROM categories WHERE id = :id');
                    $oldStmt->execute([':id' => $catId]);
                    $oldName = (string) $oldStmt->fetchColumn();

                    $updStmt = $pdo->prepare('UPDATE categories SET name = :name, sort_order = :sort_order WHERE id = :id');
                    $updStmt->execute([':name' => $catName, ':sort_order' => $sortOrder, ':id' => $catId]);

                    if ($oldName !== '' && $oldName !== $catName) {
                        $syncProd = $pdo->prepare('UPDATE products SET category = :new_name WHERE category = :old_name');
                        $syncProd->execute([':new_name' => $catName, ':old_name' => $oldName]);
                    }
                    $msg = 'Kategori "' . $catName . '" berhasil diperbarui.';
                } else {
                    $insStmt = $pdo->prepare('INSERT INTO categories (name, sort_order) VALUES (:name, :sort_order)');
                    $insStmt->execute([':name' => $catName, ':sort_order' => $sortOrder]);
                    $msg = 'Kategori baru "' . $catName . '" berhasil ditambahkan.';
                }
                $pdo->commit();
                $_SESSION['flash_success'] = $msg;
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $_SESSION['flash_error'] = 'Gagal menyimpan kategori (pastikan nama kategori belum ada).';
            }
        }
    }

    // 11. Hapus Kategori Produk
    elseif ($action === 'delete_category') {
        $catId = (int) ($_POST['category_id'] ?? 0);
        $pdo = get_db();
        $stmtCat = $pdo->prepare('SELECT name FROM categories WHERE id = :id');
        $stmtCat->execute([':id' => $catId]);
        $catName = (string) $stmtCat->fetchColumn();

        if ($catName === '') {
            $_SESSION['flash_error'] = 'Kategori tidak ditemukan.';
        } else {
            $cntStmt = $pdo->prepare('SELECT COUNT(*) FROM products WHERE category = :name');
            $cntStmt->execute([':name' => $catName]);
            $usedCount = (int) $cntStmt->fetchColumn();

            if ($usedCount > 0) {
                $_SESSION['flash_error'] = 'Kategori "' . $catName . '" tidak dapat dihapus karena masih digunakan oleh ' . $usedCount . ' produk.';
            } else {
                $delStmt = $pdo->prepare('DELETE FROM categories WHERE id = :id');
                $delStmt->execute([':id' => $catId]);
                $_SESSION['flash_success'] = 'Kategori "' . $catName . '" berhasil dihapus.';
            }
        }
    }

    // 12. Jalankan Migrasi Database Tertunda
    elseif ($action === 'run_migrations') {
        $res = run_pending_migrations(get_db());
        if (!empty($res['errors'])) {
            $_SESSION['flash_error'] = 'Migrasi gagal: ' . implode('; ', $res['errors']);
        } elseif (!empty($res['ran'])) {
            $_SESSION['flash_success'] = count($res['ran']) . ' migrasi berhasil dijalankan: ' . implode(', ', $res['ran']);
        } else {
            $_SESSION['flash_success'] = 'Semua migrasi database sudah dalam status terbaru.';
        }
    }

    header('Location: index.php?tab=' . urlencode($redirectTab));
    exit;
}

// ============================================================================
// DATA UNTUK TAMPILAN
// ============================================================================
$shop = $store['shop'];
$shipping = $store['shipping'];
$orders = $store['order_settings'];
$products = $store['products'];
$tiers = $shipping['tiers'] ?? [];
$csrfToken = get_csrf_token();
$adminUsername = (string) ($_SESSION['admin_username'] ?? $store['admin']['username'] ?? 'admin');

$totalProducts = count($products);
$activeProducts = count(array_filter($products, static fn(array $p): bool => !empty($p['active'])));
$featuredProducts = count(array_filter($products, static fn(array $p): bool => !empty($p['featured']) && !empty($p['active'])));
$carProducts = count(array_filter($products, static fn(array $p): bool => !empty($p['needs_car']) && !empty($p['active'])));
$tierCount = count($tiers);
$freeMin = (int) ($shipping['free_shipping_min_order'] ?? 0);

// Simulator ongkir server-side
$simDistance = isset($_GET['sim_km']) ? (float) $_GET['sim_km'] : 7.5;
$simSubtotal = isset($_GET['sim_subtotal']) ? (int) $_GET['sim_subtotal'] : 450000;
$simSameDay = !empty($_GET['sim_sameday']);
$simNight = !empty($_GET['sim_night']);
$simCar = !empty($_GET['sim_car']);
$simPack = !empty($_GET['sim_pack']);

$simResult = calculate_shipping_fee(
    $shipping,
    $simDistance,
    $simSubtotal,
    $simSameDay,
    $simNight,
    $simCar,
    $simPack
);

$pageTitles = [
    'dashboard' => 'Dasbor Operasional & Pengiriman ' . $shop['brand_name'],
    'shipping' => 'Pengaturan Pengiriman & Tarif Jarak',
    'products' => 'Manajemen Katalog Produk',
    'categories' => 'Manajemen Kategori Produk',
    'shop' => 'Profil & Kontak Toko',
    'orders' => 'Pengaturan Pemesanan & Pembayaran',
    'messages' => 'Pesan Masuk (Hubungi Kami)',
    'migrations' => 'Database & Migrasi Skema',
    'account' => 'Pengaturan Akun Administrator',
];
$currentPageTitle = $pageTitles[$tab] ?? 'Dasbor ' . $shop['brand_name'];

$migrationList = get_migration_status(get_db());
$pendingMigrationCount = count(array_filter($migrationList, static fn(array $m): bool => $m['status'] === 'pending'));

$contactMessages = get_db()->query('SELECT id, name, contact_info, message, is_read, created_at FROM contact_messages ORDER BY created_at DESC, id DESC')->fetchAll();
$unreadMessages = array_values(array_filter($contactMessages, static fn(array $m): bool => empty($m['is_read'])));
$unreadCount = count($unreadMessages);

$categoryRows = get_db()->query('
    SELECT c.id, c.name, c.sort_order, COUNT(p.id) AS product_count
    FROM categories c
    LEFT JOIN products p ON p.category = c.name
    GROUP BY c.id, c.name, c.sort_order
    ORDER BY c.sort_order ASC, c.id ASC
')->fetchAll();

$productsJson = json_encode($products, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$tiersJson = json_encode(array_values($tiers), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$messagesJson = json_encode($contactMessages, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$categoriesJson = json_encode($categoryRows, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= e($currentPageTitle) ?> — Admin <?= e($shop['brand_name']) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          fontFamily: {
            sans: ['"Plus Jakarta Sans"', 'system-ui', '-apple-system', 'sans-serif'],
          },
        },
      },
    };
  </script>
  <script src="https://unpkg.com/lucide@latest"></script>
  <!-- SweetAlert2 CDN -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <!-- Leaflet Maps (untuk pin Lokasi Kantor / Workshop) -->
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
  <style>
    body {
      background-color: #F5F7FA;
      font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
    }
    .sidebar-scroll::-webkit-scrollbar { width: 5px; }
    .sidebar-scroll::-webkit-scrollbar-thumb { background: #E2E8F0; border-radius: 9999px; }
    .sortable-th { cursor: pointer; user-select: none; }
    .sortable-th:hover { color: #059669; }
  </style>
</head>
<body class="bg-[#F5F7FA] text-slate-800 antialiased min-h-screen flex">

  <!-- Mobile Sidebar Backdrop -->
  <div id="sidebar-backdrop" class="fixed inset-0 bg-slate-900/40 z-40 hidden lg:hidden"></div>

  <!-- ===================================================================== -->
  <!-- LEFT SIDEBAR                                                          -->
  <!-- ===================================================================== -->
  <aside id="admin-sidebar" class="fixed lg:sticky top-0 left-0 z-50 h-screen w-64 bg-white border-r border-slate-200/80 flex flex-col shrink-0 -translate-x-full lg:translate-x-0 transition-transform duration-200">
    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-2">
      <a href="index.php" class="flex items-center gap-3 min-w-0">
        <span class="w-9 h-9 rounded-full bg-emerald-50 border border-emerald-200 flex items-center justify-center text-emerald-600 shrink-0">
          <i data-lucide="flower-2" class="w-5 h-5"></i>
        </span>
        <div class="leading-tight truncate">
          <span class="block text-sm font-extrabold tracking-tight text-slate-900 uppercase truncate"><?= e($shop['brand_name']) ?></span>
          <span class="block text-[11px] font-medium text-emerald-600 truncate"><?= e($shop['tagline']) ?></span>
        </div>
      </a>
      <button id="close-sidebar-mobile" type="button" class="lg:hidden p-1.5 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-600" aria-label="Tutup menu">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>

    <!-- Search Menu -->
    <div class="px-4 pt-4 pb-2">
      <div class="relative">
        <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
        <input
          id="menu-search-input"
          type="text"
          placeholder="Cari menu..."
          class="w-full pl-9 pr-3 py-2 text-xs bg-slate-50 border border-slate-200/90 rounded-xl text-slate-700 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 transition"
        />
      </div>
    </div>

    <!-- Navigation Links -->
    <nav id="sidebar-menu-list" class="flex-1 overflow-y-auto sidebar-scroll px-3 py-2 space-y-1 text-[13px]">
      <!-- Dasbor Utama -->
      <?php $isDash = $tab === 'dashboard'; ?>
      <a
        href="index.php?tab=dashboard"
        data-menu-label="dasbor utama"
        class="sidebar-item flex items-center justify-between px-3.5 py-2.5 rounded-xl transition-colors <?= $isDash ? 'bg-emerald-50 text-emerald-700 font-semibold border border-emerald-100' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900 font-medium' ?>"
      >
        <span class="flex items-center gap-3 min-w-0">
          <i data-lucide="layout-grid" class="w-4 h-4 shrink-0 <?= $isDash ? 'text-emerald-600' : 'text-slate-400' ?>"></i>
          <span class="truncate">Dasbor Utama</span>
        </span>
      </a>

      <!-- Menu Produk (Parent dengan Submenu Katalog Produk & Kategori Produk) -->
      <?php $isProdukGroup = in_array($tab, ['products', 'categories'], true); ?>
      <div class="sidebar-group" data-group-labels="produk katalog produk kategori produk">
        <button
          id="produk-menu-toggle"
          type="button"
          aria-expanded="<?= $isProdukGroup ? 'true' : 'false' ?>"
          class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl transition-colors <?= $isProdukGroup ? 'bg-emerald-50/70 text-emerald-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900 font-medium' ?>"
        >
          <span class="flex items-center gap-3 min-w-0">
            <i data-lucide="shopping-bag" class="w-4 h-4 shrink-0 <?= $isProdukGroup ? 'text-emerald-600' : 'text-slate-400' ?>"></i>
            <span class="truncate">Produk</span>
          </span>
          <i id="produk-menu-chevron" data-lucide="chevron-down" class="w-3.5 h-3.5 shrink-0 transition-transform duration-200 <?= $isProdukGroup ? 'rotate-180 text-emerald-600' : 'text-slate-400' ?>"></i>
        </button>

        <div id="produk-submenu" class="<?= $isProdukGroup ? 'flex' : 'hidden' ?> flex-col pl-7 pr-1 pt-1 pb-1 space-y-1">
          <a
            href="index.php?tab=products"
            data-menu-label="katalog produk"
            class="sidebar-item flex items-center gap-2.5 px-3 py-2 rounded-xl text-[12.5px] transition-colors <?= $tab === 'products' ? 'bg-emerald-50 text-emerald-700 font-semibold border border-emerald-100' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900 font-medium' ?>"
          >
            <span class="w-1.5 h-1.5 rounded-full <?= $tab === 'products' ? 'bg-emerald-600' : 'bg-slate-300' ?>"></span>
            <span class="truncate">Katalog Produk</span>
          </a>
          <a
            href="index.php?tab=categories"
            data-menu-label="kategori produk"
            class="sidebar-item flex items-center gap-2.5 px-3 py-2 rounded-xl text-[12.5px] transition-colors <?= $tab === 'categories' ? 'bg-emerald-50 text-emerald-700 font-semibold border border-emerald-100' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900 font-medium' ?>"
          >
            <span class="w-1.5 h-1.5 rounded-full <?= $tab === 'categories' ? 'bg-emerald-600' : 'bg-slate-300' ?>"></span>
            <span class="truncate">Kategori Produk</span>
          </a>
        </div>
      </div>

      <?php
      $navItems = [
          ['id' => 'shipping', 'label' => 'Pengiriman & Ongkir', 'icon' => 'truck', 'chevron' => true, 'badge' => 0],
          ['id' => 'orders', 'label' => 'Pemesanan & Bayar', 'icon' => 'credit-card', 'chevron' => true, 'badge' => 0],
          ['id' => 'messages', 'label' => 'Pesan Hubungi Kami', 'icon' => 'inbox', 'chevron' => false, 'badge' => $unreadCount],
          ['id' => 'shop', 'label' => 'Profil & Kontak Toko', 'icon' => 'store', 'chevron' => true, 'badge' => 0],
          ['id' => 'migrations', 'label' => 'Database & Migrasi', 'icon' => 'database', 'chevron' => false, 'badge' => $pendingMigrationCount],
          ['id' => 'account', 'label' => 'Akun Admin', 'icon' => 'shield-check', 'chevron' => false, 'badge' => 0],
      ];
      foreach ($navItems as $item):
          $isActive = $tab === $item['id'];
      ?>
        <a
          href="index.php?tab=<?= e($item['id']) ?>"
          data-menu-label="<?= e(strtolower($item['label'])) ?>"
          class="sidebar-item flex items-center justify-between px-3.5 py-2.5 rounded-xl transition-colors <?= $isActive ? 'bg-emerald-50 text-emerald-700 font-semibold border border-emerald-100' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900 font-medium' ?>"
        >
          <span class="flex items-center gap-3 min-w-0">
            <i data-lucide="<?= e($item['icon']) ?>" class="w-4 h-4 shrink-0 <?= $isActive ? 'text-emerald-600' : 'text-slate-400' ?>"></i>
            <span class="truncate"><?= e($item['label']) ?></span>
          </span>
          <?php if (!empty($item['badge'])): ?>
            <span class="px-2 py-0.5 rounded-full bg-rose-500 text-white text-[10px] font-bold shrink-0"><?= (int) $item['badge'] ?></span>
          <?php elseif ($item['chevron'] && !$isActive): ?>
            <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
          <?php endif; ?>
        </a>
      <?php endforeach; ?>

      <div class="pt-3 mt-3 border-t border-slate-100">
        <a
          href="../index.php"
          target="_blank"
          data-menu-label="lihat website toko"
          class="sidebar-item flex items-center justify-between px-3.5 py-2.5 rounded-xl text-slate-600 hover:bg-slate-50 hover:text-emerald-700 font-medium transition-colors"
        >
          <span class="flex items-center gap-3">
            <i data-lucide="external-link" class="w-4 h-4 text-slate-400"></i>
            <span>Lihat Website Toko</span>
          </span>
        </a>
      </div>
    </nav>

    <!-- Bottom Admin Profile Card -->
    <div class="p-3 border-t border-slate-100">
      <div class="flex items-center justify-between gap-2 p-2.5 rounded-xl border border-slate-200/80 bg-white">
        <div class="flex items-center gap-2.5 min-w-0">
          <div class="w-8 h-8 rounded-lg bg-emerald-600 text-white text-xs font-bold flex items-center justify-center shrink-0">
            <?= e(strtoupper(substr($adminUsername, 0, 2))) ?>
          </div>
          <div class="leading-tight truncate">
            <p class="text-xs font-semibold text-slate-800 truncate">Administrator</p>
            <p class="text-[11px] text-slate-400 truncate">@<?= e($adminUsername) ?></p>
          </div>
        </div>
        <button type="button" onclick="confirmLogout()" title="Keluar" class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors shrink-0">
          <i data-lucide="log-out" class="w-4 h-4"></i>
        </button>
      </div>
    </div>
  </aside>

  <!-- ===================================================================== -->
  <!-- MAIN WRAPPER                                                          -->
  <!-- ===================================================================== -->
  <div class="flex-1 min-w-0 flex flex-col">

    <!-- Top Header Bar -->
    <header class="sticky top-0 z-30 bg-white border-b border-slate-200/80 px-4 sm:px-6 py-3">
      <div class="flex items-center justify-between gap-4">
        <div class="flex items-center gap-3.5 min-w-0">
          <button id="open-sidebar-btn" type="button" class="w-9 h-9 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 flex items-center justify-center shrink-0 transition-colors" aria-label="Toggle sidebar">
            <i data-lucide="menu" class="w-4 h-4"></i>
          </button>
          <div class="min-w-0">
            <h1 class="text-base sm:text-lg font-bold text-slate-900 truncate"><?= e($currentPageTitle) ?></h1>
            <div class="flex items-center gap-2 mt-0.5 text-xs text-slate-500">
              <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 font-semibold text-[11px]"><?= e($shop['tagline']) ?></span>
              <span class="hidden sm:inline truncate"><?= e($shop['operating_hours']) ?></span>
            </div>
          </div>
        </div>

        <div class="flex items-center gap-2.5 shrink-0">
          <!-- Bell Notification Dropdown (Pesan Hubungi Kami Masuk) -->
          <div id="notif-dropdown-wrapper" class="relative">
            <button
              id="notif-dropdown-btn"
              type="button"
              aria-expanded="false"
              aria-haspopup="true"
              title="Notifikasi Pesan Masuk"
              class="relative w-9 h-9 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 flex items-center justify-center transition-colors"
            >
              <i data-lucide="bell" class="w-4 h-4"></i>
              <?php if ($unreadCount > 0): ?>
                <span class="absolute -top-1.5 -right-1.5 min-w-[18px] h-[18px] px-1 rounded-full bg-rose-500 text-white text-[10px] font-bold flex items-center justify-center shadow-sm">
                  <?= $unreadCount > 99 ? '99+' : $unreadCount ?>
                </span>
              <?php endif; ?>
            </button>

            <div id="notif-dropdown-menu" class="hidden absolute right-0 mt-2 w-80 bg-white rounded-2xl border border-slate-200/90 shadow-xl z-50 overflow-hidden">
              <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
                <span class="text-xs font-bold text-slate-900">Pesan Masuk (<?= $unreadCount ?> baru)</span>
                <a href="index.php?tab=messages" class="text-[11px] font-semibold text-emerald-600 hover:underline">Lihat Semua</a>
              </div>

              <?php if ($unreadCount === 0): ?>
                <div class="px-4 py-6 text-center text-xs text-slate-400">
                  Tidak ada pesan baru yang belum dibaca.
                </div>
              <?php else: ?>
                <div class="divide-y divide-slate-100 max-h-64 overflow-y-auto">
                  <?php foreach (array_slice($unreadMessages, 0, 5) as $um): ?>
                    <a href="index.php?tab=messages" class="block px-4 py-3 hover:bg-slate-50 transition-colors">
                      <div class="flex items-center justify-between gap-2">
                        <p class="text-xs font-bold text-slate-800 truncate"><?= e((string) $um['name']) ?></p>
                        <span class="text-[10px] text-slate-400 shrink-0"><?= e(date('d/m H:i', strtotime((string) $um['created_at']))) ?></span>
                      </div>
                      <p class="text-[11px] text-slate-500 truncate mt-0.5"><?= e((string) $um['message']) ?></p>
                    </a>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </div>
          </div>
          <a href="index.php?tab=shop" title="Pengaturan Toko" class="w-9 h-9 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 flex items-center justify-center transition-colors">
            <i data-lucide="settings" class="w-4 h-4"></i>
          </a>
          <!-- Profile Dropdown -->
          <div id="profile-dropdown-wrapper" class="relative">
            <button
              id="profile-dropdown-btn"
              type="button"
              aria-expanded="false"
              aria-haspopup="true"
              class="flex items-center gap-2.5 pl-2 pr-2.5 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 transition-colors"
            >
              <span class="w-7 h-7 rounded-lg bg-emerald-600 text-white text-[11px] font-bold flex items-center justify-center shrink-0">
                <?= e(strtoupper(substr($adminUsername, 0, 2))) ?>
              </span>
              <span class="hidden sm:block leading-tight text-left">
                <span class="block text-xs font-semibold text-slate-800">Administrator</span>
                <span class="block text-[10px] text-slate-400">@<?= e($adminUsername) ?></span>
              </span>
              <i data-lucide="chevron-down" id="profile-dropdown-chevron" class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200"></i>
            </button>

            <div
              id="profile-dropdown-menu"
              class="hidden absolute right-0 mt-2 w-52 bg-white rounded-2xl border border-slate-200/90 shadow-lg py-1.5 z-50"
            >
              <div class="px-4 py-2.5 border-b border-slate-100 sm:hidden">
                <p class="text-xs font-semibold text-slate-800">Administrator</p>
                <p class="text-[11px] text-slate-400">@<?= e($adminUsername) ?></p>
              </div>
              <a href="index.php?tab=account" class="flex items-center gap-2.5 px-4 py-2.5 text-xs font-medium text-slate-700 hover:bg-slate-50 transition-colors">
                <i data-lucide="shield-check" class="w-4 h-4 text-slate-400"></i>
                <span>Pengaturan Akun</span>
              </a>
              <a href="../index.php" target="_blank" class="flex items-center gap-2.5 px-4 py-2.5 text-xs font-medium text-slate-700 hover:bg-slate-50 transition-colors">
                <i data-lucide="external-link" class="w-4 h-4 text-slate-400"></i>
                <span>Lihat Website Toko</span>
              </a>
              <div class="my-1 border-t border-slate-100"></div>
              <button
                type="button"
                onclick="confirmLogout()"
                class="w-full flex items-center gap-2.5 px-4 py-2.5 text-xs font-semibold text-rose-600 hover:bg-rose-50 transition-colors text-left"
              >
                <i data-lucide="log-out" class="w-4 h-4"></i>
                <span>Logout</span>
              </button>
            </div>
          </div>
        </div>
      </div>
    </header>

    <!-- Main Page Content -->
    <main class="flex-1 p-4 sm:p-6 lg:p-7 max-w-[1400px] w-full mx-auto space-y-6">

      <?php if ($tab === 'dashboard'): ?>
        <!-- ================================================================= -->
        <!-- TAB 1: DASBOR UTAMA                                               -->
        <!-- ================================================================= -->
        <div class="bg-white rounded-2xl border border-slate-200/80 px-5 py-4 sm:px-6 sm:py-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm">
          <div>
            <h2 class="text-sm sm:text-base font-bold text-slate-900">Pintasan Cepat Operasional</h2>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Akses cepat tambah katalog bunga baru atau ubah konfigurasi tarif jarak pengiriman.</p>
          </div>
          <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <button type="button" onclick="openTierModal()" class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs sm:text-sm font-semibold transition-colors">
              <i data-lucide="map-pin" class="w-4 h-4 text-slate-500"></i>
              <span>+ Tambah Zona</span>
            </button>
            <button type="button" onclick="openProductModal()" class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-semibold shadow-sm transition-colors">
              <i data-lucide="plus" class="w-4 h-4"></i>
              <span>Tambah Produk</span>
            </button>
          </div>
        </div>

        <!-- 8 Vibrant Colored Stat Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 sm:gap-5">
          <div class="rounded-2xl overflow-hidden bg-gradient-to-br from-[#6C47FF] to-[#5B21B6] text-white shadow-sm flex flex-col justify-between">
            <div class="p-5 relative">
              <i data-lucide="shopping-bag" class="w-14 h-14 text-white/15 absolute right-4 top-4"></i>
              <p class="text-3xl font-extrabold tracking-tight"><?= $activeProducts ?></p>
              <p class="mt-2 text-sm font-bold">Produk Aktif</p>
              <p class="text-xs text-white/80 mt-0.5">Total <?= $totalProducts ?> produk terdaftar</p>
            </div>
            <a href="index.php?tab=products" class="py-2.5 px-5 bg-black/15 hover:bg-black/25 text-xs font-semibold flex items-center justify-center gap-1.5 transition-colors">
              <span>Lihat Detail</span><i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
            </a>
          </div>

          <div class="rounded-2xl overflow-hidden bg-gradient-to-br from-[#0EA5E9] to-[#0284C7] text-white shadow-sm flex flex-col justify-between">
            <div class="p-5 relative">
              <i data-lucide="layers" class="w-14 h-14 text-white/15 absolute right-4 top-4"></i>
              <p class="text-3xl font-extrabold tracking-tight"><?= count($categories) ?></p>
              <p class="mt-2 text-sm font-bold">Kategori Rangkaian</p>
              <p class="text-xs text-white/80 mt-0.5">Bouquet, Box, Standing, Papan</p>
            </div>
            <a href="index.php?tab=products" class="py-2.5 px-5 bg-black/15 hover:bg-black/25 text-xs font-semibold flex items-center justify-center gap-1.5 transition-colors">
              <span>Lihat Detail</span><i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
            </a>
          </div>

          <div class="rounded-2xl overflow-hidden bg-gradient-to-br from-[#10B981] to-[#059669] text-white shadow-sm flex flex-col justify-between">
            <div class="p-5 relative">
              <i data-lucide="map-pin" class="w-14 h-14 text-white/15 absolute right-4 top-4"></i>
              <p class="text-3xl font-extrabold tracking-tight"><?= $tierCount ?></p>
              <p class="mt-2 text-sm font-bold">Zona Jarak Ongkir</p>
              <p class="text-xs text-white/80 mt-0.5">Mode: <?= ($shipping['mode'] ?? 'tiered') === 'per_km' ? 'Tarif Per Km' : 'Zona Jarak (Tier)' ?></p>
            </div>
            <a href="index.php?tab=shipping" class="py-2.5 px-5 bg-black/15 hover:bg-black/25 text-xs font-semibold flex items-center justify-center gap-1.5 transition-colors">
              <span>Lihat Detail</span><i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
            </a>
          </div>

          <div class="rounded-2xl overflow-hidden bg-gradient-to-br from-[#2563EB] to-[#1D4ED8] text-white shadow-sm flex flex-col justify-between">
            <div class="p-5 relative">
              <i data-lucide="navigation" class="w-14 h-14 text-white/15 absolute right-4 top-4"></i>
              <p class="text-3xl font-extrabold tracking-tight"><?= e((string) $shipping['max_distance_km']) ?> <span class="text-lg font-bold">km</span></p>
              <p class="mt-2 text-sm font-bold">Batas Jarak Kirim</p>
              <p class="text-xs text-white/80 mt-0.5">Radius layanan kurir toko</p>
            </div>
            <a href="index.php?tab=shipping" class="py-2.5 px-5 bg-black/15 hover:bg-black/25 text-xs font-semibold flex items-center justify-center gap-1.5 transition-colors">
              <span>Lihat Detail</span><i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
            </a>
          </div>

          <div class="rounded-2xl overflow-hidden bg-gradient-to-br from-[#F97316] to-[#EA580C] text-white shadow-sm flex flex-col justify-between">
            <div class="p-5 relative">
              <i data-lucide="star" class="w-14 h-14 text-white/15 absolute right-4 top-4"></i>
              <p class="text-3xl font-extrabold tracking-tight"><?= $featuredProducts ?></p>
              <p class="mt-2 text-sm font-bold">Produk Unggulan</p>
              <p class="text-xs text-white/80 mt-0.5">Tampil pertama di katalog</p>
            </div>
            <a href="index.php?tab=products" class="py-2.5 px-5 bg-black/15 hover:bg-black/25 text-xs font-semibold flex items-center justify-center gap-1.5 transition-colors">
              <span>Lihat Detail</span><i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
            </a>
          </div>

          <div class="rounded-2xl overflow-hidden bg-gradient-to-br from-[#F43F5E] to-[#E11D48] text-white shadow-sm flex flex-col justify-between">
            <div class="p-5 relative">
              <i data-lucide="clock" class="w-14 h-14 text-white/15 absolute right-4 top-4"></i>
              <p class="text-2xl font-extrabold tracking-tight leading-9"><?= format_rupiah((int) $shipping['same_day_fee']) ?></p>
              <p class="mt-2 text-sm font-bold">Biaya Same-Day</p>
              <p class="text-xs text-white/80 mt-0.5">Layanan kirim ekspres hari sama</p>
            </div>
            <a href="index.php?tab=shipping" class="py-2.5 px-5 bg-black/15 hover:bg-black/25 text-xs font-semibold flex items-center justify-center gap-1.5 transition-colors">
              <span>Lihat Detail</span><i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
            </a>
          </div>

          <div class="rounded-2xl overflow-hidden bg-gradient-to-br from-[#0D9488] to-[#0F766E] text-white shadow-sm flex flex-col justify-between">
            <div class="p-5 relative">
              <i data-lucide="car" class="w-14 h-14 text-white/15 absolute right-4 top-4"></i>
              <p class="text-3xl font-extrabold tracking-tight"><?= $carProducts ?></p>
              <p class="mt-2 text-sm font-bold">Produk Armada Mobil</p>
              <p class="text-xs text-white/80 mt-0.5">Standing Flower &amp; Papan Bunga</p>
            </div>
            <a href="index.php?tab=products" class="py-2.5 px-5 bg-black/15 hover:bg-black/25 text-xs font-semibold flex items-center justify-center gap-1.5 transition-colors">
              <span>Lihat Detail</span><i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
            </a>
          </div>

          <div class="rounded-2xl overflow-hidden bg-gradient-to-br from-[#1E293B] to-[#0F172A] text-white shadow-sm flex flex-col justify-between">
            <div class="p-5 relative">
              <i data-lucide="gift" class="w-14 h-14 text-white/15 absolute right-4 top-4"></i>
              <p class="text-2xl font-extrabold tracking-tight leading-9"><?= $freeMin > 0 ? format_rupiah($freeMin) : 'Nonaktif' ?></p>
              <p class="mt-2 text-sm font-bold">Min. Gratis Ongkir</p>
              <p class="text-xs text-white/80 mt-0.5">Promo otomatis ongkir dasar</p>
            </div>
            <a href="index.php?tab=shipping" class="py-2.5 px-5 bg-black/15 hover:bg-black/25 text-xs font-semibold flex items-center justify-center gap-1.5 transition-colors">
              <span>Lihat Detail</span><i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
            </a>
          </div>
        </div>

        <!-- Bottom 2-Column Data Cards -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
          <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="px-6 py-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
              <div>
                <h2 class="text-base font-bold text-slate-900">Tarif Pengiriman Jarak PP (Upah Trip + BBM)</h2>
                <p class="text-xs text-slate-500 mt-0.5">Jarak PP: workshop &rarr; seluruh titik tujuan &rarr; kembali ke workshop</p>
              </div>
              <a href="index.php?tab=shipping" class="text-xs font-semibold text-emerald-600 hover:text-emerald-700 whitespace-nowrap">
                Kelola Pengiriman &rarr;
              </a>
            </div>
            <div class="overflow-x-auto">
              <table class="w-full text-sm text-left border-collapse">
                <thead>
                  <tr class="bg-slate-800 text-white text-xs font-semibold">
                    <th class="py-3 px-6">Jarak PP</th>
                    <th class="py-3 px-4 text-center">Upah trip</th>
                    <th class="py-3 px-4 text-center">BBM</th>
                    <th class="py-3 px-6 text-right">Total</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                  <?php foreach ($tiers as $idx => $tier): ?>
                    <tr class="<?= $idx % 2 === 1 ? 'bg-slate-50/80' : 'bg-white' ?> hover:bg-emerald-50/40 transition-colors">
                      <td class="py-3 px-6 font-semibold text-slate-800"><?= e((string) $tier['label']) ?></td>
                      <td class="py-3 px-4 text-center text-slate-600"><?= format_rupiah((int) ($tier['trip_fee'] ?? $tier['fee'])) ?></td>
                      <td class="py-3 px-4 text-center text-slate-600"><?= format_rupiah((int) ($tier['fuel_fee'] ?? 0)) ?></td>
                      <td class="py-3 px-6 text-right font-bold text-emerald-600"><?= format_rupiah((int) $tier['fee']) ?><?= e((string) ($tier['note'] ?? '')) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>

          <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6">
            <h2 class="text-base font-bold text-slate-900">Biaya Layanan Tambahan</h2>
            <p class="text-xs text-slate-500 mt-0.5 mb-5">Tersinkron otomatis dengan pengaturan pengiriman</p>
            <div class="space-y-2.5 text-sm">
              <div class="flex items-center justify-between px-4 py-3 rounded-xl bg-slate-50 border border-slate-100">
                <span class="text-slate-600 font-medium">Same-Day / Ekspres</span>
                <span class="font-bold text-slate-900"><?= format_rupiah((int) $shipping['same_day_fee']) ?></span>
              </div>
              <div class="flex items-center justify-between px-4 py-3 rounded-xl bg-slate-50 border border-slate-100">
                <span class="text-slate-600 font-medium">Kirim Malam (&gt;18.00)</span>
                <span class="font-bold text-slate-900"><?= format_rupiah((int) $shipping['night_delivery_fee']) ?></span>
              </div>
              <div class="flex items-center justify-between px-4 py-3 rounded-xl bg-slate-50 border border-slate-100">
                <span class="text-slate-600 font-medium">Armada Mobil</span>
                <span class="font-bold text-slate-900"><?= format_rupiah((int) $shipping['heavy_item_fee']) ?></span>
              </div>
              <div class="flex items-center justify-between px-4 py-3 rounded-xl bg-slate-50 border border-slate-100">
                <span class="text-slate-600 font-medium">Kemasan Khusus</span>
                <span class="font-bold text-slate-900"><?= format_rupiah((int) $shipping['packaging_fee']) ?></span>
              </div>
              <div class="flex items-center justify-between px-4 py-3 rounded-xl bg-slate-50 border border-slate-100">
                <span class="text-slate-600 font-medium">Ambil di Toko</span>
                <span class="font-bold <?= !empty($shipping['pickup_enabled']) ? 'text-emerald-600' : 'text-slate-400' ?>">
                  <?= !empty($shipping['pickup_enabled']) ? 'Aktif (Gratis)' : 'Nonaktif' ?>
                </span>
              </div>
            </div>
          </div>
        </div>

        <!-- Simulator Uji Ongkir -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6">
          <div class="mb-5">
            <h2 class="text-base font-bold text-slate-900">Simulator Perhitungan Ongkir</h2>
            <p class="text-xs text-slate-500 mt-0.5">Uji langsung hasil kalkulasi jarak dan biaya layanan sesuai pengaturan aktif.</p>
          </div>
          <form method="GET" action="index.php" class="grid lg:grid-cols-12 gap-6 items-start">
            <input type="hidden" name="tab" value="dashboard" />
            <div class="lg:col-span-7 space-y-4">
              <div class="grid sm:grid-cols-2 gap-4">
                <div>
                  <label class="block text-xs font-semibold text-slate-700 mb-1.5">Jarak Pengiriman (km)</label>
                  <input type="number" step="0.5" min="0" name="sim_km" value="<?= e((string) $simDistance) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm" />
                </div>
                <div>
                  <label class="block text-xs font-semibold text-slate-700 mb-1.5">Subtotal Pesanan (Rp)</label>
                  <input type="number" step="10000" min="0" name="sim_subtotal" value="<?= e((string) $simSubtotal) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm" />
                </div>
              </div>
              <div class="grid sm:grid-cols-2 gap-2.5 text-xs sm:text-sm">
                <label class="flex items-center gap-2.5 p-3 rounded-xl bg-slate-50 border border-slate-200/80 cursor-pointer">
                  <input type="checkbox" name="sim_sameday" value="1" <?= $simSameDay ? 'checked' : '' ?> class="accent-emerald-600" />
                  <span>Same-Day (+<?= format_rupiah((int) $shipping['same_day_fee']) ?>)</span>
                </label>
                <label class="flex items-center gap-2.5 p-3 rounded-xl bg-slate-50 border border-slate-200/80 cursor-pointer">
                  <input type="checkbox" name="sim_night" value="1" <?= $simNight ? 'checked' : '' ?> class="accent-emerald-600" />
                  <span>Kirim Malam (+<?= format_rupiah((int) $shipping['night_delivery_fee']) ?>)</span>
                </label>
                <label class="flex items-center gap-2.5 p-3 rounded-xl bg-slate-50 border border-slate-200/80 cursor-pointer">
                  <input type="checkbox" name="sim_car" value="1" <?= $simCar ? 'checked' : '' ?> class="accent-emerald-600" />
                  <span>Armada Mobil (+<?= format_rupiah((int) $shipping['heavy_item_fee']) ?>)</span>
                </label>
                <label class="flex items-center gap-2.5 p-3 rounded-xl bg-slate-50 border border-slate-200/80 cursor-pointer">
                  <input type="checkbox" name="sim_pack" value="1" <?= $simPack ? 'checked' : '' ?> class="accent-emerald-600" />
                  <span>Kemasan Khusus (+<?= format_rupiah((int) $shipping['packaging_fee']) ?>)</span>
                </label>
              </div>
              <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold transition-colors">
                <i data-lucide="calculator" class="w-4 h-4"></i>
                <span>Hitung Simulasi</span>
              </button>
            </div>

            <div class="lg:col-span-5 bg-slate-50 rounded-2xl p-5 border border-slate-200/80 space-y-3">
              <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Hasil Estimasi</span>
                <span class="text-xs px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 font-semibold"><?= e($simResult['zone_label']) ?></span>
              </div>
              <?php if (!$simResult['available']): ?>
                <p class="text-sm text-rose-600 font-medium"><?= e($simResult['message']) ?></p>
              <?php else: ?>
                <div class="space-y-2 text-sm">
                  <div class="flex justify-between">
                    <span class="text-slate-500">Ongkir Dasar (<?= e((string) $simDistance) ?> km)</span>
                    <span class="font-semibold text-slate-800">
                      <?= $simResult['is_free_shipping'] ? '<span class="line-through text-slate-400 text-xs mr-1">' . format_rupiah((int) $simResult['original_distance_fee']) . '</span><span class="text-emerald-600">Gratis</span>' : format_rupiah((int) $simResult['distance_fee']) ?>
                    </span>
                  </div>
                  <?php foreach ($simResult['surcharges'] as $sc): ?>
                    <div class="flex justify-between">
                      <span class="text-slate-500"><?= e($sc['label']) ?></span>
                      <span class="font-semibold text-slate-800">+<?= format_rupiah((int) $sc['amount']) ?></span>
                    </div>
                  <?php endforeach; ?>
                  <div class="pt-3 border-t border-slate-200 flex justify-between items-baseline">
                    <span class="font-bold text-slate-800">Total Ongkir</span>
                    <span class="text-2xl font-extrabold text-emerald-600"><?= format_rupiah((int) $simResult['total_fee']) ?></span>
                  </div>
                  <p class="text-xs text-slate-500">Estimasi tiba: <strong class="text-slate-700"><?= e($simResult['eta']) ?></strong></p>
                </div>
              <?php endif; ?>
            </div>
          </form>
        </div>

      <?php elseif ($tab === 'products'): ?>
        <!-- ================================================================= -->
        <!-- TAB 2: KATALOG PRODUK (SEARCH, FILTER, SORT, PAGINATION, MODAL)   -->
        <!-- ================================================================= -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
          <!-- Table Header & Action -->
          <div class="px-6 py-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
              <h2 class="text-base font-bold text-slate-900">Data Katalog Produk</h2>
              <p class="text-xs text-slate-500 mt-0.5">Kelola seluruh karangan bunga dengan pencarian, filter, pengurutan, dan paginasi.</p>
            </div>
            <button type="button" onclick="openProductModal()" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-semibold shadow-sm transition-colors shrink-0">
              <i data-lucide="plus" class="w-4 h-4"></i>
              <span>Tambah Produk</span>
            </button>
          </div>

          <!-- Table Toolbar: Search, Filters, Page Size -->
          <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-center">
            <div class="lg:col-span-4 relative">
              <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
              <input id="prod-search" type="text" placeholder="Cari nama produk, deskripsi, badge..." class="w-full pl-9 pr-3.5 py-2 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500" />
            </div>

            <div class="lg:col-span-3">
              <select id="prod-filter-category" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500">
                <option value="all">Semua Kategori</option>
                <?php foreach ($categories as $cat): ?>
                  <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="lg:col-span-3">
              <select id="prod-filter-status" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500">
                <option value="all">Semua Status</option>
                <option value="active">Aktif</option>
                <option value="inactive">Nonaktif</option>
                <option value="featured">Produk Unggulan</option>
                <option value="car">Armada Mobil</option>
              </select>
            </div>

            <div class="lg:col-span-2 flex items-center justify-end gap-2">
              <select id="prod-per-page" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm text-slate-700">
                <option value="5" selected>5 / hal</option>
                <option value="10">10 / hal</option>
                <option value="25">25 / hal</option>
                <option value="50">50 / hal</option>
              </select>
            </div>
          </div>

          <!-- Responsive DataTable -->
          <div class="overflow-x-auto">
            <table class="w-full text-sm text-left border-collapse">
              <thead>
                <tr class="border-b border-slate-100 text-[11px] font-bold uppercase tracking-wider text-slate-400 bg-white">
                  <th class="py-3.5 px-6 sortable-th" data-prod-sort="name">
                    <span class="inline-flex items-center gap-1">Produk <span class="prod-sort-icon" data-for="name">↕</span></span>
                  </th>
                  <th class="py-3.5 px-4 sortable-th" data-prod-sort="category">
                    <span class="inline-flex items-center gap-1">Kategori <span class="prod-sort-icon" data-for="category">↕</span></span>
                  </th>
                  <th class="py-3.5 px-4 sortable-th" data-prod-sort="price">
                    <span class="inline-flex items-center gap-1">Harga <span class="prod-sort-icon" data-for="price">↕</span></span>
                  </th>
                  <th class="py-3.5 px-4 sortable-th" data-prod-sort="active">
                    <span class="inline-flex items-center gap-1">Status <span class="prod-sort-icon" data-for="active">↕</span></span>
                  </th>
                  <th class="py-3.5 px-6 text-right">Aksi</th>
                </tr>
              </thead>
              <tbody id="prod-table-body" class="divide-y divide-slate-100"></tbody>
            </table>
          </div>

          <!-- Pagination Footer -->
          <div class="px-6 py-4 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-slate-500">
            <p id="prod-table-info">Menampilkan 0 data</p>
            <div id="prod-pagination" class="flex items-center gap-1.5 flex-wrap"></div>
          </div>
        </div>

      <?php elseif ($tab === 'shipping'): ?>
        <!-- ================================================================= -->
        <!-- TAB 3: PENGIRIMAN & ONGKIR (DATATABLE ZONA + MODAL + CONFIG)      -->
        <!-- ================================================================= -->

        <!-- 1. LOKASI KANTOR / WORKSHOP FLOURICIA.ID (TITIK AWAL PERHITUNGAN JARAK) -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
          <div class="px-6 py-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
              <h2 class="text-base font-bold text-slate-900">Lokasi Kantor / Workshop <?= e($shop['brand_name']) ?></h2>
              <p class="text-xs text-slate-500 mt-0.5">Titik awal perhitungan <strong>Jarak PP</strong> (Workshop &rarr; Titik Tujuan &rarr; Workshop). Klik peta atau geser pin untuk menentukan koordinat.</p>
            </div>
            <button type="button" id="admin-gps-btn" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 text-xs font-semibold transition-colors self-start">
              <i data-lucide="locate-fixed" class="w-4 h-4 text-emerald-600"></i>
              <span>Gunakan Lokasi Saya</span>
            </button>
          </div>

          <form method="POST" action="index.php?tab=shipping" class="p-6 space-y-4">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
            <input type="hidden" name="action" value="save_workshop_location" />
            <input type="hidden" name="redirect_tab" value="shipping" />

            <!-- Pencarian Alamat Peta -->
            <div class="flex flex-col sm:flex-row gap-2.5">
              <div class="relative flex-1">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input id="workshop-map-search" type="text" placeholder="Cari alamat atau kota kantor Flouricia.id (misal: Bandung, Surabaya, Jakarta Selatan)..." class="w-full pl-9 pr-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500" />
              </div>
              <button type="button" id="workshop-search-btn" class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold transition-colors shrink-0">
                Cari di Peta
              </button>
            </div>

            <!-- Interactive Leaflet Map -->
            <div id="workshop-map" class="w-full h-72 rounded-2xl border border-slate-200 z-10"></div>

            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4 pt-1">
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Kantor / Workshop</label>
                <input type="text" name="workshop_name" value="<?= e((string) ($shop['workshop_name'] ?? 'Workshop & Kantor ' . $shop['brand_name'])) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm" />
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Alamat Lengkap</label>
                <input id="workshop-address-input" type="text" name="address" value="<?= e((string) ($shop['address'] ?? '')) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm" />
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Latitude Workshop *</label>
                <input id="workshop-lat" type="number" step="0.000001" required name="store_lat" value="<?= e((string) ($shop['store_lat'] ?? -6.2)) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm font-mono" />
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Longitude Workshop *</label>
                <input id="workshop-lng" type="number" step="0.000001" required name="store_lng" value="<?= e((string) ($shop['store_lng'] ?? 106.816666)) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm font-mono" />
              </div>
            </div>

            <div class="flex justify-end">
              <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-sm transition-colors">
                <i data-lucide="map-pin" class="w-4 h-4"></i>
                <span>Simpan Lokasi Kantor</span>
              </button>
            </div>
          </form>
        </div>

        <!-- 2. TABEL TARIF JARAK PP (UPAH TRIP + BBM = TOTAL) -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
          <div class="px-6 py-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
              <h2 class="text-base font-bold text-slate-900">Tabel Tarif Pengiriman Jarak PP</h2>
              <p class="text-xs text-slate-500 mt-0.5">Jarak PP: workshop &rarr; seluruh titik tujuan &rarr; kembali ke workshop (Upah trip + BBM = Total).</p>
            </div>
            <button type="button" onclick="openTierModal()" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-semibold shadow-sm transition-colors shrink-0">
              <i data-lucide="plus" class="w-4 h-4"></i>
              <span>Tambah Tarif Jarak</span>
            </button>
          </div>

          <div class="px-6 py-3.5 bg-slate-50/70 border-b border-slate-100 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
            <div class="relative sm:w-72">
              <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
              <input id="tier-search" type="text" placeholder="Cari rentang jarak atau tarif..." class="w-full pl-9 pr-3.5 py-2 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500" />
            </div>
            <div class="flex items-center gap-2">
              <span class="text-xs text-slate-500">Tampilkan:</span>
              <select id="tier-per-page" class="px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm text-slate-700">
                <option value="10" selected>10 / hal</option>
                <option value="5">5 / hal</option>
                <option value="25">25 / hal</option>
              </select>
            </div>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full text-sm text-left border-collapse">
              <thead>
                <tr class="bg-slate-800 text-white text-xs font-semibold">
                  <th class="py-3.5 px-6 sortable-th" data-tier-sort="min_km">Jarak PP <span class="tier-sort-icon" data-for="min_km">↕</span></th>
                  <th class="py-3.5 px-4 text-center sortable-th" data-tier-sort="trip_fee">Upah trip <span class="tier-sort-icon" data-for="trip_fee">↕</span></th>
                  <th class="py-3.5 px-4 text-center sortable-th" data-tier-sort="fuel_fee">BBM <span class="tier-sort-icon" data-for="fuel_fee">↕</span></th>
                  <th class="py-3.5 px-4 text-center sortable-th" data-tier-sort="fee">Total <span class="tier-sort-icon" data-for="fee">↕</span></th>
                  <th class="py-3.5 px-6 text-right">Aksi</th>
                </tr>
              </thead>
              <tbody id="tier-table-body" class="divide-y divide-slate-100"></tbody>
            </table>
          </div>

          <div class="px-6 py-4 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-slate-500">
            <p id="tier-table-info">Menampilkan 0 tarif</p>
            <div id="tier-pagination" class="flex items-center gap-1.5 flex-wrap"></div>
          </div>
        </div>

        <!-- Form Pengaturan Utama Pengiriman & Surcharge -->
        <form method="POST" action="index.php?tab=shipping" class="space-y-6">
          <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
          <input type="hidden" name="action" value="save_shipping" />
          <input type="hidden" name="redirect_tab" value="shipping" />

          <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-sm space-y-5">
            <h2 class="text-base font-bold text-slate-900">Konfigurasi Metode &amp; Jangkauan Pengiriman</h2>

            <div class="flex flex-wrap gap-5 text-sm">
              <label class="inline-flex items-center gap-2.5 font-medium cursor-pointer">
                <input type="checkbox" name="enabled" value="1" <?= !empty($shipping['enabled']) ? 'checked' : '' ?> class="w-4 h-4 accent-emerald-600" />
                <span>Aktifkan Layanan Pengiriman Kurir</span>
              </label>
              <label class="inline-flex items-center gap-2.5 font-medium cursor-pointer">
                <input type="checkbox" name="pickup_enabled" value="1" <?= !empty($shipping['pickup_enabled']) ? 'checked' : '' ?> class="w-4 h-4 accent-emerald-600" />
                <span>Izinkan Ambil di Toko (Self-Pickup Gratis)</span>
              </label>
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
              <label data-mode-card="tiered" class="mode-card p-4 rounded-xl border-2 cursor-pointer transition-colors <?= ($shipping['mode'] ?? 'tiered') === 'tiered' ? 'border-emerald-500 bg-emerald-50/50' : 'border-slate-200 bg-slate-50/50' ?>">
                <div class="flex items-center gap-2.5">
                  <input type="radio" name="mode" value="tiered" <?= ($shipping['mode'] ?? 'tiered') === 'tiered' ? 'checked' : '' ?> class="accent-emerald-600 shipping-mode-radio" />
                  <span class="font-bold text-sm text-slate-900">Berdasarkan Zona Jarak (Tiered)</span>
                </div>
                <p class="mt-1.5 text-xs text-slate-500 pl-6">Menggunakan tabel daftar zona jarak di atas.</p>
              </label>

              <label data-mode-card="per_km" class="mode-card p-4 rounded-xl border-2 cursor-pointer transition-colors <?= ($shipping['mode'] ?? '') === 'per_km' ? 'border-emerald-500 bg-emerald-50/50' : 'border-slate-200 bg-slate-50/50' ?>">
                <div class="flex items-center gap-2.5">
                  <input type="radio" name="mode" value="per_km" <?= ($shipping['mode'] ?? '') === 'per_km' ? 'checked' : '' ?> class="accent-emerald-600 shipping-mode-radio" />
                  <span class="font-bold text-sm text-slate-900">Tarif Dasar + Per Kilometer</span>
                </div>
                <p class="mt-1.5 text-xs text-slate-500 pl-6">Tarif awal ditambah biaya tetap untuk setiap kilometer berikutnya.</p>
              </label>
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Batas Jarak Maksimal (km)</label>
                <input type="number" step="0.5" min="1" name="max_distance_km" value="<?= e((string) $shipping['max_distance_km']) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm" />
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Gratis Ongkir Minimal Belanja (Rp)</label>
                <input type="number" step="10000" min="0" name="free_shipping_min_order" value="<?= e((string) $shipping['free_shipping_min_order']) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm" />
              </div>
            </div>

            <!-- Parameter Mode Per Km -->
            <div id="per-km-panel" class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 space-y-3">
              <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Pengaturan Tarif Dasar + Per Km</p>
              <div class="grid sm:grid-cols-3 gap-4">
                <div>
                  <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tarif Dasar (Rp)</label>
                  <input type="number" step="1000" min="0" name="base_fee" value="<?= e((string) $shipping['base_fee']) ?>" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-sm" />
                </div>
                <div>
                  <label class="block text-xs font-semibold text-slate-700 mb-1.5">Jarak Awal (km)</label>
                  <input type="number" step="0.5" min="0" name="base_distance_km" value="<?= e((string) $shipping['base_distance_km']) ?>" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-sm" />
                </div>
                <div>
                  <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tambahan / Km (Rp)</label>
                  <input type="number" step="500" min="0" name="price_per_km" value="<?= e((string) $shipping['price_per_km']) ?>" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-sm" />
                </div>
              </div>
            </div>
          </div>

          <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-sm space-y-4">
            <h2 class="text-base font-bold text-slate-900">Biaya Layanan Tambahan</h2>
            <div class="grid sm:grid-cols-2 gap-4">
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Same-Day / Ekspres (Rp)</label>
                <input type="number" step="1000" min="0" name="same_day_fee" value="<?= e((string) $shipping['same_day_fee']) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm" />
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Pengiriman Malam &gt; 18.00 (Rp)</label>
                <input type="number" step="1000" min="0" name="night_delivery_fee" value="<?= e((string) $shipping['night_delivery_fee']) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm" />
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Armada Mobil — Standing / Papan Bunga (Rp)</label>
                <input type="number" step="1000" min="0" name="heavy_item_fee" value="<?= e((string) $shipping['heavy_item_fee']) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm" />
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Kemasan Pelindung Khusus (Rp)</label>
                <input type="number" step="1000" min="0" name="packaging_fee" value="<?= e((string) $shipping['packaging_fee']) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm" />
              </div>
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1.5">Catatan Pengiriman untuk Pelanggan</label>
              <textarea name="notes" rows="2" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm"><?= e((string) ($shipping['notes'] ?? '')) ?></textarea>
            </div>
            <div class="flex justify-end pt-1">
              <button type="submit" class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-sm transition-colors">
                <i data-lucide="save" class="w-4 h-4"></i>
                <span>Simpan Konfigurasi Pengiriman</span>
              </button>
            </div>
          </div>
        </form>

      <?php elseif ($tab === 'shop'): ?>
        <!-- ================================================================= -->
        <!-- TAB 4: PROFIL & KONTAK TOKO                                       -->
        <!-- ================================================================= -->
        <form method="POST" action="index.php?tab=shop" class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-sm space-y-5">
          <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
          <input type="hidden" name="action" value="save_shop" />
          <input type="hidden" name="redirect_tab" value="shop" />

          <div class="grid sm:grid-cols-2 gap-4">
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Brand</label>
              <input type="text" name="brand_name" required value="<?= e($shop['brand_name']) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm" />
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tagline</label>
              <input type="text" name="tagline" value="<?= e($shop['tagline']) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm" />
            </div>
          </div>

          <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 space-y-3">
            <label class="inline-flex items-center gap-2.5 text-sm font-semibold text-slate-800 cursor-pointer">
              <input type="checkbox" name="announcement_enabled" value="1" <?= !empty($shop['announcement_enabled']) ? 'checked' : '' ?> class="w-4 h-4 accent-emerald-600" />
              <span>Tampilkan Announcement Bar di Bagian Atas</span>
            </label>
            <input type="text" name="announcement_text" value="<?= e($shop['announcement_text']) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-sm" />
          </div>

          <div class="grid sm:grid-cols-2 gap-4">
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nomor WhatsApp (Format 628...)</label>
              <input type="text" name="whatsapp" required value="<?= e($shop['whatsapp']) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm" />
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tampilan Nomor WhatsApp</label>
              <input type="text" name="whatsapp_display" value="<?= e($shop['whatsapp_display']) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm" />
            </div>
          </div>

          <div class="grid sm:grid-cols-2 gap-4">
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1.5">Instagram Handle</label>
              <input type="text" name="instagram" value="<?= e($shop['instagram']) ?>" placeholder="@flouricia.id" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm" />
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1.5">URL Instagram</label>
              <input type="url" name="instagram_url" value="<?= e($shop['instagram_url']) ?>" placeholder="https://instagram.com/flouricia.id" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm" />
            </div>
          </div>

          <div class="grid sm:grid-cols-3 gap-4">
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1.5">TikTok Handle</label>
              <input type="text" name="tiktok" value="<?= e($shop['tiktok'] ?? '@flouricia.id') ?>" placeholder="@flouricia.id" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm" />
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1.5">URL TikTok</label>
              <input type="url" name="tiktok_url" value="<?= e($shop['tiktok_url'] ?? 'https://tiktok.com/@flouricia.id') ?>" placeholder="https://tiktok.com/@flouricia.id" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm" />
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1.5">Email Toko</label>
              <input type="email" name="email" value="<?= e($shop['email']) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm" />
            </div>
          </div>

          <div class="grid sm:grid-cols-2 gap-4">
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1.5">Alamat Toko</label>
              <input id="shop-address-input" type="text" name="address" value="<?= e($shop['address']) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm" />
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1.5">Jam Operasional</label>
              <input type="text" name="operating_hours" value="<?= e($shop['operating_hours']) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm" />
            </div>
          </div>

          <!-- Peta Interaktif + Pencarian Area & Suggestion untuk Lat/Lng -->
          <div class="p-4 sm:p-5 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
              <div>
                <h3 class="text-sm font-bold text-slate-900">Pin Lokasi Toko di Peta (Latitude &amp; Longitude)</h3>
                <p class="text-xs text-slate-500 mt-0.5">Cari area/alamat (akan muncul suggestion otomatis), klik peta, atau geser pin untuk menentukan koordinat.</p>
              </div>
              <button type="button" id="shop-gps-btn" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-100 text-slate-700 text-xs font-semibold transition-colors self-start shrink-0">
                <i data-lucide="locate-fixed" class="w-4 h-4 text-emerald-600"></i>
                <span>Lokasi Saya</span>
              </button>
            </div>

            <div class="relative">
              <div class="flex flex-col sm:flex-row gap-2">
                <div class="relative flex-1">
                  <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                  <input id="shop-map-search" type="text" autocomplete="off" placeholder="Ketik nama jalan, kecamatan, atau kota (muncul saran otomatis)..." class="w-full pl-9 pr-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500" />
                </div>
                <button type="button" id="shop-search-btn" class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold transition-colors shrink-0">Cari di Peta</button>
              </div>
              <div id="shop-map-suggestions" class="hidden absolute left-0 right-0 mt-1.5 bg-white rounded-2xl border border-slate-200 shadow-xl z-30 max-h-56 overflow-y-auto divide-y divide-slate-100"></div>
            </div>

            <div id="shop-map" class="w-full h-72 rounded-2xl border border-slate-200 z-10"></div>

            <div class="grid sm:grid-cols-2 gap-4">
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Latitude Toko</label>
                <input id="shop-lat" type="number" step="0.000001" name="store_lat" value="<?= e((string) ($shop['store_lat'] ?? -6.2)) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-sm font-mono" />
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Longitude Toko</label>
                <input id="shop-lng" type="number" step="0.000001" name="store_lng" value="<?= e((string) ($shop['store_lng'] ?? 106.816666)) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-sm font-mono" />
              </div>
            </div>
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">URL Embed Google Maps (Otomatis Terisi dari Peta / Bisa Diedit)</label>
            <input id="shop-maps-embed" type="url" name="maps_embed_url" value="<?= e($shop['maps_embed_url']) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm" />
          </div>

          <div class="flex justify-end">
            <button type="submit" class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-sm transition-colors">
              <i data-lucide="save" class="w-4 h-4"></i>
              <span>Simpan Profil Toko</span>
            </button>
          </div>
        </form>

      <?php elseif ($tab === 'orders'): ?>
        <!-- ================================================================= -->
        <!-- TAB 5: PEMESANAN & PEMBAYARAN                                     -->
        <!-- ================================================================= -->
        <form method="POST" action="index.php?tab=orders" class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-sm space-y-5 max-w-3xl">
          <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
          <input type="hidden" name="action" value="save_orders" />
          <input type="hidden" name="redirect_tab" value="orders" />

          <label class="inline-flex items-center gap-2.5 text-sm font-semibold text-slate-800 cursor-pointer">
            <input type="checkbox" name="free_greeting_card" value="1" <?= !empty($orders['free_greeting_card']) ? 'checked' : '' ?> class="w-4 h-4 accent-emerald-600" />
            <span>Gratis Kartu Ucapan untuk Setiap Pemesanan</span>
          </label>

          <div class="grid sm:grid-cols-2 gap-4">
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1.5">Minimal Waktu Pre-Order (Jam)</label>
              <input type="number" min="0" name="min_preorder_hours" value="<?= e((string) ($orders['min_preorder_hours'] ?? 2)) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm" />
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1.5">Metode Pembayaran</label>
              <input type="text" name="payment_methods" value="<?= e((string) ($orders['payment_methods'] ?? '')) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm" />
            </div>
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Informasi Rekening / QRIS</label>
            <input type="text" name="bank_info" value="<?= e((string) ($orders['bank_info'] ?? '')) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm" />
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Template Sapaan WhatsApp Umum</label>
            <input type="text" name="wa_greeting" value="<?= e((string) ($orders['wa_greeting'] ?? '')) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm" />
          </div>

          <div class="space-y-2.5">
            <div class="flex items-center justify-between gap-2">
              <label for="wa-order-template" class="block text-xs font-semibold text-slate-700">Template Kalimat Pemesanan Produk ke WhatsApp</label>
              <button type="button" id="reset-wa-template-btn" class="text-[11px] font-semibold text-emerald-600 hover:underline">Reset ke Bawaan</button>
            </div>
            <textarea id="wa-order-template" name="wa_order_template" rows="9" class="w-full px-3.5 py-3 rounded-xl border border-slate-200 bg-slate-50 text-xs sm:text-sm font-mono leading-relaxed focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500"><?= e((string) ($orders['wa_order_template'] ?? get_default_store_data()['order_settings']['wa_order_template'])) ?></textarea>
            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 space-y-2">
              <p class="text-[11px] font-semibold text-slate-600">Klik variabel di bawah untuk menyisipkan otomatis ke template:</p>
              <div class="flex flex-wrap gap-1.5">
                <?php
                $placeholders = [
                    '{nama_toko}', '{produk}', '{kategori}', '{qty}', '{harga_produk}',
                    '{subtotal}', '{metode_kirim}', '{alamat_tujuan}', '{jarak_satu_arah}',
                    '{jarak_pp}', '{upah_trip}', '{bbm}', '{ongkir}', '{total_bayar}', '{catatan}', '{link_maps}'
                ];
                foreach ($placeholders as $ph):
                ?>
                  <button type="button" onclick="insertWaPlaceholder('<?= e($ph) ?>')" class="px-2 py-1 rounded-lg bg-white border border-slate-200 hover:border-emerald-400 hover:text-emerald-700 text-[11px] font-mono text-slate-600 transition-colors">
                    <?= e($ph) ?>
                  </button>
                <?php endforeach; ?>
              </div>
            </div>
          </div>

          <div class="flex justify-end">
            <button type="submit" class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-sm transition-colors">
              <i data-lucide="save" class="w-4 h-4"></i>
              <span>Simpan Pengaturan</span>
            </button>
          </div>
        </form>

      <?php elseif ($tab === 'messages'): ?>
        <!-- ================================================================= -->
        <!-- TAB PESAN HUBUNGI KAMI (DATATABLE + MODAL BACA + HAPUS)           -->
        <!-- ================================================================= -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
          <div class="px-6 py-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
              <h2 class="text-base font-bold text-slate-900">Pesan Masuk — Hubungi Kami</h2>
              <p class="text-xs text-slate-500 mt-0.5">Daftar pesan dari pengunjung landing page. Total <?= count($contactMessages) ?> pesan (<?= $unreadCount ?> belum dibaca).</p>
            </div>
            <?php if ($unreadCount > 0): ?>
              <form method="POST" action="index.php?tab=messages">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
                <input type="hidden" name="action" value="mark_all_messages_read" />
                <input type="hidden" name="redirect_tab" value="messages" />
                <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-semibold shadow-sm transition-colors">
                  <i data-lucide="check-check" class="w-4 h-4"></i>
                  <span>Tandai Semua Dibaca</span>
                </button>
              </form>
            <?php endif; ?>
          </div>

          <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
            <div class="sm:col-span-6 relative">
              <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
              <input id="msg-search" type="text" placeholder="Cari nama, kontak, atau isi pesan..." class="w-full pl-9 pr-3.5 py-2 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500" />
            </div>
            <div class="sm:col-span-3">
              <select id="msg-filter-status" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm text-slate-700">
                <option value="all">Semua Status</option>
                <option value="unread">Belum Dibaca</option>
                <option value="read">Sudah Dibaca</option>
              </select>
            </div>
            <div class="sm:col-span-3">
              <select id="msg-per-page" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm text-slate-700">
                <option value="10" selected>10 / hal</option>
                <option value="5">5 / hal</option>
                <option value="25">25 / hal</option>
              </select>
            </div>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full text-sm text-left border-collapse">
              <thead>
                <tr class="border-b border-slate-100 text-[11px] font-bold uppercase tracking-wider text-slate-400 bg-white">
                  <th class="py-3.5 px-6 sortable-th" data-msg-sort="name">Pengirim <span class="msg-sort-icon" data-for="name">↕</span></th>
                  <th class="py-3.5 px-4">Kontak</th>
                  <th class="py-3.5 px-4">Pesan</th>
                  <th class="py-3.5 px-4 sortable-th" data-msg-sort="created_at">Waktu <span class="msg-sort-icon" data-for="created_at">↕</span></th>
                  <th class="py-3.5 px-4 sortable-th" data-msg-sort="is_read">Status <span class="msg-sort-icon" data-for="is_read">↕</span></th>
                  <th class="py-3.5 px-6 text-right">Aksi</th>
                </tr>
              </thead>
              <tbody id="msg-table-body" class="divide-y divide-slate-100"></tbody>
            </table>
          </div>

          <div class="px-6 py-4 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-slate-500">
            <p id="msg-table-info">Menampilkan 0 pesan</p>
            <div id="msg-pagination" class="flex items-center gap-1.5 flex-wrap"></div>
          </div>
        </div>

      <?php elseif ($tab === 'categories'): ?>
        <!-- ================================================================= -->
        <!-- TAB MANAJEMEN KATEGORI PRODUK (DATATABLE + MODAL CRUD)            -->
        <!-- ================================================================= -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
          <div class="px-6 py-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
              <h2 class="text-base font-bold text-slate-900">Manajemen Kategori Produk</h2>
              <p class="text-xs text-slate-500 mt-0.5">Tambah, ubah nama, atau hapus kategori produk. Perubahan nama kategori otomatis memperbarui produk terkait.</p>
            </div>
            <button type="button" onclick="openCategoryModal()" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-semibold shadow-sm transition-colors shrink-0">
              <i data-lucide="plus" class="w-4 h-4"></i>
              <span>Tambah Kategori</span>
            </button>
          </div>

          <div class="px-6 py-3.5 bg-slate-50/70 border-b border-slate-100 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
            <div class="relative sm:w-72">
              <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
              <input id="cat-search" type="text" placeholder="Cari nama kategori..." class="w-full pl-9 pr-3.5 py-2 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500" />
            </div>
            <div class="flex items-center gap-2">
              <span class="text-xs text-slate-500">Tampilkan:</span>
              <select id="cat-per-page" class="px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm text-slate-700">
                <option value="10" selected>10 / hal</option>
                <option value="5">5 / hal</option>
                <option value="25">25 / hal</option>
              </select>
            </div>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full text-sm text-left border-collapse">
              <thead>
                <tr class="border-b border-slate-100 text-[11px] font-bold uppercase tracking-wider text-slate-400 bg-white">
                  <th class="py-3.5 px-6 sortable-th" data-cat-sort="sort_order">Urutan <span class="cat-sort-icon" data-for="sort_order">↕</span></th>
                  <th class="py-3.5 px-4 sortable-th" data-cat-sort="name">Nama Kategori <span class="cat-sort-icon" data-for="name">↕</span></th>
                  <th class="py-3.5 px-4 sortable-th" data-cat-sort="product_count">Jumlah Produk <span class="cat-sort-icon" data-for="product_count">↕</span></th>
                  <th class="py-3.5 px-6 text-right">Aksi</th>
                </tr>
              </thead>
              <tbody id="cat-table-body" class="divide-y divide-slate-100"></tbody>
            </table>
          </div>

          <div class="px-6 py-4 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-slate-500">
            <p id="cat-table-info">Menampilkan 0 kategori</p>
            <div id="cat-pagination" class="flex items-center gap-1.5 flex-wrap"></div>
          </div>
        </div>

      <?php elseif ($tab === 'migrations'): ?>
        <!-- ================================================================= -->
        <!-- TAB DATABASE & MIGRASI SKEMA                                      -->
        <!-- ================================================================= -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
          <div class="px-6 py-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
              <h2 class="text-base font-bold text-slate-900">Riwayat &amp; Status Migrasi Database</h2>
              <p class="text-xs text-slate-500 mt-0.5">File migrasi di folder <code class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700">migrations/</code> otomatis dijalankan saat ada perubahan skema baru setelah <code class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700">git pull</code>.</p>
            </div>
            <form method="POST" action="index.php?tab=migrations">
              <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
              <input type="hidden" name="action" value="run_migrations" />
              <input type="hidden" name="redirect_tab" value="migrations" />
              <button type="submit" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-semibold shadow-sm transition-colors shrink-0">
                <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                <span>Jalankan Migrasi</span>
              </button>
            </form>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full text-sm text-left border-collapse">
              <thead>
                <tr class="border-b border-slate-100 text-[11px] font-bold uppercase tracking-wider text-slate-400 bg-white">
                  <th class="py-3.5 px-6">Nama Migrasi</th>
                  <th class="py-3.5 px-4">Keterangan</th>
                  <th class="py-3.5 px-4 text-center">Batch</th>
                  <th class="py-3.5 px-4">Waktu Dijalankan</th>
                  <th class="py-3.5 px-6 text-right">Status</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">
                <?php foreach ($migrationList as $mig): ?>
                  <tr class="hover:bg-slate-50/70 transition-colors">
                    <td class="py-3.5 px-6 font-mono text-xs font-semibold text-slate-800"><?= e($mig['name']) ?></td>
                    <td class="py-3.5 px-4 text-xs text-slate-600"><?= e($mig['description']) ?></td>
                    <td class="py-3.5 px-4 text-center text-xs font-semibold text-slate-500"><?= $mig['batch'] !== null ? '#' . (int) $mig['batch'] : '-' ?></td>
                    <td class="py-3.5 px-4 text-xs text-slate-500 whitespace-nowrap"><?= $mig['executed_at'] ? e($mig['executed_at']) : '-' ?></td>
                    <td class="py-3.5 px-6 text-right whitespace-nowrap">
                      <?php if ($mig['status'] === 'applied'): ?>
                        <span class="text-xs px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 font-semibold">Sudah Dijalankan</span>
                      <?php else: ?>
                        <span class="text-xs px-2.5 py-1 rounded-lg bg-amber-50 text-amber-700 font-semibold">Menunggu</span>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

      <?php elseif ($tab === 'account'): ?>
        <!-- ================================================================= -->
        <!-- TAB 6: AKUN ADMIN                                                 -->
        <!-- ================================================================= -->
        <form method="POST" action="index.php?tab=account" class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-sm space-y-5 max-w-xl">
          <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
          <input type="hidden" name="action" value="save_account" />
          <input type="hidden" name="redirect_tab" value="account" />

          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Username Admin</label>
            <input type="text" name="new_username" required value="<?= e((string) ($store['admin']['username'] ?? 'admin')) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm" />
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Password Saat Ini *</label>
            <input type="password" name="current_password" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm" />
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Password Baru (Kosongkan jika tidak ganti)</label>
            <input type="password" name="new_password" minlength="6" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm" />
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Konfirmasi Password Baru</label>
            <input type="password" name="confirm_password" minlength="6" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm" />
          </div>

          <button type="submit" class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-sm transition-colors">
            <i data-lucide="shield-check" class="w-4 h-4"></i>
            <span>Perbarui Akun Admin</span>
          </button>
        </form>
      <?php endif; ?>
    </main>
  </div>

  <!-- ===================================================================== -->
  <!-- MODAL TAMBAH / EDIT PRODUK                                            -->
  <!-- ===================================================================== -->
  <div id="product-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="product-modal-title">
    <div class="bg-white rounded-2xl w-full max-w-2xl shadow-xl border border-slate-200 overflow-hidden max-h-[92vh] flex flex-col">
      <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
        <div>
          <h3 id="product-modal-title" class="text-base font-bold text-slate-900">Tambah Produk Baru</h3>
          <p class="text-xs text-slate-500 mt-0.5">Lengkapi detail rangkaian bunga yang akan tampil di katalog.</p>
        </div>
        <button type="button" onclick="closeProductModal()" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-600" aria-label="Tutup modal">
          <i data-lucide="x" class="w-5 h-5"></i>
        </button>
      </div>

      <form method="POST" action="index.php?tab=products" enctype="multipart/form-data" class="p-6 overflow-y-auto space-y-4">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
        <input type="hidden" name="action" value="save_product" />
        <input type="hidden" name="redirect_tab" value="<?= e($tab === 'dashboard' ? 'products' : $tab) ?>" />
        <input type="hidden" id="pm-id" name="product_id" value="" />

        <div class="grid sm:grid-cols-2 gap-4">
          <div>
            <label for="pm-name" class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Produk *</label>
            <input id="pm-name" type="text" name="name" required placeholder="Contoh: Rose Pastel Bouquet" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500" />
          </div>
          <div>
            <label for="pm-category" class="block text-xs font-semibold text-slate-700 mb-1.5">Kategori *</label>
            <select id="pm-category" name="category" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500">
              <?php foreach ($categories as $cat): ?>
                <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="grid sm:grid-cols-3 gap-4">
          <div>
            <label for="pm-price" class="block text-xs font-semibold text-slate-700 mb-1.5">Harga Asli (Rp) *</label>
            <input id="pm-price" type="text" inputmode="numeric" name="price" required placeholder="350.000" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500" />
          </div>
          <div>
            <label for="pm-discount" class="block text-xs font-semibold text-slate-700 mb-1.5">Diskon (%)</label>
            <input id="pm-discount" type="text" inputmode="numeric" maxlength="2" name="discount_percent" placeholder="0" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500" />
            <p id="pm-final-price-preview" class="text-[11px] text-emerald-600 font-semibold mt-1 hidden"></p>
          </div>
          <div>
            <label for="pm-badge" class="block text-xs font-semibold text-slate-700 mb-1.5">Label / Badge (Opsional)</label>
            <input id="pm-badge" type="text" name="badge" placeholder="Best Seller / New / Popular" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500" />
          </div>
        </div>

        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 space-y-3">
          <div class="flex items-center justify-between gap-2">
            <label class="block text-xs font-semibold text-slate-700">Foto Produk (Bisa Lebih Dari Satu)</label>
            <span class="text-[11px] text-slate-400">Foto pertama menjadi sampul utama</span>
          </div>
          <div id="pm-gallery-preview" class="flex flex-wrap gap-2.5"></div>
          <div class="space-y-2">
            <input
              id="pm-image-files"
              type="file"
              name="image_files[]"
              multiple
              accept="image/jpeg,image/png,image/webp,image/gif"
              class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 cursor-pointer"
            />
            <input id="pm-image-urls" type="text" name="image_urls" placeholder="Atau tambah URL foto (pisahkan dengan koma jika lebih dari satu)..." class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-xs focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500" />
            <p class="text-[11px] text-slate-400">Format: JPG, PNG, WEBP, GIF (Maks. 5 MB/foto). Bisa pilih banyak file sekaligus saat mengunggah.</p>
          </div>
        </div>

        <div>
          <label for="pm-description" class="block text-xs font-semibold text-slate-700 mb-1.5">Deskripsi Singkat</label>
          <textarea id="pm-description" name="description" rows="3" placeholder="Jelaskan jenis bunga, nuansa warna, dan momen yang cocok..." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500"></textarea>
        </div>

        <div class="flex flex-wrap gap-5 pt-1 text-xs sm:text-sm">
          <label class="inline-flex items-center gap-2 cursor-pointer">
            <input id="pm-active" type="checkbox" name="active" value="1" checked class="w-4 h-4 accent-emerald-600" />
            <span>Tampilkan di Katalog</span>
          </label>
          <label class="inline-flex items-center gap-2 cursor-pointer">
            <input id="pm-featured" type="checkbox" name="featured" value="1" class="w-4 h-4 accent-emerald-600" />
            <span>Produk Unggulan</span>
          </label>
          <label class="inline-flex items-center gap-2 cursor-pointer">
            <input id="pm-car" type="checkbox" name="needs_car" value="1" class="w-4 h-4 accent-emerald-600" />
            <span>Wajib Armada Mobil</span>
          </label>
        </div>

        <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
          <button type="button" onclick="closeProductModal()" class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-sm font-semibold">Batal</button>
          <button type="submit" id="pm-submit-btn" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-sm">
            <i data-lucide="save" class="w-4 h-4"></i>
            <span>Simpan Produk</span>
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- ===================================================================== -->
  <!-- MODAL TAMBAH / EDIT ZONA JARAK PENGIRIMAN                             -->
  <!-- ===================================================================== -->
  <div id="tier-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="tier-modal-title">
    <div class="bg-white rounded-2xl w-full max-w-lg shadow-xl border border-slate-200 overflow-hidden">
      <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
        <div>
          <h3 id="tier-modal-title" class="text-base font-bold text-slate-900">Tambah Zona Pengiriman</h3>
          <p class="text-xs text-slate-500 mt-0.5">Atur rentang jarak (km), tarif ongkir, dan estimasi waktu tiba.</p>
        </div>
        <button type="button" onclick="closeTierModal()" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-600" aria-label="Tutup modal">
          <i data-lucide="x" class="w-5 h-5"></i>
        </button>
      </div>

      <form method="POST" action="index.php?tab=shipping" class="p-6 space-y-4">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
        <input type="hidden" name="action" value="save_tier" />
        <input type="hidden" name="redirect_tab" value="shipping" />
        <input type="hidden" id="tm-index" name="tier_index" value="" />

        <div class="grid grid-cols-2 gap-4">
          <div>
            <label for="tm-min" class="block text-xs font-semibold text-slate-700 mb-1.5">Jarak PP Min (km) *</label>
            <input id="tm-min" type="number" step="1" min="0" name="min_km" required placeholder="1" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500" />
          </div>
          <div>
            <label for="tm-max" class="block text-xs font-semibold text-slate-700 mb-1.5">Jarak PP Max (km) *</label>
            <input id="tm-max" type="number" step="1" min="1" name="max_km" required placeholder="15" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500" />
          </div>
        </div>

        <div>
          <label for="tm-label" class="block text-xs font-semibold text-slate-700 mb-1.5">Label Jarak PP (Otomatis / Bisa Diedit)</label>
          <input id="tm-label" type="text" name="label" placeholder="Contoh: 1–15 km" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500" />
        </div>

        <div class="grid grid-cols-2 gap-4">
          <div>
            <label for="tm-trip-fee" class="block text-xs font-semibold text-slate-700 mb-1.5">Upah trip (Rp) *</label>
            <input id="tm-trip-fee" type="number" step="1000" min="0" name="trip_fee" required placeholder="20000" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500" />
          </div>
          <div>
            <label for="tm-fuel-fee" class="block text-xs font-semibold text-slate-700 mb-1.5">BBM (Rp) *</label>
            <input id="tm-fuel-fee" type="number" step="1000" min="0" name="fuel_fee" required placeholder="10000" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500" />
          </div>
        </div>

        <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 flex items-center justify-between">
          <span class="text-xs font-semibold text-emerald-800">Total Otomatis (Upah trip + BBM)</span>
          <span id="tm-total-preview" class="text-lg font-extrabold text-emerald-700">Rp0</span>
        </div>

        <div class="grid grid-cols-2 gap-4">
          <div>
            <label for="tm-eta" class="block text-xs font-semibold text-slate-700 mb-1.5">Estimasi Waktu</label>
            <input id="tm-eta" type="text" name="eta" placeholder="45–60 menit" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm" />
          </div>
          <div>
            <label for="tm-note" class="block text-xs font-semibold text-slate-700 mb-1.5">Tanda / Catatan (Opsional)</label>
            <input id="tm-note" type="text" name="note" placeholder="Contoh: *" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm" />
          </div>
        </div>

        <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
          <button type="button" onclick="closeTierModal()" class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-sm font-semibold">Batal</button>
          <button type="submit" id="tm-submit-btn" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-sm">
            <i data-lucide="save" class="w-4 h-4"></i>
            <span>Simpan Zona</span>
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- ===================================================================== -->
  <!-- MODAL BACA PESAN HUBUNGI KAMI                                          -->
  <!-- ===================================================================== -->
  <div id="message-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs" role="dialog" aria-modal="true">
    <div class="bg-white rounded-2xl w-full max-w-lg shadow-xl border border-slate-200 overflow-hidden">
      <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
        <div>
          <h3 id="mm-name" class="text-base font-bold text-slate-900">Detail Pesan</h3>
          <p id="mm-meta" class="text-xs text-slate-500 mt-0.5"></p>
        </div>
        <button type="button" onclick="closeMessageModal()" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-600" aria-label="Tutup">
          <i data-lucide="x" class="w-5 h-5"></i>
        </button>
      </div>
      <div class="p-6 space-y-4">
        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 text-sm text-slate-700 whitespace-pre-line leading-relaxed" id="mm-body"></div>
        <div class="flex flex-wrap items-center justify-end gap-2.5 pt-2">
          <a id="mm-wa-reply" href="#" target="_blank" rel="noopener noreferrer" class="hidden inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">
            <i data-lucide="message-circle" class="w-4 h-4"></i>
            <span>Balas via WhatsApp</span>
          </a>
          <form id="mm-mark-read-form" method="POST" action="index.php?tab=messages" class="inline">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
            <input type="hidden" name="action" value="mark_message_read" />
            <input type="hidden" name="redirect_tab" value="messages" />
            <input type="hidden" id="mm-id-input" name="message_id" value="" />
            <button id="mm-mark-read-btn" type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold">
              <i data-lucide="check" class="w-4 h-4"></i>
              <span>Tandai Sudah Dibaca</span>
            </button>
          </form>
        </div>
      </div>
    </div>
  </div>

  <!-- ===================================================================== -->
  <!-- MODAL TAMBAH / EDIT KATEGORI PRODUK                                   -->
  <!-- ===================================================================== -->
  <div id="category-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs" role="dialog" aria-modal="true">
    <div class="bg-white rounded-2xl w-full max-w-md shadow-xl border border-slate-200 overflow-hidden">
      <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
        <div>
          <h3 id="cat-modal-title" class="text-base font-bold text-slate-900">Tambah Kategori Baru</h3>
          <p class="text-xs text-slate-500 mt-0.5">Kategori akan tampil di form produk &amp; filter katalog website.</p>
        </div>
        <button type="button" onclick="closeCategoryModal()" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-600" aria-label="Tutup">
          <i data-lucide="x" class="w-5 h-5"></i>
        </button>
      </div>
      <form method="POST" action="index.php?tab=categories" class="p-6 space-y-4">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
        <input type="hidden" name="action" value="save_category" />
        <input type="hidden" name="redirect_tab" value="categories" />
        <input type="hidden" id="cm-id" name="category_id" value="" />

        <div>
          <label for="cm-name" class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Kategori *</label>
          <input id="cm-name" type="text" name="name" required placeholder="Contoh: Buket Wisuda" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500" />
        </div>

        <div>
          <label for="cm-order" class="block text-xs font-semibold text-slate-700 mb-1.5">Urutan Tampil</label>
          <input id="cm-order" type="number" min="0" name="sort_order" value="0" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500" />
        </div>

        <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
          <button type="button" onclick="closeCategoryModal()" class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-sm font-semibold">Batal</button>
          <button type="submit" id="cm-submit-btn" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-sm">
            <i data-lucide="save" class="w-4 h-4"></i>
            <span>Simpan Kategori</span>
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- Hidden Delete Form (disubmit via SweetAlert2 konfirmasi) -->
  <form id="global-delete-form" method="POST" action="index.php" class="hidden">
    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
    <input type="hidden" id="del-action" name="action" value="" />
    <input type="hidden" id="del-redirect" name="redirect_tab" value="" />
    <input type="hidden" id="del-product-id" name="product_id" value="" />
    <input type="hidden" id="del-tier-index" name="tier_index" value="" />
    <input type="hidden" id="del-message-id" name="message_id" value="" />
    <input type="hidden" id="del-category-id" name="category_id" value="" />
  </form>

  <script>
    lucide.createIcons();

    const ALL_PRODUCTS = <?= $productsJson ?>;
    const ALL_TIERS = <?= $tiersJson ?>;
    const ALL_MESSAGES = <?= $messagesJson ?>;
    const ALL_CATEGORIES = <?= $categoriesJson ?>;

    function formatRupiah(num) {
      return 'Rp' + Number(num || 0).toLocaleString('id-ID');
    }

    function escapeHtml(str) {
      return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
    }

    // =========================================================================
    // SWEETALERT2 NOTIFIKASI BERHASIL & GAGAL
    // =========================================================================
    <?php if ($flashSuccess !== ''): ?>
    Swal.fire({
      icon: 'success',
      title: 'Berhasil!',
      text: <?= json_encode($flashSuccess) ?>,
      confirmButtonColor: '#059669',
      timer: 3200,
      timerProgressBar: true,
    });
    <?php endif; ?>

    <?php if ($flashError !== ''): ?>
    Swal.fire({
      icon: 'error',
      title: 'Gagal!',
      text: <?= json_encode($flashError) ?>,
      confirmButtonColor: '#E11D48',
    });
    <?php endif; ?>

    function confirmLogout() {
      Swal.fire({
        title: 'Keluar dari Panel Admin?',
        text: 'Anda perlu login kembali untuk mengakses pengaturan toko.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#E11D48',
        cancelButtonColor: '#64748B',
        confirmButtonText: 'Ya, Logout',
        cancelButtonText: 'Batal',
      }).then((result) => {
        if (result.isConfirmed) {
          window.location.href = 'logout.php';
        }
      });
    }

    function confirmDeleteProduct(productId, productName) {
      Swal.fire({
        title: 'Hapus Produk?',
        html: `Produk <strong>${escapeHtml(productName)}</strong> akan dihapus permanen dari katalog.`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#E11D48',
        cancelButtonColor: '#64748B',
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal',
      }).then((result) => {
        if (result.isConfirmed) {
          document.getElementById('del-action').value = 'delete_product';
          document.getElementById('del-redirect').value = 'products';
          document.getElementById('del-product-id').value = productId;
          document.getElementById('del-tier-index').value = '';
          document.getElementById('global-delete-form').submit();
        }
      });
    }

    function confirmDeleteTier(tierIndex, tierLabel) {
      Swal.fire({
        title: 'Hapus Zona Pengiriman?',
        html: `Zona <strong>${escapeHtml(tierLabel)}</strong> akan dihapus dari daftar ongkir.`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#E11D48',
        cancelButtonColor: '#64748B',
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal',
      }).then((result) => {
        if (result.isConfirmed) {
          document.getElementById('del-action').value = 'delete_tier';
          document.getElementById('del-redirect').value = 'shipping';
          document.getElementById('del-product-id').value = '';
          document.getElementById('del-tier-index').value = String(tierIndex);
          document.getElementById('global-delete-form').submit();
        }
      });
    }

    // =========================================================================
    // MODAL TAMBAH / EDIT PRODUK
    // =========================================================================
    const productModal = document.getElementById('product-modal');
    const pmImageUrlsInput = document.getElementById('pm-image-urls');
    const pmImageFilesInput = document.getElementById('pm-image-files');
    const pmGalleryPreview = document.getElementById('pm-gallery-preview');
    const defaultImg = 'https://images.unsplash.com/photo-1654672058458-b4acb0d7eb2c?auto=format&fit=crop&w=400&q=60';
    let pmExistingImages = [];

    function resolveAdminImg(src) {
      if (!src) return defaultImg;
      if (/^(https?:|data:|blob:|\/)/i.test(src)) return src;
      return '../' + src.replace(/^\/+/, '');
    }

    function renderAdminGalleryPreview() {
      if (!pmGalleryPreview) return;
      const items = [];

      pmExistingImages.forEach((src, idx) => {
        items.push(`
          <div class="relative w-16 h-16 rounded-xl overflow-hidden bg-white border border-slate-200 shrink-0 group">
            <img src="${resolveAdminImg(src)}" alt="Foto ${idx + 1}" class="w-full h-full object-cover" />
            <input type="hidden" name="existing_images[]" value="${escapeHtml(src)}" />
            ${idx === 0 ? '<span class="absolute bottom-0 inset-x-0 bg-emerald-600/90 text-white text-[9px] font-bold text-center py-0.5">Utama</span>' : ''}
            <button type="button" onclick="removeExistingProductImage(${idx})" title="Hapus foto" class="absolute top-0.5 right-0.5 w-5 h-5 rounded-full bg-rose-600 text-white text-[10px] font-bold flex items-center justify-center shadow hover:bg-rose-700">&times;</button>
          </div>
        `);
      });

      const selectedFiles = pmImageFilesInput && pmImageFilesInput.files ? Array.from(pmImageFilesInput.files) : [];
      selectedFiles.forEach((file, idx) => {
        const blobUrl = URL.createObjectURL(file);
        items.push(`
          <div class="relative w-16 h-16 rounded-xl overflow-hidden bg-white border border-emerald-300 shrink-0">
            <img src="${blobUrl}" alt="File baru ${idx + 1}" class="w-full h-full object-cover" />
            <span class="absolute bottom-0 inset-x-0 bg-sky-600/90 text-white text-[9px] font-bold text-center py-0.5">Baru</span>
          </div>
        `);
      });

      if (items.length === 0) {
        items.push(`
          <div class="w-16 h-16 rounded-xl overflow-hidden bg-white border border-dashed border-slate-300 flex items-center justify-center shrink-0">
            <img src="${defaultImg}" alt="Default" class="w-full h-full object-cover opacity-50" />
          </div>
        `);
      }

      pmGalleryPreview.innerHTML = items.join('');
    }

    function removeExistingProductImage(idx) {
      pmExistingImages.splice(idx, 1);
      renderAdminGalleryPreview();
    }

    if (pmImageFilesInput) {
      pmImageFilesInput.addEventListener('change', renderAdminGalleryPreview);
    }

    const pmPriceInput = document.getElementById('pm-price');
    const pmDiscountInput = document.getElementById('pm-discount');
    const pmFinalPricePreview = document.getElementById('pm-final-price-preview');

    function formatDigitsWithDots(raw) {
      const digits = String(raw || '').replace(/\D+/g, '');
      if (!digits) return '';
      return digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    function updateDiscountPreview() {
      if (!pmPriceInput || !pmDiscountInput || !pmFinalPricePreview) return;
      const priceVal = parseInt(pmPriceInput.value.replace(/\D+/g, '') || '0', 10);
      const discVal = Math.min(99, Math.max(0, parseInt(pmDiscountInput.value.replace(/\D+/g, '') || '0', 10)));
      if (priceVal > 0 && discVal > 0) {
        const finalPrice = Math.round((priceVal * (100 - discVal)) / 100);
        pmFinalPricePreview.textContent = 'Harga diskon: ' + formatRupiah(finalPrice);
        pmFinalPricePreview.classList.remove('hidden');
      } else {
        pmFinalPricePreview.textContent = '';
        pmFinalPricePreview.classList.add('hidden');
      }
    }

    if (pmPriceInput) {
      pmPriceInput.addEventListener('input', () => {
        pmPriceInput.value = formatDigitsWithDots(pmPriceInput.value);
        updateDiscountPreview();
      });
    }

    if (pmDiscountInput) {
      pmDiscountInput.addEventListener('input', () => {
        let digits = pmDiscountInput.value.replace(/\D+/g, '');
        if (digits !== '' && parseInt(digits, 10) > 99) digits = '99';
        pmDiscountInput.value = digits;
        updateDiscountPreview();
      });
    }

    function openProductModal(productId = null) {
      const product = productId ? ALL_PRODUCTS.find((p) => p.id === productId) : null;
      document.getElementById('product-modal-title').textContent = product ? 'Edit Produk' : 'Tambah Produk Baru';
      document.getElementById('pm-submit-btn').querySelector('span').textContent = product ? 'Simpan Perubahan' : 'Tambah Produk';

      document.getElementById('pm-id').value = product ? product.id : '';
      document.getElementById('pm-name').value = product ? product.name : '';
      document.getElementById('pm-category').value = product ? product.category : 'Hand Bouquet';
      pmPriceInput.value = product ? formatDigitsWithDots(product.price) : '';
      pmDiscountInput.value = product && product.discount_percent > 0 ? String(product.discount_percent) : '';
      updateDiscountPreview();
      document.getElementById('pm-badge').value = product ? (product.badge || '') : '';
      pmExistingImages = product
        ? (Array.isArray(product.images) && product.images.length ? [...product.images] : (product.image ? [product.image] : []))
        : [];
      if (pmImageFilesInput) pmImageFilesInput.value = '';
      if (pmImageUrlsInput) pmImageUrlsInput.value = '';
      renderAdminGalleryPreview();
      document.getElementById('pm-description').value = product ? (product.description || '') : '';
      document.getElementById('pm-active').checked = product ? Boolean(product.active) : true;
      document.getElementById('pm-featured').checked = product ? Boolean(product.featured) : false;
      document.getElementById('pm-car').checked = product ? Boolean(product.needs_car) : false;

      productModal.classList.remove('hidden');
      productModal.classList.add('flex');
      document.body.style.overflow = 'hidden';
    }

    function closeProductModal() {
      productModal.classList.add('hidden');
      productModal.classList.remove('flex');
      document.body.style.overflow = '';
    }

    productModal.addEventListener('click', (e) => { if (e.target === productModal) closeProductModal(); });

    // =========================================================================
    // MODAL TAMBAH / EDIT TARIF JARAK PP (UPAH TRIP + BBM = TOTAL)
    // =========================================================================
    const tierModal = document.getElementById('tier-modal');
    const tmTripInput = document.getElementById('tm-trip-fee');
    const tmFuelInput = document.getElementById('tm-fuel-fee');
    const tmTotalPreview = document.getElementById('tm-total-preview');

    function updateTierTotalPreview() {
      if (!tmTripInput || !tmFuelInput || !tmTotalPreview) return;
      const total = Number(tmTripInput.value || 0) + Number(tmFuelInput.value || 0);
      tmTotalPreview.textContent = formatRupiah(total);
    }

    if (tmTripInput && tmFuelInput) {
      tmTripInput.addEventListener('input', updateTierTotalPreview);
      tmFuelInput.addEventListener('input', updateTierTotalPreview);
    }

    function openTierModal(tierIndex = null) {
      const tier = (tierIndex !== null && ALL_TIERS[tierIndex]) ? ALL_TIERS[tierIndex] : null;
      document.getElementById('tier-modal-title').textContent = tier ? 'Edit Tarif Jarak PP' : 'Tambah Tarif Jarak PP';
      document.getElementById('tm-submit-btn').querySelector('span').textContent = tier ? 'Simpan Perubahan' : 'Tambah Tarif';

      document.getElementById('tm-index').value = tier ? String(tierIndex) : '';
      document.getElementById('tm-label').value = tier ? (tier.label || '') : '';
      document.getElementById('tm-min').value = tier ? tier.min_km : '';
      document.getElementById('tm-max').value = tier ? tier.max_km : '';
      document.getElementById('tm-trip-fee').value = tier ? (tier.trip_fee ?? tier.fee ?? 0) : '';
      document.getElementById('tm-fuel-fee').value = tier ? (tier.fuel_fee ?? 0) : '10000';
      document.getElementById('tm-eta').value = tier ? (tier.eta || '') : '45–60 menit';
      document.getElementById('tm-note').value = tier ? (tier.note || '') : '';
      updateTierTotalPreview();

      tierModal.classList.remove('hidden');
      tierModal.classList.add('flex');
      document.body.style.overflow = 'hidden';
    }

    function closeTierModal() {
      tierModal.classList.add('hidden');
      tierModal.classList.remove('flex');
      document.body.style.overflow = '';
    }

    tierModal.addEventListener('click', (e) => { if (e.target === tierModal) closeTierModal(); });

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        closeProductModal();
        closeTierModal();
        closeMessageModal();
        closeCategoryModal();
        setProfileDropdown(false);
        setNotifDropdown(false);
      }
    });

    // =========================================================================
    // MODAL & DATATABLE MANAJEMEN KATEGORI PRODUK
    // =========================================================================
    const categoryModal = document.getElementById('category-modal');

    function openCategoryModal(catId = null) {
      const cat = catId ? ALL_CATEGORIES.find((c) => Number(c.id) === Number(catId)) : null;
      document.getElementById('cat-modal-title').textContent = cat ? 'Edit Kategori Produk' : 'Tambah Kategori Baru';
      document.getElementById('cm-submit-btn').querySelector('span').textContent = cat ? 'Simpan Perubahan' : 'Tambah Kategori';

      document.getElementById('cm-id').value = cat ? String(cat.id) : '';
      document.getElementById('cm-name').value = cat ? cat.name : '';
      document.getElementById('cm-order').value = cat ? String(cat.sort_order) : String(ALL_CATEGORIES.length + 1);

      categoryModal.classList.remove('hidden');
      categoryModal.classList.add('flex');
      document.body.style.overflow = 'hidden';
    }

    function closeCategoryModal() {
      if (!categoryModal) return;
      categoryModal.classList.add('hidden');
      categoryModal.classList.remove('flex');
      document.body.style.overflow = '';
    }

    if (categoryModal) {
      categoryModal.addEventListener('click', (e) => { if (e.target === categoryModal) closeCategoryModal(); });
    }

    function confirmDeleteCategory(catId, catName) {
      Swal.fire({
        title: 'Hapus Kategori?',
        html: `Kategori <strong>${escapeHtml(catName)}</strong> akan dihapus.`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#E11D48',
        cancelButtonColor: '#64748B',
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal',
      }).then((result) => {
        if (result.isConfirmed) {
          document.getElementById('del-action').value = 'delete_category';
          document.getElementById('del-redirect').value = 'categories';
          document.getElementById('del-product-id').value = '';
          document.getElementById('del-tier-index').value = '';
          document.getElementById('del-message-id').value = '';
          document.getElementById('del-category-id').value = String(catId);
          document.getElementById('global-delete-form').submit();
        }
      });
    }

    const catTbody = document.getElementById('cat-table-body');
    if (catTbody) {
      const cState = { search: '', sortBy: 'sort_order', sortDir: 'asc', page: 1, perPage: 10 };
      const cSearch = document.getElementById('cat-search');
      const cPerPage = document.getElementById('cat-per-page');
      const cInfo = document.getElementById('cat-table-info');
      const cPag = document.getElementById('cat-pagination');

      function renderCategoryTable() {
        const q = cState.search.trim().toLowerCase();
        let rows = ALL_CATEGORIES.filter((c) => q === '' || String(c.name).toLowerCase().includes(q));

        rows.sort((a, b) => {
          let va = a[cState.sortBy];
          let vb = b[cState.sortBy];
          if (cState.sortBy === 'sort_order' || cState.sortBy === 'product_count') {
            va = Number(va || 0);
            vb = Number(vb || 0);
          } else {
            va = String(va || '').toLowerCase();
            vb = String(vb || '').toLowerCase();
          }
          if (va < vb) return cState.sortDir === 'asc' ? -1 : 1;
          if (va > vb) return cState.sortDir === 'asc' ? 1 : -1;
          return 0;
        });

        document.querySelectorAll('.cat-sort-icon').forEach((icon) => {
          if (icon.dataset.for === cState.sortBy) {
            icon.textContent = cState.sortDir === 'asc' ? '▲' : '▼';
            icon.classList.add('text-emerald-600');
          } else {
            icon.textContent = '↕';
            icon.classList.remove('text-emerald-600');
          }
        });

        const total = rows.length;
        const totalPages = Math.max(1, Math.ceil(total / cState.perPage));
        if (cState.page > totalPages) cState.page = totalPages;
        const startIdx = (cState.page - 1) * cState.perPage;
        const pageRows = rows.slice(startIdx, startIdx + cState.perPage);

        if (pageRows.length === 0) {
          catTbody.innerHTML = `<tr><td colspan="4" class="py-10 px-6 text-center text-slate-400 text-sm">Tidak ada kategori yang cocok.</td></tr>`;
          cInfo.textContent = 'Menampilkan 0 kategori';
        } else {
          catTbody.innerHTML = pageRows.map((c) => `
            <tr class="hover:bg-slate-50/70 transition-colors">
              <td class="py-3.5 px-6 text-slate-500 font-semibold">${Number(c.sort_order)}</td>
              <td class="py-3.5 px-4 font-semibold text-slate-800">${escapeHtml(c.name)}</td>
              <td class="py-3.5 px-4">
                <span class="text-xs px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 font-semibold">${Number(c.product_count)} produk</span>
              </td>
              <td class="py-3.5 px-6 text-right whitespace-nowrap">
                <button type="button" onclick="openCategoryModal(${Number(c.id)})" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition-colors">
                  <i data-lucide="pencil" class="w-3.5 h-3.5"></i> Edit
                </button>
                <button type="button" onclick="confirmDeleteCategory(${Number(c.id)}, '${escapeHtml(c.name)}')" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-semibold ml-1 transition-colors">
                  <i data-lucide="trash-2" class="w-3.5 h-3.5"></i> Hapus
                </button>
              </td>
            </tr>
          `).join('');
          cInfo.textContent = `Menampilkan ${startIdx + 1}–${Math.min(startIdx + cState.perPage, total)} dari ${total} kategori`;
        }

        renderPagination(cPag, cState.page, totalPages, (nextPage) => {
          cState.page = nextPage;
          renderCategoryTable();
        });
        lucide.createIcons();
      }

      cSearch.addEventListener('input', () => { cState.search = cSearch.value; cState.page = 1; renderCategoryTable(); });
      cPerPage.addEventListener('change', () => { cState.perPage = Number(cPerPage.value); cState.page = 1; renderCategoryTable(); });
      document.querySelectorAll('[data-cat-sort]').forEach((th) => {
        th.addEventListener('click', () => {
          const field = th.dataset.catSort;
          if (cState.sortBy === field) cState.sortDir = cState.sortDir === 'asc' ? 'desc' : 'asc';
          else { cState.sortBy = field; cState.sortDir = 'asc'; }
          renderCategoryTable();
        });
      });

      renderCategoryTable();
    }

    // =========================================================================
    // NOTIFICATION DROPDOWN (BELL TOP NAV)
    // =========================================================================
    const notifWrapper = document.getElementById('notif-dropdown-wrapper');
    const notifBtn = document.getElementById('notif-dropdown-btn');
    const notifMenu = document.getElementById('notif-dropdown-menu');

    function setNotifDropdown(open) {
      if (!notifMenu || !notifBtn) return;
      notifMenu.classList.toggle('hidden', !open);
      notifBtn.setAttribute('aria-expanded', String(open));
    }

    if (notifBtn) {
      notifBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        setProfileDropdown(false);
        setNotifDropdown(notifMenu.classList.contains('hidden'));
      });
    }

    document.addEventListener('click', (e) => {
      if (notifWrapper && !notifWrapper.contains(e.target)) {
        setNotifDropdown(false);
      }
    });

    // =========================================================================
    // MODAL & DATATABLE PESAN HUBUNGI KAMI
    // =========================================================================
    const messageModal = document.getElementById('message-modal');

    function openMessageModal(msgId) {
      const m = ALL_MESSAGES.find((x) => Number(x.id) === Number(msgId));
      if (!m) return;
      document.getElementById('mm-name').textContent = m.name;
      document.getElementById('mm-meta').textContent = `${m.contact_info} • ${m.created_at}`;
      document.getElementById('mm-body').textContent = m.message;
      document.getElementById('mm-id-input').value = String(m.id);
      document.getElementById('mm-mark-read-btn').classList.toggle('hidden', Boolean(Number(m.is_read)));

      const waReplyBtn = document.getElementById('mm-wa-reply');
      const digits = String(m.contact_info || '').replace(/[^0-9]/g, '');
      if (digits.length >= 8) {
        const waNum = digits.startsWith('0') ? '62' + digits.slice(1) : digits;
        waReplyBtn.href = `https://wa.me/${waNum}?text=${encodeURIComponent('Halo ' + m.name + ', terima kasih telah menghubungi Flouricia.id.')}`;
        waReplyBtn.classList.remove('hidden');
      } else {
        waReplyBtn.classList.add('hidden');
      }

      messageModal.classList.remove('hidden');
      messageModal.classList.add('flex');
      document.body.style.overflow = 'hidden';
      lucide.createIcons();
    }

    function closeMessageModal() {
      if (!messageModal) return;
      messageModal.classList.add('hidden');
      messageModal.classList.remove('flex');
      document.body.style.overflow = '';
    }

    if (messageModal) {
      messageModal.addEventListener('click', (e) => { if (e.target === messageModal) closeMessageModal(); });
    }

    function confirmDeleteMessage(msgId, senderName) {
      Swal.fire({
        title: 'Hapus Pesan?',
        html: `Pesan dari <strong>${escapeHtml(senderName)}</strong> akan dihapus permanen.`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#E11D48',
        cancelButtonColor: '#64748B',
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal',
      }).then((result) => {
        if (result.isConfirmed) {
          document.getElementById('del-action').value = 'delete_message';
          document.getElementById('del-redirect').value = 'messages';
          document.getElementById('del-product-id').value = '';
          document.getElementById('del-tier-index').value = '';
          document.getElementById('del-message-id').value = String(msgId);
          document.getElementById('global-delete-form').submit();
        }
      });
    }

    const msgTbody = document.getElementById('msg-table-body');
    if (msgTbody) {
      const mState = { search: '', status: 'all', sortBy: 'created_at', sortDir: 'desc', page: 1, perPage: 10 };
      const mSearch = document.getElementById('msg-search');
      const mStatus = document.getElementById('msg-filter-status');
      const mPerPage = document.getElementById('msg-per-page');
      const mInfo = document.getElementById('msg-table-info');
      const mPag = document.getElementById('msg-pagination');

      function renderMessageTable() {
        const q = mState.search.trim().toLowerCase();
        let rows = ALL_MESSAGES.filter((m) => {
          const isRead = Boolean(Number(m.is_read));
          if (mState.status === 'unread' && isRead) return false;
          if (mState.status === 'read' && !isRead) return false;
          if (q !== '') {
            const hay = `${m.name} ${m.contact_info} ${m.message}`.toLowerCase();
            if (!hay.includes(q)) return false;
          }
          return true;
        });

        rows.sort((a, b) => {
          let va = a[mState.sortBy];
          let vb = b[mState.sortBy];
          if (mState.sortBy === 'is_read') {
            va = Number(va || 0);
            vb = Number(vb || 0);
          } else {
            va = String(va || '').toLowerCase();
            vb = String(vb || '').toLowerCase();
          }
          if (va < vb) return mState.sortDir === 'asc' ? -1 : 1;
          if (va > vb) return mState.sortDir === 'asc' ? 1 : -1;
          return 0;
        });

        document.querySelectorAll('.msg-sort-icon').forEach((icon) => {
          if (icon.dataset.for === mState.sortBy) {
            icon.textContent = mState.sortDir === 'asc' ? '▲' : '▼';
            icon.classList.add('text-emerald-600');
          } else {
            icon.textContent = '↕';
            icon.classList.remove('text-emerald-600');
          }
        });

        const total = rows.length;
        const totalPages = Math.max(1, Math.ceil(total / mState.perPage));
        if (mState.page > totalPages) mState.page = totalPages;
        const startIdx = (mState.page - 1) * mState.perPage;
        const pageRows = rows.slice(startIdx, startIdx + mState.perPage);

        if (pageRows.length === 0) {
          msgTbody.innerHTML = `<tr><td colspan="6" class="py-10 px-6 text-center text-slate-400 text-sm">Belum ada pesan masuk yang cocok.</td></tr>`;
          mInfo.textContent = 'Menampilkan 0 pesan';
        } else {
          msgTbody.innerHTML = pageRows.map((m) => {
            const isRead = Boolean(Number(m.is_read));
            return `
              <tr class="${isRead ? 'bg-white' : 'bg-emerald-50/40'} hover:bg-slate-50/80 transition-colors">
                <td class="py-3.5 px-6 font-semibold text-slate-800">${escapeHtml(m.name)}</td>
                <td class="py-3.5 px-4 text-slate-600 text-xs">${escapeHtml(m.contact_info)}</td>
                <td class="py-3.5 px-4 text-slate-600 max-w-xs truncate">${escapeHtml(m.message)}</td>
                <td class="py-3.5 px-4 text-xs text-slate-500 whitespace-nowrap">${escapeHtml(m.created_at)}</td>
                <td class="py-3.5 px-4">
                  <span class="text-xs px-2.5 py-1 rounded-lg font-semibold ${isRead ? 'bg-slate-100 text-slate-500' : 'bg-rose-50 text-rose-600'}">
                    ${isRead ? 'Sudah Dibaca' : 'Belum Dibaca'}
                  </span>
                </td>
                <td class="py-3.5 px-6 text-right whitespace-nowrap">
                  <button type="button" onclick="openMessageModal(${Number(m.id)})" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition-colors">
                    <i data-lucide="eye" class="w-3.5 h-3.5"></i> Baca
                  </button>
                  <button type="button" onclick="confirmDeleteMessage(${Number(m.id)}, '${escapeHtml(m.name)}')" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-semibold ml-1 transition-colors">
                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i> Hapus
                  </button>
                </td>
              </tr>
            `;
          }).join('');
          mInfo.textContent = `Menampilkan ${startIdx + 1}–${Math.min(startIdx + mState.perPage, total)} dari ${total} pesan`;
        }

        renderPagination(mPag, mState.page, totalPages, (nextPage) => {
          mState.page = nextPage;
          renderMessageTable();
        });
        lucide.createIcons();
      }

      mSearch.addEventListener('input', () => { mState.search = mSearch.value; mState.page = 1; renderMessageTable(); });
      mStatus.addEventListener('change', () => { mState.status = mStatus.value; mState.page = 1; renderMessageTable(); });
      mPerPage.addEventListener('change', () => { mState.perPage = Number(mPerPage.value); mState.page = 1; renderMessageTable(); });
      document.querySelectorAll('[data-msg-sort]').forEach((th) => {
        th.addEventListener('click', () => {
          const field = th.dataset.msgSort;
          if (mState.sortBy === field) mState.sortDir = mState.sortDir === 'asc' ? 'desc' : 'asc';
          else { mState.sortBy = field; mState.sortDir = 'asc'; }
          renderMessageTable();
        });
      });

      renderMessageTable();
    }

    // =========================================================================
    // PROFILE DROPDOWN (HEADER KANAN ATAS)
    // =========================================================================
    const profileDropdownWrapper = document.getElementById('profile-dropdown-wrapper');
    const profileDropdownBtn = document.getElementById('profile-dropdown-btn');
    const profileDropdownMenu = document.getElementById('profile-dropdown-menu');
    const profileDropdownChevron = document.getElementById('profile-dropdown-chevron');

    function setProfileDropdown(open) {
      if (!profileDropdownMenu || !profileDropdownBtn) return;
      profileDropdownMenu.classList.toggle('hidden', !open);
      profileDropdownBtn.setAttribute('aria-expanded', String(open));
      if (profileDropdownChevron) {
        profileDropdownChevron.style.transform = open ? 'rotate(180deg)' : 'rotate(0deg)';
      }
    }

    if (profileDropdownBtn) {
      profileDropdownBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        const isOpen = !profileDropdownMenu.classList.contains('hidden');
        setProfileDropdown(!isOpen);
      });
    }

    document.addEventListener('click', (e) => {
      if (profileDropdownWrapper && !profileDropdownWrapper.contains(e.target)) {
        setProfileDropdown(false);
      }
    });

    // =========================================================================
    // DATATABLE HELPER: PAGINATION BUILDER
    // =========================================================================
    function renderPagination(container, currentPage, totalPages, onPageChange) {
      if (totalPages <= 1) {
        container.innerHTML = '';
        return;
      }
      let html = '';
      const btnBase = 'px-3 py-1.5 rounded-lg border text-xs font-semibold transition-colors';
      html += `<button type="button" ${currentPage <= 1 ? 'disabled' : ''} data-page="${currentPage - 1}" class="${btnBase} ${currentPage <= 1 ? 'border-slate-100 text-slate-300 cursor-not-allowed' : 'border-slate-200 bg-white hover:bg-slate-50 text-slate-700'}">Prev</button>`;
      for (let p = 1; p <= totalPages; p++) {
        const active = p === currentPage;
        html += `<button type="button" data-page="${p}" class="${btnBase} ${active ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-slate-200 bg-white hover:bg-slate-50 text-slate-700'}">${p}</button>`;
      }
      html += `<button type="button" ${currentPage >= totalPages ? 'disabled' : ''} data-page="${currentPage + 1}" class="${btnBase} ${currentPage >= totalPages ? 'border-slate-100 text-slate-300 cursor-not-allowed' : 'border-slate-200 bg-white hover:bg-slate-50 text-slate-700'}">Next</button>`;

      container.innerHTML = html;
      container.querySelectorAll('button[data-page]').forEach((btn) => {
        btn.addEventListener('click', () => {
          const target = Number(btn.dataset.page);
          if (target >= 1 && target <= totalPages) onPageChange(target);
        });
      });
    }

    // =========================================================================
    // TABEL KATALOG PRODUK: SEARCH + FILTER + SORT + PAGINATION
    // =========================================================================
    const prodTbody = document.getElementById('prod-table-body');
    if (prodTbody) {
      const state = {
        search: '',
        category: 'all',
        status: 'all',
        sortBy: 'name',
        sortDir: 'asc',
        page: 1,
        perPage: 5,
      };

      const searchEl = document.getElementById('prod-search');
      const catEl = document.getElementById('prod-filter-category');
      const statusEl = document.getElementById('prod-filter-status');
      const perPageEl = document.getElementById('prod-per-page');
      const infoEl = document.getElementById('prod-table-info');
      const pagEl = document.getElementById('prod-pagination');

      function renderProductTable() {
        const q = state.search.trim().toLowerCase();
        let rows = ALL_PRODUCTS.filter((p) => {
          if (state.category !== 'all' && p.category !== state.category) return false;
          if (state.status === 'active' && !p.active) return false;
          if (state.status === 'inactive' && p.active) return false;
          if (state.status === 'featured' && !p.featured) return false;
          if (state.status === 'car' && !p.needs_car) return false;
          if (q !== '') {
            const hay = `${p.name} ${p.category} ${p.badge || ''} ${p.description || ''}`.toLowerCase();
            if (!hay.includes(q)) return false;
          }
          return true;
        });

        rows.sort((a, b) => {
          let va = a[state.sortBy];
          let vb = b[state.sortBy];
          if (state.sortBy === 'price') {
            va = Number(va || 0);
            vb = Number(vb || 0);
          } else if (state.sortBy === 'active') {
            va = va ? 1 : 0;
            vb = vb ? 1 : 0;
          } else {
            va = String(va || '').toLowerCase();
            vb = String(vb || '').toLowerCase();
          }
          if (va < vb) return state.sortDir === 'asc' ? -1 : 1;
          if (va > vb) return state.sortDir === 'asc' ? 1 : -1;
          return 0;
        });

        // Update sort icons
        document.querySelectorAll('.prod-sort-icon').forEach((icon) => {
          if (icon.dataset.for === state.sortBy) {
            icon.textContent = state.sortDir === 'asc' ? '▲' : '▼';
            icon.classList.add('text-emerald-600');
          } else {
            icon.textContent = '↕';
            icon.classList.remove('text-emerald-600');
          }
        });

        const total = rows.length;
        const totalPages = Math.max(1, Math.ceil(total / state.perPage));
        if (state.page > totalPages) state.page = totalPages;

        const startIdx = (state.page - 1) * state.perPage;
        const pageRows = rows.slice(startIdx, startIdx + state.perPage);

        if (pageRows.length === 0) {
          prodTbody.innerHTML = `
            <tr>
              <td colspan="5" class="py-10 px-6 text-center text-slate-400 text-sm">
                Tidak ada produk yang cocok dengan pencarian atau filter Anda.
              </td>
            </tr>
          `;
          infoEl.textContent = 'Menampilkan 0 dari ' + ALL_PRODUCTS.length + ' produk';
        } else {
          prodTbody.innerHTML = pageRows.map((p) => `
            <tr class="hover:bg-slate-50/70 transition-colors">
              <td class="py-3.5 px-6">
                <div class="flex items-center gap-3">
                  <img src="${resolveAdminImg(p.image)}" alt="${escapeHtml(p.name)}" class="w-11 h-11 rounded-xl object-cover bg-slate-100 shrink-0" />
                  <div>
                    <p class="font-semibold text-slate-800">${escapeHtml(p.name)}</p>
                    <div class="flex flex-wrap gap-1.5 mt-0.5">
                      ${(Array.isArray(p.images) && p.images.length > 1) ? `<span class="text-[10px] px-2 py-0.5 rounded bg-slate-100 text-slate-600 font-semibold">${p.images.length} foto</span>` : ''}
                      ${p.badge ? `<span class="text-[10px] px-2 py-0.5 rounded bg-amber-50 text-amber-700 font-semibold">${escapeHtml(p.badge)}</span>` : ''}
                      ${p.featured ? `<span class="text-[10px] px-2 py-0.5 rounded bg-purple-50 text-purple-700 font-semibold">Unggulan</span>` : ''}
                      ${p.needs_car ? `<span class="text-[10px] px-2 py-0.5 rounded bg-sky-50 text-sky-700 font-semibold">Armada Mobil</span>` : ''}
                    </div>
                  </div>
                </div>
              </td>
              <td class="py-3.5 px-4 text-slate-500">${escapeHtml(p.category)}</td>
              <td class="py-3.5 px-4">
                ${Number(p.discount_percent || 0) > 0
                  ? `<div class="flex flex-col">
                       <div class="flex items-center gap-1.5">
                         <span class="text-xs text-slate-400 line-through">${formatRupiah(p.price)}</span>
                         <span class="text-[10px] px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 font-bold">-${Number(p.discount_percent)}%</span>
                       </div>
                       <span class="font-bold text-emerald-600">${formatRupiah(Math.round((p.price * (100 - Number(p.discount_percent))) / 100))}</span>
                     </div>`
                  : `<span class="font-bold text-emerald-600">${formatRupiah(p.price)}</span>`}
              </td>
              <td class="py-3.5 px-4">
                <span class="text-xs px-2.5 py-1 rounded-lg font-semibold ${p.active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'}">
                  ${p.active ? 'Aktif' : 'Nonaktif'}
                </span>
              </td>
              <td class="py-3.5 px-6 text-right whitespace-nowrap">
                <button type="button" onclick="openProductModal('${escapeHtml(p.id)}')" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition-colors">
                  <i data-lucide="pencil" class="w-3.5 h-3.5"></i> Edit
                </button>
                <button type="button" onclick="confirmDeleteProduct('${escapeHtml(p.id)}', '${escapeHtml(p.name)}')" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-semibold ml-1 transition-colors">
                  <i data-lucide="trash-2" class="w-3.5 h-3.5"></i> Hapus
                </button>
              </td>
            </tr>
          `).join('');

          const from = startIdx + 1;
          const to = Math.min(startIdx + state.perPage, total);
          infoEl.textContent = `Menampilkan ${from}–${to} dari ${total} produk` + (total !== ALL_PRODUCTS.length ? ` (difilter dari ${ALL_PRODUCTS.length} total)` : '');
        }

        renderPagination(pagEl, state.page, totalPages, (nextPage) => {
          state.page = nextPage;
          renderProductTable();
        });
        lucide.createIcons();
      }

      searchEl.addEventListener('input', () => { state.search = searchEl.value; state.page = 1; renderProductTable(); });
      catEl.addEventListener('change', () => { state.category = catEl.value; state.page = 1; renderProductTable(); });
      statusEl.addEventListener('change', () => { state.status = statusEl.value; state.page = 1; renderProductTable(); });
      perPageEl.addEventListener('change', () => { state.perPage = Number(perPageEl.value); state.page = 1; renderProductTable(); });

      document.querySelectorAll('[data-prod-sort]').forEach((th) => {
        th.addEventListener('click', () => {
          const field = th.dataset.prodSort;
          if (state.sortBy === field) {
            state.sortDir = state.sortDir === 'asc' ? 'desc' : 'asc';
          } else {
            state.sortBy = field;
            state.sortDir = 'asc';
          }
          renderProductTable();
        });
      });

      renderProductTable();
    }

    // =========================================================================
    // TABEL TARIF JARAK PP: SEARCH + SORT + PAGINATION + MODAL CRUD
    // =========================================================================
    const tierTbody = document.getElementById('tier-table-body');
    if (tierTbody) {
      const tState = { search: '', sortBy: 'min_km', sortDir: 'asc', page: 1, perPage: 10 };
      const tSearch = document.getElementById('tier-search');
      const tPerPage = document.getElementById('tier-per-page');
      const tInfo = document.getElementById('tier-table-info');
      const tPag = document.getElementById('tier-pagination');

      function renderTierTable() {
        const q = tState.search.trim().toLowerCase();
        let rows = ALL_TIERS.map((t, idx) => ({ ...t, _idx: idx })).filter((t) => {
          if (q === '') return true;
          return `${t.label} ${t.min_km} ${t.max_km} ${t.trip_fee} ${t.fuel_fee} ${t.fee}`.toLowerCase().includes(q);
        });

        rows.sort((a, b) => {
          const va = Number(a[tState.sortBy] || 0);
          const vb = Number(b[tState.sortBy] || 0);
          if (va < vb) return tState.sortDir === 'asc' ? -1 : 1;
          if (va > vb) return tState.sortDir === 'asc' ? 1 : -1;
          return 0;
        });

        document.querySelectorAll('.tier-sort-icon').forEach((icon) => {
          if (icon.dataset.for === tState.sortBy) {
            icon.textContent = tState.sortDir === 'asc' ? '▲' : '▼';
            icon.classList.add('text-emerald-400');
          } else {
            icon.textContent = '↕';
            icon.classList.remove('text-emerald-400');
          }
        });

        const total = rows.length;
        const totalPages = Math.max(1, Math.ceil(total / tState.perPage));
        if (tState.page > totalPages) tState.page = totalPages;
        const startIdx = (tState.page - 1) * tState.perPage;
        const pageRows = rows.slice(startIdx, startIdx + tState.perPage);

        if (pageRows.length === 0) {
          tierTbody.innerHTML = `<tr><td colspan="5" class="py-8 px-6 text-center text-slate-400 text-sm">Tidak ada tarif Jarak PP yang cocok.</td></tr>`;
          tInfo.textContent = 'Menampilkan 0 tarif';
        } else {
          tierTbody.innerHTML = pageRows.map((t, idx) => `
            <tr class="${idx % 2 === 1 ? 'bg-slate-50/70' : 'bg-white'} hover:bg-emerald-50/40 transition-colors">
              <td class="py-3.5 px-6 font-semibold text-slate-800">${escapeHtml(t.label)}</td>
              <td class="py-3.5 px-4 text-center text-slate-600">${formatRupiah(t.trip_fee ?? t.fee)}</td>
              <td class="py-3.5 px-4 text-center text-slate-600">${formatRupiah(t.fuel_fee ?? 0)}</td>
              <td class="py-3.5 px-4 text-center font-bold text-emerald-600">${formatRupiah(t.fee)}${escapeHtml(t.note || '')}</td>
              <td class="py-3.5 px-6 text-right whitespace-nowrap">
                <button type="button" onclick="openTierModal(${t._idx})" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition-colors">
                  <i data-lucide="pencil" class="w-3.5 h-3.5"></i> Edit
                </button>
                <button type="button" onclick="confirmDeleteTier(${t._idx}, '${escapeHtml(t.label)}')" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-semibold ml-1 transition-colors">
                  <i data-lucide="trash-2" class="w-3.5 h-3.5"></i> Hapus
                </button>
              </td>
            </tr>
          `).join('');
          tInfo.textContent = `Menampilkan ${startIdx + 1}–${Math.min(startIdx + tState.perPage, total)} dari ${total} rentang jarak`;
        }

        renderPagination(tPag, tState.page, totalPages, (nextPage) => {
          tState.page = nextPage;
          renderTierTable();
        });
        lucide.createIcons();
      }

      tSearch.addEventListener('input', () => { tState.search = tSearch.value; tState.page = 1; renderTierTable(); });
      tPerPage.addEventListener('change', () => { tState.perPage = Number(tPerPage.value); tState.page = 1; renderTierTable(); });
      document.querySelectorAll('[data-tier-sort]').forEach((th) => {
        th.addEventListener('click', () => {
          const field = th.dataset.tierSort;
          if (tState.sortBy === field) tState.sortDir = tState.sortDir === 'asc' ? 'desc' : 'asc';
          else { tState.sortBy = field; tState.sortDir = 'asc'; }
          renderTierTable();
        });
      });

      renderTierTable();
    }

    // =========================================================================
    // REUSABLE PETA INTERAKTIF + PENCARIAN AREA & SUGGESTION (SHOP & SHIPPING)
    // =========================================================================
    function initAdminLocationPicker(cfg) {
      const mapEl = document.getElementById(cfg.mapId);
      if (!mapEl || typeof L === 'undefined') return;

      const latInput = document.getElementById(cfg.latId);
      const lngInput = document.getElementById(cfg.lngId);
      const addrInput = document.getElementById(cfg.addrId);
      const embedInput = cfg.embedId ? document.getElementById(cfg.embedId) : null;
      const searchInput = document.getElementById(cfg.searchId);
      const searchBtn = document.getElementById(cfg.searchBtnId);
      const suggBox = cfg.suggestionsId ? document.getElementById(cfg.suggestionsId) : null;
      const gpsBtn = document.getElementById(cfg.gpsBtnId);

      const initLat = parseFloat(latInput.value) || -6.200000;
      const initLng = parseFloat(lngInput.value) || 106.816666;

      const map = L.map(cfg.mapId).setView([initLat, initLng], 14);
      L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors',
        maxZoom: 19,
      }).addTo(map);

      const marker = L.marker([initLat, initLng], { draggable: true }).addTo(map);
      marker.bindPopup(`<strong>${escapeHtml(cfg.popupTitle)}</strong>`).openPopup();

      function setPoint(lat, lng, pan = true) {
        const fLat = Number(lat).toFixed(6);
        const fLng = Number(lng).toFixed(6);
        latInput.value = fLat;
        lngInput.value = fLng;
        if (embedInput) {
          embedInput.value = `https://www.google.com/maps?q=${fLat},${fLng}&output=embed`;
        }
        marker.setLatLng([lat, lng]);
        if (pan) map.setView([lat, lng], 15);
      }

      map.on('click', (e) => setPoint(e.latlng.lat, e.latlng.lng, false));
      marker.on('dragend', () => {
        const pos = marker.getLatLng();
        setPoint(pos.lat, pos.lng, false);
      });

      [latInput, lngInput].forEach((inp) => {
        inp.addEventListener('change', () => {
          const la = parseFloat(latInput.value);
          const ln = parseFloat(lngInput.value);
          if (!isNaN(la) && !isNaN(ln)) setPoint(la, ln, true);
        });
      });

      function hideSugg() {
        if (suggBox) suggBox.classList.add('hidden');
      }

      let debounceTimer = null;
      let abortCtrl = null;

      async function fetchSuggestions(q) {
        if (!suggBox) return;
        if (abortCtrl) abortCtrl.abort();
        abortCtrl = new AbortController();

        suggBox.innerHTML = '<div class="px-4 py-3 text-xs text-slate-400">Mencari saran area...</div>';
        suggBox.classList.remove('hidden');

        try {
          const res = await fetch(
            `https://nominatim.openstreetmap.org/search?format=json&limit=5&countrycodes=id&q=${encodeURIComponent(q)}`,
            { signal: abortCtrl.signal }
          );
          const items = await res.json();
          if (!items || items.length === 0) {
            suggBox.innerHTML = '<div class="px-4 py-3 text-xs text-slate-400">Area tidak ditemukan. Coba kata kunci lain.</div>';
            return;
          }

          suggBox.innerHTML = items.map((item, idx) => `
            <button type="button" data-loc-idx="${idx}" class="w-full px-4 py-2.5 text-left hover:bg-emerald-50/60 transition-colors flex items-start gap-2.5">
              <i data-lucide="map-pin" class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5"></i>
              <span class="text-xs text-slate-700 leading-snug line-clamp-2">${escapeHtml(item.display_name)}</span>
            </button>
          `).join('');

          suggBox.querySelectorAll('button[data-loc-idx]').forEach((btn) => {
            btn.addEventListener('click', () => {
              const chosen = items[Number(btn.dataset.locIdx)];
              if (!chosen) return;
              searchInput.value = chosen.display_name;
              if (addrInput) addrInput.value = chosen.display_name;
              hideSugg();
              setPoint(parseFloat(chosen.lat), parseFloat(chosen.lon), true);
            });
          });
          lucide.createIcons();
        } catch (err) {
          if (err.name !== 'AbortError') hideSugg();
        }
      }

      if (searchInput && suggBox) {
        searchInput.addEventListener('input', () => {
          clearTimeout(debounceTimer);
          const q = searchInput.value.trim();
          if (q.length < 3) { hideSugg(); return; }
          debounceTimer = setTimeout(() => fetchSuggestions(q), 350);
        });
        document.addEventListener('click', (e) => {
          if (!suggBox.contains(e.target) && e.target !== searchInput) hideSugg();
        });
      }

      async function searchSingleLocation() {
        const q = searchInput.value.trim();
        if (!q) return;
        hideSugg();
        searchBtn.disabled = true;
        searchBtn.textContent = 'Mencari...';
        try {
          const res = await fetch(`https://nominatim.openstreetmap.org/search?format=json&limit=1&countrycodes=id&q=${encodeURIComponent(q)}`);
          const data = await res.json();
          if (data && data.length > 0) {
            setPoint(parseFloat(data[0].lat), parseFloat(data[0].lon), true);
            if (addrInput && data[0].display_name) addrInput.value = data[0].display_name;
          } else {
            Swal.fire({ icon: 'info', title: 'Lokasi Tidak Ditemukan', text: 'Coba ketik nama jalan, kecamatan, atau kota yang lebih umum.', confirmButtonColor: '#059669' });
          }
        } catch (err) {
          Swal.fire({ icon: 'error', title: 'Gagal Mencari', text: 'Periksa koneksi internet Anda lalu coba lagi.', confirmButtonColor: '#E11D48' });
        } finally {
          searchBtn.disabled = false;
          searchBtn.textContent = 'Cari di Peta';
        }
      }

      if (searchBtn) searchBtn.addEventListener('click', searchSingleLocation);
      if (searchInput) {
        searchInput.addEventListener('keydown', (e) => {
          if (e.key === 'Enter') { e.preventDefault(); searchSingleLocation(); }
        });
      }

      if (gpsBtn && navigator.geolocation) {
        gpsBtn.addEventListener('click', () => {
          navigator.geolocation.getCurrentPosition(
            (pos) => setPoint(pos.coords.latitude, pos.coords.longitude, true),
            () => Swal.fire({ icon: 'warning', title: 'Izin Lokasi Ditolak', text: 'Silakan izinkan akses lokasi di browser atau klik langsung di peta.', confirmButtonColor: '#059669' })
          );
        });
      }
    }

    initAdminLocationPicker({
      mapId: 'workshop-map',
      latId: 'workshop-lat',
      lngId: 'workshop-lng',
      addrId: 'workshop-address-input',
      searchId: 'workshop-map-search',
      searchBtnId: 'workshop-search-btn',
      gpsBtnId: 'admin-gps-btn',
      popupTitle: 'Lokasi Kantor / Workshop',
    });

    initAdminLocationPicker({
      mapId: 'shop-map',
      latId: 'shop-lat',
      lngId: 'shop-lng',
      addrId: 'shop-address-input',
      embedId: 'shop-maps-embed',
      searchId: 'shop-map-search',
      searchBtnId: 'shop-search-btn',
      suggestionsId: 'shop-map-suggestions',
      gpsBtnId: 'shop-gps-btn',
      popupTitle: 'Lokasi Toko',
    });

    // =========================================================================
    // TEMPLATE WHATSAPP PLACEHOLDER HELPER (TAB ORDERS)
    // =========================================================================
    const DEFAULT_WA_TEMPLATE = <?= json_encode(get_default_store_data()['order_settings']['wa_order_template']) ?>;
    const waTemplateEl = document.getElementById('wa-order-template');
    const resetWaBtn = document.getElementById('reset-wa-template-btn');

    function insertWaPlaceholder(token) {
      if (!waTemplateEl) return;
      const start = waTemplateEl.selectionStart ?? waTemplateEl.value.length;
      const end = waTemplateEl.selectionEnd ?? waTemplateEl.value.length;
      waTemplateEl.value = waTemplateEl.value.slice(0, start) + token + waTemplateEl.value.slice(end);
      waTemplateEl.focus();
      waTemplateEl.selectionStart = waTemplateEl.selectionEnd = start + token.length;
    }

    if (resetWaBtn && waTemplateEl) {
      resetWaBtn.addEventListener('click', () => {
        waTemplateEl.value = DEFAULT_WA_TEMPLATE;
      });
    }

    // =========================================================================
    // SIDEBAR & SHIPPING MODE UI
    // =========================================================================
    const sidebar = document.getElementById('admin-sidebar');
    const backdrop = document.getElementById('sidebar-backdrop');
    const openBtn = document.getElementById('open-sidebar-btn');
    const closeMobileBtn = document.getElementById('close-sidebar-mobile');

    function setMobileSidebar(open) {
      sidebar.classList.toggle('-translate-x-full', !open);
      backdrop.classList.toggle('hidden', !open);
    }

    if (openBtn) {
      openBtn.addEventListener('click', () => {
        if (window.innerWidth < 1024) setMobileSidebar(sidebar.classList.contains('-translate-x-full'));
        else sidebar.classList.toggle('lg:hidden');
      });
    }
    if (closeMobileBtn) closeMobileBtn.addEventListener('click', () => setMobileSidebar(false));
    if (backdrop) backdrop.addEventListener('click', () => setMobileSidebar(false));

    // Produk submenu toggle
    const produkToggle = document.getElementById('produk-menu-toggle');
    const produkSubmenu = document.getElementById('produk-submenu');
    const produkChevron = document.getElementById('produk-menu-chevron');
    if (produkToggle && produkSubmenu) {
      produkToggle.addEventListener('click', () => {
        const isHidden = produkSubmenu.classList.contains('hidden');
        produkSubmenu.classList.toggle('hidden', !isHidden);
        produkSubmenu.classList.toggle('flex', isHidden);
        produkToggle.setAttribute('aria-expanded', String(isHidden));
        if (produkChevron) produkChevron.classList.toggle('rotate-180', isHidden);
      });
    }

    const menuSearch = document.getElementById('menu-search-input');
    if (menuSearch) {
      menuSearch.addEventListener('input', () => {
        const q = menuSearch.value.trim().toLowerCase();
        document.querySelectorAll('.sidebar-item').forEach((item) => {
          const label = item.dataset.menuLabel || '';
          item.classList.toggle('hidden', q !== '' && !label.includes(q));
        });
        document.querySelectorAll('.sidebar-group').forEach((grp) => {
          const gLabels = grp.dataset.groupLabels || '';
          const match = q === '' || gLabels.includes(q);
          grp.classList.toggle('hidden', !match);
          if (q !== '' && match && produkSubmenu) {
            produkSubmenu.classList.remove('hidden');
            produkSubmenu.classList.add('flex');
          }
        });
      });
    }

    const modeRadios = document.querySelectorAll('.shipping-mode-radio');
    const perKmPanel = document.getElementById('per-km-panel');

    function syncShippingModeUI() {
      const checked = document.querySelector('.shipping-mode-radio:checked');
      if (!checked || !perKmPanel) return;
      perKmPanel.classList.toggle('hidden', checked.value !== 'per_km');

      document.querySelectorAll('.mode-card').forEach((card) => {
        const active = card.dataset.modeCard === checked.value;
        card.classList.toggle('border-emerald-500', active);
        card.classList.toggle('bg-emerald-50/50', active);
        card.classList.toggle('border-slate-200', !active);
        card.classList.toggle('bg-slate-50/50', !active);
      });
    }

    if (modeRadios.length > 0) {
      modeRadios.forEach((radio) => radio.addEventListener('change', syncShippingModeUI));
      syncShippingModeUI();
    }
  </script>
</body>
</html>
