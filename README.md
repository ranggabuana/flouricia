# Flouricia.id — Website Toko Karangan Bunga & Admin Panel (PHP Native + MySQL)

Website landing page dan panel admin untuk bisnis florist **Flouricia.id**, dibangun menggunakan **PHP Native (PDO MySQL)**, **Tailwind CSS**, **Vanilla JavaScript**, dan **Leaflet Maps**. Dirancang untuk menampilkan katalog rangkaian bunga secara dinamis, menghitung estimasi total bayar berdasarkan **Jarak PP (Pulang-Pergi)** dari lokasi kantor/workshop, serta meneruskan pemesanan langsung ke **WhatsApp**.

---

## Fitur Utama

### 1. Landing Page (`index.php`)
- **Announcement Bar & Sticky Header** dengan navigasi responsif (desktop & mobile).
- **Hero Section** dengan komposisi visual asimetris dan CTA langsung ke katalog & WhatsApp.
- **Katalog Produk Dinamis** dengan filter kategori (*Hand Bouquet, Flower Box, Standing Flower, Papan Bunga, Bunga Meja, Custom Arrangement*) dan tombol *Lihat Semua Produk*.
- **Popup Pemesanan & Simulasi Total Bayar (Lihat Detail):**
  - Pengaturan jumlah (`Qty`) dan catatan/isi kartu ucapan.
  - **Peta Interaktif (Leaflet + OpenStreetMap)** untuk memilih titik lokasi tujuan pengiriman (pencarian alamat, klik/geser pin, atau GPS).
  - Opsi **Ambil Sendiri di Kantor** (bebas ongkir) jika tidak menggunakan layanan kirim.
  - Perhitungan otomatis **Estimasi Total Bayar** (Harga Produk × Qty + Ongkir Jarak PP).
  - Pengalihan pemesanan ke **WhatsApp** menggunakan template kalimat yang dapat diatur dari Admin.
- **Form Hubungi Kami** yang tersimpan langsung ke database MySQL dan memicu notifikasi di Panel Admin.

### 2. Panel Admin (`admin/index.php`)
- **Autentikasi & Keamanan:** Login berbasis session PHP, `password_verify()`, regenerasi session ID, dan proteksi token **CSRF** pada setiap aksi `POST`.
- **Dasbor Operasional:** Ringkasan statistik toko, tabel tarif Jarak PP, dan simulator perhitungan ongkir.
- **Manajemen Katalog Produk:** Tambah, edit, dan hapus produk melalui modal, lengkap dengan **upload foto dari perangkat lokal** (`JPG`, `PNG`, `WEBP`, `GIF` maks. 5 MB) atau URL, serta pencarian, filter kategori/status, sorting, dan paginasi.
- **Pengaturan Lokasi Kantor & Tarif Pengiriman (Jarak PP):**
  - Peta interaktif untuk menentukan koordinat titik awal kantor/workshop **Flouricia.id**.
  - Tabel tarif **Jarak PP (Upah trip + BBM = Total)** dan mode tarif per kilometer.
- **Pengaturan Pemesanan & Template WhatsApp:** Kustomisasi template kalimat pesanan WhatsApp dengan variabel dinamis (`{produk}`, `{qty}`, `{jarak_pp}`, `{ongkir}`, `{total_bayar}`, `{link_maps}`, dll).
- **Pesan Masuk (Hubungi Kami) & Notifikasi Lonceng:** Badge notifikasi di header atas untuk pesan yang belum dibaca, modal baca pesan, balas cepat via WhatsApp, dan hapus pesan dengan konfirmasi **SweetAlert2**.

---

## Teknologi yang Digunakan

- **Backend:** PHP 8+ Native (PDO)
- **Database:** MySQL / MariaDB (kompatibel dengan phpMyAdmin)
- **Frontend:** HTML5, Tailwind CSS (CDN), Vanilla JavaScript
- **Peta & Geocoding:** Leaflet.js + OpenStreetMap + Nominatim
- **Ikon & Notifikasi:** Lucide Icons & SweetAlert2

---

## Struktur Direktori

```text
florist/
├── admin/
│   ├── index.php          # Dasbor & manajemen toko (CRUD modal, datatable, notifikasi)
│   ├── login.php          # Halaman login administrator
│   └── logout.php         # Proses logout session
├── api/
│   ├── contact-submit.php # API simpan pesan form Hubungi Kami ke MySQL
│   └── shipping-estimate.php # API perhitungan ongkir Jarak PP (Upah trip + BBM)
├── data/
│   └── .htaccess          # Proteksi folder data
├── includes/
│   ├── auth.php           # Middleware autentikasi & token CSRF
│   ├── db.php             # Koneksi PDO MySQL
│   └── storage.php        # Query data, upload gambar lokal, & kalkulasi ongkir
├── uploads/
│   └── products/          # Penyimpanan foto produk hasil upload lokal
├── .htaccess              # Prioritas DirectoryIndex ke index.php
├── database.sql           # Skema database MySQL (flouricia_db)
└── index.php              # Halaman utama (landing page)
```

---

## Instalasi & Menjalankan di Lokal (Laragon / XAMPP)

1. **Clone atau salin folder** ke direktori web server Anda (misal `C:\laragon\www\florist`).
2. **Buat database MySQL:**
   - Buka **phpMyAdmin** (`http://localhost/phpmyadmin`).
   - Impor file `database.sql` untuk membuat database `flouricia_db` beserta seluruh tabelnya.
   - *(Saat pertama kali website diakses, aplikasi otomatis mengisi data awal katalog dan tarif pengiriman.)*
3. **Sesuaikan koneksi database** di `includes/db.php` bila username/password MySQL Anda berbeda dari bawaan Laragon (`root` tanpa password).
4. **Akses aplikasi di browser:**
   - Landing Page: `http://localhost/florist/` atau `http://florist.test/`
   - Panel Admin: `http://localhost/florist/admin/login.php` *(kredensial bawaan: `admin` / `admin123` — segera ubah melalui menu **Akun Admin** setelah masuk).*

---

## Lisensi

Proyek ini dibuat untuk kebutuhan bisnis **Flouricia.id** dan bebas disesuaikan lebih lanjut sesuai kebutuhan toko.
