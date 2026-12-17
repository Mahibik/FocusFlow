<div align="center">

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="public/brand/logo-primary-lime.svg">
  <img src="public/brand/logo-primary.svg" alt="FocusFlow" width="320">
</picture>

### Rencanakan harinya. Jaga fokusnya. Lihat hasilnya.

Aplikasi produktivitas pribadi: tugas, timer Pomodoro yang bisa dipercaya, kalender dengan heatmap fokus, target, dan analitik.

![Laravel 13](https://img.shields.io/badge/Laravel-13-171717?style=for-the-badge&logo=laravel&logoColor=C6FF35)
![PHP 8.3+](https://img.shields.io/badge/PHP-8.3%2B-171717?style=for-the-badge&logo=php&logoColor=C6FF35)
![Tailwind v4](https://img.shields.io/badge/Tailwind-v4-171717?style=for-the-badge&logo=tailwindcss&logoColor=C6FF35)
![Vite 7](https://img.shields.io/badge/Vite-7-171717?style=for-the-badge&logo=vite&logoColor=C6FF35)
![MySQL 8](https://img.shields.io/badge/MySQL-8-171717?style=for-the-badge&logo=mysql&logoColor=C6FF35)

</div>

---

## Tentang proyek

**FocusFlow** adalah web app untuk orang yang ingin mengatur tugas dan menjaga fokus di satu tempat. Kamu mencatat tugas, menjalankan sesi Pomodoro, mengatur jadwal, menetapkan target, lalu melihat berapa menit fokus yang benar-benar terkumpul.

Dibangun mengikuti **FocusFlow PRD v1.3** sebagai aplikasi Laravel 13 monolit (Blade + JavaScript biasa, tanpa framework frontend).

Tampilannya mengikuti gaya *Minimalist Urban Editorial × Playful Graphic*: lime `#C6FF35`, aspal `#171717`, kertas `#F5F5F2`, dan hijau hutan `#397A36`.

## Fitur

### 🔐 Akun
- Daftar, masuk, keluar, dan "tetap masuk".
- Halaman profil: ubah nama, email, zona waktu, dan kata sandi.
- Setiap data milik satu pengguna dan tidak bisa dilihat pengguna lain.
- Akun baru langsung dapat pengaturan timer bawaan dan tiga kategori awal (Work, Study, Personal).

### 🏠 Dashboard
- Total fokus hari ini, tugas selesai, dan jumlah Pomodoro.
- Pelacak fokus mingguan.
- Daftar tugas hari ini dan jadwal yang akan datang.

### ✅ Tugas
- Buat, ubah, dan hapus tugas.
- Kategori berwarna, prioritas, status, dan tenggat.
- Pencarian dan filter.
- Status berubah seketika dan dikembalikan otomatis kalau server menolak.

### ⏱️ Pomodoro
- Tiga mode: fokus, istirahat pendek, istirahat panjang.
- Mulai, jeda, lanjut, reset, lewati, durasi custom, dan catatan sesi.
- Mode fokus tanpa gangguan.
- **Tahan refresh dan tahan tidur**: waktu dihitung dari timestamp server, jadi tab yang diam atau laptop yang sleep tetap menunjukkan waktu yang benar.
- Server menolak penyelesaian yang terlalu cepat, dan waktu jeda tidak ikut dihitung.

### 🎧 Musik
- Tempel link playlist Spotify dan putar langsung di halaman.
- Hanya link playlist `open.spotify.com` yang diterima, dan player memakai embed resmi Spotify.

### 📅 Kalender
- Heatmap fokus per bulan, tampilan minggu dan hari.
- Jadwal yang bisa dihubungkan ke tugas.
- Tenggat tugas muncul di kalender, dan ada panel detail untuk tiap hari.

### 🎯 Target
- Target menit fokus atau jumlah tugas selesai dalam rentang tanggal.
- Progres dihitung dari datamu sendiri, tidak pernah diketik manual.

### 📊 Analitik
- Fokus harian, mingguan, dan bulanan.
- Tren, perbandingan dengan periode sebelumnya, dan fokus per kategori (grafik Chart.js).

### ⚙️ Pengaturan
- Durasi fokus dan istirahat, interval istirahat panjang, target harian, mulai otomatis, dan suara.

### ✨ Gerak dan tampilan
- Transisi antarhalaman (fade out lalu fade in) lewat View Transitions API, dengan cadangan CSS untuk browser lain.
- Animasi timer, progres yang terisi, dan micro-interaction pada tombol.
- Semua animasi mengikuti `prefers-reduced-motion`.
- Fokus keyboard selalu terlihat, dialog memakai `<dialog>` bawaan browser, dan timer diumumkan ke pembaca layar.
- Halaman masuk dan daftar dengan kartu di tengah dan dekorasi bertema.

## Tech stack

| Bagian | Teknologi |
| --- | --- |
| Backend | Laravel 13, PHP 8.3+, Eloquent |
| Tampilan | Blade, Tailwind CSS v4 |
| Interaksi | JavaScript biasa (ES modules) |
| Grafik | Chart.js 4 |
| Build | Vite 7 |
| Database | MySQL 8 (tes memakai SQLite in-memory) |
| Font | Bricolage Grotesque dan Inter, di-host sendiri lewat Fontsource |

## Cara menjalankan (Windows, XAMPP)

**Syarat:** PHP 8.3+, Composer, Node 20.19+, MySQL 8 (XAMPP).

1. Nyalakan **MySQL** di XAMPP, lalu buat database kosong, misalnya `focusflow_app`, di phpMyAdmin.
2. Di folder proyek:
   ```bash
   composer install
   copy .env.example .env
   php artisan key:generate
   ```
3. Buka `.env` dan isi:
   ```
   DB_DATABASE=focusflow_app
   DB_USERNAME=root
   DB_PASSWORD=
   ```
4. Buat tabel dan akun demo:
   ```bash
   php artisan migrate
   php artisan db:seed
   ```
5. Pasang paket frontend:
   ```bash
   npm install
   ```
6. Jalankan **dua terminal** sekaligus:
   ```bash
   # terminal 1 (biarkan terus jalan)
   npm run dev

   # terminal 2
   php artisan serve
   ```
7. Buka `http://127.0.0.1:8000`.

**Akun demo:** `demo@focusflow.com` / `password123`

> Tidak mau dua terminal? Jalankan `npm run build` sekali, lalu hanya `php artisan serve`. Ulangi `npm run build` setiap kali CSS berubah.

File `.env` tidak ikut di repositori. Jangan pernah meng-commit `.env` milikmu.

## Cara timer tetap jujur

- Browser hanya **menampilkan** hitungan mundur. Waktunya dihitung dari timestamp server, bukan dari menghitung detik, jadi tab yang dibatasi atau tidur tetap benar.
- Durasi, status, dan detik fokus di database ditentukan oleh `App\Services\TimerService`. Klien hanya meminta selesai ketika waktunya habis, dan server menolak kalau tidak setuju.
- Jeda, lanjut, reset, lewati, dan selesai berjalan dalam transaksi yang mengunci baris pengguna, jadi dua tab tidak bisa saling bentrok atau membuat sesi aktif kedua.
- Refresh, kembali ke tab, atau kembali online memulihkan keadaan dari server. Sesi yang berakhir saat kamu pergi diselesaikan pada waktu seharusnya.
- Hanya sesi fokus yang selesai yang dihitung di statistik. Reset, lewati, dan istirahat tidak dihitung. Menghapus tugas tidak menghapus riwayat fokusnya.

## Zona waktu

Waktu disimpan dalam UTC. Setiap pengguna punya zona waktu sendiri (diatur saat daftar, bisa diubah di Profil), dan total harian, kalender, serta heatmap memakai tengah malam lokal pengguna.

## Struktur proyek

```
app/Http/Controllers     satu controller per area (validasi, panggil service, kembalikan view)
app/Services             TimerService, FocusStatsService, GoalProgressService
app/Support              SpotifyPlaylist (validasi link), Format
app/Models               model Eloquent
database/migrations      8 tabel: users, categories, tasks, pomodoro_sessions,
                         timer_settings, schedules, goals, playlists
database/seeders         akun demo
resources/views          view Blade dan komponen
resources/css/app.css    design system (token @theme Tailwind v4 + komponen ff-*)
resources/js             app.js, modules/ (bersama), pages/ (pomodoro, analytics)
public/brand             logo SVG, favicon, apple-touch-icon
tests                    tes unit dan fitur PHPUnit
```

## Keamanan

- Perlindungan CSRF di semua form dan endpoint JSON.
- Kepemilikan data dicek di setiap record dan responsnya 404, jadi keberadaan data orang lain tidak terungkap.
- Warna divalidasi sebelum masuk ke inline style. URL Spotify dipecah jadi ID playlist lalu dibangun ulang, jadi iframe tidak bisa menunjuk ke host lain.
- Masuk dan daftar dibatasi lajunya (rate limit).

## Tes

```bash
php artisan test
```

Tes berjalan di SQLite in-memory, jadi tidak butuh server database. Isinya: integritas timer, isolasi data antar pengguna, statistik, autentikasi, validasi link Spotify, dan helper format.

### Status pengujian

Supaya jujur tentang apa yang sudah dan belum diuji:

| Sudah diuji | Belum diuji |
| --- | --- |
| Logika timer di browser (Chromium) terhadap backend tiruan: mulai, jeda, lanjut, selesai, refresh, selisih jam, offline, reduced motion, layar 390 px | Suite PHPUnit (`php artisan test`) belum pernah dijalankan |
| Validasi link Spotify dan helper format (pemeriksaan PHP murni) | Grafik Chart.js belum pernah dirender di lingkungan pembuatan |
| Layout halaman masuk, posisi dialog, dan hasil kompilasi CSS | Aplikasi Laravel utuh belum pernah dijalankan di lingkungan pembuatan; migrasi dan login dijalankan oleh pengguna |

Silakan jalankan `php artisan test` di komputermu dan laporkan kalau ada yang gagal.

---

<div align="center">

Dibuat dengan 💚 dan secangkir fokus.

**FocusFlow** · Laravel 13 · PRD v1.3

</div>
