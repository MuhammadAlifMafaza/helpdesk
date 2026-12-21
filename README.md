<p>
    <img src="public/branding/logo-tag.svg" alt="Helpdesk System IWIMA" width="960">
</p>

# Helpdesk System IWIMA

Sistem web internal untuk mengelola layanan perbaikan, pengajuan barang, aktivitas teknisi, monitoring proses, dan pelaporan pada Bidang Pelayanan dan Perawatan Infrastruktur Institut Widya Pratama (IWIMA), Kota Pekalongan.

## Cakupan Fitur

- **Pemohon:** membuat dan memantau tiket perbaikan serta pengajuan barang miliknya.
- **Teknisi:** menangani tiket, mencatat kegiatan, dan memantau proses layanan.
- **Admin:** mengelola layanan, tindak lanjut, data pengguna, master ruangan dan kategori, monitoring, serta laporan.
- **Super Admin:** akses panel staf dan pengelolaan role/permission melalui Filament Shield, di samping fungsi administratif.
- **Semua pengguna terautentikasi:** profil, kata sandi, preferensi akun, dan notifikasi aplikasi.
- **Laporan staf:** laporan perbaikan, permintaan barang, dan kegiatan teknisi yang dapat difilter dan diekspor sesuai opsi pada halaman masing-masing.

Menu dan aksi yang tersedia dapat berbeda menurut role serta permission akun.

## Alur Layanan

![Diagram alur layanan Helpdesk IWIMA](public/images/helpdesk-flow.svg)

## Teknologi

Laravel 13, PHP 8.5 (kompatibel dengan batas proyek `^8.3`), Filament 5, Livewire 4, MySQL/MariaDB, Spatie Laravel Permission, Laravel Reverb/Echo, Laravel Excel, DomPDF, PHPWord, Vite, dan Tailwind CSS 4. Versi paket yang benar-benar terpasang mengikuti `composer.lock` dan `package-lock.json`.

## Persyaratan

- PHP 8.3 atau lebih baru dan ekstensi yang diperlukan Laravel serta dependensi proyek.
- Composer.
- Node.js dan npm.
- MySQL atau MariaDB (atau koneksi database Laravel lain yang dikonfigurasi).

## Instalasi Lokal

```bash
git clone https://github.com/MuhammadAlifMafaza/helpdesk.git
cd helpdesk
composer install
cp .env.example .env
php artisan key:generate
```

Isi konfigurasi database pada `.env`, lalu siapkan skema dan aset:

```bash
php artisan migrate
npm install
npm run build
```

Pastikan akun dan role awal disiapkan sesuai prosedur administrator proyek. Repository tidak mendokumentasikan kredensial akun contoh.

Contoh konfigurasi database:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=helpdesk_db
DB_USERNAME=root
DB_PASSWORD=
```

## Menjalankan Aplikasi

Untuk lingkungan pengembangan, Composer menyediakan proses server Laravel, queue listener, Reverb, dan Vite:

```bash
composer run dev
```

Panel tersedia pada `/admin` untuk admin, teknisi, dan super admin; `/pemohon` untuk pemohon. URL dasar ditentukan oleh `APP_URL` dan konfigurasi server.

## Notifikasi dan Layanan Pendukung

Notifikasi tersimpan di database dan panel memeriksa notifikasi secara berkala. Pembaruan realtime menggunakan Laravel Reverb/Echo apabila layanan broadcasting dan queue telah dikonfigurasi serta berjalan. Pengguna dapat mengatur preferensi notifikasi dari **Pengaturan akun**.

## Keamanan dan Akses

Akses panel dibatasi oleh role. Pemohon bekerja pada data layanan miliknya; tindakan staf dibatasi oleh role dan permission yang berlaku. Jangan menyimpan `APP_KEY`, kredensial email, atau secret Reverb di repository. Konfigurasikan pengiriman email sebelum mengandalkan reset kata sandi melalui email.

## Pengujian

Project menggunakan PHPUnit. Konfigurasi test memakai SQLite in-memory dan tidak menggunakan database operasional. Jalankan seluruh suite dari salinan project lokal:

```bash
php artisan test --compact
```

### Hasil pengujian lokal

Berikut adalah hasil terakhir yang tercatat dalam dokumentasi proyek, dari pengujian lokal pada **5 Desember 2026**. Test otomatis dijalankan pada lingkungan pengembangan lokal; benchmark HTTP menggunakan Laragon Apache dan database uji terisolasi. Hasil ini tidak dijalankan ulang terhadap checkout saat ini.

| Metrik                         |                  Hasil lokal yang tercatat |
| ------------------------------ | -----------------------------------------: |
| PHPUnit                        | 113 test lulus; 464 assertion; 48,10 detik |
| Durasi benchmark HTTP          |                   Sekitar 4 menit 20 detik |
| Jumlah Request HTTP            |                                     11.136 |
| Kegagalan HTTP                 |                                         0% |
| Pemeriksaan respons            |                   17.748 / 17.748 berhasil |
| Durasi request p95 keseluruhan |                                 1,59 detik |
| Durasi request maksimum        |                                 8,33 detik |
| Beban HTTP puncak              |                      50 virtual users (VU) |
| p95 daftar pengajuan pemohon   |                                 2,01 detik |
| p95 daftar pengajuan admin     |                                 2,14 detik |

Sasaran p95 keseluruhan di bawah 2 detik tercapai pada benchmark tersebut, tetapi p95 kedua perjalanan daftar pengajuan berada di atas sasaran itu. Pengujian berhenti pada 50 VU, sehingga titik jenuh dan kapasitas di atas beban tersebut belum diketahui. Angka ini hanya menggambarkan skenario dan mesin lokal saat pengujian; bukan pengukuran kapasitas server produksi dan tidak dapat dipakai untuk memperkirakan performa deployment tanpa pengujian terpisah di lingkungan yang disetujui.

## Lisensi

Proyek mencantumkan MIT License; lihat [LICENSE](LICENSE). Penggunaan institusional tetap mengikuti kebijakan resmi IWIMA.
