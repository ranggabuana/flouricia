# Prompt Website Landing Page --- Toko Karangan Bunga

Gunakan prompt ini untuk meminta AI coding assistant membuat landing
page website toko karangan bunga (florist) yang modern, clean, cheerful,
responsif, dan berorientasi pada penjualan.

------------------------------------------------------------------------

## Prompt Utama

Bertindaklah sebagai **Senior UI/UX Designer dan Frontend Developer**.
Buat sebuah website landing page profesional untuk bisnis **toko
karangan bunga** yang melayani pemesanan berbagai jenis rangkaian bunga
untuk kebutuhan personal, perayaan, dan acara formal.

Website harus memiliki tampilan **modern, clean, cheerful, fresh,
elegant, dan welcoming**. Desain harus terasa premium tetapi tetap
ramah, ceria, dan mudah digunakan. Hindari tampilan yang terlalu ramai,
terlalu banyak ornamen, atau terlihat seperti template website generik.

### 1. Teknologi dan ketentuan teknis

Gunakan teknologi berikut:

-   **HTML5** sebagai struktur halaman.
-   **Tailwind CSS** untuk seluruh styling.
-   JavaScript vanilla untuk interaksi sederhana.
-   Gunakan Tailwind CSS melalui CDN agar proyek dapat dijalankan
    langsung tanpa proses instalasi Node.js atau build tools.
-   Gunakan Google Fonts, rekomendasikan kombinasi `DM Sans` atau
    `Nunito Sans` untuk teks dan `Playfair Display` untuk heading.
-   Gunakan ikon dari Lucide Icons atau Font Awesome melalui CDN.
-   Gunakan gambar bunga berkualitas tinggi dari sumber gambar yang
    relevan, misalnya Unsplash. Pilih gambar yang konsisten secara
    visual dan benar-benar berhubungan dengan karangan bunga.
-   Pastikan seluruh kode rapi, terstruktur, mudah dibaca, dan mudah
    dikembangkan.
-   Buat website dalam satu file `index.html`, kecuali memang diperlukan
    pemisahan file.
-   Jangan menggunakan React, Vue, Bootstrap, atau framework JavaScript
    lainnya.
-   Jangan membuat tombol atau tautan yang hanya menjadi dekorasi.
    Setiap elemen interaktif harus memiliki fungsi yang jelas.

### 2. Konsep visual dan branding

Bangun identitas visual florist yang fresh dan cheerful dengan arahan
berikut:

**Karakter desain:** - Modern, minimalis, bersih, ceria, hangat, dan
elegan. - Memiliki nuansa boutique flower shop. - Mengutamakan foto
bunga sebagai elemen visual utama. - Layout lega dengan whitespace yang
cukup. - Gunakan rounded corner secara konsisten, bayangan lembut, dan
transisi yang halus. - Hindari penggunaan gradient berlebihan dan
animasi yang mengganggu.

**Rekomendasi palet warna:** - Primary: Soft Sage `#8FAF8B` - Secondary:
Blush Pink `#F4C7C3` - Accent: Warm Coral `#E98D83` - Background: Warm
Ivory `#FFFDF8` - Surface: White `#FFFFFF` - Text Primary: Deep Green
`#263B32` - Text Secondary: Muted Gray `#7A817B` - Highlight: Soft
Yellow `#F7DFA0`

Gunakan warna secara seimbang. Background dominan ivory atau putih, teks
berwarna gelap agar mudah dibaca, sedangkan sage dan blush pink menjadi
aksen utama.

### 3. Struktur dan konten website

Buat landing page dengan bagian-bagian berikut.

#### A. Announcement bar

Letakkan bar informasi kecil di bagian paling atas halaman.

Contoh konten: - "Fresh Flowers, Made with Love" - "Gratis kartu ucapan
untuk setiap pemesanan" - "Pesan hari ini, kirim bunga untuk orang
tersayang"

Gunakan warna aksen yang lembut dan teks singkat.

#### B. Header dan navigasi

Buat header modern dengan: - Logo florist di sebelah kiri. Gunakan nama
brand contoh **Bloom & Blossom**. - Navigasi: Home, Katalog, Paket
Harga, Tentang Kami, Testimoni, Kontak. - Tombol CTA "Pesan Sekarang". -
Header sticky ketika halaman digulir. - Mobile navigation berupa
hamburger menu yang berfungsi. - Navigasi mengarah ke section yang
sesuai menggunakan smooth scrolling.

#### C. Hero section

Hero harus menjadi bagian paling menarik dan langsung menjelaskan
layanan bisnis.

Konten yang disarankan:

Eyebrow: `BLOOM WITH HAPPINESS`

Headline: **"Sampaikan Perasaanmu, Lewat Indahnya Rangkaian Bunga."**

Deskripsi: "Setiap bunga punya cerita. Kami merangkainya dengan sepenuh
hati untuk menemani momen spesial, menyampaikan perhatian, dan
menghadirkan senyum bagi orang tersayang."

CTA utama: - "Jelajahi Katalog" - "Konsultasi via WhatsApp"

Tambahkan informasi singkat seperti: - Fresh flowers, every day. -
Dibuat dengan sepenuh hati. - Pengiriman aman dan tepat waktu.

Visual hero: - Gunakan foto rangkaian bunga yang besar dan berkualitas
tinggi. - Komposisi asimetris yang menarik, misalnya foto utama dengan
foto kecil pendukung. - Tambahkan elemen dekoratif sederhana seperti
label "Made with Love", badge pengiriman, atau ilustrasi bunga kecil. -
Pastikan headline tetap menjadi fokus utama.

#### D. Section kategori produk

Judul: **"Temukan Bunga untuk Setiap Momen"**

Deskripsi: "Pilihan rangkaian bunga yang dirancang untuk membuat setiap
momen terasa lebih istimewa."

Tampilkan kategori produk dalam bentuk card bergambar: 1. **Hand
Bouquet** --- Buket bunga cantik untuk hadiah dan kejutan. 2. **Flower
Box** --- Rangkaian bunga elegan dalam kotak premium. 3. **Standing
Flower** --- Karangan bunga berdiri untuk ucapan dan acara formal. 4.
**Papan Bunga** --- Pilihan papan bunga untuk pernikahan, pembukaan
usaha, dan ucapan duka cita. 5. **Bunga Meja** --- Dekorasi bunga untuk
rumah, kantor, dan acara. 6. **Custom Arrangement** --- Rangkaian khusus
sesuai keinginan pelanggan.

Setiap card memiliki gambar, nama kategori, deskripsi singkat, dan
tautan untuk melihat produk.

#### E. Section katalog produk unggulan

Judul: **"Favorit yang Selalu Berkesan"**

Tampilkan katalog produk dalam grid responsif. Setiap card produk harus
memuat: - Foto produk. - Nama produk. - Kategori. - Harga. - Label
opsional seperti "Best Seller", "New", atau "Popular". - Tombol "Lihat
Detail" atau "Pesan Sekarang".

Contoh produk dan harga dummy: 1. Sweet Pink Bouquet --- Rp350.000 2.
Sunshine Delight --- Rp425.000 3. Elegant White Bouquet --- Rp475.000 4.
Blooming Romance Box --- Rp550.000 5. Grand Celebration Stand ---
Rp850.000 6. Classic Congratulations --- Rp1.250.000

Catatan: - Harga dan produk di atas merupakan data contoh yang mudah
diganti. - Gunakan foto yang sesuai dengan nama dan jenis produk. -
Pastikan tinggi card dan tata letak katalog konsisten. - Tambahkan
tombol "Lihat Semua Produk".

#### F. Section paket harga

Judul: **"Pilih Paket, Rayakan Momen Istimewa"**

Buat tiga atau empat paket harga dengan tampilan yang mudah
dibandingkan.

Contoh paket:

**1. Petite Bloom** - Mulai dari Rp250.000 - Rangkaian bunga sederhana -
Pilihan bunga sesuai stok - Kartu ucapan gratis - Cocok untuk hadiah
personal

**2. Lovely Moments** - Mulai dari Rp450.000 - Rangkaian bunga premium -
Kombinasi warna sesuai tema - Kartu ucapan custom - Kemasan eksklusif

**3. Grand Celebration** - Mulai dari Rp850.000 - Rangkaian bunga ukuran
besar - Pilihan desain lebih fleksibel - Kartu ucapan custom - Cocok
untuk momen spesial dan acara formal

**4. Custom Design** - Harga berdasarkan permintaan - Desain sesuai
kebutuhan - Pilihan jenis dan warna bunga - Konsultasi langsung dengan
florist

Tandai salah satu paket sebagai "Paling Populer". Sertakan tombol CTA
pada setiap paket yang mengarah ke WhatsApp dengan pesan awal sesuai
paket yang dipilih.

#### G. Section keunggulan layanan

Judul: **"Mengapa Memilih Bloom & Blossom?"**

Tampilkan empat keunggulan menggunakan ikon sederhana: - **Bunga Segar
Berkualitas** --- Dipilih dengan teliti agar rangkaian terlihat indah
dan tahan lebih lama. - **Dirangkai dengan Hati** --- Setiap rangkaian
dibuat dengan perhatian terhadap detail. - **Bisa Custom Sesuai
Keinginan** --- Pelanggan dapat memilih tema, warna, dan jenis
rangkaian. - **Pengiriman Aman dan Tepat Waktu** --- Pesanan dikemas
dengan baik dan dikirim sesuai jadwal yang disepakati.

#### H. Section proses pemesanan

Judul: **"Pesan Bunga Jadi Lebih Mudah"**

Tampilkan alur pemesanan dalam empat langkah: 1. **Pilih Produk** ---
Temukan rangkaian bunga yang sesuai dengan kebutuhan. 2. **Hubungi
Kami** --- Konsultasikan pilihan dan detail pesanan melalui WhatsApp. 3.
**Konfirmasi Pesanan** --- Tentukan desain, alamat, jadwal, dan metode
pembayaran. 4. **Bunga Siap Dikirim** --- Kami merangkai dan mengirim
pesanan dengan aman.

Gunakan layout stepper atau empat card bernomor.

#### I. Section galeri / inspirasi

Judul: **"Setiap Rangkaian Punya Cerita"**

Tampilkan galeri foto dengan variasi komposisi atau masonry grid. Isi
dengan foto: - Buket mawar. - Buket bunga pastel. - Standing flower. -
Papan bunga ucapan. - Flower box. - Dekorasi meja dengan bunga.

Tambahkan hover effect yang lembut. Jika memungkinkan, sertakan tautan
Instagram.

#### J. Section testimoni pelanggan

Judul: **"Cerita Bahagia dari Pelanggan Kami"**

Tampilkan tiga testimoni dalam card: - Foto/avatar sederhana atau
inisial pelanggan. - Nama pelanggan. - Rating bintang. - Isi ulasan
singkat.

Gunakan teks dummy yang natural dan relevan. Jangan membuat klaim
seolah-olah testimoni tersebut merupakan ulasan pelanggan asli; tandai
sebagai konten contoh yang dapat diganti.

#### K. CTA banner

Buat section CTA dengan background warna sage atau blush pink yang
lembut.

Headline: **"Ada Momen Spesial yang Ingin Kamu Rayakan?"**

Deskripsi: "Biarkan kami membantu menyampaikan perasaanmu melalui
rangkaian bunga yang indah."

Tombol: - "Konsultasi Sekarang" - Arahkan ke WhatsApp.

Tambahkan foto bunga sebagai elemen visual pendukung.

#### L. FAQ

Judul: **"Pertanyaan yang Sering Ditanyakan"**

Buat accordion interaktif dengan pertanyaan: 1. Apakah bisa memesan
bunga custom? 2. Berapa lama proses pembuatan rangkaian bunga? 3. Apakah
tersedia layanan pengiriman? 4. Apakah bisa memesan untuk dikirim pada
tanggal tertentu? 5. Bagaimana cara melakukan pembayaran? 6. Apakah
harga dapat berubah mengikuti jenis bunga?

Accordion harus dapat dibuka dan ditutup menggunakan JavaScript.

#### M. Kontak dan lokasi

Judul: **"Kami Siap Membantu Momen Spesialmu"**

Tampilkan informasi kontak: - Nomor WhatsApp: `08xxxxxxxxxx` -
Instagram: `@bloomandblossom` - Email: `hello@bloomandblossom.com` -
Alamat toko: `Alamat toko dapat diisi di sini` - Jam operasional:
`Senin–Sabtu, 08.00–17.00`

Sertakan: - Tombol WhatsApp. - Tautan Instagram. - Peta Google Maps yang
dapat diganti dengan lokasi toko sebenarnya. - Form kontak sederhana
dengan nama, nomor WhatsApp/email, dan pesan.

Form tidak perlu terhubung ke backend. Berikan validasi dasar dan
feedback yang jelas. Jangan menampilkan pesan bahwa pesan berhasil
dikirim ke server jika belum ada integrasi backend.

#### N. Footer

Buat footer yang rapi dan informatif, berisi: - Logo dan nama brand. -
Deskripsi singkat bisnis. - Navigasi cepat. - Kategori produk. -
Informasi kontak. - Tautan media sosial. - Copyright.

Contoh:
`© 2026 Bloom & Blossom. Made with love for every special moment.`

### 4. Interaksi dan pengalaman pengguna

Pastikan website memiliki interaksi berikut: - Sticky header. - Mobile
menu yang berfungsi. - Smooth scrolling. - Hover effect pada tombol,
link, dan card. - FAQ accordion. - Tombol WhatsApp dengan pesan
otomatis. - Tombol CTA katalog menuju section katalog. - Form kontak
dengan validasi dasar. - Animasi masuk ringan ketika section terlihat,
jika dapat dibuat tanpa library tambahan. - Tombol kembali ke atas (back
to top) jika diperlukan.

Untuk WhatsApp, gunakan format URL:

`https://wa.me/628xxxxxxxxxx?text=Halo%2C%20saya%20ingin%20memesan%20karangan%20bunga.`

Gunakan nomor dummy yang mudah ditemukan dan diganti. Jangan menganggap
nomor contoh tersebut sebagai nomor bisnis sungguhan.

### 5. Responsive design

Website wajib responsif dan diuji secara visual pada: - Mobile:
320px--480px. - Tablet: 768px--1024px. - Desktop: 1280px ke atas.

Perhatikan: - Tidak ada horizontal overflow. - Ukuran teks nyaman
dibaca. - Navigasi mobile mudah digunakan. - Grid produk berubah menjadi
satu atau dua kolom pada layar kecil. - Tombol CTA mudah ditekan. -
Gambar menggunakan rasio yang sesuai dan tidak terdistorsi. - Spacing
konsisten pada semua ukuran layar.

### 6. Standar kualitas UI/UX

Terapkan prinsip berikut: - Visual hierarchy harus jelas. - Gunakan
maksimal dua jenis font utama. - Gunakan spacing dan radius secara
konsisten. - Setiap section memiliki jarak yang cukup. - Hindari
paragraf terlalu panjang. - Gunakan CTA secara strategis dan tidak
berlebihan. - Foto produk harus menjadi daya tarik utama. - Pastikan
kontras teks dan background memenuhi keterbacaan. - Gunakan semantic
HTML dan struktur heading yang benar. - Tambahkan alt text pada
gambar. - Perhatikan aksesibilitas tombol, form, dan navigasi. - Gunakan
loading lazy untuk gambar di luar area hero. - Tambahkan title, meta
description, dan favicon placeholder untuk SEO dasar.

### 7. Output yang harus dihasilkan

Hasilkan website yang benar-benar siap dijalankan, bukan sekadar mockup
atau potongan kode.

Berikan: 1. Kode lengkap `index.html`. 2. Semua styling menggunakan
Tailwind CSS. 3. JavaScript untuk seluruh interaksi yang disebutkan. 4.
Konten contoh yang realistis dan konsisten. 5. Komentar pada bagian yang
perlu diganti, seperti nama toko, nomor WhatsApp, harga, alamat, dan
tautan media sosial.

Sebelum menyelesaikan, periksa kembali: - Semua tautan navigasi menuju
section yang benar. - Semua tombol CTA memiliki tujuan yang jelas. -
Menu mobile dan FAQ dapat digunakan. - Layout tidak rusak pada layar
mobile. - Tidak ada elemen yang saling bertumpuk. - Tidak ada error
JavaScript. - Tidak ada teks placeholder yang tidak sengaja tertinggal
selain data bisnis yang memang perlu diganti.

**Target akhir:** landing page florist yang terlihat seperti website
bisnis sungguhan, memiliki karakter brand yang kuat, menarik secara
visual, mudah digunakan, dan mendorong pengunjung untuk melihat katalog
serta melakukan pemesanan melalui WhatsApp.

------------------------------------------------------------------------

## Catatan kustomisasi sebelum digunakan

Ganti data contoh berikut sesuai bisnis sebenarnya:

  Data              Nilai contoh
  ----------------- ----------------------------
  Nama brand        Bloom & Blossom
  Nomor WhatsApp    08xxxxxxxxxx
  Instagram         @bloomandblossom
  Email             hello@bloomandblossom.com
  Alamat            Alamat toko
  Jam operasional   Senin--Sabtu, 08.00--17.00
  Mata uang         Rupiah (IDR)

Jika belum memiliki foto produk sendiri, gunakan foto stok berkualitas
tinggi yang relevan sebagai placeholder. Ganti seluruh foto tersebut
dengan foto produk asli sebelum website dipublikasikan.
