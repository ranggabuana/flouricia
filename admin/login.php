<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

if (is_admin_logged_in()) {
    header('Location: index.php');
    exit;
}

$store = load_store_data();
$brandName = $store['shop']['brand_name'] ?? 'Flouricia.id';
$tagline = $store['shop']['tagline'] ?? 'Boutique Florist';
$error = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!verify_csrf_token($csrf)) {
        $error = 'Sesi keamanan tidak valid. Silakan muat ulang halaman dan coba lagi.';
    } elseif ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } elseif (attempt_admin_login($username, $password)) {
        header('Location: index.php');
        exit;
    } else {
        $error = 'Username atau password salah.';
    }
}

$csrfToken = get_csrf_token();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Login Admin — <?= e($brandName) ?></title>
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
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="min-h-screen bg-[#F5F7FA] text-slate-800 font-sans flex items-center justify-center p-4">
  <div class="w-full max-w-md">
    <div class="text-center mb-6">
      <a href="../index.php" class="inline-flex items-center gap-3">
        <span class="w-11 h-11 rounded-full bg-emerald-50 border border-emerald-200 flex items-center justify-center text-emerald-600">
          <i data-lucide="flower-2" class="w-6 h-6"></i>
        </span>
        <div class="text-left leading-tight">
          <span class="block text-xl font-extrabold tracking-tight text-slate-900 uppercase"><?= e($brandName) ?></span>
          <span class="block text-xs font-semibold text-emerald-600"><?= e($tagline) ?> — Admin Panel</span>
        </div>
      </a>
    </div>

    <div class="bg-white rounded-2xl p-7 sm:p-8 border border-slate-200/80 shadow-sm">
      <h1 class="text-xl font-bold text-slate-900">Masuk ke Dasbor Admin</h1>
      <p class="mt-1 text-xs sm:text-sm text-slate-500">Kelola katalog bunga, tarif pengiriman berbasis jarak, dan pengaturan toko.</p>

      <?php if ($error !== ''): ?>
        <div class="mt-5 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-xs sm:text-sm text-rose-700 flex items-center gap-2.5" role="alert">
          <i data-lucide="alert-circle" class="w-4 h-4 shrink-0"></i>
          <span><?= e($error) ?></span>
        </div>
      <?php endif; ?>

      <form method="POST" action="login.php" class="mt-6 space-y-4">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />

        <div>
          <label for="username" class="block text-xs font-semibold text-slate-700 mb-1.5">Username</label>
          <input
            id="username"
            name="username"
            type="text"
            required
            autocomplete="username"
            value="<?= e($_POST['username'] ?? '') ?>"
            placeholder="Masukkan username"
            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 transition"
          />
        </div>

        <div>
          <label for="password" class="block text-xs font-semibold text-slate-700 mb-1.5">Password</label>
          <input
            id="password"
            name="password"
            type="password"
            required
            autocomplete="current-password"
            placeholder="••••••••"
            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 transition"
          />
        </div>

        <button
          type="submit"
          class="w-full mt-2 inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-sm transition-colors"
        >
          <i data-lucide="log-in" class="w-4 h-4"></i>
          <span>Masuk Dasbor</span>
        </button>
      </form>
    </div>

    <p class="mt-5 text-center text-xs text-slate-500">
      <a href="../index.php" class="inline-flex items-center gap-1 hover:text-emerald-600 transition-colors">
        <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
        Kembali ke website toko
      </a>
    </p>
  </div>

  <script>
    lucide.createIcons();
    <?php if ($error !== ''): ?>
    Swal.fire({
      icon: 'error',
      title: 'Login Gagal',
      text: <?= json_encode($error) ?>,
      confirmButtonColor: '#E11D48',
    });
    <?php endif; ?>
  </script>
</body>
</html>
