# Catatan Pengerjaan Slice 11 — Data Histori Forecasting

**Status** Histori dasar masuk ke `main` melalui PR #17. Revisi unggah CSV/XLSX telah diuji dan tersedia untuk review pada `feat/slice-11-data-historis`. [PR #17](https://github.com/MfuatH/SISTEM-MANAJEMEN-OPERASIONAL-BARBERSHOP/pull/17)

**Fondasi** Berangkat dari `main` commit `900a769`. Lingkungan uji memakai PHP 8.5.12, Laravel 13.42.0, MySQL 8.4.3 LTS, dan Python 3.14.0. [Branch Slice 11](https://github.com/MfuatH/SISTEM-MANAJEMEN-OPERASIONAL-BARBERSHOP/tree/feat/slice-11-data-historis)

---

## Cakupan pengerjaan

1. Menyiapkan histori contoh Juli–Oktober 2026 dengan 14–15 transaksi per hari dan sebagian nama pelanggan kosong. File unggah mempertahankan detail item dan total setiap bulan.
2. Menggunakan harga referensi Potong rambut Rp18.000, Keramas Rp5.000, Semir hitam Rp25.000, Bleaching dan Highlight masing-masing Rp65.000, serta Hair Tonic Rp15.000. Foto menjadi acuan pola dan harga contoh. Volume tetap mengikuti ketentuan 14–15 transaksi per hari.
3. Menambah tiga tabel histori, pilihan satu sumber per bulan, dan perintah untuk pratinjau, impor, perubahan sumber, serta pembacaan window. Pemasukan operasional, Pengeluaran, Home, Rekap, dan ekspor tetap membaca tabel operasional.
4. Menyediakan skema dan enam fixture JSON. Slice 12 memakai tiga bulan lengkap berurutan dan memprediksi satu bulan berikutnya. Target pada kontrak v1 adalah pemasukan kotor dari layanan dan produk terjual.

---

## Revisi unggah histori CSV dan XLSX

- Owner memilih **Pratinjau file**, lalu memeriksa jumlah transaksi, jumlah item, total, dan sumber aktif per bulan. Format memakai satu baris per item. CSV dan XLSX dengan isi setara menghasilkan satu identitas batch.
- Owner memilih **Gunakan unggahan ini** atau **Pertahankan sumber** untuk setiap bulan. Penggunaan isi file memerlukan konfirmasi bahwa data mencakup bulan yang dipilih. Forecasting memakai satu sumber untuk setiap bulan WIB.
- Migrasi `000013` menambahkan klasifikasi unggahan pada histori yang sudah tersedia. Agregat tersimpan untuk Forecasting. Pemasukan dan Rekap tetap membaca catatan transaksi aplikasi.
- Jalur review gabungan memuat pembaruan halaman dan model dari Slice 12. [Panduan unggah](../Detail-Teknis-dan-Penggunaan.md#unggah-histori-melalui-file) · [Catatan Slice 12](Catatan-Pengerjaan-Slice-12.md#revisi-unggah-histori-csv-dan-xlsx)

---

## Paket CSV privat

| Berkas | Isi |
| --- | --- |
| `manifest.json` | `schema_version` 1, versi dataset, jenis data, zona WIB, mata uang IDR, tanggal cakupan, dan SHA-256 tiap CSV. Manifest arsip juga mencatat versi, asumsi, serta harga. |
| `transactions.csv` | `source_transaction_id`, `recorded_at_wib`, `barber_name`, `customer_name`. Nama pelanggan boleh kosong. Tanggal waktu berformat `YYYY-MM-DD HH:MM:SS`, dalam WIB. |
| `transaction_items.csv` | `source_transaction_id`, `item_number`, `item_type`, `item_name`, `quantity`, `unit_price`, `amount`. Jenis item `service` atau `product`. Nominal rupiah utuh, dengan `amount = quantity × unit_price`. |
| `monthly_revenues.csv` | `month_start`, `revenue`, `transaction_count`, `complete`. Awal bulan berformat `YYYY-MM-01` dan kelengkapan bernilai 0 atau 1. Identitas dataset mengikuti manifest. |

Paket arsip `csv-v1` memakai UTF-8, koma, dan header sesuai urutan tabel. Impor paket membaca berkas dari `storage/app/private/imports/` dan memeriksa hash, duplikat, relasi item, cakupan tanggal, jumlah transaksi, serta total rupiah. Database menyimpan metadata dan total bulanan. Untuk impor agregat Slice 11, baris transaksi tetap di berkas privat. Versi terbaru mendukung file CSV atau XLSX dari halaman Forecasting. [Panduan unggah](../Detail-Teknis-dan-Penggunaan.md#unggah-histori-melalui-file)

---

## Perilaku sumber dan integritas

- Impor ulang dengan manifest dan versi pemetaan yang sama memakai kembali batch semula. `--activate` memilih bulan lengkap yang sudah berakhir. Saat bulan memiliki sumber lain, seluruh aktivasi dan impor baru dibatalkan. Jalankan tanpa `--activate` untuk menyimpan batch terlebih dahulu, kemudian pilih bulan yang ingin diganti.
- `forecast:month-source … application` mencatat bahwa operator sudah mengecek kelengkapan bulan dari aplikasi, termasuk bulan Rp0 bila memang lengkap. `forecast:month-source … import --import-id=…` memilih batch yang mencakup bulan tersebut. Jendela data mensyaratkan bulan impor lengkap.
- Window memakai tepat tiga bulan sebelum target. Status `available` berarti ketiganya siap. `insufficient_data` menyertakan daftar bulan yang hilang, belum ditutup, atau belum lengkap. Setiap nilai memuat jenis dan referensi sumber untuk Slice 12. Window dengan sumber contoh dan aktual berlabel `mixed`.
- Migrasi `0001_01_01_000010_create_forecasting_history_tables.php` memiliki rollback terarah saat tabel histori masih kosong. Untuk basis data berisi histori atau pilihan sumber, rollback ditolak untuk melindungi data.

---

## Cara meninjau

- Ambil branch Slice 11 terbaru dan jalankan `php artisan migrate`. Buka Forecasting sebagai Owner, lalu unggah [contoh CSV](../contoh/histori-pemasukan-juli-oktober-2026.csv). Bandingkan hasil pratinjau dengan total bulanan di bawah. Konfirmasi bulan yang akan dipakai dan simpan.
- Periksa sumber dan nominal melalui `php artisan forecast:history-window YYYY-MM`. Jika diperlukan, pilih bulan tertutup dengan `php artisan forecast:month-source YYYY-MM application` atau `php artisan forecast:month-source YYYY-MM import --import-id=ID`.
- Untuk skema pengujian yang terpisah, tambahkan `--env=testing` pada perintah Artisan.

---

## Bukti pengujian

| Bulan WIB | Transaksi | Pemasukan kotor contoh |
| --- | ---: | ---: |
| Juli 2026 | 448 | Rp8.898.000 |
| Agustus 2026 | 450 | Rp9.010.000 |
| September 2026 | 438 | Rp8.573.000 |
| Oktober 2026 | 447 | Rp8.792.000 |
| **Total** | **1.783** | **Rp35.273.000** |

- Pemeriksaan independen pada CSV menemukan 123 hari dengan 14–15 transaksi per hari, 2.085 item, 1.069 nama pelanggan kosong, dan selisih Rp0 untuk tiap agregat. File CSV gabungan telah direkonsiliasi terhadap total tiap bulan.
- Fixture pembanding menghasilkan 15 transaksi, 17 item, dan Rp277.000 dari 14 potong rambut, dua keramas, dan satu Hair Tonic.
- MySQL 8.4.3 di `barbershop_test` berhasil menerapkan, melakukan rollback pada skema kosong, lalu menerapkan kembali migrasi. Dua proses impor serentak memakai satu ID batch yang sama, menghasilkan empat agregat dan empat pilihan sumber. Window November berisi Agustus, September, dan Oktober dengan total persis sama. Batch uji serentak dibersihkan setelah pemeriksaan.
- `php artisan test --env=testing` lulus **65 tes, 912 assertion**, termasuk lima tes Slice 11. Cakupan mencakup pratinjau, impor ulang, hash salah, jumlah salah, rollback konflik pilihan, batas WIB, satu sumber pada periode tumpang tindih, bulan nol, dan bulan belum lengkap.
- Revisi unggah diuji pada MySQL 8.4.3. Regresi gabungan lulus **85 tes dan 1.222 asersi**, termasuk CSV/XLSX, konflik sumber, unggah ulang, dan perlindungan histori lama. [Tes unggah](../../tests/Feature/ForecastUploadTest.php)

---

## Kesiapan frontend

Tim frontend dapat memakai fixture `disabled`, `processing`, `insufficient_data`, `ready`, `stale`, dan `unavailable`. `ready` dan `stale` berisi tiga bulan historis dan satu proyeksi. Gunakan label asal data dan bulan pada respons. [Kontrak dan fixture v1](../../forecasting/contract/v1/README.md)

Slice 11 menyediakan validasi file dan histori bulanan. Form Owner, model Python, MAE, serta pembaruan bulanan tersedia melalui integrasi Slice 12. [Catatan Slice 12](Catatan-Pengerjaan-Slice-12.md) Ketepatan prediksi lapangan menunggu histori aktual dan evaluasi.

Simulasi merge terhadap branch frontend lokal pada commit 773ce5b menemukan konflik lama di layout login Owner. Konflik yang sama muncul ketika branch tersebut dibandingkan langsung dengan main, dengan ketiga versi file yang identik. Integrasi layout tetap dikerjakan bersama tim frontend saat branch itu ditinjau.

---

## Referensi

[Desain database dan urutan migrasi](Desain-Database-MySQL-Barbershop.md#6-sumber-histori-dan-forecasting) · [Rencana backend dan kesiapan frontend](Rencana-Backend-Sistem-Operasional-Barbershop.md#kesiapan-frontend-per-tahap)

---

## Dampak Slice 08

Pada implementasi gabungan, diskon membuat sumber bulanan aplikasi membaca nominal penerimaan setelah diskon. Histori impor memakai nominal yang tercatat dalam berkas. Saat memilih impor aktual, periksa bahwa total sumber merepresentasikan penerimaan. [Catatan Slice 08](Catatan-Pengerjaan-Slice-08.md)
