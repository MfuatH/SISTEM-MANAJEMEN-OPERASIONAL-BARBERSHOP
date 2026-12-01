# Status Integrasi Sistem Manajemen Operasional Barbershop

**Cakupan** Integrasi backend, frontend, diskon katalog Slice 08, dan unggah histori Forecasting Slice 11–12.

**Status** Versi dasar tersedia di `main`. Unggah histori Forecasting CSV/XLSX tersedia di `feat/implementasi-backend-frontend-update-diskon` untuk uji aplikasi gabungan. [Catatan revisi](Catatan-Pengerjaan-Slice-12.md#revisi-unggah-histori-csv-dan-xlsx)

---

## Dasar branch dan kesiapan

| Sumber | Peran dalam integrasi |
| --- | --- |
| `feat/slice-08-input-owner-update-diskon-katalog` · `b9a1910` | Desain hasil wawancara, sudah termasuk dalam `main` pada merge `b2ae06c`. |
| [Snapshot integrasi awal `1897af6`](https://github.com/MfuatH/SISTEM-MANAJEMEN-OPERASIONAL-BARBERSHOP/commit/1897af6d1ba8eedef89c6649a90dab4d8f68cd3e) | Integrasi backend dan tampilan Modern Classic sebelum pembaruan frontend Forecasting. |
| [Snapshot UI Forecasting `3ed4046`](https://github.com/MfuatH/SISTEM-MANAJEMEN-OPERASIONAL-BARBERSHOP/commit/3ed40469eb179d241ff70c337a0b729a531a84a2) | Acuan Blade, tema, sidebar, dan tampilan Forecasting terkini. |
| [Implementasi diskon `f0e40eb`](https://github.com/MfuatH/SISTEM-MANAJEMEN-OPERASIONAL-BARBERSHOP/commit/f0e40eb2c556b7ed27d8bd2a257b54cf543cd903) | Integrasi backend, frontend, dan diskon sebelum digabungkan ke `main`. |

| Bagian | Status di branch gabungan |
| --- | --- |
| Owner · Katalog layanan dan produk | Tambah, ubah, dan hapus diskon persen dari pop-up Pemasukan. Kolom harga menampilkan harga akhir dan rincian potongan. |
| Kapster · Layanan dan Produk | Harga efektif berasal dari server. Pratinjau menampilkan nominal setelah diskon serta total sesuai jumlah. |
| Pemasukan, Rekap, Home, XLSX | Membaca nominal akhir yang tersimpan. Perubahan diskon katalog berlaku pada pencatatan berikutnya. |
| Forecasting | Owner dapat mengunggah histori CSV/XLSX atau memakai transaksi aplikasi. Sumber transaksi membaca penerimaan setelah diskon, dan model memproyeksikan satu bulan dari tiga bulan lengkap WIB. |

---

## Verifikasi

- **PHP 8.5.12, Laravel 13.42.0, dan MySQL 8.4.3 LTS.** Suite lengkap lulus **79 tes dan 1.148 asersi**. Database uji memakai instance MySQL terpisah.
- Migrasi `000012` diuji pada skema kosong dan skema dengan histori layanan serta produk. Nilai lama tetap terbaca. Prosedur rollback memeriksa data diskon sebelum melepas kolom.
- Pratinjau JavaScript di kedua form dan nilai yang dikirim ke server diuji. Data pembanding menghasilkan **Rp78.200 pemasukan** dan **Rp58.200 hasil bersih**.
- File layout, CSS, aset, sidebar, dan halaman Forecasting terverifikasi sama dengan frontend sumber. Perubahan Blade Slice 08 terbatas pada katalog dan form pencatatan Kapster.

---

## Cara uji lokal

1. Ambil versi terbaru branch gabungan diskon. Gunakan database lokal untuk pengembangan dan ikuti [setup aplikasi](../Detail-Teknis-dan-Penggunaan.md#menjalankan-aplikasi-untuk-pengembangan).

   ```powershell
   git switch feat/implementasi-backend-frontend-update-diskon
   git pull --ff-only origin feat/implementasi-backend-frontend-update-diskon
   php artisan db:show
   php artisan migrate
   php artisan migrate:status
   php artisan serve --host=127.0.0.1 --port=8000 --no-reload
   ```

2. Masuk sebagai Owner dan buka salah satu katalog dari **Pemasukan**. Ubah layanan Rp18.000, isi **Diskon (%)** dengan 10, lalu klik **Simpan**. Atur juga diskon untuk produk yang mempunyai harga jual. Daftar katalog menampilkan harga akhir serta harga awal.
3. Pada sesi Kapster, coba kedua tombol **Layanan** dan **Produk**. Layanan Rp18.000 dengan diskon 10% tampil Rp16.200. Ubah jumlah produk dan cocokkan total sebelum menyimpan.
4. Kembali sebagai Owner dan klik **Hapus diskon**, lalu **Simpan**. Pada pencatatan berikutnya harga kembali ke harga awal. Cocokkan transaksi lama pada Pemasukan, grafik, Rekap, dan ekspor. Gunakan [contoh pembanding](Catatan-Pengerjaan-Slice-08.md#contoh-hitung) untuk hitungan lengkap.
5. Untuk melihat grafik Forecasting, gunakan [panduan Forecasting](../Detail-Teknis-dan-Penggunaan.md#menjalankan-forecasting-owner). Histori transaksi dari database akan mengikuti nominal saat pencatatan.

Setelah review manual, tambahkan temuannya pada [Catatan Pengerjaan Slice 08](Catatan-Pengerjaan-Slice-08.md).

---

## Review revisi Forecasting

Setelah migrasi `000013`, buka **Forecasting → Unggah histori** untuk memeriksa pratinjau file, pemilihan sumber per bulan, dan proyeksi. `feat/slice-11-data-historis` menjadi acuan histori dan `feat/slice-12-forecasting` menjadi acuan Slice 12. Regresi aplikasi gabungan dengan unggah histori pada MySQL 8.4.3 lulus **85 tes dan 1.222 asersi**.

[Catatan Slice 11](Catatan-Pengerjaan-Slice-11.md#revisi-unggah-histori-csv-dan-xlsx) · [Catatan Slice 12](Catatan-Pengerjaan-Slice-12.md#revisi-unggah-histori-csv-dan-xlsx)
