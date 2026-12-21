# Buku Panduan Pengguna Helpdesk IWIMA

**Panduan operasional aplikasi web**  
Institut Widya Pratama · Bidang Pelayanan dan Perawatan Infrastruktur

> Panduan ini merangkum fungsi yang tersedia pada kode aplikasi. Label menu dan tombol dapat berbeda bila administrator mengubah permission. Antarmuka dapat berkembang; gunakan menu yang tampil pada akun Anda sebagai acuan akses.

![Alur layanan Helpdesk IWIMA](public/images/helpdesk-flow.svg)

## Daftar Isi

1. [Mengenal aplikasi](#1-mengenal-aplikasi)
2. [Akses dan masuk](#2-akses-dan-masuk)
3. [Peran dan hak akses](#3-peran-dan-hak-akses)
4. [Panduan Pemohon](#4-panduan-pemohon)
5. [Panduan Teknisi](#5-panduan-teknisi)
6. [Panduan Admin](#6-panduan-admin)
7. [Panduan Super Admin](#7-panduan-super-admin)
8. [Fitur bersama: akun dan notifikasi](#8-fitur-bersama-akun-dan-notifikasi)
9. [Status dan istilah](#9-status-dan-istilah)
10. [Pemecahan masalah](#10-pemecahan-masalah)

## 1. Mengenal aplikasi

Helpdesk IWIMA mencatat kebutuhan layanan dari pengajuan sampai tindak lanjut. Sistem menyediakan dua area kerja: panel Pemohon di `/pemohon` dan panel staf di `/admin`. Halaman awal `/` menampilkan informasi layanan dan mengarahkan pengguna yang sudah masuk ke panel sesuai perannya.

### Modul utama

| Modul | Fungsi yang tersedia |
|---|---|
| Dashboard | Ringkasan berbeda untuk pemohon, teknisi, admin, dan super admin; menampilkan statistik, grafik, aktivitas atau data layanan terbaru sesuai role. |
| Tiket Perbaikan | Pelaporan kerusakan, pemilihan lokasi dan kepemilikan aset, deskripsi keluhan, tindak lanjut staf, percakapan, dan riwayat. |
| Pengajuan Barang | Permintaan barang dengan kategori, nama, jumlah, kebutuhan teknis, alasan, serta referensi berupa gambar atau tautan. Admin menilai dan mencatat hasil proses. |
| Catatan Kegiatan | Pencatatan kegiatan teknisi berdasarkan tanggal, ruangan, petugas (dapat lebih dari satu), dan uraian pekerjaan. |
| Monitoring | Timeline tiket dan pengajuan untuk melihat perubahan status, pelaku, waktu, dan deskripsi aktivitas. Pemohon melihat timeline pada layanan miliknya. |
| Laporan | Rekap laporan perbaikan, permintaan barang, dan kegiatan teknisi; halaman laporan menyediakan filter dan opsi dokumen yang tersedia. |
| Master Data | Pengelolaan ruangan dan kategori barang untuk referensi formulir layanan. |
| Manajemen Pengguna | Pengelolaan akun dan role oleh admin/super admin, dengan batasan khusus untuk akun super admin dan akun sendiri. |
| Akun | Profil, keamanan kata sandi, preferensi, dan notifikasi database. |

## 2. Akses dan masuk

1. Buka alamat aplikasi yang diberikan oleh pengelola.
2. Pada halaman masuk, masukkan **Username / ID atau email** dan kata sandi yang terdaftar.
3. Pilih **Masuk**. Sistem membuka panel sesuai role akun.
4. Jika sesi berakhir, masuk kembali menggunakan akun yang sama.

Pemohon dan staf menggunakan halaman masuk aplikasi. Alamat panel staf adalah `/admin`; panel pemohon adalah `/pemohon`. Jika mencoba membuka panel yang tidak sesuai role, aplikasi mengarahkan ke panel yang sesuai. Akun tanpa role yang diakui tidak dapat membuka panel.

### Lupa kata sandi

1. Pada halaman masuk pemohon, pilih tautan lupa kata sandi.
2. Masukkan alamat email akun dan kirim permintaan.
3. Buka tautan reset yang dikirim melalui email, lalu masukkan kata sandi baru dan konfirmasinya.
4. Masuk dengan kata sandi baru.

Reset staf tersedia dari halaman autentikasi staf. Fitur ini memerlukan email dan layanan pengiriman email yang dikonfigurasi oleh pengelola. Tautan reset memiliki masa berlaku yang ditangani aplikasi.

## 3. Peran dan hak akses

| Peran | Panel | Akses utama |
|---|---|---|
| **Pemohon** | `/pemohon` | Dashboard pribadi; membuat, melihat, dan mengelola layanan milik sendiri sesuai status; melihat timeline layanan sendiri; profil, preferensi, keamanan, dan notifikasi. Tidak dapat masuk ke panel staf. |
| **Teknisi** | `/admin` | Dashboard teknisi; melihat dan menangani tiket sesuai permission; mencatat kegiatan teknisi; melihat monitoring dan laporan jika diizinkan. Tidak memiliki menu manajemen pengguna, master data, atau keputusan admin kecuali permission memberikan akses. |
| **Admin** | `/admin` | Dashboard operasional; mengelola tiket dan pengajuan, mengambil keputusan tindak lanjut, mengelola kegiatan teknisi, monitoring, laporan, master ruangan/kategori, dan akun pengguna sesuai permission. Admin tidak dapat mengubah atau menghapus akun super admin. |
| **Super Admin** | `/admin` | Akses administratif, termasuk pengelolaan pengguna dan role/permission melalui Filament Shield. Penghapusan akun super admin dibatasi agar tidak menghapus akun sendiri atau super admin terakhir. |

> Hak efektif berasal dari role dan permission yang diberikan. Menu yang tidak muncul berarti akun tidak memiliki akses pada fitur tersebut; hubungi administrator bila akses kerja diperlukan.

## 4. Panduan Pemohon

### 4.1 Dashboard pemohon

Dashboard menampilkan kartu statistik tiket dan pengajuan, grafik aktivitas layanan, serta daftar tiket dan pengajuan terbaru. Pilih item terbaru atau buka menu **Pelayanan** untuk melihat daftar lengkap.

### 4.2 Membuat tiket perbaikan

1. Buka **Pelayanan → Tiket Perbaikan**, lalu pilih **Buat Tiket Perbaikan**.
2. Pilih **Lokasi** dari ruangan aktif.
3. Pilih **Kepemilikan**: Inventaris Kantor, Pribadi, atau Lainnya.
4. Isi **Keluhan** dengan ringkasan singkat dan **Deskripsi** dengan rincian masalah.
5. Simpan tiket. Nomor/kode tiket dan status akan ditampilkan pada daftar atau halaman detail.
6. Buka detail tiket untuk mengikuti perubahan dan membaca atau mengirim pesan bila fungsi percakapan tersedia pada tiket tersebut.

> Isi lokasi dan uraian yang cukup spesifik agar staf dapat memahami titik masalah. Form tiket mensyaratkan lokasi, kepemilikan, keluhan, dan deskripsi.

### 4.3 Memantau tiket dan komunikasi

1. Buka **Pelayanan → Tiket Perbaikan**.
2. Cari tiket pada daftar, gunakan pencarian/filter yang tersedia, lalu buka detailnya.
3. Periksa status, hasil penanganan, dan informasi teknisi.
4. Buka **Monitoring → Timeline Perbaikan** untuk melihat urutan aktivitas dan pembaruan.
5. Pada tampilan detail, gunakan **Kirim Pesan** untuk menyampaikan informasi tambahan. Tulis pesan, lalu kirim; pembaruan baru muncul pada percakapan/timeline.

### 4.4 Membuat pengajuan barang

1. Buka **Pelayanan → Pengajuan Barang**, lalu pilih **Buat Pengajuan Barang**.
2. Pilih kategori barang yang sesuai dan ketik nama barang. Nama barang diisi langsung, tidak dipilih dari katalog barang.
3. Isi jumlah (bilangan bulat minimal 1), alasan/tujuan, dan spesifikasi teknis bila diperlukan.
4. Pada **Contoh Barang**, pilih **Unggah gambar** atau **Masukkan tautan**. Gambar menerima JPEG, PNG, atau WebP maksimal 5 MB; tautan harus berupa URL yang valid. Pilih salah satu jenis referensi.
5. Simpan. Buka detail pengajuan untuk membaca status, hasil, dan pembaruan proses.
6. Buka **Monitoring → Timeline Pengajuan** untuk melihat riwayat aktivitas.

Pengajuan hanya dapat diedit sesuai status dan kebijakan akses yang diterapkan. Jika tombol edit tidak tersedia, proses sudah berada pada tahap yang tidak mengizinkan perubahan atau permission akun membatasi tindakan.

### 4.5 Memperbarui profil dan preferensi

Gunakan menu pengguna di bagian atas panel. Petunjuk terperinci tersedia pada [Fitur bersama](#8-fitur-bersama-akun-dan-notifikasi).

## 5. Panduan Teknisi

### 5.1 Dashboard dan daftar kerja

Dashboard teknisi berisi ringkasan pekerjaan, tiket aktif, grafik aktivitas, dan ringkasan status. Pilih tiket dari dashboard atau buka **Service Desk → Tiket Perbaikan** untuk melihat daftar sesuai akses.

### 5.2 Menangani tiket

1. Buka tiket yang akan ditangani dan periksa lokasi, kepemilikan, keluhan, deskripsi, serta riwayat.
2. Gunakan aksi **Ambil Tiket** bila tiket belum memiliki penanggung jawab dan aksi tersebut tersedia.
3. Lakukan pemeriksaan/pekerjaan. Catat perkembangan melalui aksi pada halaman tiket atau percakapan yang disediakan.
4. Setelah pekerjaan selesai, gunakan aksi penyelesaian yang tersedia dan isi hasil/catatan penanganan bila diminta.
5. Pantau perubahan pada status dan timeline. Perubahan status dan pesan dapat mengirim notifikasi kepada pihak terkait.

Aksi **Tolak** dan **Buka kembali/Reopen** ditampilkan menurut status serta role/permission. Teknisi tidak otomatis memiliki seluruh aksi admin; ikuti kontrol yang ditampilkan pada detail tiket.

### 5.3 Mencatat kegiatan teknisi

1. Buka **Teknisi → Catatan Kegiatan**, lalu pilih **Buat Catatan Kegiatan**.
2. Tentukan tanggal kegiatan dan ruangan.
3. Pilih satu atau lebih **Nama Petugas**. Akun teknisi/admin dapat terisi sebagai pilihan awal bila sesuai.
4. Tulis uraian kegiatan secara jelas, lalu simpan.
5. Periksa daftar untuk memastikan catatan tercatat. Teknisi mengelola catatannya sesuai batas akses; admin/super admin dapat mengelola lintas petugas sesuai permission.

### 5.4 Monitoring dan laporan

Gunakan **Monitoring → Timeline Perbaikan** untuk meninjau aktivitas tiket. Jika diizinkan, menu **Laporan** menyediakan rekap dan filter periode. Langkah ekspor ada pada [Laporan Admin](#65-laporan-operasional).

## 6. Panduan Admin

### 6.1 Dashboard admin

Dashboard admin/super admin menampilkan ringkasan layanan, tren layanan, grafik status, tiket terbaru, dan pengajuan terbaru. Gunakan ringkasan untuk memilih pekerjaan yang perlu ditinjau; buka item untuk masuk ke detail.

### 6.2 Mengelola tiket perbaikan

1. Buka **Service Desk → Tiket Perbaikan**.
2. Gunakan pencarian, filter status/tanggal/lokasi/kepemilikan yang tersedia untuk menemukan tiket.
3. Buka detail untuk melihat pemohon, lokasi, keluhan, deskripsi, status, hasil, dan timeline.
4. Perbarui data atau jalankan aksi yang sesuai: ambil/assign pekerjaan, kirim pesan, tandai selesai, tolak, atau buka kembali jika tersedia.
5. Isi alasan atau hasil yang diminta pada dialog konfirmasi, lalu simpan.
6. Pastikan status dan timeline mencerminkan keputusan. Aksi sensitif dibatasi berdasarkan role dan keadaan tiket.

### 6.3 Memproses pengajuan barang

1. Buka **Service Desk → Pengajuan Barang** dan cari pengajuan melalui filter atau pencarian.
2. Buka detail; periksa pemohon, kategori, nama barang, jumlah, spesifikasi, alasan, dan referensi.
3. Gunakan aksi untuk menerima/memproses, menyelesaikan, menolak, atau membuka kembali pengajuan sesuai tahap yang tersedia.
4. Masukkan alasan penolakan, alasan buka kembali, atau catatan penyelesaian jika diminta.
5. Simpan dan verifikasi hasil serta aktivitasnya pada **Monitoring → Timeline Pengajuan**.

Admin dapat mengelola data pengajuan dan aksi pemulihan/penghapusan sesuai permission. Penghapusan permanen hanya tersedia bagi super admin; data yang dihapus atau dipulihkan dapat ditampilkan melalui filter data terhapus.

### 6.4 Master data dan pengguna

**Master Ruangan** mengelola nama ruangan, gedung, dan status aktif. Ruangan aktif digunakan pada formulir layanan; menonaktifkan ruangan mencegah pilihan baru tanpa menghilangkan referensi pada record lama.

**Master Kategori Barang** mengelola kategori yang tersedia untuk pengajuan. Kategori nonaktif/terhapus tidak ditawarkan pada pengajuan baru, tetapi kategori lama tetap dapat dibaca pada record terkait.

Pada **Master Data → Manajemen Pengguna**, admin yang berizin dapat:

1. Membuat pengguna dengan nama, identitas login/email, unit/bidang, kata sandi, dan role yang diizinkan.
2. Melihat, mencari, serta mengubah data pengguna yang berada dalam batas kewenangannya.
3. Menghapus pengguna lain bila diizinkan; admin tidak dapat mengedit atau menghapus super admin. Penghapusan akun sendiri dan super admin terakhir dibatasi.

### 6.5 Laporan operasional

Laporan tersedia untuk **Perbaikan**, **Permintaan Barang**, dan **Kegiatan Teknisi**. Akses ditentukan oleh permission. Pada halaman laporan:

1. Pilih laporan yang dibutuhkan.
2. Atur filter periode atau filter lain yang tersedia (misalnya bulan/tahun atau tanggal awal/akhir).
3. Tinjau data yang tampil.
4. Buka **Export Dokumen** dan pilih format yang tersedia pada halaman tersebut. Implementasi menyediakan Excel, PDF, serta Print Preview pada laporan; pilihan Word ditampilkan pada beberapa halaman sebagai fitur yang belum tersedia (coming soon).
5. Untuk Print Preview, gunakan dialog cetak browser dan pilih printer atau simpan sebagai PDF.

Ekspor menggunakan filter laporan aktif. Periksa rentang tanggal dan hasil sebelum membagikan dokumen.

## 7. Panduan Super Admin

Super admin menggunakan panel `/admin` dan mewarisi fungsi staf yang diizinkan. Peran ini juga dapat mengakses **Filament Shield** untuk mengelola role dan permission resource.

1. Buka grup **Filament Shield** pada navigasi.
2. Pilih role atau permission yang perlu dikelola.
3. Tinjau izin resource/aksi sebelum menyimpan perubahan.
4. Minta pengguna terkait masuk kembali atau muat ulang panel untuk melihat navigasi sesuai akses terbarunya.

Perubahan permission berdampak pada fitur yang dapat dibuka atau dijalankan. Kelola akses sesuai tanggung jawab operasional institusi. Pengelolaan akun super admin memiliki pembatas: tidak dapat menghapus akun sendiri atau super admin terakhir.

## 8. Fitur bersama: akun dan notifikasi

### 8.1 Profil

1. Buka menu pengguna → **Profil**.
2. Pilih **Edit** untuk mengubah nama lengkap, email, atau unit/bidang.
3. Username/ID bersifat hanya baca.
4. Simpan perubahan; gunakan **Batal** untuk membuang perubahan yang belum disimpan.

### 8.2 Keamanan kata sandi

1. Buka menu pengguna → **Keamanan akun**.
2. Pilih **Edit**.
3. Masukkan kata sandi saat ini, kata sandi baru, dan konfirmasi yang sama.
4. Simpan. Kata sandi baru harus minimal 8 karakter dan diverifikasi terhadap kata sandi saat ini.

### 8.3 Preferensi akun

1. Buka menu pengguna → **Pengaturan akun**.
2. Pilih **Edit**.
3. Atur bahasa (Indonesia/English), zona waktu, tema (sistem/terang/gelap), dan preferensi notifikasi.
4. Simpan untuk menerapkan preferensi; pilih batal untuk mengembalikan nilai tersimpan.

### 8.4 Notifikasi

Ikon notifikasi pada panel menampilkan notifikasi database akun, termasuk pembaruan layanan yang relevan. Buka ikon untuk membaca notifikasi; penandaan dibaca mengikuti kontrol yang tampil. Panel melakukan polling berkala sekitar 30 detik. Pembaruan realtime tersedia jika koneksi Reverb/Echo di lingkungan aplikasi aktif. Preferensi notifikasi dapat diubah melalui pengaturan akun.

### 8.5 Keluar

Gunakan menu pengguna dan pilih **Keluar**. Jika memakai komputer bersama, selalu keluar setelah selesai.

## 9. Status dan istilah

Status dasar tiket perbaikan yang digunakan aplikasi adalah **Open** (baru/terbuka), **In Progress** (sedang ditangani), dan **Close** (ditutup/selesai). Pengajuan barang memiliki status dan hasil prosesnya sendiri yang ditampilkan pada daftar/detail; aksi yang tersedia bergantung pada tahap pengajuan. Timeline mencatat waktu, aktor, aktivitas, deskripsi, dan perubahan status jika tersedia.

| Istilah | Arti dalam panduan |
|---|---|
| Pemohon | Pengguna yang mengajukan layanan dan memantau record miliknya. |
| Tiket | Catatan permintaan bantuan perbaikan. |
| Pengajuan | Permintaan kebutuhan barang untuk ditinjau dan diproses. |
| Timeline | Riwayat aktivitas proses layanan. |
| Permission | Izin yang mengendalikan akses menu, halaman, atau aksi tertentu. |

## 10. Pemecahan masalah

| Kondisi | Langkah yang dapat dilakukan |
|---|---|
| Tidak bisa masuk | Periksa Username/ID atau email dan kata sandi. Gunakan reset kata sandi; hubungi administrator bila akun belum aktif atau email tidak tersedia. |
| Panel mengarahkan ke halaman lain atau menolak akses | Pastikan menggunakan akun dengan role yang sesuai. Minta administrator memeriksa role dan permission. |
| Menu atau tombol tidak tampak | Akses mungkin tidak diberikan, record mungkin tidak memenuhi tahap aksi, atau menu sedang berada dalam grup navigasi yang terlipat. |
| Ruangan/kategori tidak ada di pilihan | Data mungkin tidak aktif. Hubungi admin untuk memeriksa Master Data. |
| Gambar contoh barang gagal diunggah | Gunakan JPEG, PNG, atau WebP dengan ukuran maksimal 5 MB. |
| Notifikasi tidak langsung muncul | Muat ulang panel dan periksa ikon notifikasi. Pembaruan realtime membutuhkan layanan broadcasting yang aktif; polling notifikasi berjalan berkala. |
| Reset kata sandi tidak menerima email | Pastikan email benar dan hubungi pengelola agar konfigurasi layanan email diperiksa. |
| Ekspor atau cetak tidak sesuai | Tinjau filter dan periode terlebih dahulu. Untuk Print Preview, aktifkan dialog cetak browser dan pilih tujuan keluaran. |

Untuk masalah yang belum terselesaikan, sampaikan kepada pengelola sistem nama akun, waktu kejadian, modul, dan pesan kesalahan. Hindari mengirim kata sandi atau kode rahasia.

---

**Aset visual:** repository menyediakan diagram alur `public/images/helpdesk-flow.svg` dan logo. Tidak ditemukan screenshot antarmuka pengguna yang tersimpan di repository saat panduan ini disusun; karena itu panduan menggunakan diagram alur dan menyebut nama menu aktual sebagai pengganti tangkapan layar.
