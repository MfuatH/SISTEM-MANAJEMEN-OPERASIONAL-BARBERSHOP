# Catatan Pengerjaan Slice 12 — Forecasting Owner

**Status** Versi dasar Forecasting dan tampilan sudah terintegrasi di `main`. Revisi unggah histori telah diuji dan tersedia di branch acuan `feat/slice-12-forecasting` serta branch gabungan diskon. [Branch Slice 12](https://github.com/MfuatH/SISTEM-MANAJEMEN-OPERASIONAL-BARBERSHOP/tree/feat/slice-12-forecasting) · [Status integrasi](Status-Dev.md)

**Fondasi** Versi awal Slice 12 memakai histori Slice 11 pada komit `877891b`. Revisi menyatukan unggahan dan histori Slice 11 dengan Forecasting Owner yang sudah berjalan. Dependensi yang diuji adalah PHP 8.5.12, Laravel 13.42.0, MySQL 8.4.3 LTS, Python 3.14.0, dan scikit-learn 1.9.0. [Dependensi Python](../../forecasting/requirements.txt)

---

## Cakupan dan perilaku

1. Model `LinearRegression` menerima tiga bulan historis lengkap yang berurutan. Targetnya pemasukan kotor dari layanan dan produk pada bulan berikutnya dalam kalender WIB. Indeks latih adalah 0–2 dan indeks prediksi adalah 3.
2. Saat empat bulan lengkap tersedia, uji retrospektif membandingkan hasil model dengan bulan keempat. Bulan pembanding dipisahkan dari pelatihan uji. MAE, aktual, prediksi uji, jumlah bulan uji, dan galat pembanding sederhana diberi label sumber data.
3. Laravel menjalankan Python dengan daftar argumen tetap dan stdin JSON, membatasi proses hingga 20 detik, lalu memeriksa keluaran. Hasil dibulatkan ke rupiah utuh dengan kebijakan setengah menjauhi nol. Nilai negatif tersimpan sebagai metadata privat dan ditandai perlu ditinjau.
4. Snapshot privat dipublikasikan secara atomik di `storage/app/private/forecasting/latest.json`. Snapshot menyimpan versi model, sidik jari histori, metadata batch, input, hasil, dan evaluasi. Penguncian cache mencegah proses ganda. Refresh dengan tahun, bulan, dan sumber yang sama memakai hasil siap yang sudah ada.
5. Halaman dan JSON `/owner/forecasting` serta `/owner/forecasting/data` hanya dapat dibuka oleh Owner aktif, memakai respons kontrak v1 dan header privat tanpa cache. Forecasting aktif secara bawaan. Tombol **Perbarui prediksi** memakai `POST /owner/forecasting/refresh` dengan CSRF dan pembatas permintaan. [Kontrak JSON](../../forecasting/contract/v1/README.md)

Scheduler memeriksa setiap jam melalui `forecast:refresh --monthly` dan menerbitkan satu hasil siap secara otomatis per bulan target. Bulan WIB yang sudah selesai dengan transaksi aplikasi dibaca otomatis. Pilihan eksplisit masih berlaku untuk batch impor atau konfirmasi Rp0. Jika data berubah setelah terbit, Owner dapat klik **Perbarui prediksi** untuk menghitung kembali pada bulan yang sama. [Cara meninjau histori Slice 11](Catatan-Pengerjaan-Slice-11.md#cara-meninjau)

---

## Handoff frontend

Pemeriksaan `feature/ui-redesign` pada komit `356e19a` mencakup layout Owner, laporan, katalog, Kapster, dan beranda. Tema Modern Classic dan sidebar dipakai sebagai acuan bersama. Integrasi awal kemudian menerima pembaruan tampilan Forecasting dan diskon Slice 08 sebelum digabung ke `main`. [Snapshot integrasi awal](https://github.com/MfuatH/SISTEM-MANAJEMEN-OPERASIONAL-BARBERSHOP/commit/1897af6d1ba8eedef89c6649a90dab4d8f68cd3e) · [Status integrasi](Status-Dev.md)

Halaman `resources/views/owner/forecasting/index.blade.php` adalah acuan fungsional. Alurnya dimulai dari judul dan status, lalu proyeksi, waktu pembaruan, grafik Batang atau Garis dan rincian, serta hasil evaluasi. Tim frontend menentukan tipografi, kartu, dan grafik akhir dengan mempertahankan perilaku berikut.

| Bagian | Acuan integrasi |
| --- | --- |
| Periode dan nilai | Saat `ready`, grafik menampilkan tiga bulan lengkap dan satu bulan prediksi. Pilih Batang atau Garis. Prediksi memakai warna berbeda dan segmen garis putus-putus. Untuk nominal penuh, buka **Lihat angka per bulan**. |
| Status | Sediakan `disabled`, `processing`, `insufficient_data`, `ready`, `stale`, dan `unavailable`. Status `stale` mempertahankan periode hasil lama. |
| Sumber dan kesegaran | Tampilkan sumber sebagai Impor file atau Transaksi aplikasi, bulan target, dan waktu pembaruan. |
| Evaluasi | Tampilkan MAE, galat pembanding bulan terakhir, dan jumlah bulan uji jika tersedia. Jelaskan kebutuhan pembanding bila evaluasi kosong. |
| Akses | Tautan sidebar muncul saat fitur aktif. Pertahankan autentikasi Owner pada halaman dan JSON serta pembacaan kontrak versi 1. |

Gunakan enam fixture sebagai bahan pengembangan sebelum memakai data lokal. [Kontrak dan fixture](../../forecasting/contract/v1/README.md)

Pada integrasi awal, backend berasal dari `main` pada `57742ad` dan tema berasal dari `feature/ui-redesign` pada `356e19a`. Benturan pada sidebar diselesaikan dengan mempertahankan layout redesign dan tautan Forecasting bersyarat. Regresi awal gabungan lulus **71 tes dan 976 assertion** pada MySQL 8.4.3. Setelah revisi grafik bulanan dari main, regresi gabungan lulus **71 tes dan 980 assertion**. Revisi histori Pemasukan dan pembaruan otomatis lulus **75 tes dan 1.020 assertion** pada branch integrasi.

---

## Cara meninjau

### Unggah file histori

Unduh contoh CSV dari halaman Forecasting atau gunakan file CSV/XLSX dengan header yang sama. Pratinjau jumlah transaksi dan nominal, pilih sumber per bulan, konfirmasi cakupan, lalu simpan. Model membaca agregat dari histori yang dipilih. [Panduan unggah](../Detail-Teknis-dan-Penggunaan.md#unggah-histori-melalui-file)

### Penggunaan dengan data operasional

Gunakan catatan transaksi asli pada database operasional. Cek tiga bulan WIB terakhir yang sudah tutup melalui Rekap dan `php artisan forecast:history-window`. Pastikan `data_kind` bernilai `actual` sebelum memakai hasil untuk operasional. Histori lama bisa memakai batch CSV aktual tervalidasi jika diperlukan. [Langkah operasional di panduan teknis](../Detail-Teknis-dan-Penggunaan.md#gunakan-transaksi-aplikasi-sebagai-histori)

### Menjalankan dan memeriksa kedua alur

Atur `FORECAST_PYTHON` ke Python lingkungan virtual. Di Windows, jalankan `php artisan serve --host=127.0.0.1 --port=8000 --no-reload` dan mulai ulang server setelah mengubah `.env`. Login sebagai Owner dan buka **Forecasting**. Uji tombol **Perbarui prediksi**, pilihan **Batang** dan **Garis**, serta nominal di **Lihat angka per bulan**. Cocokkan hasil dengan `/owner/forecasting/data`.

Jalankan `php artisan schedule:work` di terminal kedua jika server dijalankan terpisah. Cek jadwal dengan `php artisan schedule:list`. [Panduan lengkap](../Detail-Teknis-dan-Penggunaan.md#menjalankan-forecasting-owner)

---

## Bukti pengujian

| Pengujian | Hasil |
| --- | --- |
| Model nyata melalui Laravel | Agustus–Oktober 2026 menghasilkan proyeksi November **Rp8.573.667** pada `barbershop_test`. Refresh kedua memakai snapshot yang sama. |
| Uji retrospektif satu bulan | Prediksi Oktober dari Juli–September **Rp8.502.000** terhadap aktual contoh **Rp8.792.000**. MAE **Rp290.000**. Pembanding memakai Rp8.573.000 dari September dan menghasilkan galat **Rp219.000**. |
| Tes regresi | Kandidat backend lulus **71 tes dan 975 assertion** pada MySQL 8.4.3. Rangkaian tes meliputi akses Owner, enam status, jendela latih dan uji, output Python rusak, timeout, prediksi negatif, penguncian, navigasi, serta tampilan acuan. |
| Revisi grafik bulanan | 71 tes Laravel dan 979 assertion lulus di MySQL 8.4.3. Uji JavaScript memeriksa pilihan Batang/Garis, empat titik Forecasting, segmen prediksi putus-putus, dan tombol seri Home. |
| Histori dan refresh | Data contoh Juli–Oktober memuat 1.783 transaksi dan 2.085 item dengan total Rp35.273.000. Impor manual memakai batch yang sama untuk isi identik. Referensi pembanding target November tetap Rp8.573.667. |
| Jalur Python Windows | Laravel berhasil menjalankan Python dari jalur berspasi. Keluaran untuk fixture adalah Rp5.750.000. |
| Jadwal dan format | `schedule:list` mencantumkan refresh per jam, Pint dan `git diff --check` lulus. |

Bukti contoh menunjukkan alur model dan evaluasi berfungsi. Ketepatan di lapangan dan ambang MAE bisnis masih perlu ditetapkan dari data aktual dan beberapa periode uji. [Rencana backend](Rencana-Backend-Sistem-Operasional-Barbershop.md#kesiapan-frontend-per-tahap) · [Desain penyimpanan hasil](Desain-Database-MySQL-Barbershop.md#penyimpanan-hasil-slice-12)

---

## Dampak Slice 08

Pada implementasi gabungan, diskon memengaruhi agregat bulan dari transaksi operasional. Input model tetap tiga bulan lengkap WIB dan target tetap satu bulan pemasukan sebelum pengeluaran. Kontrak JSON dan hasil uji sebelumnya mengikuti skema yang sedang berjalan. [Catatan Slice 08](Catatan-Pengerjaan-Slice-08.md)

---

## Revisi unggah histori CSV dan XLSX

Revisi dari `feat/unggah-histori-forecasting` tersedia di `feat/slice-11-data-historis` dan `feat/slice-12-forecasting`. Revisi ini juga sudah digabung ke `feat/implementasi-backend-frontend-update-diskon` untuk uji aplikasi gabungan. Slice 11 menangani file, pratinjau, dan pemilihan sumber. Slice 12 memakai histori terpilih untuk grafik, model, dan evaluasi. [Rincian histori Slice 11](Catatan-Pengerjaan-Slice-11.md#revisi-unggah-histori-csv-dan-xlsx)

Halaman Owner menampilkan sumber sebagai **Impor file** atau **Transaksi aplikasi**. Status histori tampil di area grafik dan validasi tampil dekat input. Model membaca tiga bulan lengkap WIB dan memprediksi satu bulan berikutnya. Pembaruan manual dan scheduler memakai pilihan sumber yang sama.

- Rekonsiliasi file Juli–Oktober 2026 mempertahankan **1.783 transaksi**, **2.085 item**, dan **Rp35.273.000**. CSV dan XLSX yang memuat isi yang sama memakai satu identitas batch.
- Suite Laravel lulus **85 tes dan 1.222 asersi** pada MySQL 8.4.3. Cakupan meliputi validasi file, batas WIB, akses Owner, pratinjau, konflik sumber, kompatibilitas histori lama, dan data yang dipakai model.
- Verifikasi dengan Python 3.14 dan scikit-learn 1.9.0 melalui Laravel menghasilkan **Rp8.573.667** untuk target November 2026 dan MAE **Rp290.000** pada bulan pembanding. Untuk target Desember, November 2026 tampil sebagai periode yang masih diperlukan.

[Langkah unggah dan penggunaan](../Detail-Teknis-dan-Penggunaan.md#unggah-histori-melalui-file) · [Tes fitur unggah](../../tests/Feature/ForecastUploadTest.php)
