# Status Dev Sistem Manajemen Operasional Barbershop

**Cakupan** Implementasi backend dan penyesuaian form diskon Slice 08 pada branch dev gabungan.

**Status** Siap untuk review tim dan uji manual. Publikasi tersedia pada branch dev, sementara `main` masih memuat rancangan diskon.

---

## Dasar branch dan kesiapan

| Sumber | Peran di branch dev |
| --- | --- |
| `feat/slice-08-input-owner-update-diskon-katalog` · `b9a1910` | Desain hasil wawancara, sudah termasuk dalam `main` pada merge `b2ae06c`. |
| `feat/integrasi-backend-frontend` · `1897af6` | Integrasi backend dan tampilan Modern Classic sebelum pembaruan frontend Forecasting. |
| `feature/ui-forecasting` · `3ed4046` | Acuan Blade, tema, sidebar, dan tampilan Forecasting terbaru. |

| Bagian | Status dev |
| --- | --- |
| Owner · Katalog layanan dan produk | Tambah, ubah, dan hapus diskon persen dari pop-up Pemasukan. Kolom harga menampilkan harga akhir dan rincian potongan. |
| Kapster · Layanan dan Produk | Harga efektif berasal dari server. Pratinjau menampilkan nominal setelah diskon serta total sesuai jumlah. |
| Pemasukan, Rekap, Home, XLSX | Membaca nominal akhir yang tersimpan. Perubahan diskon katalog berlaku pada pencatatan berikutnya. |
| Forecasting | Tampilan mengikuti frontend terbaru. Sumber transaksi membaca penerimaan setelah diskon. Jendela dan kontrak JSON tetap v1. |

---

## Verifikasi

- **PHP 8.5.12, Laravel 13.42.0, dan MySQL 8.4.3 LTS.** Suite lengkap lulus **79 tes dan 1.148 asersi**. Database uji memakai instance MySQL terpisah.
- Migrasi `000012` diuji pada skema kosong dan skema dengan histori layanan serta produk. Nilai lama tetap terbaca. Prosedur rollback memeriksa data diskon sebelum melepas kolom.
- Pratinjau JavaScript di kedua form dan nilai yang dikirim ke server diuji. Data pembanding menghasilkan **Rp78.200 pemasukan** dan **Rp58.200 hasil bersih**.
- File layout, CSS, aset, sidebar, dan halaman Forecasting terverifikasi sama dengan frontend sumber. Perubahan Blade Slice 08 terbatas pada katalog dan form pencatatan Kapster.

---

## Cara uji lokal

1. Ambil branch dev. Gunakan database lokal untuk pengembangan dan ikuti [setup aplikasi](../../README.md#menjalankan-aplikasi-untuk-pengembangan).

   ```powershell
   git fetch origin
   git switch feat/implementasi-backend-frontend-update-diskon
   php artisan db:show
   php artisan migrate
   php artisan serve --host=127.0.0.1 --port=8000 --no-reload
   ```

2. Masuk sebagai Owner dan buka salah satu katalog dari **Pemasukan**. Ubah layanan Rp18.000, isi **Diskon (%)** dengan 10, lalu klik **Simpan**. Atur juga diskon untuk produk yang mempunyai harga jual. Daftar katalog menampilkan harga akhir serta harga awal.
3. Pada sesi Kapster, coba kedua tombol **Layanan** dan **Produk**. Layanan Rp18.000 dengan diskon 10% tampil Rp16.200. Ubah jumlah produk dan cocokkan total sebelum menyimpan.
4. Kembali sebagai Owner dan klik **Hapus diskon**, lalu **Simpan**. Pada pencatatan berikutnya harga kembali ke harga awal. Cocokkan transaksi lama pada Pemasukan, grafik, Rekap, dan ekspor. Gunakan [contoh pembanding](Catatan-Pengerjaan-Slice-08.md#contoh-hitung) untuk hitungan lengkap.
5. Untuk melihat grafik Forecasting, gunakan [panduan Forecasting](../../README.md#menjalankan-forecasting-owner). Histori transaksi dari database akan mengikuti nominal saat pencatatan.

Setelah review manual, tambahkan temuannya pada [Catatan Pengerjaan Slice 08](Catatan-Pengerjaan-Slice-08.md).
