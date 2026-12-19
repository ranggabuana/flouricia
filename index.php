<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/storage.php';

$store = load_store_data();
$shop = $store['shop'];
$shipping = $store['shipping'];
$orders = $store['order_settings'];
$categories = $store['categories'] ?? [];

// Hanya produk aktif yang ditampilkan ke pengunjung
$activeProducts = array_values(array_filter(
    $store['products'] ?? [],
    static fn(array $p): bool => !empty($p['active'])
));

$waBase = 'https://wa.me/' . rawurlencode((string) $shop['whatsapp']);
$waDefaultHref = $waBase . '?text=' . rawurlencode((string) ($orders['wa_greeting'] ?? 'Halo, saya ingin memesan karangan bunga.'));

// Siapkan payload produk & shipping untuk JavaScript secara aman
$productsJson = json_encode(array_map(static function (array $p): array {
    $badge = (string) ($p['badge'] ?? '');
    $badgeStyle = match (strtolower($badge)) {
        'best seller' => 'bg-coral text-white',
        'new' => 'bg-sage text-white',
        'popular' => 'bg-butter text-forest',
        default => 'bg-forest text-ivory',
    };
    $originalPrice = (int) $p['price'];
    $discountPercent = max(0, min(99, (int) ($p['discount_percent'] ?? 0)));
    $effectivePrice = get_effective_product_price($p);
    $images = normalize_product_images($p['images'] ?? [], (string) ($p['image'] ?? ''));
    if (empty($images)) {
        $images = ['https://images.unsplash.com/photo-1654672058458-b4acb0d7eb2c?auto=format&fit=crop&w=800&q=80'];
    }
    return [
        'id' => (string) $p['id'],
        'name' => (string) $p['name'],
        'category' => (string) $p['category'],
        'price' => $effectivePrice,
        'priceFormatted' => format_rupiah($effectivePrice),
        'originalPrice' => $originalPrice,
        'originalPriceFormatted' => format_rupiah($originalPrice),
        'discountPercent' => $discountPercent,
        'badge' => $badge,
        'badgeStyle' => $badgeStyle,
        'image' => $images[0],
        'images' => $images,
        'description' => (string) ($p['description'] ?? ''),
        'featured' => !empty($p['featured']),
        'needsCar' => !empty($p['needs_car']),
    ];
}, $activeProducts), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

$shippingJson = json_encode($shipping, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= e($shop['brand_name']) ?> — Toko Karangan Bunga &amp; <?= e($shop['tagline']) ?></title>
  <meta name="description" content="<?= e($shop['brand_name']) ?> menghadirkan rangkaian bunga segar berkualitas: Hand Bouquet, Flower Box, Standing Flower, Papan Bunga, dan Custom Arrangement untuk setiap momen spesial." />

  <!-- Favicon Placeholder -->
  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='18' fill='%238FAF8B'/%3E%3Ccircle cx='32' cy='22' r='8' fill='%23FFFDF8'/%3E%3Ccircle cx='42' cy='30' r='8' fill='%23F4C7C3'/%3E%3Ccircle cx='38' cy='42' r='8' fill='%23FFFDF8'/%3E%3Ccircle cx='26' cy='42' r='8' fill='%23F4C7C3'/%3E%3Ccircle cx='22' cy='30' r='8' fill='%23FFFDF8'/%3E%3Ccircle cx='32' cy='32' r='6' fill='%23F7DFA0'/%3E%3C/svg%3E" />

  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400&display=swap" rel="stylesheet" />

  <!-- Tailwind CSS via CDN -->
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            sage: { DEFAULT: '#8FAF8B', dark: '#759671', light: '#EBF2EA', soft: '#F3F7F2' },
            blush: { DEFAULT: '#F4C7C3', light: '#FDF1F0', soft: '#F9DCD9' },
            coral: { DEFAULT: '#E98D83', dark: '#D8776C' },
            ivory: '#FFFDF8',
            forest: '#263B32',
            muted: '#7A817B',
            butter: { DEFAULT: '#F7DFA0', light: '#FDF6E2' },
          },
          fontFamily: {
            serif: ['"Plus Jakarta Sans"', 'system-ui', '-apple-system', 'sans-serif'],
            sans: ['"Plus Jakarta Sans"', 'system-ui', '-apple-system', 'sans-serif'],
          },
          boxShadow: {
            soft: '0 10px 30px -10px rgba(38, 59, 50, 0.08)',
            card: '0 6px 24px -6px rgba(38, 59, 50, 0.07)',
            float: '0 18px 40px -12px rgba(38, 59, 50, 0.14)',
          },
        },
      },
    };
  </script>
  <script src="https://unpkg.com/lucide@latest"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <!-- Leaflet Maps (untuk memilih titik lokasi tujuan pengiriman di popup produk) -->
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

  <style>
    html { scroll-behavior: smooth; overflow-x: clip; }
    body { background-color: #FFFDF8; color: #263B32; font-family: 'Plus Jakarta Sans', system-ui, sans-serif; overflow-x: clip; max-width: 100vw; }
    .no-scrollbar::-webkit-scrollbar { display: none; }
    .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    .reveal { opacity: 0; transform: translateY(20px); transition: opacity 0.65s cubic-bezier(0.22, 1, 0.36, 1), transform 0.65s cubic-bezier(0.22, 1, 0.36, 1); }
    .reveal.is-visible { opacity: 1; transform: translateY(0); }
    .faq-content { display: grid; grid-template-rows: 0fr; transition: grid-template-rows 0.3s ease; }
    .faq-item[data-open="true"] .faq-content { grid-template-rows: 1fr; }
    .faq-item[data-open="true"] .faq-chevron { transform: rotate(180deg); }
    .faq-inner { overflow: hidden; }
  </style>
</head>
<body class="bg-ivory text-forest antialiased selection:bg-blush/50 selection:text-forest">

  <?php if (!empty($shop['announcement_enabled']) && trim((string) $shop['announcement_text']) !== ''): ?>
  <!-- A. ANNOUNCEMENT BAR -->
  <div id="announcement-bar" class="bg-forest text-ivory text-[11px] sm:text-sm py-2 sm:py-2.5 px-4 relative z-50">
    <div class="max-w-7xl mx-auto flex items-center justify-center gap-2 text-center pr-7">
      <span class="inline-flex items-center gap-1.5 font-medium tracking-wide leading-snug">
        <i data-lucide="sparkles" class="w-3.5 h-3.5 text-butter shrink-0"></i>
        <span class="line-clamp-2 sm:line-clamp-none"><?= e($shop['announcement_text']) ?></span>
      </span>
      <button id="close-announcement" type="button" aria-label="Tutup pengumuman" class="absolute right-3 top-1/2 -translate-y-1/2 p-1 rounded-full text-ivory/70 hover:text-ivory hover:bg-white/10 transition-colors">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>
  </div>
  <?php endif; ?>

  <!-- B. HEADER & NAVIGASI -->
  <header id="site-header" class="sticky top-0 z-40 bg-ivory/90 backdrop-blur-md border-b border-sage/15 transition-shadow duration-300">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="flex items-center justify-between py-3.5">
        <a href="#home" class="flex items-center gap-2.5 group focus:outline-none">
          <span class="w-10 h-10 rounded-2xl bg-sage-light border border-sage/30 flex items-center justify-center text-sage-dark group-hover:bg-sage group-hover:text-white transition-colors duration-300">
            <i data-lucide="flower-2" class="w-5 h-5"></i>
          </span>
          <div class="leading-tight">
            <span class="block font-serif text-xl font-semibold tracking-tight text-forest"><?= e($shop['brand_name']) ?></span>
            <span class="block text-[11px] uppercase tracking-[0.18em] text-muted"><?= e($shop['tagline']) ?></span>
          </div>
        </a>

        <nav aria-label="Navigasi Utama" class="hidden lg:flex items-center gap-7 text-sm font-medium text-forest/85">
          <a href="#home" class="hover:text-sage-dark transition-colors">Home</a>
          <a href="#katalog" class="hover:text-sage-dark transition-colors">Katalog</a>
          <a href="#kontak" class="hover:text-sage-dark transition-colors">Kontak</a>
        </nav>

        <div class="flex items-center gap-2.5">
          <a href="admin/login.php" class="hidden sm:inline-flex items-center gap-1.5 px-4 py-2.5 rounded-full bg-white hover:bg-sage-soft text-forest border border-sage/35 text-sm font-semibold transition-colors">
            <i data-lucide="log-in" class="w-4 h-4 text-sage-dark"></i>
            <span>Login</span>
          </a>
          <a href="<?= e($waDefaultHref) ?>" target="_blank" rel="noopener noreferrer" class="hidden sm:inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-coral hover:bg-coral-dark text-white text-sm font-semibold shadow-sm hover:shadow-md transition-all">
            <i data-lucide="shopping-bag" class="w-4 h-4"></i>
            <span>Pesan Sekarang</span>
          </a>

          <button id="mobile-menu-btn" type="button" aria-label="Buka menu navigasi" aria-expanded="false" aria-controls="mobile-menu" class="lg:hidden inline-flex items-center justify-center w-10 h-10 rounded-xl border border-sage/25 bg-white text-forest hover:bg-sage-soft transition-colors">
            <i id="menu-icon-open" data-lucide="menu" class="w-5 h-5"></i>
            <i id="menu-icon-close" data-lucide="x" class="w-5 h-5 hidden"></i>
          </button>
        </div>
      </div>
    </div>

    <div id="mobile-menu" class="lg:hidden hidden border-t border-sage/15 bg-ivory/98 backdrop-blur-md">
      <nav aria-label="Navigasi Mobile" class="max-w-7xl mx-auto px-4 pt-3 pb-6 flex flex-col gap-1">
        <a href="#home" class="mobile-nav-link px-4 py-3 rounded-xl text-sm font-medium text-forest hover:bg-sage-soft">Home</a>
        <a href="#katalog" class="mobile-nav-link px-4 py-3 rounded-xl text-sm font-medium text-forest hover:bg-sage-soft">Katalog</a>
        <a href="#kontak" class="mobile-nav-link px-4 py-3 rounded-xl text-sm font-medium text-forest hover:bg-sage-soft">Kontak</a>
        <div class="pt-3 mt-2 border-t border-sage/15 space-y-2">
          <a href="admin/login.php" class="w-full inline-flex items-center justify-center gap-2 px-5 py-3 rounded-full bg-white hover:bg-sage-soft text-forest border border-sage/35 text-sm font-semibold">
            <i data-lucide="log-in" class="w-4 h-4 text-sage-dark"></i>
            <span>Login Admin</span>
          </a>
          <a href="<?= e($waDefaultHref) ?>" target="_blank" rel="noopener noreferrer" class="w-full inline-flex items-center justify-center gap-2 px-5 py-3 rounded-full bg-coral hover:bg-coral-dark text-white text-sm font-semibold">
            <i data-lucide="message-circle" class="w-4 h-4"></i>
            <span>Pesan Sekarang via WhatsApp</span>
          </a>
        </div>
      </nav>
    </div>
  </header>

  <main>
    <!-- C. HERO SECTION WITH SLIDER, FLORIST BACKGROUND & BOTANICAL PARTICLES -->
    <?php
      $heroSlides = [
        [
          'badge' => 'BLOOM WITH HAPPINESS',
          'title' => 'Sampaikan Perasaanmu, Lewat Indahnya Rangkaian Bunga.',
          'desc'  => 'Setiap bunga punya cerita. Kami merangkainya dengan sepenuh hati untuk menemani momen spesial, menyampaikan perhatian, dan menghadirkan senyum bagi orang tersayang.',
          'bg'    => 'https://images.unsplash.com/photo-1526047932273-341f2a7631f9?auto=format&fit=crop&w=1800&q=85',
          'card'  => 'https://images.unsplash.com/photo-1654672058458-b4acb0d7eb2c?auto=format&fit=crop&w=1000&q=85',
          'mini'  => 'https://images.unsplash.com/photo-1629386255808-c3ceb405173c?auto=format&fit=crop&w=600&q=80',
          'label' => 'Hand Bouquet Segar',
        ],
        [
          'badge' => 'FRESH FLOWER COLLECTION',
          'title' => 'Rangkaian Bunga Segar, Untuk Setiap Momen Istimewa.',
          'desc'  => 'Pilihan mawar, lily, baby breath, hingga bunga musiman terbaik yang dirangkai artistik untuk ulang tahun, anniversary, wisuda, dan ungkapan terima kasih.',
          'bg'    => 'https://images.unsplash.com/photo-1487530811176-3780de880c2d?auto=format&fit=crop&w=1800&q=85',
          'card'  => 'https://images.unsplash.com/photo-1563241527-3004b7be0ffd?auto=format&fit=crop&w=1000&q=85',
          'mini'  => 'https://images.unsplash.com/photo-1519378058457-4c29a0a2efac?auto=format&fit=crop&w=600&q=80',
          'label' => 'Flower Box & Gift',
        ],
        [
          'badge' => 'SAME-DAY FLORIST DELIVERY',
          'title' => 'Elegan & Bermakna, Siap Kirim Tepat Waktu.',
          'desc'  => 'Pesan praktis langsung via WhatsApp dengan estimasi ongkir transparan dari workshop kami. Pengiriman aman menggunakan kurir khusus.',
          'bg'    => 'https://images.unsplash.com/photo-1455659817273-f96807779a8a?auto=format&fit=crop&w=1800&q=85',
          'card'  => 'https://images.unsplash.com/photo-1525310072745-f49212b5ac6d?auto=format&fit=crop&w=1000&q=85',
          'mini'  => 'https://images.unsplash.com/photo-1490750967868-88aa4486c946?auto=format&fit=crop&w=600&q=80',
          'label' => 'Standing & Papan Bunga',
        ],
      ];
    ?>
    <section id="home" class="relative overflow-hidden pt-10 pb-16 sm:pt-14 sm:pb-24 lg:pt-16 lg:pb-28 bg-ivory">
      <!-- Background Slides (Florist & Bouquet) -->
      <div id="hero-bg-layer" aria-hidden="true" class="absolute inset-0 z-0">
        <?php foreach ($heroSlides as $sIdx => $slide): ?>
          <div class="hero-bg-slide absolute inset-0 transition-opacity duration-1000 ease-in-out <?= $sIdx === 0 ? 'opacity-100' : 'opacity-0' ?>" data-hero-bg="<?= $sIdx ?>">
            <img src="<?= e($slide['bg']) ?>" alt="" class="w-full h-full object-cover scale-105" />
            <div class="absolute inset-0 bg-gradient-to-r from-ivory via-ivory/90 to-ivory/55 sm:from-ivory/95 sm:via-ivory/85 sm:to-ivory/35"></div>
            <div class="absolute inset-0 bg-gradient-to-t from-ivory via-transparent to-ivory/40"></div>
          </div>
        <?php endforeach; ?>
      </div>

      <!-- Dekorasi Glow & Botanical Blur -->
      <div aria-hidden="true" class="pointer-events-none absolute -top-24 -right-24 w-96 h-96 rounded-full bg-blush/35 blur-3xl z-[1]"></div>
      <div aria-hidden="true" class="pointer-events-none absolute -bottom-24 -left-24 w-80 h-80 rounded-full bg-sage/25 blur-3xl z-[1]"></div>

      <!-- Animated Botanical Particles Canvas -->
      <canvas id="hero-particles" aria-hidden="true" class="pointer-events-none absolute inset-0 w-full h-full z-[2]"></canvas>

      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-10 items-center">
          <!-- Kolom Kiri: Konten Slide Dinamis + CTA -->
          <div class="lg:col-span-6 min-w-0 space-y-6 sm:space-y-7">
            <div class="relative min-h-[235px] sm:min-h-[260px]">
              <?php foreach ($heroSlides as $sIdx => $slide): ?>
                <div class="hero-text-slide transition-all duration-700 <?= $sIdx === 0 ? 'opacity-100 translate-y-0 relative' : 'opacity-0 translate-y-3 absolute inset-0 pointer-events-none' ?>" data-hero-text="<?= $sIdx ?>">
                  <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-white/90 backdrop-blur-sm border border-blush text-forest text-[11px] sm:text-xs font-semibold tracking-[0.16em] uppercase shadow-sm">
                    <span class="w-2 h-2 rounded-full bg-coral animate-pulse"></span>
                    <span><?= e($slide['badge']) ?></span>
                  </div>

                  <h1 class="mt-5 font-serif text-[2rem] sm:text-5xl lg:text-[3.35rem] font-bold text-forest leading-[1.15] tracking-tight">
                    <?= e($slide['title']) ?>
                  </h1>

                  <p class="mt-4 text-base sm:text-lg text-forest/75 leading-relaxed max-w-xl">
                    <?= e($slide['desc']) ?>
                  </p>
                </div>
              <?php endforeach; ?>
            </div>

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3.5 pt-1">
              <a href="#katalog" class="inline-flex items-center justify-center gap-2 px-7 py-3.5 rounded-full bg-forest hover:bg-forest/90 text-ivory text-sm sm:text-base font-semibold shadow-soft hover:shadow-float transition-all">
                <span>Jelajahi Katalog</span>
                <i data-lucide="arrow-right" class="w-4 h-4"></i>
              </a>
              <a href="<?= e($waDefaultHref) ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center justify-center gap-2 px-7 py-3.5 rounded-full bg-white/95 hover:bg-sage-soft text-forest border border-sage/40 text-sm sm:text-base font-semibold shadow-sm transition-all">
                <i data-lucide="message-circle" class="w-4 h-4 text-sage-dark"></i>
                <span>Konsultasi via WhatsApp</span>
              </a>
            </div>

            <!-- Kontrol Slider Hero -->
            <div class="flex items-center gap-3 pt-1">
              <button type="button" id="hero-prev-btn" aria-label="Slide sebelumnya" class="w-9 h-9 rounded-full bg-white/90 hover:bg-white border border-sage/30 text-forest shadow-sm flex items-center justify-center transition-all">
                <i data-lucide="chevron-left" class="w-4 h-4"></i>
              </button>
              <div id="hero-dots" class="flex items-center gap-2">
                <?php foreach ($heroSlides as $sIdx => $slide): ?>
                  <button type="button" data-hero-dot="<?= $sIdx ?>" aria-label="Slide <?= $sIdx + 1 ?>" class="hero-dot h-2 rounded-full transition-all <?= $sIdx === 0 ? 'w-7 bg-coral' : 'w-2 bg-forest/25 hover:bg-forest/45' ?>"></button>
                <?php endforeach; ?>
              </div>
              <button type="button" id="hero-next-btn" aria-label="Slide berikutnya" class="w-9 h-9 rounded-full bg-white/90 hover:bg-white border border-sage/30 text-forest shadow-sm flex items-center justify-center transition-all">
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
              </button>
              <span id="hero-slide-label" class="ml-1 text-xs font-semibold text-forest/70 hidden sm:inline"><?= e($heroSlides[0]['label']) ?></span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-5 border-t border-sage/25">
              <div class="flex items-center gap-2.5">
                <span class="w-9 h-9 rounded-full bg-sage-light text-sage-dark flex items-center justify-center shrink-0 shadow-sm"><i data-lucide="flower" class="w-4 h-4"></i></span>
                <span class="text-sm font-medium text-forest">Fresh flowers, every day.</span>
              </div>
              <div class="flex items-center gap-2.5">
                <span class="w-9 h-9 rounded-full bg-blush-light text-coral-dark flex items-center justify-center shrink-0 shadow-sm"><i data-lucide="heart" class="w-4 h-4"></i></span>
                <span class="text-sm font-medium text-forest">Dibuat dengan sepenuh hati.</span>
              </div>
              <div class="flex items-center gap-2.5">
                <span class="w-9 h-9 rounded-full bg-butter-light text-forest flex items-center justify-center shrink-0 shadow-sm"><i data-lucide="truck" class="w-4 h-4"></i></span>
                <span class="text-sm font-medium text-forest">Pengiriman aman &amp; tepat waktu.</span>
              </div>
            </div>
          </div>

          <!-- Kolom Kanan: Slider Foto Bouquet Interaktif -->
          <div class="lg:col-span-6 min-w-0 relative">
            <div class="relative mx-auto max-w-lg lg:max-w-none">
              <div class="relative rounded-[2rem] overflow-hidden shadow-float border-4 border-white bg-sage-soft aspect-[4/5] sm:aspect-[5/5] lg:w-[86%] ml-auto">
                <?php foreach ($heroSlides as $sIdx => $slide): ?>
                  <img src="<?= e($slide['card']) ?>" alt="<?= e($slide['label']) ?> dari <?= e($shop['brand_name']) ?>" class="hero-card-slide absolute inset-0 w-full h-full object-cover transition-all duration-700 <?= $sIdx === 0 ? 'opacity-100 scale-100' : 'opacity-0 scale-105' ?>" data-hero-card="<?= $sIdx ?>" />
                <?php endforeach; ?>
                <div class="absolute inset-x-0 bottom-0 h-24 bg-gradient-to-t from-forest/40 to-transparent pointer-events-none"></div>
              </div>
              <div class="hidden sm:block absolute -bottom-6 left-0 w-44 md:w-52 rounded-3xl overflow-hidden shadow-float border-4 border-white bg-blush-light aspect-[4/5]">
                <?php foreach ($heroSlides as $sIdx => $slide): ?>
                  <img src="<?= e($slide['mini']) ?>" alt="Detail <?= e($slide['label']) ?>" class="hero-mini-slide absolute inset-0 w-full h-full object-cover transition-opacity duration-700 <?= $sIdx === 0 ? 'opacity-100' : 'opacity-0' ?>" data-hero-mini="<?= $sIdx ?>" />
                <?php endforeach; ?>
              </div>
              <div class="absolute top-4 left-3 sm:top-6 sm:left-0 lg:-left-2 bg-white/95 backdrop-blur-sm px-3 py-2 sm:px-4 sm:py-3 rounded-2xl shadow-card border border-blush/50 flex items-center gap-2.5 sm:gap-3">
                <span class="w-8 h-8 sm:w-9 sm:h-9 rounded-full bg-blush-light text-coral-dark flex items-center justify-center shrink-0"><i data-lucide="heart" class="w-4 h-4 fill-coral/30"></i></span>
                <div class="leading-tight">
                  <p class="text-[11px] sm:text-xs font-semibold text-forest">Made with Love</p>
                  <p class="text-[10px] sm:text-[11px] text-muted">Handcrafted by Florist</p>
                </div>
              </div>
              <?php if (!empty($orders['free_greeting_card'])): ?>
              <div class="absolute bottom-4 right-3 sm:-bottom-4 sm:right-6 bg-white/95 backdrop-blur-sm px-3 py-2 sm:px-4 sm:py-3 rounded-2xl shadow-card border border-sage/30 flex items-center gap-2.5 sm:gap-3">
                <span class="w-8 h-8 sm:w-9 sm:h-9 rounded-full bg-sage-light text-sage-dark flex items-center justify-center shrink-0"><i data-lucide="gift" class="w-4 h-4"></i></span>
                <div class="leading-tight">
                  <p class="text-[11px] sm:text-xs font-semibold text-forest">Gratis Kartu Ucapan</p>
                  <p class="text-[10px] sm:text-[11px] text-muted">Setiap Pemesanan</p>
                </div>
              </div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- E. KATALOG PRODUK UNGGULAN (DINAMIS DARI ADMIN) -->
    <section id="katalog" class="py-16 sm:py-24 bg-ivory">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-10 reveal">
          <div class="max-w-xl">
            <span class="text-xs font-semibold uppercase tracking-[0.18em] text-coral-dark">Katalog Unggulan</span>
            <h2 class="mt-2 font-serif text-3xl sm:text-4xl font-semibold text-forest">Favorit yang Selalu Berkesan</h2>
            <p class="mt-2.5 text-muted text-base">Daftar produk dan harga diperbarui langsung dari panel admin kami.</p>
          </div>

          <div id="catalog-filters" class="flex flex-nowrap overflow-x-auto no-scrollbar pb-1 sm:pb-0 sm:flex-wrap gap-2">
            <button type="button" data-filter="all" class="filter-btn shrink-0 px-4 py-2 rounded-full text-xs sm:text-sm font-medium bg-forest text-ivory transition-colors">Semua</button>
            <?php foreach ($categories as $cat): ?>
              <button type="button" data-filter="<?= e($cat) ?>" class="filter-btn shrink-0 px-4 py-2 rounded-full text-xs sm:text-sm font-medium bg-white text-forest border border-sage/25 hover:bg-sage-soft transition-colors"><?= e($cat) ?></button>
            <?php endforeach; ?>
          </div>
        </div>

        <div id="catalog-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 sm:gap-7"></div>

        <!-- Pagination Katalog -->
        <div id="catalog-pagination-wrap" class="mt-10 flex flex-col sm:flex-row items-center justify-between gap-4 pt-6 border-t border-sage/15">
          <p id="catalog-pagination-info" class="text-xs sm:text-sm text-muted"></p>
          <div id="catalog-pagination" class="flex flex-wrap items-center justify-center gap-1.5"></div>
        </div>
      </div>
    </section>

    <!-- M. KONTAK & LOKASI (DINAMIS DARI ADMIN) -->
    <section id="kontak" class="py-16 sm:py-24 bg-sage-soft border-t border-sage/15">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-2xl mx-auto mb-12 reveal">
          <span class="text-xs font-semibold uppercase tracking-[0.18em] text-sage-dark">Hubungi Kami</span>
          <h2 class="mt-2 font-serif text-3xl sm:text-4xl font-semibold text-forest">Kami Siap Membantu Momen Spesialmu</h2>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-start">
          <div class="lg:col-span-6 min-w-0 space-y-6 reveal">
            <div class="bg-white rounded-3xl p-5 sm:p-8 border border-sage/20 shadow-card space-y-5">
              <h3 class="font-serif text-2xl font-semibold text-forest">Informasi Toko</h3>
              <div class="space-y-4 text-sm">
                <div class="flex items-start gap-3.5 min-w-0">
                  <span class="w-10 h-10 rounded-2xl bg-sage-light text-sage-dark flex items-center justify-center shrink-0"><i data-lucide="phone" class="w-4 h-4"></i></span>
                  <div class="min-w-0"><p class="text-xs text-muted">WhatsApp</p><p class="font-semibold text-forest break-words"><?= e($shop['whatsapp_display']) ?></p></div>
                </div>
                <div class="flex items-start gap-3.5 min-w-0">
                  <span class="w-10 h-10 rounded-2xl bg-blush-light text-coral-dark flex items-center justify-center shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4" aria-hidden="true">
                      <rect width="20" height="20" x="2" y="2" rx="5" ry="5"></rect>
                      <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"></path>
                      <line x1="17.5" x2="17.51" y1="6.5" y2="6.5"></line>
                    </svg>
                  </span>
                  <div class="min-w-0"><p class="text-xs text-muted">Instagram</p><a href="<?= e($shop['instagram_url']) ?>" target="_blank" rel="noopener noreferrer" class="font-semibold text-forest hover:text-coral-dark break-all"><?= e($shop['instagram']) ?></a></div>
                </div>
                <?php if (!empty($shop['tiktok']) || !empty($shop['tiktok_url'])): ?>
                <div class="flex items-start gap-3.5 min-w-0">
                  <span class="w-10 h-10 rounded-2xl bg-sage-light text-forest flex items-center justify-center shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-4 h-4" aria-hidden="true">
                      <path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-5.2 1.74 2.89 2.89 0 0 1 2.31-4.64 2.93 2.93 0 0 1 .88.13V9.4a6.84 6.84 0 0 0-1-.05A6.33 6.33 0 0 0 5 20.1a6.34 6.34 0 0 0 10.86-4.43v-7a8.16 8.16 0 0 0 4.77 1.52v-3.4a4.85 4.85 0 0 1-1-.1z"/>
                    </svg>
                  </span>
                  <div class="min-w-0"><p class="text-xs text-muted">TikTok</p><a href="<?= e($shop['tiktok_url'] ?? 'https://tiktok.com') ?>" target="_blank" rel="noopener noreferrer" class="font-semibold text-forest hover:text-sage-dark break-all"><?= e($shop['tiktok'] ?? '@flouricia.id') ?></a></div>
                </div>
                <?php endif; ?>
                <div class="flex items-start gap-3.5 min-w-0">
                  <span class="w-10 h-10 rounded-2xl bg-butter-light text-forest flex items-center justify-center shrink-0"><i data-lucide="mail" class="w-4 h-4"></i></span>
                  <div class="min-w-0"><p class="text-xs text-muted">Email</p><a href="mailto:<?= e($shop['email']) ?>" class="font-semibold text-forest hover:text-sage-dark break-all"><?= e($shop['email']) ?></a></div>
                </div>
                <div class="flex items-start gap-3.5 min-w-0">
                  <span class="w-10 h-10 rounded-2xl bg-sage-light text-sage-dark flex items-center justify-center shrink-0"><i data-lucide="map-pin" class="w-4 h-4"></i></span>
                  <div class="min-w-0"><p class="text-xs text-muted">Alamat Toko</p><p class="font-semibold text-forest break-words"><?= e($shop['address']) ?></p></div>
                </div>
                <div class="flex items-start gap-3.5 min-w-0">
                  <span class="w-10 h-10 rounded-2xl bg-blush-light text-coral-dark flex items-center justify-center shrink-0"><i data-lucide="clock" class="w-4 h-4"></i></span>
                  <div class="min-w-0"><p class="text-xs text-muted">Jam Operasional</p><p class="font-semibold text-forest break-words"><?= e($shop['operating_hours']) ?></p></div>
                </div>
              </div>
            </div>

            <?php if (!empty($shop['maps_embed_url'])): ?>
            <div class="rounded-3xl overflow-hidden border border-sage/20 shadow-card bg-white h-56 sm:h-60">
              <iframe title="Peta Lokasi <?= e($shop['brand_name']) ?>" src="<?= e($shop['maps_embed_url']) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" class="w-full h-full border-0"></iframe>
            </div>
            <?php endif; ?>
          </div>

          <div class="lg:col-span-6 min-w-0 reveal">
            <div class="bg-white rounded-3xl p-5 sm:p-9 border border-sage/20 shadow-card">
              <h3 class="font-serif text-2xl font-semibold text-forest">Kirim Pesan Cepat</h3>
              <p class="mt-1.5 text-sm text-muted">Isi form berikut untuk menyiapkan detail pertanyaan atau pesanan Anda ke WhatsApp.</p>

              <form id="contact-form" class="mt-6 space-y-5" novalidate>
                <div>
                  <label for="contact-name" class="block text-sm font-medium text-forest mb-1.5">Nama Lengkap <span class="text-coral-dark">*</span></label>
                  <input id="contact-name" type="text" required placeholder="Contoh: Dinda Maharani" class="w-full px-4 py-3 rounded-2xl border border-sage/30 bg-ivory text-sm" />
                  <p id="error-name" class="mt-1.5 text-xs text-coral-dark hidden"></p>
                </div>
                <div>
                  <label for="contact-info" class="block text-sm font-medium text-forest mb-1.5">Nomor WhatsApp / Email <span class="text-coral-dark">*</span></label>
                  <input id="contact-info" type="text" required placeholder="Contoh: 0812xxxx atau email@domain.com" class="w-full px-4 py-3 rounded-2xl border border-sage/30 bg-ivory text-sm" />
                  <p id="error-info" class="mt-1.5 text-xs text-coral-dark hidden"></p>
                </div>
                <div>
                  <label for="contact-message" class="block text-sm font-medium text-forest mb-1.5">Pesan / Detail Rangkaian <span class="text-coral-dark">*</span></label>
                  <textarea id="contact-message" rows="4" required placeholder="Ceritakan momen, jenis bunga, warna, atau tanggal pengiriman..." class="w-full px-4 py-3 rounded-2xl border border-sage/30 bg-ivory text-sm resize-y"></textarea>
                  <p id="error-message" class="mt-1.5 text-xs text-coral-dark hidden"></p>
                </div>
                <button id="contact-submit-btn" type="submit" class="w-full inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-full bg-coral hover:bg-coral-dark text-white text-sm font-semibold shadow-sm transition-colors">
                  <i data-lucide="send" class="w-4 h-4"></i>
                  <span>Kirim Pesan</span>
                </button>
              </form>

              <div id="form-feedback" class="hidden mt-5 p-4 rounded-2xl bg-sage-light border border-sage/30 text-sm text-forest space-y-3" role="status">
                <p id="form-feedback-title" class="font-semibold">Pesan Anda berhasil terkirim ke tim kami!</p>
                <a id="form-wa-link" href="#" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-forest text-ivory text-xs font-semibold">
                  <i data-lucide="message-circle" class="w-4 h-4"></i>
                  <span>Lanjutkan Chat di WhatsApp</span>
                </a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
  </main>

  <!-- N. FOOTER -->
  <footer class="bg-forest text-ivory/85 pt-16 pb-28 lg:pb-10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-10 pb-12 border-b border-white/10">
        <div class="space-y-4">
          <a href="#home" class="inline-flex items-center gap-2.5">
            <span class="w-10 h-10 rounded-2xl bg-sage/20 border border-sage/40 flex items-center justify-center text-butter"><i data-lucide="flower-2" class="w-5 h-5"></i></span>
            <span class="font-serif text-xl font-semibold text-white"><?= e($shop['brand_name']) ?></span>
          </a>
          <p class="text-sm text-ivory/70 leading-relaxed">Boutique florist yang merangkai bunga segar berkualitas dengan sepenuh hati untuk setiap momen spesial Anda.</p>
          <div class="flex items-center gap-2.5 pt-1">
            <a href="<?= e($shop['instagram_url']) ?>" target="_blank" rel="noopener noreferrer" aria-label="Instagram <?= e($shop['brand_name']) ?>" class="w-9 h-9 rounded-full bg-white/10 hover:bg-coral text-white flex items-center justify-center transition-colors">
              <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4" aria-hidden="true"><rect width="20" height="20" x="2" y="2" rx="5" ry="5"></rect><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"></path><line x1="17.5" x2="17.51" y1="6.5" y2="6.5"></line></svg>
            </a>
            <?php if (!empty($shop['tiktok_url'])): ?>
            <a href="<?= e($shop['tiktok_url']) ?>" target="_blank" rel="noopener noreferrer" aria-label="TikTok <?= e($shop['brand_name']) ?>" class="w-9 h-9 rounded-full bg-white/10 hover:bg-sage text-white flex items-center justify-center transition-colors">
              <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-4 h-4" aria-hidden="true"><path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-5.2 1.74 2.89 2.89 0 0 1 2.31-4.64 2.93 2.93 0 0 1 .88.13V9.4a6.84 6.84 0 0 0-1-.05A6.33 6.33 0 0 0 5 20.1a6.34 6.34 0 0 0 10.86-4.43v-7a8.16 8.16 0 0 0 4.77 1.52v-3.4a4.85 4.85 0 0 1-1-.1z"/></svg>
            </a>
            <?php endif; ?>
          </div>
        </div>

        <div>
          <h3 class="font-serif text-lg font-semibold text-white mb-4">Navigasi Cepat</h3>
          <ul class="space-y-2.5 text-sm text-ivory/75">
            <li><a href="#home" class="hover:text-butter">Home</a></li>
            <li><a href="#katalog" class="hover:text-butter">Katalog Produk</a></li>
            <li><a href="#kontak" class="hover:text-butter">Kontak</a></li>
          </ul>
        </div>

        <div>
          <h3 class="font-serif text-lg font-semibold text-white mb-4">Kategori Produk</h3>
          <ul class="space-y-2.5 text-sm text-ivory/75">
            <?php foreach ($categories as $cat): ?>
              <li><a href="#katalog" data-filter-target="<?= e($cat) ?>" class="category-jump hover:text-butter"><?= e($cat) ?></a></li>
            <?php endforeach; ?>
          </ul>
        </div>

        <div>
          <h3 class="font-serif text-lg font-semibold text-white mb-4">Kontak</h3>
          <ul class="space-y-3 text-sm text-ivory/75">
            <li class="flex items-start gap-2.5"><i data-lucide="phone" class="w-4 h-4 text-sage mt-0.5 shrink-0"></i><span><?= e($shop['whatsapp_display']) ?></span></li>
            <li class="flex items-start gap-2.5"><i data-lucide="mail" class="w-4 h-4 text-sage mt-0.5 shrink-0"></i><span><?= e($shop['email']) ?></span></li>
            <li class="flex items-start gap-2.5"><i data-lucide="map-pin" class="w-4 h-4 text-sage mt-0.5 shrink-0"></i><span><?= e($shop['address']) ?></span></li>
          </ul>
        </div>
      </div>

      <div class="pt-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-ivory/60">
        <p>&copy; 2026 <?= e($shop['brand_name']) ?>. Made with love for every special moment.</p>
        <a href="admin/login.php" class="inline-flex items-center gap-1.5 text-ivory/65 hover:text-butter transition-colors">
          <i data-lucide="lock" class="w-3.5 h-3.5"></i>
          <span>Panel Admin</span>
        </a>
      </div>
    </div>
  </footer>

  <!-- ===================================================================== -->
  <!-- FLOATING BOTTOM NAVIGATION BAR (KHUSUS MOBILE & TABLET)               -->
  <!-- ===================================================================== -->
  <nav
    id="mobile-bottom-nav"
    aria-label="Navigasi Bawah Mobile"
    class="lg:hidden fixed bottom-3 left-1/2 -translate-x-1/2 z-40 w-[calc(100%-1.5rem)] max-w-md bg-white/95 backdrop-blur-md border border-sage/25 rounded-3xl shadow-float px-2 py-1.5"
  >
    <div class="grid grid-cols-5 items-center text-center">
      <a href="#home" data-bottom-target="home" class="bottom-nav-link flex flex-col items-center justify-center py-1.5 rounded-2xl text-sage-dark font-semibold transition-colors">
        <i data-lucide="home" class="w-5 h-5"></i>
        <span class="text-[10px] mt-0.5 leading-none">Home</span>
      </a>

      <a href="#katalog" data-bottom-target="katalog" class="bottom-nav-link flex flex-col items-center justify-center py-1.5 rounded-2xl text-muted hover:text-forest font-medium transition-colors">
        <i data-lucide="flower-2" class="w-5 h-5"></i>
        <span class="text-[10px] mt-0.5 leading-none">Katalog</span>
      </a>

      <!-- Center Floating Action Button (WhatsApp Order) -->
      <a href="<?= e($waDefaultHref) ?>" target="_blank" rel="noopener noreferrer" class="flex flex-col items-center justify-center -mt-6 group">
        <span class="w-12 h-12 rounded-2xl bg-coral group-hover:bg-coral-dark text-white shadow-float border-4 border-ivory flex items-center justify-center transition-transform group-active:scale-95">
          <i data-lucide="message-circle" class="w-5 h-5"></i>
        </span>
        <span class="text-[10px] font-semibold text-coral-dark mt-1 leading-none">Pesan</span>
      </a>

      <a href="#kontak" data-bottom-target="kontak" class="bottom-nav-link flex flex-col items-center justify-center py-1.5 rounded-2xl text-muted hover:text-forest font-medium transition-colors">
        <i data-lucide="map-pin" class="w-5 h-5"></i>
        <span class="text-[10px] mt-0.5 leading-none">Kontak</span>
      </a>

      <a href="admin/login.php" class="flex flex-col items-center justify-center py-1.5 rounded-2xl text-muted hover:text-forest font-medium transition-colors">
        <i data-lucide="user" class="w-5 h-5"></i>
        <span class="text-[10px] mt-0.5 leading-none">Login</span>
      </a>
    </div>
  </nav>

  <!-- BACK TO TOP BUTTON (Di atas floating bottom nav pada mobile) -->
  <button
    id="back-to-top"
    type="button"
    aria-label="Kembali ke atas"
    class="fixed bottom-24 right-4 lg:bottom-6 lg:right-6 z-40 w-11 h-11 rounded-full bg-forest hover:bg-sage-dark text-ivory shadow-float flex items-center justify-center opacity-0 pointer-events-none translate-y-3 transition-all duration-300"
  >
    <i data-lucide="arrow-up" class="w-5 h-5"></i>
  </button>

  <!-- MODAL PEMESANAN PRODUK + PERHITUNGAN BIAYA JARAK PP (UPAH TRIP + BBM) -->
  <div id="product-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-3 sm:p-4 bg-forest/65 backdrop-blur-sm" role="dialog" aria-modal="true">
    <div class="relative w-full max-w-4xl bg-ivory rounded-3xl overflow-hidden shadow-float border border-sage/20 max-h-[94vh] flex flex-col">
      <!-- Header Modal -->
      <div class="px-6 py-4 bg-white border-b border-sage/15 flex items-center justify-between gap-4 shrink-0">
        <div>
          <span id="modal-category" class="inline-block px-3 py-0.5 rounded-full bg-sage-light text-sage-dark text-[11px] font-semibold"></span>
          <h3 id="modal-title" class="font-serif text-xl sm:text-2xl font-semibold text-forest leading-tight mt-0.5"></h3>
        </div>
        <button id="close-product-modal" type="button" aria-label="Tutup" class="w-9 h-9 rounded-full bg-sage-soft hover:bg-sage-light text-forest flex items-center justify-center transition-colors shrink-0">
          <i data-lucide="x" class="w-5 h-5"></i>
        </button>
      </div>

      <!-- Body Modal (Scrollable) -->
      <div class="p-4 sm:p-6 overflow-y-auto grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-6">
        <!-- Kiri: Info Produk, Qty & Catatan -->
        <div class="lg:col-span-5 min-w-0 space-y-4">
          <div class="space-y-2">
            <div id="modal-slider-wrap" class="relative rounded-2xl overflow-hidden bg-sage-soft aspect-[4/3] border border-sage/15 group">
              <div id="modal-slider-track" class="flex h-full transition-transform duration-300 ease-out"></div>
              <button type="button" id="modal-slider-prev" aria-label="Foto sebelumnya" class="hidden absolute left-2.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-white/90 hover:bg-white text-forest shadow-md items-center justify-center transition-all">
                <i data-lucide="chevron-left" class="w-4 h-4"></i>
              </button>
              <button type="button" id="modal-slider-next" aria-label="Foto berikutnya" class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-white/90 hover:bg-white text-forest shadow-md items-center justify-center transition-all">
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
              </button>
              <button type="button" id="modal-zoom-btn" aria-label="Perbesar foto" title="Perbesar foto" class="absolute top-2.5 right-2.5 w-8 h-8 rounded-full bg-white/90 hover:bg-white text-forest shadow flex items-center justify-center transition-all">
                <i data-lucide="maximize-2" class="w-4 h-4"></i>
              </button>
              <span id="modal-slider-counter" class="hidden absolute bottom-2.5 right-2.5 px-2.5 py-0.5 rounded-full bg-forest/75 text-white text-[11px] font-semibold">1 / 1</span>
            </div>
            <div id="modal-slider-thumbs" class="hidden flex items-center gap-2 overflow-x-auto pb-1"></div>
          </div>

          <div class="flex items-center justify-between gap-3">
            <div>
              <p class="text-xs text-muted">Harga Satuan</p>
              <div id="modal-discount-wrap" class="hidden items-center gap-1.5 mt-0.5">
                <span id="modal-original-price" class="text-xs text-muted line-through"></span>
                <span id="modal-discount-badge" class="px-2 py-0.5 rounded-full bg-blush-light text-coral-dark text-[10px] font-bold"></span>
              </div>
              <p id="modal-price" class="font-serif text-2xl font-bold text-coral-dark"></p>
            </div>
            <!-- Qty Selector -->
            <div class="flex items-center gap-2 bg-white border border-sage/25 rounded-full p-1">
              <button type="button" id="modal-qty-minus" class="w-8 h-8 rounded-full bg-sage-soft hover:bg-sage-light text-forest font-bold flex items-center justify-center">−</button>
              <input id="modal-qty" type="number" min="1" max="50" value="1" class="w-10 text-center text-sm font-bold text-forest bg-transparent focus:outline-none" />
              <button type="button" id="modal-qty-plus" class="w-8 h-8 rounded-full bg-sage-soft hover:bg-sage-light text-forest font-bold flex items-center justify-center">+</button>
            </div>
          </div>

          <p id="modal-description" class="text-xs sm:text-sm text-muted leading-relaxed"></p>

          <p id="modal-car-note" class="hidden text-xs px-3.5 py-2 rounded-xl bg-blush-light text-coral-dark font-medium">
            Produk ini memerlukan armada mobil khusus.
          </p>

          <div>
            <label for="modal-note" class="block text-xs font-semibold text-forest mb-1.5">Catatan / Isi Kartu Ucapan (Opsional)</label>
            <textarea id="modal-note" rows="2" placeholder="Contoh: Selamat ulang tahun Ibu, dari Dinda..." class="w-full px-3.5 py-2.5 rounded-2xl border border-sage/30 bg-white text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-sage"></textarea>
          </div>
        </div>

        <!-- Kanan: Lokasi Tujuan & Rincian Biaya Jarak PP -->
        <div class="lg:col-span-7 min-w-0 space-y-4">
          <!-- Metode Pengiriman -->
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
            <button type="button" id="mode-delivery-btn" class="px-3.5 py-2.5 rounded-2xl border-2 border-sage bg-sage-light text-forest text-xs sm:text-sm font-semibold flex items-center justify-center gap-2 transition-colors">
              <i data-lucide="truck" class="w-4 h-4 text-sage-dark"></i>
              <span>Kirim Kurir (Jarak PP)</span>
            </button>
            <button type="button" id="mode-pickup-btn" class="px-3.5 py-2.5 rounded-2xl border-2 border-sage/20 bg-white text-muted text-xs sm:text-sm font-semibold flex items-center justify-center gap-2 transition-colors <?= empty($shipping['pickup_enabled']) ? 'hidden' : '' ?>">
              <i data-lucide="store" class="w-4 h-4"></i>
              <span>Ambil Sendiri di Kantor</span>
            </button>
          </div>

          <!-- Info Ambil Sendiri di Kantor -->
          <div id="modal-pickup-panel" class="hidden p-4 rounded-2xl bg-sage-soft border border-sage/25 text-xs sm:text-sm space-y-1.5">
            <p class="font-semibold text-forest flex items-center gap-2">
              <i data-lucide="store" class="w-4 h-4 text-sage-dark"></i>
              <span><?= e((string) ($shop['workshop_name'] ?? 'Kantor ' . $shop['brand_name'])) ?></span>
            </p>
            <p class="text-muted"><?= e((string) ($shop['address'] ?? '')) ?></p>
            <p class="text-[11px] text-sage-dark font-medium">Jam operasional: <?= e((string) ($shop['operating_hours'] ?? 'Senin–Sabtu, 08.00–17.00')) ?> • Biaya Kirim: Rp0 (Gratis)</p>
          </div>

          <!-- Panel Kirim Kurir -->
          <div id="modal-delivery-panel" class="space-y-3">
            <div class="relative">
              <div class="flex gap-2">
                <div class="relative flex-1">
                  <input id="modal-address-search" type="text" autocomplete="off" placeholder="Ketik alamat tujuan (muncul saran otomatis)..." class="w-full px-3.5 py-2.5 rounded-xl border border-sage/30 bg-white text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-sage" />
                </div>
                <button type="button" id="modal-search-btn" class="px-3.5 py-2.5 rounded-xl bg-forest hover:bg-forest/90 text-ivory text-xs font-semibold shrink-0">Cari</button>
                <button type="button" id="modal-gps-btn" title="Gunakan Lokasi Saya" class="px-3 py-2.5 rounded-xl bg-white border border-sage/30 hover:bg-sage-soft text-forest shrink-0">
                  <i data-lucide="locate-fixed" class="w-4 h-4 text-sage-dark"></i>
                </button>
              </div>
              <!-- Dropdown Suggestion Alamat -->
              <div id="modal-address-suggestions" class="hidden absolute left-0 right-0 mt-1.5 bg-white rounded-2xl border border-sage/30 shadow-float z-30 max-h-52 overflow-y-auto divide-y divide-sage/10"></div>
            </div>

            <!-- Peta Mini Interaktif -->
            <div id="order-map" class="w-full h-36 sm:h-44 rounded-2xl border border-sage/25 z-10"></div>
            <p class="text-[11px] text-muted flex flex-wrap items-center justify-between gap-1.5">
              <span>Klik peta atau geser pin merah untuk titik tujuan.</span>
              <span id="modal-distance-badge" class="font-semibold text-sage-dark">Jarak PP: 10 km</span>
            </p>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>
                <label for="modal-address-detail" class="block text-[11px] font-semibold text-forest mb-1">Detail Alamat Penerima</label>
                <input id="modal-address-detail" type="text" placeholder="Nama jalan, nomor rumah, patokan..." class="w-full px-3.5 py-2 rounded-xl border border-sage/30 bg-white text-xs focus:outline-none focus:ring-2 focus:ring-sage" />
              </div>
              <div>
                <label for="modal-distance-pp-input" class="block text-[11px] font-semibold text-forest mb-1">Jarak PP (km) — Otomatis dari Peta</label>
                <input id="modal-distance-pp-input" type="text" readonly tabindex="-1" value="10" class="w-full px-3.5 py-2 rounded-xl border border-sage/25 bg-cream/70 text-xs font-semibold text-forest/80 cursor-not-allowed select-none focus:outline-none" />
              </div>
            </div>
          </div>

          <!-- Box Harga Produk + Ongkos Kirim + Estimasi Total Bayar -->
          <div class="p-4 rounded-2xl bg-white border border-sage/25 space-y-2 text-xs sm:text-sm">
            <div class="flex items-center justify-between">
              <span class="text-muted">Harga Produk (<span id="modal-summary-qty">1</span>x)</span>
              <span id="modal-summary-subtotal" class="font-semibold text-forest">Rp0</span>
            </div>
            <div class="flex items-center justify-between">
              <span class="text-muted">Ongkos Kirim <span id="modal-zone-pill" class="inline-block ml-1 px-2 py-0.5 rounded-full bg-sage-light text-sage-dark text-[10px] font-semibold">1–15 km</span></span>
              <span id="modal-summary-ongkir" class="font-semibold text-sage-dark">Rp0</span>
            </div>
            <p id="modal-shipping-error" class="hidden text-xs text-coral-dark font-medium pt-1"></p>
            <div class="pt-2.5 border-t border-sage/20 flex items-baseline justify-between gap-3">
              <span class="font-bold text-forest">Estimasi Total Bayar</span>
              <span id="modal-summary-grandtotal" class="font-serif text-xl sm:text-2xl font-bold text-coral-dark">Rp0</span>
            </div>
          </div>

          <a id="modal-wa-btn" href="#" target="_blank" rel="noopener noreferrer" class="w-full inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-full bg-coral hover:bg-coral-dark text-white text-sm font-semibold shadow-sm hover:shadow-md transition-all">
            <i data-lucide="message-circle" class="w-4 h-4"></i>
            <span>Pesan Sekarang via WhatsApp</span>
          </a>
        </div>
      </div>
    </div>
  </div>

  <!-- MODAL PREVIEW GAMBAR PRODUK (CARD MODAL) -->
  <div id="image-preview-modal" class="fixed inset-0 z-[60] hidden items-center justify-center bg-forest/65 backdrop-blur-sm p-3 sm:p-6">
    <div class="bg-ivory rounded-3xl w-full max-w-2xl max-h-[90vh] shadow-2xl border border-sage/20 overflow-hidden flex flex-col">
      <!-- Header Card Modal -->
      <div class="px-5 py-3.5 bg-white border-b border-sage/15 flex items-center justify-between gap-3 shrink-0">
        <div class="min-w-0">
          <h4 id="preview-modal-title" class="font-serif text-base sm:text-xl font-semibold text-forest truncate"></h4>
          <p id="preview-modal-counter" class="text-xs text-muted"></p>
        </div>
        <button id="close-image-preview" type="button" aria-label="Tutup preview" class="w-9 h-9 rounded-full bg-sage-soft hover:bg-sage-light text-forest flex items-center justify-center transition-colors shrink-0">
          <i data-lucide="x" class="w-5 h-5"></i>
        </button>
      </div>

      <!-- Area Gambar Utama -->
      <div id="preview-modal-stage" class="relative p-3 sm:p-5 bg-sage-soft/40 flex items-center justify-center min-h-[260px] sm:min-h-[360px] overflow-hidden">
        <img id="preview-modal-img" src="" alt="Preview Foto Produk" class="max-h-[58vh] w-auto max-w-full object-contain rounded-2xl shadow-sm select-none" />
        <button type="button" id="preview-modal-prev" aria-label="Foto sebelumnya" class="hidden absolute left-4 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full bg-white/95 hover:bg-white text-forest shadow-md items-center justify-center transition-all">
          <i data-lucide="chevron-left" class="w-5 h-5"></i>
        </button>
        <button type="button" id="preview-modal-next" aria-label="Foto berikutnya" class="hidden absolute right-4 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full bg-white/95 hover:bg-white text-forest shadow-md items-center justify-center transition-all">
          <i data-lucide="chevron-right" class="w-5 h-5"></i>
        </button>
      </div>

      <!-- Thumbnail Strip -->
      <div id="preview-modal-thumbs" class="hidden items-center justify-center gap-2 overflow-x-auto px-4 py-3 bg-white border-t border-sage/15 shrink-0"></div>
    </div>
  </div>

  <script>
    const BUSINESS_CONFIG = {
      brandName: <?= json_encode((string) $shop['brand_name']) ?>,
      workshopName: <?= json_encode((string) ($shop['workshop_name'] ?? 'Workshop ' . $shop['brand_name'])) ?>,
      whatsappNumber: <?= json_encode((string) $shop['whatsapp']) ?>,
      storeLat: <?= json_encode((float) ($shop['store_lat'] ?? -6.200000)) ?>,
      storeLng: <?= json_encode((float) ($shop['store_lng'] ?? 106.816666)) ?>,
      waOrderTemplate: <?= json_encode((string) ($orders['wa_order_template'] ?? get_default_store_data()['order_settings']['wa_order_template'])) ?>,
    };
    const PRODUCTS = <?= $productsJson ?>;
    const SHIPPING_CONFIG = <?= $shippingJson ?>;

    function createWhatsAppUrl(message) {
      return `https://wa.me/${BUSINESS_CONFIG.whatsappNumber}?text=${encodeURIComponent(message)}`;
    }

    function formatRupiah(num) {
      return 'Rp' + Number(num || 0).toLocaleString('id-ID');
    }

    // =========================================================================
    // KATALOG DINAMIS + PAGINATION
    // =========================================================================
    let activeCategory = 'all';
    let catalogPage = 1;
    const CATALOG_PER_PAGE = 6;
    const catalogGrid = document.getElementById('catalog-grid');
    const catalogPaginationWrap = document.getElementById('catalog-pagination-wrap');
    const catalogPaginationInfo = document.getElementById('catalog-pagination-info');
    const catalogPagination = document.getElementById('catalog-pagination');

    function renderCatalog(scrollToSection = false) {
      let filtered = PRODUCTS.filter((item) => activeCategory === 'all' ? true : item.category === activeCategory);
      if (activeCategory === 'all') {
        filtered = [...filtered].sort((a, b) => Number(b.featured) - Number(a.featured));
      }

      const total = filtered.length;
      const totalPages = Math.max(1, Math.ceil(total / CATALOG_PER_PAGE));
      if (catalogPage > totalPages) catalogPage = totalPages;
      if (catalogPage < 1) catalogPage = 1;

      const startIdx = (catalogPage - 1) * CATALOG_PER_PAGE;
      const pageItems = filtered.slice(startIdx, startIdx + CATALOG_PER_PAGE);

      if (pageItems.length === 0) {
        catalogGrid.innerHTML = `
          <div class="col-span-full py-12 text-center bg-white rounded-3xl border border-sage/15 text-muted text-sm">
            Belum ada produk pada kategori ini.
          </div>
        `;
      } else {
        catalogGrid.innerHTML = pageItems.map((product) => {
          const imgs = Array.isArray(product.images) && product.images.length ? product.images : [product.image];
          const hasMulti = imgs.length > 1;
          return `
            <article class="group bg-white rounded-3xl overflow-hidden border border-sage/15 shadow-card hover:shadow-float transition-all duration-300 flex flex-col">
              <div class="relative aspect-[4/3] overflow-hidden bg-sage-soft card-slider" data-product-id="${product.id}" data-slide="0" data-total="${imgs.length}">
                <div class="card-slider-track flex h-full transition-transform duration-300 ease-out">
                  ${imgs.map((imgSrc, idx) => `<img src="${imgSrc}" alt="${product.name} (${idx + 1})" loading="lazy" class="card-preview-trigger w-full h-full object-cover shrink-0 cursor-zoom-in" />`).join('')}
                </div>
                ${product.badge ? `<span class="absolute top-3.5 left-3.5 px-3 py-1 rounded-full text-[11px] font-bold shadow-sm ${product.badgeStyle}">${product.badge}</span>` : ''}
                ${product.discountPercent > 0 ? `<span class="absolute top-3.5 right-3.5 px-2.5 py-1 rounded-full text-[11px] font-bold shadow-sm bg-coral text-white">-${product.discountPercent}%</span>` : ''}
                ${hasMulti ? `
                  <button type="button" data-dir="-1" aria-label="Foto sebelumnya" class="card-slide-btn absolute left-2.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-white/90 hover:bg-white text-forest shadow flex items-center justify-center opacity-90 sm:opacity-0 sm:group-hover:opacity-100 transition-opacity">
                    <i data-lucide="chevron-left" class="w-4 h-4"></i>
                  </button>
                  <button type="button" data-dir="1" aria-label="Foto berikutnya" class="card-slide-btn absolute right-2.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-white/90 hover:bg-white text-forest shadow flex items-center justify-center opacity-90 sm:opacity-0 sm:group-hover:opacity-100 transition-opacity">
                    <i data-lucide="chevron-right" class="w-4 h-4"></i>
                  </button>
                  <div class="absolute bottom-2.5 inset-x-0 flex items-center justify-center gap-1.5 pointer-events-auto">
                    ${imgs.map((_, idx) => `<button type="button" data-dot="${idx}" aria-label="Foto ${idx + 1}" class="card-slide-dot h-1.5 rounded-full transition-all ${idx === 0 ? 'w-4 bg-white' : 'w-1.5 bg-white/60'}"></button>`).join('')}
                  </div>
                ` : ''}
              </div>
              <div class="p-6 flex flex-col flex-1">
                <span class="text-xs font-medium text-sage-dark">${product.category}</span>
                <h3 class="mt-1 font-serif text-xl font-semibold text-forest">${product.name}</h3>
                ${product.discountPercent > 0
                  ? `<div class="mt-2 flex flex-wrap items-baseline gap-2">
                       <span class="text-xs sm:text-sm text-muted line-through">${product.originalPriceFormatted}</span>
                       <span class="font-serif text-lg font-bold text-coral-dark">${product.priceFormatted}</span>
                     </div>`
                  : `<p class="mt-2 font-serif text-lg font-bold text-coral-dark">${product.priceFormatted}</p>`}
                <div class="mt-5 pt-4 border-t border-sage/15 flex items-center gap-2.5 mt-auto">
                  <button type="button" data-product-id="${product.id}" class="open-detail-btn flex-1 px-4 py-2.5 rounded-full bg-sage-soft hover:bg-sage-light text-forest text-xs sm:text-sm font-semibold transition-colors">Lihat Detail</button>
                  <button type="button" data-product-id="${product.id}" class="open-detail-btn flex-1 inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-full bg-coral hover:bg-coral-dark text-white text-xs sm:text-sm font-semibold transition-colors">Pesan <i data-lucide="shopping-bag" class="w-3.5 h-3.5"></i></button>
                </div>
              </div>
            </article>
          `;
        }).join('');
      }

      if (total === 0) {
        catalogPaginationWrap.classList.add('hidden');
      } else {
        catalogPaginationWrap.classList.remove('hidden');
        const from = startIdx + 1;
        const to = Math.min(startIdx + CATALOG_PER_PAGE, total);
        catalogPaginationInfo.textContent = `Menampilkan ${from}–${to} dari ${total} produk`;

        if (totalPages <= 1) {
          catalogPagination.innerHTML = '';
        } else {
          const btns = [];
          btns.push(`
            <button type="button" data-cat-page="${catalogPage - 1}" ${catalogPage <= 1 ? 'disabled' : ''} aria-label="Halaman sebelumnya" class="w-9 h-9 rounded-full border border-sage/25 bg-white text-forest flex items-center justify-center text-xs font-semibold transition-colors ${catalogPage <= 1 ? 'opacity-40 cursor-not-allowed' : 'hover:bg-sage-soft'}">
              <i data-lucide="chevron-left" class="w-4 h-4"></i>
            </button>
          `);
          for (let p = 1; p <= totalPages; p++) {
            const active = p === catalogPage;
            btns.push(`
              <button type="button" data-cat-page="${p}" class="w-9 h-9 rounded-full text-xs sm:text-sm font-semibold transition-colors ${active ? 'bg-forest text-ivory shadow-sm' : 'bg-white border border-sage/25 text-forest hover:bg-sage-soft'}">
                ${p}
              </button>
            `);
          }
          btns.push(`
            <button type="button" data-cat-page="${catalogPage + 1}" ${catalogPage >= totalPages ? 'disabled' : ''} aria-label="Halaman berikutnya" class="w-9 h-9 rounded-full border border-sage/25 bg-white text-forest flex items-center justify-center text-xs font-semibold transition-colors ${catalogPage >= totalPages ? 'opacity-40 cursor-not-allowed' : 'hover:bg-sage-soft'}">
              <i data-lucide="chevron-right" class="w-4 h-4"></i>
            </button>
          `);
          catalogPagination.innerHTML = btns.join('');
        }
      }

      if (scrollToSection) {
        document.getElementById('katalog')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
      lucide.createIcons();
    }

    function setActiveFilter(category) {
      activeCategory = category;
      catalogPage = 1;
      document.querySelectorAll('.filter-btn').forEach((btn) => {
        const sel = btn.dataset.filter === category;
        btn.classList.toggle('bg-forest', sel);
        btn.classList.toggle('text-ivory', sel);
        btn.classList.toggle('bg-white', !sel);
        btn.classList.toggle('text-forest', !sel);
      });
      renderCatalog(false);
    }

    document.querySelectorAll('.filter-btn').forEach((btn) => btn.addEventListener('click', () => setActiveFilter(btn.dataset.filter)));
    document.querySelectorAll('.category-jump').forEach((link) => link.addEventListener('click', () => setActiveFilter(link.dataset.filterTarget)));
    catalogPagination.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-cat-page]');
      if (!btn || btn.disabled) return;
      catalogPage = parseInt(btn.dataset.catPage || '1', 10);
      renderCatalog(true);
    });

    // =========================================================================
    // POPUP PEMESANAN PRODUK + PETA JARAK PP + TEMPLATE WHATSAPP DINAMIS
    // =========================================================================
    const productModal = document.getElementById('product-modal');
    const modalQtyInput = document.getElementById('modal-qty');
    const modalNoteInput = document.getElementById('modal-note');
    const modalAddrSearch = document.getElementById('modal-address-search');
    const modalAddrDetail = document.getElementById('modal-address-detail');
    const modalDistPpInput = document.getElementById('modal-distance-pp-input');
    const modalDeliveryPanel = document.getElementById('modal-delivery-panel');
    const modalPickupPanel = document.getElementById('modal-pickup-panel');
    const modalShippingError = document.getElementById('modal-shipping-error');
    const modeDeliveryBtn = document.getElementById('mode-delivery-btn');
    const modePickupBtn = document.getElementById('mode-pickup-btn');
    const modalWaBtn = document.getElementById('modal-wa-btn');

    let activeOrderProduct = null;
    let orderDeliveryMode = 'delivery'; // 'delivery' | 'pickup'
    let orderDestLat = null;
    let orderDestLng = null;
    let orderEstimateData = null;

    // Leaflet mini-map instance (lazy initialized saat modal pertama kali dibuka)
    let orderMap = null;
    let workshopMarker = null;
    let destMarker = null;
    let routeLine = null;

    function initOrderMap() {
      if (orderMap || typeof L === 'undefined') return;
      const sLat = BUSINESS_CONFIG.storeLat;
      const sLng = BUSINESS_CONFIG.storeLng;
      const initDestLat = sLat + 0.025;
      const initDestLng = sLng + 0.025;

      orderMap = L.map('order-map').setView([sLat, sLng], 12);
      L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap',
        maxZoom: 19,
      }).addTo(orderMap);

      const workshopIcon = L.divIcon({
        className: '',
        html: '<div style="width:16px;height:16px;border-radius:9999px;background:#263B32;border:3px solid #FFFDF8;box-shadow:0 2px 6px rgba(0,0,0,.35);"></div>',
        iconSize: [16, 16],
        iconAnchor: [8, 8],
      });

      workshopMarker = L.marker([sLat, sLng], { icon: workshopIcon }).addTo(orderMap);
      workshopMarker.bindPopup(`<strong>${BUSINESS_CONFIG.workshopName}</strong><br><small>Titik Awal Pengiriman</small>`);

      destMarker = L.marker([initDestLat, initDestLng], { draggable: true }).addTo(orderMap);
      destMarker.bindPopup('<strong>Titik Tujuan Pengiriman</strong>');

      routeLine = L.polyline([[sLat, sLng], [initDestLat, initDestLng]], {
        color: '#E98D83',
        weight: 3,
        dashArray: '6, 6',
      }).addTo(orderMap);

      orderDestLat = initDestLat;
      orderDestLng = initDestLng;

      orderMap.on('click', (e) => setOrderDestination(e.latlng.lat, e.latlng.lng, false));
      destMarker.on('dragend', () => {
        const pos = destMarker.getLatLng();
        setOrderDestination(pos.lat, pos.lng, false);
      });
    }

    function setOrderDestination(lat, lng, fitBounds = true) {
      orderDestLat = lat;
      orderDestLng = lng;
      if (destMarker && routeLine && orderMap) {
        destMarker.setLatLng([lat, lng]);
        routeLine.setLatLngs([[BUSINESS_CONFIG.storeLat, BUSINESS_CONFIG.storeLng], [lat, lng]]);
        if (fitBounds) {
          orderMap.fitBounds(routeLine.getBounds(), { padding: [30, 30], maxZoom: 14 });
        }
      }
      recalculateOrderModal(true);
    }

    function buildWhatsAppOrderMessage() {
      if (!activeOrderProduct) return '';
      const qty = Math.max(1, parseInt(modalQtyInput.value || '1', 10));
      const subtotal = activeOrderProduct.price * qty;
      const note = modalNoteInput.value.trim() || '-';
      const address = modalAddrDetail.value.trim() || modalAddrSearch.value.trim() || (orderDeliveryMode === 'pickup' ? 'Ambil langsung di Workshop' : 'Sesuai titik lokasi');

      const isPickup = orderDeliveryMode === 'pickup';
      const metode = isPickup ? 'Ambil di Workshop (Gratis Ongkir)' : 'Kirim Kurir (Jarak PP)';
      const jarakOneWay = isPickup ? '0' : String(orderEstimateData?.distance_one_way_km ?? (Number(modalDistPpInput.value || 0) / 2).toFixed(1));
      const jarakPp = isPickup ? '0' : String(orderEstimateData?.distance_pp_km ?? modalDistPpInput.value ?? '0');
      const upahTrip = isPickup ? 'Rp0' : formatRupiah(orderEstimateData?.trip_fee ?? 0);
      const bbm = isPickup ? 'Rp0' : formatRupiah(orderEstimateData?.fuel_fee ?? 0);
      const ongkir = isPickup ? 'Rp0 (Gratis)' : (orderEstimateData?.available ? formatRupiah(orderEstimateData.total_fee) : 'Konfirmasi Admin');
      const grandTotal = isPickup ? subtotal : (orderEstimateData?.available ? subtotal + (orderEstimateData.total_fee || 0) : subtotal);
      const mapsLink = (!isPickup && orderDestLat !== null && orderDestLng !== null)
        ? `• Pin Lokasi Tujuan: https://www.google.com/maps?q=${Number(orderDestLat).toFixed(6)},${Number(orderDestLng).toFixed(6)}\n`
        : '';

      const replacements = {
        '{nama_toko}': BUSINESS_CONFIG.brandName,
        '{produk}': activeOrderProduct.name,
        '{kategori}': activeOrderProduct.category,
        '{qty}': String(qty),
        '{harga_produk}': activeOrderProduct.priceFormatted,
        '{subtotal}': formatRupiah(subtotal),
        '{metode_kirim}': metode,
        '{alamat_tujuan}': address,
        '{jarak_satu_arah}': jarakOneWay,
        '{jarak_pp}': jarakPp,
        '{upah_trip}': upahTrip,
        '{bbm}': bbm,
        '{ongkir}': ongkir,
        '{total_bayar}': formatRupiah(grandTotal),
        '{catatan}': note,
        '{link_maps}': mapsLink,
      };

      let text = BUSINESS_CONFIG.waOrderTemplate || 'Halo {nama_toko}, saya ingin memesan {produk} ({qty}x).';
      Object.keys(replacements).forEach((key) => {
        text = text.split(key).join(replacements[key]);
      });
      return text;
    }

    async function recalculateOrderModal(useCoordinates = false) {
      if (!activeOrderProduct) return;
      const qty = Math.max(1, parseInt(modalQtyInput.value || '1', 10));
      const subtotal = activeOrderProduct.price * qty;

      document.getElementById('modal-summary-qty').textContent = String(qty);
      document.getElementById('modal-summary-subtotal').textContent = formatRupiah(subtotal);

      if (orderDeliveryMode === 'pickup') {
        modalShippingError.classList.add('hidden');
        document.getElementById('modal-zone-pill').textContent = 'Ambil di Kantor';
        document.getElementById('modal-summary-ongkir').textContent = 'Gratis';
        document.getElementById('modal-summary-grandtotal').textContent = formatRupiah(subtotal);
        modalWaBtn.href = createWhatsAppUrl(buildWhatsAppOrderMessage());
        return;
      }

      const params = new URLSearchParams({
        subtotal: String(subtotal),
        needs_car: activeOrderProduct.needsCar ? '1' : '0',
      });

      if (useCoordinates && orderDestLat !== null && orderDestLng !== null) {
        params.set('dest_lat', String(orderDestLat));
        params.set('dest_lng', String(orderDestLng));
      } else {
        params.set('distance_pp_km', modalDistPpInput.value || '1');
      }

      try {
        const res = await fetch(`api/shipping-estimate.php?${params.toString()}`);
        const data = await res.json();
        orderEstimateData = data;

        if (useCoordinates && data.distance_pp_km !== undefined) {
          modalDistPpInput.value = String(Math.max(1, data.distance_pp_km));
        }

        const ppVal = data.distance_pp_km ?? modalDistPpInput.value;
        document.getElementById('modal-distance-badge').textContent = `Jarak PP: ${ppVal} km (1 arah: ${data.distance_one_way_km ?? (ppVal / 2).toFixed(1)} km)`;
        document.getElementById('modal-zone-pill').textContent = data.zone_label ? `Jarak PP: ${data.zone_label}` : 'Jarak PP';

        if (!data.available) {
          modalShippingError.textContent = data.message;
          modalShippingError.classList.remove('hidden');
          document.getElementById('modal-summary-ongkir').textContent = 'Hubungi Admin';
          document.getElementById('modal-summary-grandtotal').textContent = formatRupiah(subtotal) + ' + Ongkir';
        } else {
          modalShippingError.classList.add('hidden');
          document.getElementById('modal-summary-ongkir').textContent = data.is_free_shipping
            ? 'Gratis'
            : (formatRupiah(data.total_fee) + (data.note || ''));
          document.getElementById('modal-summary-grandtotal').textContent = formatRupiah(subtotal + (data.total_fee || 0));
        }
      } catch (err) {
        modalShippingError.textContent = 'Gagal menghitung estimasi total bayar.';
        modalShippingError.classList.remove('hidden');
      }

      modalWaBtn.href = createWhatsAppUrl(buildWhatsAppOrderMessage());
    }

    function setOrderDeliveryMode(mode) {
      orderDeliveryMode = mode;
      const isDelivery = mode === 'delivery';
      modalDeliveryPanel.classList.toggle('hidden', !isDelivery);
      if (modalPickupPanel) modalPickupPanel.classList.toggle('hidden', isDelivery);

      modeDeliveryBtn.classList.toggle('border-sage', isDelivery);
      modeDeliveryBtn.classList.toggle('bg-sage-light', isDelivery);
      modeDeliveryBtn.classList.toggle('text-forest', isDelivery);
      modeDeliveryBtn.classList.toggle('border-sage/20', !isDelivery);
      modeDeliveryBtn.classList.toggle('bg-white', !isDelivery);
      modeDeliveryBtn.classList.toggle('text-muted', !isDelivery);

      modePickupBtn.classList.toggle('border-sage', !isDelivery);
      modePickupBtn.classList.toggle('bg-sage-light', !isDelivery);
      modePickupBtn.classList.toggle('text-forest', !isDelivery);
      modePickupBtn.classList.toggle('border-sage/20', isDelivery);
      modePickupBtn.classList.toggle('bg-white', isDelivery);
      modePickupBtn.classList.toggle('text-muted', isDelivery);

      if (isDelivery && orderMap) {
        setTimeout(() => orderMap.invalidateSize(), 150);
      }
      recalculateOrderModal(false);
    }

    modeDeliveryBtn.addEventListener('click', () => setOrderDeliveryMode('delivery'));
    modePickupBtn.addEventListener('click', () => setOrderDeliveryMode('pickup'));

    document.getElementById('modal-qty-minus').addEventListener('click', () => {
      modalQtyInput.value = String(Math.max(1, parseInt(modalQtyInput.value || '1', 10) - 1));
      recalculateOrderModal(false);
    });
    document.getElementById('modal-qty-plus').addEventListener('click', () => {
      modalQtyInput.value = String(Math.min(50, parseInt(modalQtyInput.value || '1', 10) + 1));
      recalculateOrderModal(false);
    });
    modalQtyInput.addEventListener('input', () => recalculateOrderModal(false));
    [modalNoteInput, modalAddrDetail].forEach((el) => {
      el.addEventListener('input', () => { modalWaBtn.href = createWhatsAppUrl(buildWhatsAppOrderMessage()); });
    });

    const addrSuggestionsEl = document.getElementById('modal-address-suggestions');
    let addrDebounceTimer = null;
    let addrAbortController = null;

    function hideAddrSuggestions() {
      if (addrSuggestionsEl) addrSuggestionsEl.classList.add('hidden');
    }

    function escapeAttrText(str) {
      return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
    }

    async function fetchAddressSuggestions(query) {
      if (!addrSuggestionsEl) return;
      if (addrAbortController) addrAbortController.abort();
      addrAbortController = new AbortController();

      addrSuggestionsEl.innerHTML = '<div class="px-4 py-3 text-xs text-muted">Mencari saran lokasi...</div>';
      addrSuggestionsEl.classList.remove('hidden');

      try {
        const res = await fetch(
          `https://nominatim.openstreetmap.org/search?format=json&limit=5&countrycodes=id&q=${encodeURIComponent(query)}`,
          { signal: addrAbortController.signal }
        );
        const items = await res.json();

        if (!items || items.length === 0) {
          addrSuggestionsEl.innerHTML = '<div class="px-4 py-3 text-xs text-muted">Lokasi tidak ditemukan. Coba tambah nama kota/kecamatan.</div>';
          return;
        }

        addrSuggestionsEl.innerHTML = items.map((item, idx) => `
          <button
            type="button"
            data-sugg-idx="${idx}"
            class="w-full px-4 py-2.5 text-left hover:bg-sage-soft transition-colors flex items-start gap-2.5"
          >
            <i data-lucide="map-pin" class="w-4 h-4 text-coral-dark shrink-0 mt-0.5"></i>
            <span class="text-xs text-forest leading-snug line-clamp-2">${escapeAttrText(item.display_name)}</span>
          </button>
        `).join('');

        addrSuggestionsEl.querySelectorAll('button[data-sugg-idx]').forEach((btn) => {
          btn.addEventListener('click', () => {
            const chosen = items[Number(btn.dataset.suggIdx)];
            if (!chosen) return;
            modalAddrSearch.value = chosen.display_name;
            modalAddrDetail.value = chosen.display_name;
            hideAddrSuggestions();
            setOrderDestination(parseFloat(chosen.lat), parseFloat(chosen.lon), true);
            modalWaBtn.href = createWhatsAppUrl(buildWhatsAppOrderMessage());
          });
        });
        lucide.createIcons();
      } catch (err) {
        if (err.name !== 'AbortError') {
          hideAddrSuggestions();
        }
      }
    }

    modalAddrSearch.addEventListener('input', () => {
      clearTimeout(addrDebounceTimer);
      const q = modalAddrSearch.value.trim();
      if (q.length < 3) {
        hideAddrSuggestions();
        return;
      }
      addrDebounceTimer = setTimeout(() => fetchAddressSuggestions(q), 350);
    });

    document.addEventListener('click', (e) => {
      if (addrSuggestionsEl && !addrSuggestionsEl.contains(e.target) && e.target !== modalAddrSearch) {
        hideAddrSuggestions();
      }
    });

    async function searchOrderAddress() {
      const q = modalAddrSearch.value.trim();
      if (!q) return;
      hideAddrSuggestions();
      const btn = document.getElementById('modal-search-btn');
      btn.disabled = true;
      btn.textContent = '...';
      try {
        const res = await fetch(`https://nominatim.openstreetmap.org/search?format=json&limit=1&countrycodes=id&q=${encodeURIComponent(q)}`);
        const data = await res.json();
        if (data && data.length > 0) {
          modalAddrDetail.value = data[0].display_name;
          setOrderDestination(parseFloat(data[0].lat), parseFloat(data[0].lon), true);
        }
      } catch (e) {
        // fallback ke input manual jarak
      } finally {
        btn.disabled = false;
        btn.textContent = 'Cari';
      }
    }

    document.getElementById('modal-search-btn').addEventListener('click', searchOrderAddress);
    modalAddrSearch.addEventListener('keydown', (e) => {
      if (e.key === 'Enter') { e.preventDefault(); searchOrderAddress(); }
    });
    document.getElementById('modal-gps-btn').addEventListener('click', () => {
      if (!navigator.geolocation) return;
      navigator.geolocation.getCurrentPosition((pos) => {
        setOrderDestination(pos.coords.latitude, pos.coords.longitude, true);
      });
    });

    let modalSlideIndex = 0;
    let modalSlideImages = [];

    function goToCardSlide(sliderEl, nextIdx) {
      const total = parseInt(sliderEl.dataset.total || '1', 10);
      if (total <= 1) return;
      const idx = ((nextIdx % total) + total) % total;
      sliderEl.dataset.slide = String(idx);
      const track = sliderEl.querySelector('.card-slider-track');
      if (track) track.style.transform = `translateX(-${idx * 100}%)`;
      sliderEl.querySelectorAll('.card-slide-dot').forEach((dot, dIdx) => {
        dot.classList.toggle('w-4', dIdx === idx);
        dot.classList.toggle('bg-white', dIdx === idx);
        dot.classList.toggle('w-1.5', dIdx !== idx);
        dot.classList.toggle('bg-white/60', dIdx !== idx);
      });
    }

    function setModalSlide(nextIdx) {
      const total = modalSlideImages.length;
      if (total === 0) return;
      modalSlideIndex = ((nextIdx % total) + total) % total;
      const track = document.getElementById('modal-slider-track');
      const counter = document.getElementById('modal-slider-counter');
      if (track) track.style.transform = `translateX(-${modalSlideIndex * 100}%)`;
      if (counter && total > 1) counter.textContent = `${modalSlideIndex + 1} / ${total}`;
      document.querySelectorAll('#modal-slider-thumbs button').forEach((btn, idx) => {
        btn.classList.toggle('ring-2', idx === modalSlideIndex);
        btn.classList.toggle('ring-coral', idx === modalSlideIndex);
        btn.classList.toggle('opacity-100', idx === modalSlideIndex);
        btn.classList.toggle('opacity-60', idx !== modalSlideIndex);
      });
    }

    function initModalSlider(images, productName) {
      modalSlideImages = images && images.length ? images : ['https://images.unsplash.com/photo-1654672058458-b4acb0d7eb2c?auto=format&fit=crop&w=800&q=80'];
      const track = document.getElementById('modal-slider-track');
      const prevBtn = document.getElementById('modal-slider-prev');
      const nextBtn = document.getElementById('modal-slider-next');
      const counter = document.getElementById('modal-slider-counter');
      const thumbs = document.getElementById('modal-slider-thumbs');
      const hasMulti = modalSlideImages.length > 1;

      track.innerHTML = modalSlideImages
        .map((src, idx) => `<img src="${src}" alt="${productName} (${idx + 1})" class="w-full h-full object-cover shrink-0 cursor-zoom-in" />`)
        .join('');

      prevBtn.classList.toggle('hidden', !hasMulti);
      prevBtn.classList.toggle('flex', hasMulti);
      nextBtn.classList.toggle('hidden', !hasMulti);
      nextBtn.classList.toggle('flex', hasMulti);
      counter.classList.toggle('hidden', !hasMulti);
      thumbs.classList.toggle('hidden', !hasMulti);

      if (hasMulti) {
        thumbs.innerHTML = modalSlideImages
          .map((src, idx) => `
            <button type="button" data-modal-thumb="${idx}" class="w-14 h-14 rounded-xl overflow-hidden border border-sage/20 shrink-0 transition-all ${idx === 0 ? 'ring-2 ring-coral opacity-100' : 'opacity-60 hover:opacity-90'}">
              <img src="${src}" alt="Thumbnail ${idx + 1}" class="w-full h-full object-cover" />
            </button>
          `)
          .join('');
      } else {
        thumbs.innerHTML = '';
      }
      setModalSlide(0);
    }

    document.getElementById('modal-slider-prev').addEventListener('click', () => setModalSlide(modalSlideIndex - 1));
    document.getElementById('modal-slider-next').addEventListener('click', () => setModalSlide(modalSlideIndex + 1));
    document.getElementById('modal-slider-thumbs').addEventListener('click', (e) => {
      const btn = e.target.closest('[data-modal-thumb]');
      if (!btn) return;
      setModalSlide(parseInt(btn.dataset.modalThumb || '0', 10));
    });

    // Touch swipe untuk slider modal
    let modalTouchStartX = 0;
    const modalSliderWrap = document.getElementById('modal-slider-wrap');
    modalSliderWrap.addEventListener('touchstart', (e) => { modalTouchStartX = e.changedTouches[0].screenX; }, { passive: true });
    modalSliderWrap.addEventListener('touchend', (e) => {
      const diff = e.changedTouches[0].screenX - modalTouchStartX;
      if (Math.abs(diff) > 35) setModalSlide(modalSlideIndex + (diff < 0 ? 1 : -1));
    }, { passive: true });

    // Touch swipe untuk slider kartu katalog
    let cardTouchStartX = 0;
    catalogGrid.addEventListener('touchstart', (e) => {
      if (e.target.closest('.card-slider')) cardTouchStartX = e.changedTouches[0].screenX;
    }, { passive: true });
    catalogGrid.addEventListener('touchend', (e) => {
      const slider = e.target.closest('.card-slider');
      if (!slider) return;
      const diff = e.changedTouches[0].screenX - cardTouchStartX;
      if (Math.abs(diff) > 35) {
        const cur = parseInt(slider.dataset.slide || '0', 10);
        goToCardSlide(slider, cur + (diff < 0 ? 1 : -1));
      }
    }, { passive: true });

    catalogGrid.addEventListener('click', (e) => {
      const slideBtn = e.target.closest('.card-slide-btn');
      if (slideBtn) {
        e.stopPropagation();
        const slider = slideBtn.closest('.card-slider');
        if (slider) {
          const cur = parseInt(slider.dataset.slide || '0', 10);
          goToCardSlide(slider, cur + parseInt(slideBtn.dataset.dir || '1', 10));
        }
        return;
      }
      const dotBtn = e.target.closest('.card-slide-dot');
      if (dotBtn) {
        e.stopPropagation();
        const slider = dotBtn.closest('.card-slider');
        if (slider) goToCardSlide(slider, parseInt(dotBtn.dataset.dot || '0', 10));
        return;
      }
      const previewImg = e.target.closest('.card-preview-trigger');
      if (previewImg) {
        const slider = previewImg.closest('.card-slider');
        const prod = slider ? PRODUCTS.find((x) => x.id === slider.dataset.productId) : null;
        if (prod) {
          const imgs = Array.isArray(prod.images) && prod.images.length ? prod.images : [prod.image];
          const curIdx = parseInt(slider.dataset.slide || '0', 10);
          openImagePreview(imgs, curIdx, prod.name);
        }
        return;
      }

      const btn = e.target.closest('.open-detail-btn');
      if (!btn) return;
      const p = PRODUCTS.find((x) => x.id === btn.dataset.productId);
      if (!p) return;

      activeOrderProduct = p;
      modalQtyInput.value = '1';
      initModalSlider(Array.isArray(p.images) && p.images.length ? p.images : [p.image], p.name);
      document.getElementById('modal-category').textContent = p.category;
      document.getElementById('modal-title').textContent = p.name;
      document.getElementById('modal-price').textContent = p.priceFormatted;
      const discWrap = document.getElementById('modal-discount-wrap');
      if (p.discountPercent > 0) {
        document.getElementById('modal-original-price').textContent = p.originalPriceFormatted;
        document.getElementById('modal-discount-badge').textContent = `-${p.discountPercent}%`;
        discWrap.classList.remove('hidden');
        discWrap.classList.add('flex');
      } else {
        discWrap.classList.add('hidden');
        discWrap.classList.remove('flex');
      }
      document.getElementById('modal-description').textContent = p.description;
      document.getElementById('modal-car-note').classList.toggle('hidden', !p.needsCar);

      productModal.classList.remove('hidden');
      productModal.classList.add('flex');
      document.body.style.overflow = 'hidden';

      setTimeout(() => {
        initOrderMap();
        if (orderMap) orderMap.invalidateSize();
        setOrderDeliveryMode('delivery');
        recalculateOrderModal(true);
      }, 100);
      lucide.createIcons();
    });

    const closeProductModal = () => {
      productModal.classList.add('hidden');
      productModal.classList.remove('flex');
      document.body.style.overflow = '';
    };
    document.getElementById('close-product-modal').addEventListener('click', closeProductModal);
    productModal.addEventListener('click', (e) => { if (e.target === productModal) closeProductModal(); });

    // =========================================================================
    // MODAL PREVIEW GAMBAR PRODUK (LIGHTBOX)
    // =========================================================================
    const imagePreviewModal = document.getElementById('image-preview-modal');
    const previewModalImg = document.getElementById('preview-modal-img');
    const previewModalTitle = document.getElementById('preview-modal-title');
    const previewModalCounter = document.getElementById('preview-modal-counter');
    const previewModalPrev = document.getElementById('preview-modal-prev');
    const previewModalNext = document.getElementById('preview-modal-next');
    const previewModalThumbs = document.getElementById('preview-modal-thumbs');
    let previewImages = [];
    let previewIndex = 0;

    function renderImagePreviewSlide() {
      const total = previewImages.length;
      if (total === 0) return;
      previewIndex = ((previewIndex % total) + total) % total;
      previewModalImg.src = previewImages[previewIndex];
      previewModalCounter.textContent = total > 1 ? `Foto ${previewIndex + 1} dari ${total}` : 'Foto Produk';
      document.querySelectorAll('#preview-modal-thumbs button').forEach((btn, idx) => {
        btn.classList.toggle('ring-2', idx === previewIndex);
        btn.classList.toggle('ring-coral', idx === previewIndex);
        btn.classList.toggle('opacity-100', idx === previewIndex);
        btn.classList.toggle('opacity-55', idx !== previewIndex);
      });
    }

    function openImagePreview(images, startIdx = 0, title = '') {
      previewImages = Array.isArray(images) && images.length ? images : [];
      if (previewImages.length === 0) return;
      previewIndex = startIdx;
      previewModalTitle.textContent = title || 'Preview Foto Produk';
      const hasMulti = previewImages.length > 1;

      previewModalPrev.classList.toggle('hidden', !hasMulti);
      previewModalPrev.classList.toggle('flex', hasMulti);
      previewModalNext.classList.toggle('hidden', !hasMulti);
      previewModalNext.classList.toggle('flex', hasMulti);
      previewModalThumbs.classList.toggle('hidden', !hasMulti);

      if (hasMulti) {
        previewModalThumbs.innerHTML = previewImages
          .map((src, idx) => `
            <button type="button" data-preview-thumb="${idx}" class="w-14 h-14 rounded-xl overflow-hidden border border-sage/20 shrink-0 transition-all opacity-60 hover:opacity-95">
              <img src="${src}" alt="Thumb ${idx + 1}" class="w-full h-full object-cover" />
            </button>
          `)
          .join('');
      } else {
        previewModalThumbs.innerHTML = '';
      }

      renderImagePreviewSlide();
      imagePreviewModal.classList.remove('hidden');
      imagePreviewModal.classList.add('flex');
      document.body.style.overflow = 'hidden';
      lucide.createIcons();
    }

    function closeImagePreview() {
      imagePreviewModal.classList.add('hidden');
      imagePreviewModal.classList.remove('flex');
      if (productModal.classList.contains('hidden')) {
        document.body.style.overflow = '';
      }
    }

    document.getElementById('close-image-preview').addEventListener('click', closeImagePreview);
    imagePreviewModal.addEventListener('click', (e) => {
      if (e.target === imagePreviewModal) {
        closeImagePreview();
      }
    });
    previewModalPrev.addEventListener('click', () => { previewIndex -= 1; renderImagePreviewSlide(); });
    previewModalNext.addEventListener('click', () => { previewIndex += 1; renderImagePreviewSlide(); });
    previewModalThumbs.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-preview-thumb]');
      if (!btn) return;
      previewIndex = parseInt(btn.dataset.previewThumb || '0', 10);
      renderImagePreviewSlide();
    });

    // Klik gambar di detail modal atau tombol perbesar untuk buka preview lightbox
    document.getElementById('modal-slider-track').addEventListener('click', () => {
      if (activeOrderProduct) {
        openImagePreview(modalSlideImages, modalSlideIndex, activeOrderProduct.name);
      }
    });
    document.getElementById('modal-zoom-btn').addEventListener('click', (e) => {
      e.stopPropagation();
      if (activeOrderProduct) {
        openImagePreview(modalSlideImages, modalSlideIndex, activeOrderProduct.name);
      }
    });

    // Touch swipe di modal preview
    let previewTouchStartX = 0;
    imagePreviewModal.addEventListener('touchstart', (e) => { previewTouchStartX = e.changedTouches[0].screenX; }, { passive: true });
    imagePreviewModal.addEventListener('touchend', (e) => {
      if (previewImages.length <= 1) return;
      const diff = e.changedTouches[0].screenX - previewTouchStartX;
      if (Math.abs(diff) > 35) {
        previewIndex += (diff < 0 ? 1 : -1);
        renderImagePreviewSlide();
      }
    }, { passive: true });

    document.addEventListener('keydown', (e) => {
      if (!imagePreviewModal.classList.contains('hidden')) {
        if (e.key === 'Escape') { closeImagePreview(); return; }
        if (e.key === 'ArrowLeft' && previewImages.length > 1) { previewIndex -= 1; renderImagePreviewSlide(); return; }
        if (e.key === 'ArrowRight' && previewImages.length > 1) { previewIndex += 1; renderImagePreviewSlide(); return; }
      }
      if (e.key === 'Escape') closeProductModal();
    });

    const closeAnn = document.getElementById('close-announcement');
    if (closeAnn) closeAnn.addEventListener('click', () => document.getElementById('announcement-bar').classList.add('hidden'));

    const mobileMenuBtn = document.getElementById('mobile-menu-btn');
    const mobileMenu = document.getElementById('mobile-menu');
    mobileMenuBtn.addEventListener('click', () => {
      const open = mobileMenu.classList.contains('hidden');
      mobileMenu.classList.toggle('hidden', !open);
      document.getElementById('menu-icon-open').classList.toggle('hidden', open);
      document.getElementById('menu-icon-close').classList.toggle('hidden', !open);
    });
    document.querySelectorAll('.mobile-nav-link').forEach((l) => l.addEventListener('click', () => mobileMenu.classList.add('hidden')));

    document.getElementById('contact-form').addEventListener('submit', async (e) => {
      e.preventDefault();
      const nameEl = document.getElementById('contact-name');
      const infoEl = document.getElementById('contact-info');
      const msgEl = document.getElementById('contact-message');
      const submitBtn = document.getElementById('contact-submit-btn');
      const feedbackEl = document.getElementById('form-feedback');

      const name = nameEl.value.trim();
      const info = infoEl.value.trim();
      const msg = msgEl.value.trim();
      let ok = true;
      const setErr = (id, text) => { const el = document.getElementById(id); el.textContent = text; el.classList.toggle('hidden', !text); };
      setErr('error-name', name.length < 2 ? 'Nama minimal 2 karakter.' : '');
      if (name.length < 2) ok = false;
      const validInfo = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(info) || /^[0-9+\-\s]{8,16}$/.test(info);
      setErr('error-info', !validInfo ? 'Masukkan nomor WhatsApp atau email valid.' : '');
      if (!validInfo) ok = false;
      setErr('error-message', msg.length < 10 ? 'Pesan minimal 10 karakter.' : '');
      if (msg.length < 10) ok = false;
      if (!ok) {
        if (typeof Swal !== 'undefined') {
          Swal.fire({
            icon: 'warning',
            title: 'Data Belum Lengkap',
            text: 'Mohon periksa kembali nama, kontak, dan pesan Anda (minimal 10 karakter).',
            confirmButtonColor: '#263B32',
            confirmButtonText: 'OK',
          });
        }
        return;
      }

      submitBtn.disabled = true;
      submitBtn.querySelector('span').textContent = 'Mengirim...';

      try {
        const res = await fetch('api/contact-submit.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ name, contact: info, message: msg }),
        });
        const data = await res.json();
        if (!res.ok || !data.ok) {
          throw new Error(data.message || 'Gagal mengirim pesan.');
        }

        const waUrl = createWhatsAppUrl(`Halo ${BUSINESS_CONFIG.brandName},\nNama: ${name}\nKontak: ${info}\nPesan: ${msg}`);
        if (feedbackEl) feedbackEl.classList.add('hidden');
        e.target.reset();

        if (typeof Swal !== 'undefined') {
          const result = await Swal.fire({
            icon: 'success',
            title: 'Pesan Terkirim!',
            text: data.message || 'Terima kasih, pesan Anda sudah kami terima.',
            confirmButtonColor: '#263B32',
            confirmButtonText: 'Tutup',
            showCancelButton: true,
            cancelButtonColor: '#E98D83',
            cancelButtonText: 'Chat via WhatsApp',
          });
          if (result.dismiss === Swal.DismissReason.cancel) {
            window.open(waUrl, '_blank', 'noopener,noreferrer');
          }
        } else {
          document.getElementById('form-feedback-title').textContent = data.message || 'Pesan Anda berhasil terkirim!';
          document.getElementById('form-wa-link').href = waUrl;
          feedbackEl.classList.remove('hidden');
        }
      } catch (err) {
        const errMsg = err.message || 'Gagal mengirim pesan. Silakan coba lagi.';
        if (typeof Swal !== 'undefined') {
          Swal.fire({
            icon: 'error',
            title: 'Gagal Mengirim Pesan',
            text: errMsg,
            confirmButtonColor: '#263B32',
            confirmButtonText: 'Tutup',
          });
        } else {
          setErr('error-message', errMsg);
        }
      } finally {
        submitBtn.disabled = false;
        submitBtn.querySelector('span').textContent = 'Kirim Pesan';
      }
    });

    const observer = new IntersectionObserver((entries, obs) => {
      entries.forEach((en) => { if (en.isIntersecting) { en.target.classList.add('is-visible'); obs.unobserve(en.target); } });
    }, { threshold: 0.1 });
    document.querySelectorAll('.reveal').forEach((el) => observer.observe(el));

    // Highlight active tab on mobile floating bottom nav while scrolling
    const bottomNavLinks = document.querySelectorAll('.bottom-nav-link');
    const sectionIds = ['home', 'katalog', 'kontak'];
    function syncBottomNavActive() {
      let current = 'home';
      const scrollPos = window.scrollY + 220;
      sectionIds.forEach((id) => {
        const sec = document.getElementById(id);
        if (sec && sec.offsetTop <= scrollPos) current = id;
      });
      bottomNavLinks.forEach((link) => {
        const active = link.dataset.bottomTarget === current;
        link.classList.toggle('text-sage-dark', active);
        link.classList.toggle('font-semibold', active);
        link.classList.toggle('bg-sage-soft', active);
        link.classList.toggle('text-muted', !active);
        link.classList.toggle('font-medium', !active);
      });
    }
    window.addEventListener('scroll', syncBottomNavActive, { passive: true });
    syncBottomNavActive();

    // Sticky header shadow + Back to Top button visibility
    const siteHeader = document.getElementById('site-header');
    const backToTopBtn = document.getElementById('back-to-top');
    window.addEventListener('scroll', () => {
      if (siteHeader) {
        const scrolled = window.scrollY > 12;
        siteHeader.classList.toggle('shadow-soft', scrolled);
        siteHeader.classList.toggle('bg-ivory/95', scrolled);
        siteHeader.classList.toggle('bg-ivory/90', !scrolled);
      }
      if (backToTopBtn) {
        const show = window.scrollY > 400;
        backToTopBtn.classList.toggle('opacity-0', !show);
        backToTopBtn.classList.toggle('pointer-events-none', !show);
        backToTopBtn.classList.toggle('translate-y-3', !show);
      }
    }, { passive: true });
    if (backToTopBtn) {
      backToTopBtn.addEventListener('click', () => {
        window.scrollTo({ top: 0, behavior: 'smooth' });
      });
    }

    // =========================================================================
    // HERO SLIDER & BOTANICAL PARTICLES CANVAS
    // =========================================================================
    const heroLabels = <?= json_encode(array_column($heroSlides, 'label'), JSON_UNESCAPED_UNICODE) ?>;
    const heroBgSlides = document.querySelectorAll('.hero-bg-slide');
    const heroTextSlides = document.querySelectorAll('.hero-text-slide');
    const heroCardSlides = document.querySelectorAll('.hero-card-slide');
    const heroMiniSlides = document.querySelectorAll('.hero-mini-slide');
    const heroDots = document.querySelectorAll('.hero-dot');
    const heroLabelEl = document.getElementById('hero-slide-label');
    let heroIndex = 0;
    let heroTimer = null;

    function setHeroSlide(nextIdx) {
      const total = heroBgSlides.length;
      if (total === 0) return;
      heroIndex = ((nextIdx % total) + total) % total;

      heroBgSlides.forEach((el, i) => {
        el.classList.toggle('opacity-100', i === heroIndex);
        el.classList.toggle('opacity-0', i !== heroIndex);
      });
      heroTextSlides.forEach((el, i) => {
        const active = i === heroIndex;
        el.classList.toggle('opacity-100', active);
        el.classList.toggle('translate-y-0', active);
        el.classList.toggle('relative', active);
        el.classList.toggle('opacity-0', !active);
        el.classList.toggle('translate-y-3', !active);
        el.classList.toggle('absolute', !active);
        el.classList.toggle('inset-0', !active);
        el.classList.toggle('pointer-events-none', !active);
      });
      heroCardSlides.forEach((el, i) => {
        el.classList.toggle('opacity-100', i === heroIndex);
        el.classList.toggle('scale-100', i === heroIndex);
        el.classList.toggle('opacity-0', i !== heroIndex);
        el.classList.toggle('scale-105', i !== heroIndex);
      });
      heroMiniSlides.forEach((el, i) => {
        el.classList.toggle('opacity-100', i === heroIndex);
        el.classList.toggle('opacity-0', i !== heroIndex);
      });
      heroDots.forEach((dot, i) => {
        dot.classList.toggle('w-7', i === heroIndex);
        dot.classList.toggle('bg-coral', i === heroIndex);
        dot.classList.toggle('w-2', i !== heroIndex);
        dot.classList.toggle('bg-forest/25', i !== heroIndex);
      });
      if (heroLabelEl && heroLabels[heroIndex]) {
        heroLabelEl.textContent = heroLabels[heroIndex];
      }
    }

    function startHeroAutoplay() {
      stopHeroAutoplay();
      heroTimer = setInterval(() => setHeroSlide(heroIndex + 1), 5500);
    }
    function stopHeroAutoplay() {
      if (heroTimer) { clearInterval(heroTimer); heroTimer = null; }
    }

    document.getElementById('hero-prev-btn')?.addEventListener('click', () => { setHeroSlide(heroIndex - 1); startHeroAutoplay(); });
    document.getElementById('hero-next-btn')?.addEventListener('click', () => { setHeroSlide(heroIndex + 1); startHeroAutoplay(); });
    heroDots.forEach((dot) => {
      dot.addEventListener('click', () => {
        setHeroSlide(parseInt(dot.dataset.heroDot || '0', 10));
        startHeroAutoplay();
      });
    });

    const heroSectionEl = document.getElementById('home');
    heroSectionEl?.addEventListener('mouseenter', stopHeroAutoplay);
    heroSectionEl?.addEventListener('mouseleave', startHeroAutoplay);
    let heroTouchStartX = 0;
    heroSectionEl?.addEventListener('touchstart', (e) => { heroTouchStartX = e.changedTouches[0].screenX; }, { passive: true });
    heroSectionEl?.addEventListener('touchend', (e) => {
      const diff = e.changedTouches[0].screenX - heroTouchStartX;
      if (Math.abs(diff) > 45) {
        setHeroSlide(heroIndex + (diff < 0 ? 1 : -1));
        startHeroAutoplay();
      }
    }, { passive: true });
    startHeroAutoplay();

    // Botanical Floating Petals & Pollen Particles
    const heroCanvas = document.getElementById('hero-particles');
    if (heroCanvas && heroSectionEl) {
      const ctx = heroCanvas.getContext('2d');
      const palette = ['rgba(233,141,131,0.45)', 'rgba(244,199,195,0.55)', 'rgba(143,175,139,0.42)', 'rgba(247,223,160,0.55)'];
      let particles = [];

      function resizeHeroCanvas() {
        const rect = heroSectionEl.getBoundingClientRect();
        const dpr = Math.min(window.devicePixelRatio || 1, 2);
        heroCanvas.width = rect.width * dpr;
        heroCanvas.height = rect.height * dpr;
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        const targetCount = rect.width < 640 ? 22 : 38;
        particles = Array.from({ length: targetCount }, () => ({
          x: Math.random() * rect.width,
          y: Math.random() * rect.height,
          r: 3.5 + Math.random() * 6.5,
          vx: -0.25 + Math.random() * 0.5,
          vy: 0.3 + Math.random() * 0.55,
          rot: Math.random() * Math.PI * 2,
          vRot: (Math.random() - 0.5) * 0.02,
          sway: Math.random() * Math.PI * 2,
          color: palette[Math.floor(Math.random() * palette.length)],
          isPetal: Math.random() > 0.3,
        }));
      }

      function animateHeroParticles() {
        const w = heroSectionEl.clientWidth;
        const h = heroSectionEl.clientHeight;
        ctx.clearRect(0, 0, w, h);
        for (const p of particles) {
          p.sway += 0.02;
          p.x += p.vx + Math.sin(p.sway) * 0.35;
          p.y += p.vy;
          p.rot += p.vRot;

          if (p.y > h + 16) { p.y = -16; p.x = Math.random() * w; }
          if (p.x > w + 16) p.x = -16;
          if (p.x < -16) p.x = w + 16;

          ctx.save();
          ctx.translate(p.x, p.y);
          ctx.rotate(p.rot);
          ctx.fillStyle = p.color;
          ctx.beginPath();
          if (p.isPetal) {
            ctx.ellipse(0, 0, p.r, p.r * 0.58, 0, 0, Math.PI * 2);
          } else {
            ctx.arc(0, 0, p.r * 0.42, 0, Math.PI * 2);
          }
          ctx.fill();
          ctx.restore();
        }
        requestAnimationFrame(animateHeroParticles);
      }

      resizeHeroCanvas();
      window.addEventListener('resize', resizeHeroCanvas);
      requestAnimationFrame(animateHeroParticles);
    }

    renderCatalog();
    lucide.createIcons();
  </script>
</body>
</html>
