# Sistem Manajemen Operasional Barbershop

Aplikasi web untuk memusatkan pencatatan layanan, penjualan produk, pengeluaran, dan laporan di satu barbershop. Owner dapat meninjau pemasukan dan membuat prediksi bulanan dari histori yang dipilih.

![Beranda Sistem Manajemen Operasional Barbershop](docs/assets/beranda-barbershop.png)

---

## Fitur utama

- Sesi Kapster berbasis nama untuk mencatat beberapa layanan dan penjualan produk.
- Akun Owner untuk mengelola katalog, harga, dan diskon.
- Pencatatan pengeluaran, dashboard harian, Rekap lintas periode, dan ekspor Excel.
- Forecasting pemasukan satu bulan dengan unggah histori CSV atau XLSX.

---

## Teknologi yang digunakan

- PHP 8.5, Laravel 13, dan MySQL 8.4 LTS
- Blade dan JavaScript untuk halaman web
- Python 3.14 dan scikit-learn untuk Regresi Linier

---

## Prasyarat

- Git, PHP 8.5, Composer, dan MySQL 8.4 LTS. Di Windows, gunakan Laragon untuk PHP dan MySQL.
- Python 3.14 untuk menjalankan model Forecasting.
- Node.js dan npm untuk pengembangan aset dengan Vite.

---

## Panduan instalasi

1. Clone dan buka folder proyek.

   ```powershell
   git clone https://github.com/MfuatH/SISTEM-MANAJEMEN-OPERASIONAL-BARBERSHOP.git
   cd SISTEM-MANAJEMEN-OPERASIONAL-BARBERSHOP
   ```

2. Pasang dependensi dan siapkan file konfigurasi.

   ```powershell
   composer install
   if (!(Test-Path -LiteralPath .env)) { Copy-Item -LiteralPath .env.example -Destination .env }
   ```

3. Buat database MySQL lokal, misalnya `barbershop_dev`. Di `.env`, sesuaikan `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD`. Jalankan `php artisan key:generate` bila `APP_KEY` kosong, lalu terapkan migrasi.

   ```powershell
   php artisan migrate
   ```

4. Buat akun Owner jika database belum memilikinya. Isi kata sandi saat diminta.

   ```powershell
   php artisan owner:create pemilik --name="Pemilik"
   ```

5. Jalankan aplikasi dan buka [beranda lokal](http://127.0.0.1:8000/).

   ```powershell
   php artisan serve --host=127.0.0.1 --port=8000 --no-reload
   ```

Lihat cara menyiapkan Python, Vite, scheduler, dan database uji di [Detail Teknis dan Penggunaan](docs/Detail-Teknis-dan-Penggunaan.md).

---

## Cara penggunaan

- **Kapster** memasukkan nama di beranda, memilih **Layanan** atau **Produk**, lalu menyimpan pencatatan.
- **Owner** masuk melalui [halaman login](http://127.0.0.1:8000/owner/login) untuk mengelola katalog dan membuka laporan.
- Pada **Forecasting**, pilih file histori, tinjau total bulanan, pilih bulan yang akan dipakai, lalu simpan dan perbarui prediksi. [Contoh CSV](docs/contoh/histori-pemasukan-juli-oktober-2026.csv) · [Panduan unggah](docs/Detail-Teknis-dan-Penggunaan.md#unggah-histori-melalui-file)

---

## Struktur folder

| Folder | Isi |
| --- | --- |
| `app/` dan `routes/` | Logika aplikasi dan rute |
| `database/` | Migrasi, factory, dan seeder |
| `resources/views/` | Tampilan Blade |
| `forecasting/` | Model Python dan kontrak respons |
| `docs/` | Panduan, catatan pengerjaan, dan contoh file |
| `tests/` | Tes otomatis |

---

## Kontribusi dan lisensi

Ambil `main` terbaru, buat branch untuk perubahan, jalankan pengujian, lalu ajukan pull request. Proyek memakai [lisensi MIT](LICENSE).
