# Detail Teknis dan Penggunaan

Aplikasi untuk mencatat transaksi, pengeluaran, dan laporan keuangan barbershop satu lokasi. Dikembangkan oleh Kelompok 6 Kelas 2023C dengan Pangkas Rambut Upin Ipin 11 sebagai lokasi pengujian.

---

## Cara kerja

| Sesi | Alur utama |
| --- | --- |
| Kapster | Mulai dari beranda dengan mengisi nama. Tombol **Layanan** mencatat beberapa layanan dan penjualan produk opsional. Tombol **Produk** mencatat penjualan produk saja. Nama pelanggan opsional dan harga diambil dari katalog. |
| Owner | Owner dan Admin merujuk pada akun yang sama. Masuk dengan username dan kata sandi. Kelola katalog layanan dan produk dari Pemasukan, catat pengeluaran, lihat Home dan Rekap, serta ekspor laporan ke Excel. |

**Home**, **Pemasukan**, dan **Pengeluaran** mengikuti bulan berjalan WIB. **Rekap** menyimpan riwayat lintas bulan, mendukung filter bulan dan jenis, serta menampilkan hasil bersih dari pemasukan dikurangi pengeluaran.

**Diskon katalog.** Owner dapat menambah, mengubah, atau menghapus diskon per layanan dan produk. Form Kapster otomatis menampilkan harga setelah diskon. [Catatan Slice 08](pengerjaan-sistem/Catatan-Pengerjaan-Slice-08.md)

**Forecasting** aktif secara bawaan. Owner bisa melihat tiga bulan histori dan satu bulan prediksi pemasukan kotor dalam grafik batang atau garis, serta memperbarui prediksi secara manual. [Rincian kebutuhan dan keputusan](pengerjaan-sistem/Desain-Database-MySQL-Barbershop.md#2-perubahan-kebutuhan-dan-keputusan-terbuka)

---

## Status pengerjaan per slice

| Slice | Pekerjaan | Status |
| --- | --- | --- |
| 00 | Fondasi Laravel dan MySQL | Selesai |
| 01 | Login dan akses Owner | Selesai |
| 02 | Katalog layanan | Selesai |
| 03 | Sesi Kapster | Selesai |
| 04 | Master pelanggan | Dilewati. Nama pelanggan menjadi keterangan opsional. |
| 05 | Pencatatan layanan dan produk | Selesai |
| 06 | Pemasukan Owner | Selesai |
| 07 | Pengeluaran Owner | Selesai |
| 08 | Diskon katalog layanan dan produk | Selesai dan terintegrasi di `main`. [Catatan Slice 08](pengerjaan-sistem/Catatan-Pengerjaan-Slice-08.md) |
| 09 | Rekap keuangan dan Excel | Selesai |
| 10 | Dashboard Owner | Selesai |
| 11 | Histori dan unggah file Forecasting | Revisi CSV/XLSX tersedia untuk review pada branch Slice 11 |
| 12 | Model, grafik, dan pembaruan Forecasting | Revisi integrasi file tersedia untuk review pada branch Slice 12 |

---

## Status backend dan kesiapan frontend

Gunakan `main` untuk pengembangan dan uji aplikasi gabungan. Branch ini memuat backend Slice 01–12, tampilan Modern Classic dan Forecasting, serta diskon katalog Slice 08. Gunakan panduan teknis di bawah setelah mengambil perubahan terbaru. [Status integrasi dan skenario uji](pengerjaan-sistem/Status-Dev.md) · [Kesiapan tiap halaman](pengerjaan-sistem/Rencana-Backend-Sistem-Operasional-Barbershop.md#kesiapan-frontend-per-tahap)

---

## Dokumen acuan

- [Desain database](pengerjaan-sistem/Desain-Database-MySQL-Barbershop.md) dan [rencana backend](pengerjaan-sistem/Rencana-Backend-Sistem-Operasional-Barbershop.md).
- [Catatan pengerjaan per slice](pengerjaan-sistem/) dan [acuan observasi, Charter, serta QMP](tugas-kuliah/README.md).
- [Histori Forecasting](pengerjaan-sistem/Catatan-Pengerjaan-Slice-11.md), [hasil uji Forecasting](pengerjaan-sistem/Catatan-Pengerjaan-Slice-12.md), dan [kontrak JSON](../forecasting/contract/v1/README.md).

---

## Panduan teknis

Jalankan perintah PowerShell dari folder utama proyek.

[Setup aplikasi](#menjalankan-aplikasi-untuk-pengembangan) · [Pengujian](#menjalankan-pengujian-lokal) · [Forecasting](#menjalankan-forecasting-owner)

### Stack teknis

| Bagian | Teknologi dan versi acuan |
| --- | --- |
| Backend | PHP **8.5.12** dan Laravel **13.42.0** |
| Database | MySQL **8.4.3 LTS** |
| Pengembangan lokal | Laragon **8.8.0** dan Composer **2.10.3** |
| Tampilan | Blade dan JavaScript. Node.js **24** untuk pengembangan aset dengan Vite. |
| Ekspor Excel | OpenSpout **5.14.0** dan Brick Math **1.0.0** untuk perhitungan rupiah |
| Pengujian | PHPUnit **12.5.44** |
| Forecasting | Python **3.14.0** dan scikit-learn **1.9.0** untuk Regresi Linier |

Rujuk [versi dependensi PHP](../composer.lock), [dependensi Python](../forecasting/requirements.txt), dan [catatan fondasi](pengerjaan-sistem/Catatan-Pengerjaan-Slice-00.md).

### Struktur folder

Aplikasi Laravel berada di folder utama repositori.

```text
.
├── app/
│   ├── Console/Commands/         # Buat akun Owner, impor histori, dan perbarui prediksi
│   ├── Http/                     # Controller, middleware, dan validasi request
│   ├── Models/                   # Model Eloquent
│   └── Services/                 # Logika pencatatan, laporan, dan Forecasting/
├── config/                       # Konfigurasi Laravel, database, dan Forecasting
├── database/                     # migrations/, factories/, dan seeders/
├── docs/                         # Catatan slice, desain database, dan acuan kuliah
├── forecasting/                  # Skrip Python, requirements, dan kontrak JSON
├── public/js/                    # Grafik Owner dan pop-up katalog
├── resources/views/              # Blade untuk beranda, Kapster, katalog, dan Owner
├── routes/                       # web.php, forecasting.php, dan jadwal di console.php
├── storage/app/private/imports/  # Berkas impor lokal
└── tests/                        # Pengujian Feature dan Unit
```

### Menjalankan aplikasi untuk pengembangan

Jika repositori sudah tersedia secara lokal, gunakan versi terbaru dari `main`.

```powershell
git switch main
git pull --ff-only origin main
```

1. Aktifkan PHP 8.5 dan MySQL 8.4 di Laragon. Buat database lokal `barbershop_dev` dan pastikan akun MySQL bisa mengaksesnya. Jalankan perintah berikut.

   ```powershell
   php -v
   if (!(Test-Path -LiteralPath .env)) { Copy-Item -LiteralPath .env.example -Destination .env }
   composer install
   ```

2. Atur koneksi MySQL di `.env`. Sesuaikan `DB_PORT`, `DB_USERNAME`, dan `DB_PASSWORD` dengan Laragon lokal.

   ```dotenv
   APP_URL=http://127.0.0.1:8000
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=barbershop_dev
   DB_USERNAME=barbershop_dev
   DB_PASSWORD=
   ```

3. Jika `APP_KEY` masih kosong, jalankan `php artisan key:generate`. Bersihkan cache konfigurasi dan periksa tujuan koneksi. Jalankan migrasi setelah `db:show` menampilkan MySQL 8.4 dan database pengembangan.

   ```powershell
   php artisan config:clear
   php artisan db:show
   php artisan migrate
   php artisan migrate:status
   ```

   Jika `db:show` meminta ekstensi `intl` di Laragon, coba `php -d extension=intl artisan db:show`.

4. Jika database belum memiliki akun Owner, jalankan `php artisan owner:create pemilik --name="Pemilik"` dan isi kata sandi saat diminta. Jalankan server dengan perintah berikut.

   ```powershell
   php artisan serve --host=127.0.0.1 --port=8000 --no-reload
   ```

Buka [beranda Kapster](http://127.0.0.1:8000/) atau [login Owner](http://127.0.0.1:8000/owner/login). Gunakan `--no-reload` di Windows agar proses Python Forecasting berfungsi. Mulai ulang server setelah mengubah `.env`.

Jika mengembangkan aset lewat Vite, gunakan Node.js 24. Jalankan `npm ci`, lalu `npm run dev` di terminal kedua.

Setelah pull, jalankan `php artisan migrate` pada database lokal yang dipakai aplikasi. Untuk diskon, pastikan `php artisan migrate:status` menampilkan migrasi `000012_add_catalog_discounts` sebagai **Ran**. [Skenario uji Owner dan Kapster](pengerjaan-sistem/Status-Dev.md#cara-uji-lokal).

### Menjalankan pengujian lokal

Salin `.env.example` ke `.env.testing` jika berkas pengujian belum ada. Atur `APP_ENV=testing`, isi `APP_KEY` dengan kunci lokal, dan arahkan koneksi ke MySQL khusus `barbershop_test`. Cek nama database sebelum migrasi dan tes.

```powershell
php artisan db:show --env=testing
php artisan migrate --env=testing
php artisan test --env=testing
```

### Alur kerja Git dan GitHub

Ambil `main` terbaru sebelum membuat branch. Gunakan `feat/` untuk fitur dan `chore/` untuk dokumentasi atau pemeliharaan. Uji perubahan dan perbarui catatan slice yang sama. Ajukan PR ke `main` dan merge setelah disetujui. Simpan `.env`, kredensial, dan berkas transaksi asli di lingkungan lokal.

### Menjalankan Forecasting Owner

Siapkan lingkungan Python dan pasang dependensinya. Salin baris `FORECAST_PYTHON` yang tercetak ke `.env`, lalu jalankan `php artisan config:clear` dan mulai ulang server. Forecasting aktif secara bawaan. Owner dapat mengunggah file histori. Ubah `FORECAST_ENABLED` menjadi `true` jika konfigurasi lokal sebelumnya mematikannya.

```powershell
python -m venv .venv
.\.venv\Scripts\python.exe -m pip install -r forecasting/requirements.txt
'FORECAST_PYTHON="' + (Resolve-Path -LiteralPath .\.venv\Scripts\python.exe).Path.Replace('\', '/') + '"'
```

#### Unggah histori melalui file

Untuk menguji revisi, gunakan `feat/slice-12-forecasting-backend` dan terapkan migrasi `000013` dengan `php artisan migrate` pada database lokal.

1. Masuk sebagai Owner dan buka **Forecasting → Unggah histori**. Gunakan [contoh CSV Juli–Oktober 2026](contoh/histori-pemasukan-juli-oktober-2026.csv) atau file sendiri dengan header yang sama. Tombol **Unduh contoh CSV** juga tersedia pada halaman.
2. Pilih CSV UTF-8 dengan pemisah koma atau XLSX dengan data pada lembar pertama. Gunakan satu baris per item, satu ID yang konsisten untuk setiap transaksi, dan nomor item unik pada transaksi tersebut. Waktu mengikuti WIB dalam format `YYYY-MM-DD HH:MM:SS`. Nama pelanggan boleh kosong. Jenis item adalah `service` atau `product`. Gunakan angka rupiah utuh dan nilai yang sudah dihitung pada kolom nominal. Batas unggahan adalah 5 MB dan 20.000 item.
3. Klik **Pratinjau file**. Periksa jumlah transaksi, jumlah item, dan pendapatan tiap bulan. Pilih **Gunakan unggahan ini** pada bulan yang akan dipakai atau pertahankan sumber sebelumnya. Centang konfirmasi cakupan bulan, lalu klik **Simpan histori**. Mengunggah kembali isi yang sama memakai batch yang sama, termasuk jika pengguna beralih antara CSV dan XLSX.
4. Klik **Perbarui prediksi**. Aplikasi mengambil satu sumber per bulan. Unggahan dipakai oleh histori Forecasting, sementara Pemasukan dan Rekap tetap memakai transaksi aplikasi.

Contoh CSV berisi 1.783 transaksi, 2.085 item, dan Rp35.273.000 untuk Juli–Oktober 2026. Agustus–Oktober menjadi input target November 2026. Prediksi Desember memerlukan September–November. Periksa periode yang masih diperlukan di area grafik, lalu lengkapi histori sesuai sumber yang tersedia. [Catatan histori](pengerjaan-sistem/Catatan-Pengerjaan-Slice-11.md)

#### Gunakan transaksi aplikasi sebagai histori

Laravel membaca tiga bulan tertutup WIB dari Pemasukan saat sumber bulan tersebut belum dipilih. Jalankan `php artisan forecast:history-window` untuk meninjau periode dan nominal. Jika bulan sudah ditutup dan terkonfirmasi Rp0, gunakan `php artisan forecast:month-source YYYY-MM application` dengan bulan yang sesuai. Paket arsip yang sudah memakai kontrak `csv-v1` tetap bisa dibaca lewat `php artisan forecast:history-import`. Lihat [catatan histori](pengerjaan-sistem/Catatan-Pengerjaan-Slice-11.md#cara-meninjau) untuk pemilihan sumber.

#### Membuat dan memperbarui prediksi

Login sebagai Owner dan buka [Forecasting](http://127.0.0.1:8000/owner/forecasting). Klik **Perbarui prediksi**, lalu cek grafik dan **Lihat angka per bulan**. Jika hasil belum tersedia, periksa `missing_months` dan jalur Python.

Jalankan `php artisan schedule:work` pada terminal kedua untuk pembaruan otomatis lokal. Scheduler memeriksa setiap jam dan menerbitkan satu hasil siap per bulan ketika histori lengkap. Pada server, jalankan `php artisan schedule:run` setiap menit melalui scheduler sistem. [Kontrak endpoint dan status](../forecasting/contract/v1/README.md)
