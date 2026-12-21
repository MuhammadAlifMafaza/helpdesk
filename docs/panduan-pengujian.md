# Panduan Pengujian Helpdesk IWIMA

Panduan ini menjelaskan cara menjalankan pengujian aplikasi dari komputer lokal, termasuk jika akses ke server hanya melalui SFTP. Gunakan lokal atau staging yang disetujui untuk test beban.

> **Penting:** jangan jalankan stress test atau skenario tulis terhadap produksi tanpa persetujuan eksplisit. Skrip load test yang ada membuat tiket/pengajuan/pesan dan mengubah status.

## 1. Peta pengujian

| Jenis | Status project |
|---|---|
| Test otomatis | PHPUnit tersedia; konfigurasi memakai SQLite in-memory. |
| Pest | Belum menjadi dependency langsung atau test runner yang dikonfigurasi. |
| Load test HTTP/Reverb | k6 tersedia di tests/load; skrip membatasi target ke host lokal. |
| HTTP load test manual | JMeter dapat dijalankan dari komputer penguji ke target yang bisa diakses. |
| Kondisi jaringan | Perlu traffic shaper pada perangkat/VM/proxy; JMeter bukan network shaper. |

JMeter dari luar jaringan internal mengukur gabungan koneksi penguji, rute internet, dan server. Hasil tersebut berguna untuk pengalaman pengguna dari lokasi itu, tetapi tidak mengisolasi performa aplikasi.

## 2. Akses SFTP dan lingkungan lokal

SFTP hanya untuk transfer file. SFTP tidak menyediakan terminal untuk menjalankan Artisan/PHPUnit atau melihat CPU, memori, PHP worker, dan metrik database. Jalankan test otomatis pada checkout lokal, atau minta pengelola server menyiapkan staging dan observabilitas.

Siapkan salinan project lokal, PHP/dependensi, Composer, Node.js/npm, dan database lokal khusus pengujian. Jangan menggunakan database produksi. Di PowerShell, dari folder repository:

~~~powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
~~~

Konfigurasikan database lokal di .env. Siapkan schema/aset bila dibutuhkan:

~~~powershell
php artisan migrate
npm install
npm run build
~~~

Seeder load test project memiliki guard environment local/testing. Jangan menghapus atau melewati guard itu; jangan gunakan seeder load pada database operasional.

## 3. PHPUnit

Project menggunakan PHPUnit. phpunit.xml menggunakan SQLite in-memory, cache/session array, mail array, queue synchronous, dan broadcast nonaktif pada test.

Jalankan seluruh suite:

~~~powershell
php artisan test --compact
~~~

Jalankan suite Feature:

~~~powershell
vendor/bin/phpunit --testsuite Feature
~~~

Jalankan file atau filter tertentu:

~~~powershell
php artisan test --compact tests/Feature/AuthenticationIdentifierTest.php
php artisan test --compact --filter=test_pemohon_can_login_with_institutional_id
~~~

Catat jumlah test lulus/gagal, assertion, durasi, dan error. Setelah memperbaiki kegagalan, jalankan ulang test terkait lalu suite terdampak.

Laporan project mencatat hasil historis **113 test lulus, 464 assertion, 48,10 detik**. Angka itu berlaku untuk snapshot dan mesin saat dicatat; jalankan suite ulang untuk hasil terbaru. Jumlah assertion bukan persentase coverage.

## 4. Pest

Pest belum dipasang/dikonfigurasi. Jalankan test yang sudah ada dengan PHPUnit. Pest opsional jika ingin menulis test baru dengan sintaks Pest; instalasi atau perubahan dependency perlu dilakukan di branch/salinan lokal setelah disepakati. Tidak perlu memigrasikan test PHPUnit yang ada dan jangan memasang dependency lewat SFTP/di server.

## 5. Load test k6 yang sudah tersedia

- tests/load/helpdesk.js menguji perjalanan pemohon dan admin.
- tests/load/reverb.js menguji handshake WebSocket.

Skrip HTTP melakukan login, membuka halaman, membuat tiket/pengajuan, mengirim pesan, membuka laporan, dan memperbarui status. Skrip memvalidasi host agar hanya berjalan pada target lokal. Gunakan akun lokal sintetis, database terisolasi, dan baca environment variable yang disyaratkan di awal skrip. Jangan arahkan skrip ini ke produksi.

Hasil lokal historis yang tercatat: 11.136 request; 0% HTTP gagal; 17.748/17.748 checks lulus; p95 1,59 detik; puncak 50 virtual users. p95 daftar pengajuan pemohon/admin masing-masing 2,01/2,14 detik. Hasil ini tidak mewakili server produksi. Belum ada hasil angka Reverb tersimpan.

## 6. JMeter: test HTTP dasar

Mulai dengan request GET aman ke halaman publik. Jangan mulai dengan transaksi tulis atau login otomatis.

1. Unduh JMeter dan gunakan Java sesuai versi JMeter yang dipilih.
2. Buat Test Plan dan Thread Group: 1 user, ramp-up 1 detik, 1 loop untuk smoke test.
3. Tambahkan HTTP Request Defaults: protocol https, host hd.iwima.ac.id.
4. Tambahkan HTTP Cookie Manager bila beberapa request perlu berbagi cookie sesi.
5. Tambahkan HTTP Request GET untuk / dan /login.
6. Tambahkan Response Assertion untuk kode/status halaman yang diharapkan. Tentukan apakah redirect diikuti atau diperiksa langsung.
7. Tambahkan View Results Tree hanya untuk debug 1 user; untuk pengukuran gunakan Summary Report/Aggregate Report.
8. Jalankan dan periksa request/error sebelum menaikkan beban.

> GET halaman tidak menguji seluruh aplikasi. Login dan aksi Filament/Livewire memerlukan cookie sesi, CSRF, serta payload Livewire yang valid. Jangan coba aksi tulis di produksi.

Untuk lokal atau staging yang disetujui, naikkan beban perlahan, misalnya 1 → 5 → 10 users dengan durasi singkat yang konsisten. Berhenti jika error naik, latency memburuk tajam, atau layanan terdampak. Simpan hasil JTL dan buat HTML report melalui CLI:

~~~powershell
jmeter -n -t .\helpdesk-smoke.jmx -l .\results\smoke.jtl -e -o .\results\html
~~~

Folder output HTML harus belum ada atau kosong. Periksa opsi yang tersedia di instalasi dengan jmeter -?.

Catat request count, error rate, throughput aktual, rata-rata dan p90/p95/p99 tiap endpoint, connect time jika relevan, versi kode, target, dan waktu. JMeter mengukur latency sampai respons awal; waktu response selesai dicatat terpisah. JMeter tidak merender browser atau menjalankan JavaScript. Rujuk [Component Reference](https://jmeter.apache.org/usermanual/component_reference.html) dan [Glossary](https://jmeter.apache.org/usermanual/glossary.html).

## 7. Profil kondisi jaringan

JMeter timer mengatur jeda/laju request, bukan bandwidth, packet loss, atau jitter jaringan. Untuk membentuk kondisi jaringan gunakan traffic shaper pada komputer/VM penguji, router lab, atau proxy yang dikendalikan tim. Jangan mengubah konfigurasi server.

| Profil | Cara memodelkan |
|---|---|
| Stabil/baseline | Tanpa shaping; ukur RTT aktual dari lokasi penguji. |
| Latency 70–100 ms | Tetapkan apakah angka itu RTT atau delay satu arah; terapkan delay stabil. |
| Tidak stabil | Tambahkan jitter; packet loss hanya pada lingkungan uji yang disetujui. |
| Bandwidth rendah | Batasi upload/download secara terpisah, contoh 256 Kbps atau 1 Mbps. |
| Bandwidth lebih tinggi | Ulangi pada contoh 5 Mbps lalu tanpa batas buatan. |

Angka tersebut titik uji contoh, bukan kategori baku. One-way delay 100 ms dapat menambah sekitar 200 ms RTT jika diterapkan pada dua arah. Catat apakah bandwidth berlaku total atau per arah/per user. 1 Mbps desimal = 1.000 Kbps.

Prosedur perbandingan:

1. Jalankan baseline tanpa shaping dengan beban yang sama.
2. Ubah satu faktor saja, misalnya RTT menjadi 80 ms, dan ulangi.
3. Kembalikan baseline sebelum menguji bandwidth/jitter berikutnya.
4. Bandingkan p95, error, dan throughput; jangan sekaligus mengubah jumlah user.
5. Catat lokasi penguji karena rute internet turut memengaruhi hasil ke server publik.

Windows tidak menyediakan pengaturan JMeter untuk membatasi bandwidth. Gunakan VM/proxy/network emulator yang disetujui atau minta administrator jaringan membuat profile. Jika shaping mengenai seluruh perangkat, tutup aktivitas lain, catat konfigurasi asal, dan pulihkan sesudah test. Hindari tool/driver jaringan yang tidak dikenal.

## 8. Deployment publik

JMeter dapat dijalankan dari perangkat jauh menuju HTTPS publik tanpa SSH; SFTP tidak terlibat dalam pengiriman HTTP. Namun, tanpa izin eksplisit, batasi produksi pada pemeriksaan manual atau GET ringan landing/login. Jangan stress test, melakukan login berulang, upload, atau membuat/mengubah record. Jangan gunakan akun/data nyata. Minta pengelola menyetujui jadwal, staging, pemantauan server/database, serta kriteria berhenti.

Tidak adanya SSH bukan hambatan untuk mengirim request HTTP, tetapi berarti penguji tidak memiliki kendali/observabilitas server. Untuk test beban, utamakan lokal/staging dengan data sintetis.

## 9. Template laporan

~~~text
Tanggal/waktu dan zona waktu:
Versi/commit aplikasi:
Lingkungan dan URL (tanpa rahasia):
Lokasi/koneksi penguji:
Tool dan versi:
Skenario/request:
Users, ramp-up, durasi:
Profil jaringan (RTT/one-way, jitter, loss, upload/download):
Request count dan throughput:
Error rate:
Latency rata-rata / p95 / p99:
Metrik server dari pengelola (jika tersedia):
Kesimpulan dan batas interpretasi:
~~~

Hapus cookie, token, password, email, IP internal, dan payload sensitif sebelum membagikan hasil.

## 10. Referensi

- PHPUnit config: phpunit.xml; tests: tests/Feature/.
- k6 scripts: tests/load/helpdesk.js dan tests/load/reverb.js.
- Seeder guard: app/LoadTestSeederGuard.php.
- Hasil historis: [Laporan Pengujian Sistem](laporan-pengujian-sistem.md).
- Apache JMeter: [Component Reference](https://jmeter.apache.org/usermanual/component_reference.html), [Glossary](https://jmeter.apache.org/usermanual/glossary.html), [Best Practices](https://jmeter.apache.org/usermanual/best-practices.html).
