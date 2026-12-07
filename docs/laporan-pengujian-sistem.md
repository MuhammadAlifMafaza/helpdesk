# Laporan Pengujian Sistem Helpdesk

**Tanggal pembaruan:** 5 Desember 2026  
**Ruang lingkup:** test otomatis PHPUnit, validasi fixture/seeder alur layanan, dan benchmark beban k6 yang hasilnya telah dicatat pada README.

## 1. Ringkasan

| Bagian | Hasil |
| --- | --- |
| PHPUnit saat laporan diperbarui | **113 tes lulus**, 464 assertion, 48,10 detik |
| Suite yang memiliki file test | Feature |
| Suite Unit | Direktori `tests/Unit` belum memiliki file test |
| Stress test HTTP yang tercatat | 11.136 request, 0% gagal, 17.748/17.748 checks lulus |
| Latensi HTTP keseluruhan yang tercatat | p95 1,59 detik; maksimum 8,33 detik |
| Beban HTTP maksimum yang tercatat | 50 virtual users (VU) |
| Stress test WebSocket | Skrip tersedia; hasil angka eksekusi tidak tersimpan pada dokumentasi/repository saat audit ini |

Hasil PHPUnit adalah hasil eksekusi ulang pada snapshot proyek tanggal laporan. Angka k6 merupakan hasil benchmark yang sebelumnya dicatat di README; file JSON/CSV keluaran mentah k6 tidak ditemukan, sehingga angka benchmark tidak dapat dihitung ulang secara independen pada pembaruan laporan ini.

## 2. Cara dan lingkungan pengujian

### PHPUnit

Konfigurasi `phpunit.xml` menjalankan suite `Unit` dan `Feature`, menggunakan SQLite `:memory:` untuk database test, serta menonaktifkan broadcast eksternal. Cache, mail, session, dan queue memakai driver test/local yang tidak mengirim operasi ke layanan eksternal.

Perintah yang dijalankan:

```bash
php artisan test --compact
```

Hasil terbaru: **113 passed (464 assertions), 48,10 detik**. Tidak ada laporan line/branch coverage yang dibuat; jumlah assertion bukan persentase code coverage.

### Stress test HTTP

Hasil benchmark yang tercatat menggunakan Laragon Apache lokal dan database uji terisolasi. Skenario mencakup perjalanan pemohon dan staff/admin: membuka halaman, login, melihat dashboard dan daftar layanan, membuat tiket serta pengajuan dengan referensi contoh berupa URL, mengirim chat, membuka laporan, dan mengubah status layanan.

Skrip saat ini berada di `tests/load/helpdesk.js`. Skrip membatasi target ke host lokal (`localhost`, loopback, atau domain `.test`/`.localhost`) dan menerima rentang konfigurasi 1–75 VU. Default-nya 50 VU. Threshold yang didefinisikan adalah checks di atas 99%, kegagalan HTTP di bawah 1%, dan p95 HTTP di bawah 2 detik. Threshold adalah kriteria skrip; bukan hasil untuk tingkat beban yang belum dijalankan.

### Stress test Reverb

`tests/load/reverb.js` menguji handshake WebSocket Reverb dan penerimaan event `pusher:connection_established`. Skrip dibatasi ke host lokal, menerima konfigurasi 1–75 VU, dan memiliki threshold koneksi p95 di bawah 1 detik serta checks di atas 99%. Repository tidak menyimpan hasil eksekusi numerik terpisah untuk skrip ini, sehingga laporan ini tidak menyatakan threshold Reverb telah lulus.

## 3. Inventaris pengujian per modul, class, dan method

Daftar berikut menghubungkan file/class test dengan perilaku dan bagian sistem yang diuji. “Method/perilaku” menjelaskan jalur yang dieksekusi dan diverifikasi oleh test; ini bukan klaim bahwa setiap method aplikasi telah memiliki unit test tersendiri.

| Modul / area | File test | Method atau perilaku yang diuji |
| --- | --- | --- |
| Autentikasi dan identitas | `AuthenticationIdentifierTest` | Login pemohon memakai ID institusi atau email; kompatibilitas field email lama; login biasa menolak staff; halaman login/reset staff memakai halaman custom; login staff dengan ID; pembatasan admin terhadap akun/role `super_admin`; perlindungan agar admin tidak menghapus dirinya atau super admin terakhir. |
| Redirect panel pemohon | `PemohonLoginRedirectTest` | Redirect guest ke halaman login panel pemohon, route login custom aktif, route login bawaan tidak mengambil alih, dan tujuan halaman yang diminta dipertahankan setelah login. |
| Reset password pemohon | `PemohonPasswordResetTest` | URL reset custom; pembatasan role; respons tidak membocorkan email yang tidak dikenal; token valid mengubah password dan hanya dapat digunakan sekali; token kedaluwarsa/tidak valid, konfirmasi berbeda, throttle permintaan, event reset, serta tampilan halaman pemulihan. |
| Halaman publik dan landing | `PublicPagesRenderTest`, `LandingPageTest`, `ExampleTest` | Halaman publik/login dapat dirender; landing menampilkan statistik dinamis; redirect setelah login mengikuti role; smoke test respons aplikasi berhasil. |
| Pengajuan barang | `PengajuanBarangInputTest`, `PengajuanBarangResourceTest` | Nama barang bebas, kategori terhubung ke pengajuan, jumlah/alasan dan contoh barang disimpan; validasi URL dan larangan skema non-HTTP; gambar dan URL contoh saling eksklusif; `PengajuanBarangResourceTest` saat ini hanya berisi test contoh dasar dan bukan coverage resource mendalam. |
| Master kategori barang | `MasterKategoriBarangTest` | Resource memakai model yang tepat, tabel dapat dirender, kategori yang sudah dipakai pengajuan tidak dapat dihapus paksa, kategori yang belum dipakai dapat dihapus. |
| Dashboard dan metrik | `DashboardWidgetsTest` | Widget sesuai role; data pemohon dibatasi ke pemilik dan periode; chart status tetap tampil saat kosong dengan pesan kosong; tren melengkapi tanggal tanpa data dan mengecualikan data terhapus/di luar periode; durasi hanya memakai tiket selesai dan rentang timestamp yang benar; pekerjaan teknisi yang dialihkan tidak tetap dihitung sebagai pekerjaan aktifnya. |
| Kegiatan teknisi dan petugas jamak | `KegiatanTeknisiTest` | Relasi petugas many-to-many tersimpan/diperbarui; create mewajibkan petugas; daftar menampilkan filter/column toggle; query hasil kegiatan membatasi outcome valid; soft delete mempertahankan pivot, force delete menghapus pivot; policy akses, edit catatan sendiri, identitas pencatat, restore admin, larangan force delete, judul record, dan kompatibilitas skema diuji. |
| Alur konfirmasi penyelesaian | `KonfirmasiPenyelesaianTest` | Format payload notifikasi Filament dan broadcast; staff meminta konfirmasi; pemohon menerima atau menolak penyelesaian; perubahan status dan notifikasi penerima; pembatalan pengajuan; alur konfirmasi untuk tiket dan pengajuan barang. |
| Notifikasi realtime | `HelpdeskNotificationRealtimeTest` | Broadcast hanya aktif bila konfigurasi mengizinkan dan channel privat hanya dapat diakses pemilik notifikasi. |
| Laporan dan cetak | `LaporanPrintTest` | Akses halaman cetak sesuai autentikasi/role; render payload tiket, pengajuan, dan kegiatan; relasi array serta URL relatif; data laporan tersimpan dan dapat diselesaikan sebelum digunakan dari session. |
| Aksi create Filament | `Filament/CreatePageActionsTest` | Tombol “Create & create another” tidak ditampilkan pada page create yang diuji, sementara route create untuk panel tetap terdaftar. |
| Role dan seeder dasar | `RoleSeederTest`, `DatabaseSeederTest` | Seeder role idempoten; seeder database menyiapkan role default tanpa membuat akun demo. |
| Fixture uji beban | `LoadTestSeederTest`, `HistoricalLoadTestServicesSeederTest`, `FullWorkflowLoadTestSeederTest` | Seeder idempoten; tidak menghapus akun historis yang masih dirujuk; workflow historis memiliki timestamp, contoh barang, status beragam, aktor/petugas, kategori, dan outcome; dataset penuh memeriksa relasi petugas jamak dan konsistensi timestamp. |

### Daftar method test yang ditemukan

Daftar ini adalah nama method PHPUnit yang dideklarasikan di `tests/Feature`. Provider data dapat menjalankan satu method untuk beberapa kasus; karena itu jumlah method berbeda dari jumlah test yang ditampilkan PHPUnit (113).

| File test | Method test |
| --- | --- |
| `AuthenticationIdentifierTest` | `test_pemohon_can_login_with_institutional_id`; `test_pemohon_can_login_with_email_and_legacy_email_field`; `test_regular_login_rejects_staff_accounts`; `test_staff_login_page_uses_the_custom_identifier_form`; `test_staff_password_request_uses_custom_page`; `test_staff_password_reset_uses_custom_page`; `test_staff_can_authenticate_with_institutional_id_on_staff_panel`; `test_admin_cannot_manage_super_admin_or_delete_self`; `test_admin_cannot_assign_super_admin_role_through_user_form`; `test_super_admin_can_manage_another_super_admin_but_last_one_is_protected`. |
| `DashboardWidgetsTest` | `test_dashboard_renders_only_the_widgets_for_its_role`; `test_pemohon_trend_and_table_exclude_other_users_and_respect_period`; `test_empty_status_charts_keep_the_chart_visible_with_an_empty_message`; `test_trend_fills_missing_days_and_excludes_deleted_or_out_of_range_tickets`; `test_duration_uses_first_start_and_last_close_only_for_completed_tickets`; `test_active_work_excludes_a_ticket_reassigned_to_another_technician`. |
| `KegiatanTeknisiTest` | `test_petugas_tersimpan_ke_pivot_table`; `test_petugas_bisa_diperbarui_pada_edit`; `test_create_page_persists_selected_petugas_to_pivot`; `test_edit_page_replaces_selected_petugas_in_pivot`; `test_create_page_requires_at_least_one_petugas`; `test_activity_list_shows_data_filters_and_column_toggle_controls`; `test_repair_ticket_list_exposes_domain_filters_and_column_controls`; `test_outcome_query_matches_close_logs_and_rejects_unsupported_outcomes`; `test_soft_delete_mempertahankan_baris_petugas`; `test_force_delete_menghapus_baris_petugas`; `test_can_view_any_dibatasi_role_panel`; `test_can_view_mengikuti_role_panel`; `test_teknisi_hanya_bisa_mengedit_catatan_sendiri`; `test_record_terhapus_tidak_bisa_diedit`; `test_restore_hanya_untuk_admin`; `test_force_delete_dilarang_untuk_semua_role`; `test_create_memaksa_teknisi_id_ke_user_yang_login`; `test_edit_mempertahankan_teknisi_id_asli_record`; `test_soft_delete_lalu_restore_bekerja`; `test_record_title_attribute_merujuk_kolom_ada`; `test_record_title_menggunakan_nama_kreator_dan_tanggal`; `test_database_mendukung_modul`. |
| `KonfirmasiPenyelesaianTest` | `test_payload_notifikasi_database_mengandung_format_dan_body_filament`; `test_canal_broadcast_hanya_aktif_bila_konfigurasi_mengizinkan`; `test_staff_meminta_konfirmasi_mengirim_notifikasi_ke_pemohon`; `test_pemohon_mengonfirmasi_menutup_tiket_dan_memberitahu_staf`; `test_pemohon_menolak_konfirmasi_mengembalikan_tiket_ke_staf`; `test_penolakan_layanan_mengirim_notifikasi_khusus_ke_pemilik`; `test_pembatalan_pengajuan_memberitahu_staf_saja`; `test_alur_konfirmasi_pada_pengajuan_barang`. |
| `LaporanPrintTest` | `test_tamu_dialihkan_ke_halaman_login`; `test_pemohon_dialihkan_ke_halaman_sendiri`; `test_tanpa_payload_dialihkan_ke_halaman_sendiri`; `test_payload_valid_merender_halaman_cetak`; `test_payload_array_merender_data_kegiatan`; `test_payload_array_merender_data_perbaikan_dengan_relasi_array`; `test_payload_array_merender_data_permintaan_dengan_relasi_array`; `test_service_print_menyimpan_payload_dan_url_relatif`; `test_service_print_merender_accessor_sebelum_payload_masuk_session`. |
| `PemohonPasswordResetTest` | `test_pemohon_receives_link_to_custom_reset_page`; `test_non_pemohon_cannot_request_or_use_reset_link`; `test_unknown_email_has_the_same_response_and_no_notification`; `test_valid_token_changes_password_and_cannot_be_reused`; `test_expired_token_cannot_change_password`; `test_invalid_token_and_mismatched_confirmation_are_rejected`; `test_repeated_requests_are_throttled_without_duplicate_mail`; `test_recovery_pages_and_login_have_no_footer`. |
| `PengajuanBarangInputTest` | `test_pengajuan_menyimpan_nama_barang_kategori_dan_tautan_langsung`; `test_pengajuan_menolak_tautan_dengan_skema_non_http`; `test_pengajuan_menolak_pengisian_gambar_dan_tautan_bersamaan`. |
| `MasterKategoriBarangTest` | `test_master_kategori_barang_resource_uses_correct_model`; `test_list_master_kategori_barangs_table_renders_successfully`; `test_force_delete_bulk_action_prevents_deleting_kategori_used_by_pengajuan`; `test_force_delete_bulk_action_deletes_kategori_without_pengajuan`. |
| `PemohonLoginRedirectTest` | `test_tamu_membuka_panel_pemohon_dialihkan_ke_login_custom`; `test_login_bawaan_panel_pemohon_tidak_terdaftar`; `test_login_custom_mengembalikan_tujuan_awal_ke_panel_pemohon`. |
| `LandingPageTest` | `test_tamu_melihat_landing_page`; `test_statistik_dinamis_tampil`; `test_user_login_dialihkan_ke_halaman_peran`. |
| `PublicPagesRenderTest` | `test_tamu_dapat_membuka_landing_page`; `test_tamu_dapat_membuka_form_login`. |
| `HelpdeskNotificationRealtimeTest` | `test_notification_uses_broadcast_channel_only_when_enabled`; `test_private_notification_channel_only_authorizes_its_owner`. |
| `LoadTestSeederTest` | `test_load_test_seeder_creates_curated_records_idempotently`; `test_seeder_removes_only_unreferenced_legacy_load_test_accounts`; `test_seeder_refuses_to_remove_legacy_accounts_with_service_history`. |
| `RoleSeederTest` | `test_running_role_seeder_repeatedly_does_not_duplicate_roles`. |
| `DatabaseSeederTest` | `test_database_seeder_creates_default_roles_without_demo_user`. |
| `HistoricalLoadTestServicesSeederTest` | `test_seeder_creates_historical_workflows_with_examples_and_is_idempotent`. |
| `FullWorkflowLoadTestSeederTest` | `test_full_workflow_dataset_covers_users_categories_and_all_outcomes_idempotently`. |
| `Filament/CreatePageActionsTest` | `test_create_page_does_not_offer_create_another_action`; `test_pengajuan_barang_create_routes_remain_registered_for_both_panels`. |
| `PengajuanBarangResourceTest` | `test_example` (placeholder respons HTTP dasar). |
| `ExampleTest` | `test_the_application_returns_a_successful_response`. |

### Model dan relasi domain yang tersentuh

Test menguji interaksi model/relasi berikut secara tidak langsung melalui database test dan resource:

| Model/relasi | Perilaku yang tercakup |
| --- | --- |
| `User` dan role/permission | Identifikasi akun login, role panel, pembatasan administrasi, pemilik notifikasi, aktor kegiatan, dan akun fixture. |
| `TiketPerbaikan`, `LogPerbaikan` | Pemilik, teknisi yang menangani, status, chat/timeline, permintaan konfirmasi, durasi layanan, dan data laporan. |
| `PengajuanBarang`, `LogPengajuan` | Nama barang, kategori, contoh gambar/URL, status, pemilik, chat/timeline, konfirmasi penyelesaian, serta laporan. |
| `KegiatanTeknisi` dan relasi petugas | Pencatat utama serta relasi many-to-many petugas; sinkronisasi petugas pada create/edit dan siklus soft delete/restore/force delete. |
| `MasterKategoriBarang` | Keterkaitan kategori dengan pengajuan dan perlindungan penghapusan ketika kategori telah digunakan. |
| `MasterRuangan` | Digunakan sebagai data referensi dalam fixture/alur pembuatan tiket dan seeder layanan. |
| Model laporan `LaporanPerbaikan`, `LaporanPermintaanBarang`, `LaporanKegiatan` | Penyusunan/penayangan payload laporan dan data sumber dari layanan terkait. |
| Notifikasi | Penyimpanan, payload Filament, broadcast kondisional, dan otorisasi channel privat. |

Tidak semua model di aplikasi memiliki test unit yang memanggil setiap accessor, mutator, scope, atau method satu per satu. Beberapa cakupan terjadi melalui Livewire/Filament, query database, policy, seeder, dan laporan.

## 4. Ringkasan hasil benchmark HTTP

| Metrik | Hasil yang tercatat |
| --- | ---: |
| Request HTTP | 11.136 |
| HTTP failure rate | 0% |
| Checks | 17.748 / 17.748 lulus |
| p95 keseluruhan | 1,59 detik |
| Maksimum keseluruhan | 8,33 detik |
| Puncak beban | 50 VU |
| Working set agregat PHP-FCGI pada sampel puncak | sekitar 3,82 GiB |
| p95 daftar pengajuan pemohon | 2,01 detik |
| p95 daftar pengajuan admin | 2,14 detik |

Sasaran p95 global di bawah 2 detik tercatat tercapai, tetapi kedua perjalanan daftar pengajuan sedikit melampaui sasaran tersebut. Working set adalah pengamatan pada mesin lokal dan jumlah proses/konfigurasi worker; nilainya tidak dapat dipakai sebagai estimasi memori server produksi tanpa spesifikasi lingkungan yang sama.

## 5. Interpretasi kapasitas dan overload

Benchmark yang tersedia berhenti pada 50 VU. Karena tidak ada hasil bertahap di atas beban itu yang disimpan, titik jenuh, kapasitas maksimum, dan perkiraan VU overload **belum dapat disimpulkan secara bertanggung jawab**. Kode k6 saat ini mengizinkan konfigurasi sampai 75 VU, tetapi batas konfigurasi tersebut bukan hasil pengukuran.

Puncak 50 VU menunjukkan bahwa skenario yang diuji selesai tanpa kegagalan HTTP pada lingkungan lokal yang digunakan. Itu tidak membuktikan semua pola penggunaan, semua jumlah data, atau infrastruktur produksi akan memiliki hasil yang sama.

## 6. Temuan, batas cakupan, dan tindak lanjut

1. **Suite Unit kosong.** Pengujian otomatis saat ini berorientasi feature/integration. Logika domain yang kompleks belum dipisahkan menjadi unit test kecil.
2. **Coverage line/branch tidak diukur.** Angka 113 tes dan 464 assertion menunjukkan jumlah test/assertion pada eksekusi, bukan persentase baris kode tercakup.
3. **Resource pengajuan barang memiliki test placeholder.** `PengajuanBarangResourceTest::test_example` belum membuktikan keseluruhan table, policy, form, dan action resource. Sebagian input/alur bisnis ditanggung file test lain.
4. **Belum semua resource/admin CRUD diuji menyeluruh.** Manajemen master data dan seluruh resource Filament tidak seluruhnya dicakup oleh inventory test yang ada.
5. **Hasil WebSocket numerik belum terdokumentasi.** Skrip Reverb ada, namun hasil aktual dan metrik p95 koneksi tidak tersedia dalam artefak repository yang diperiksa.
6. **Bukti mentah benchmark HTTP tidak ditemukan.** Hasil benchmark saat ini disalin dari catatan README; simpan output summary k6 pada pengujian berikutnya agar angka per endpoint, throughput, dan tren dapat diverifikasi.
7. **Overload belum diukur.** Perlu pengujian lanjutan bertahap di atas 50 VU sambil mencatat CPU, memori, worker PHP-FCGI, koneksi database, latency per endpoint, throughput, dan error. Gunakan database uji terisolasi dan akun/data sintetis agar hasil dapat diulang dan tidak mencampur data operasional.

## 7. Perintah untuk mengulang pengujian

Seluruh suite PHPUnit:

```bash
php artisan test --compact
```

Feature suite:

```bash
vendor/bin/phpunit --testsuite Feature
```

Stress HTTP dan Reverb menggunakan skrip di `tests/load/`. Ikuti variabel environment dan guard lokal di masing-masing skrip; jangan menaruh password akun atau app key asli pada repository atau output laporan.

## 8. Sumber audit

- Konfigurasi suite: `phpunit.xml`
- Test otomatis: `tests/Feature/`
- Skenario k6: `tests/load/helpdesk.js`, `tests/load/reverb.js`
- Fixture/seeder pengujian: `database/seeders/` dan `config/load_test.php`
- Hasil benchmark sebelumnya: bagian **Hasil Uji Beban** pada `README.md`

