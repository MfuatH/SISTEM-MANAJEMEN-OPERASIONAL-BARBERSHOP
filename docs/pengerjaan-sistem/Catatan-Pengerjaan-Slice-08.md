# Catatan Pengerjaan Slice 08 — Diskon Katalog Layanan dan Produk

**Status** Implementasi dan pengujian selesai di `feat/implementasi-backend-frontend-update-diskon`. Siap ditinjau oleh tim. [Status dev](Status-Dev.md)

**Dasar kebutuhan** Masukan Owner setelah tim memperagakan fitur dan alur kepada pihak barbershop, dicatat pada 29 November 2026. Nomor Slice 08 dipakai untuk diskon katalog. Rencana awal koreksi transaksi dan jejak audit tetap dilewati.

---

## Kebutuhan dari wawancara

- Owner dapat menambah, mengubah, dan menghapus diskon persen pada masing-masing layanan dan produk di katalog Pemasukan.
- Saat Kapster memilih item, harga otomatis menjadi harga awal dikurangi potongan apabila diskon aktif. Diskon layanan berlaku pada form **Layanan**. Diskon penjualan produk berlaku pada bagian produk opsional di form **Layanan** dan pada form **Produk**.
- Menghapus diskon mengembalikan harga katalog penuh untuk transaksi berikutnya. Nama dan harga transaksi lama tetap tercatat sesuai saat transaksi disimpan.

| Keputusan teknis | Aturan dalam branch dev |
| --- | --- |
| Model promosi | Satu persen aktif per item sampai diubah atau dihapus. Diskon berlaku per unit item. Kode promo, penjadwalan, penumpukan diskon, dan diskon satu transaksi berada di luar cakupan Slice 08. |
| Rentang dan presisi | Terima 0,01%–99,99% dengan maksimal dua angka desimal. Nilai kosong berarti tanpa diskon. Tolak 0%, 100%, dan kombinasi yang membuat harga akhir kurang dari Rp1, sesuai batas nominal positif di skema saat ini. |
| Pembulatan | Bulatkan potongan per unit ke rupiah terdekat dengan half-up, lalu kurangkan dari harga awal. Untuk produk, kalikan harga akhir per unit dengan jumlah. |
| Produk dan arsip | Produk harus memiliki harga jual agar bisa didiskon. Jika harga jual dihapus, hapus juga diskon dalam pembaruan yang sama. Item arsip tetap tidak tersedia di form Kapster. Item yang diaktifkan kembali memakai diskon yang tersimpan sampai Owner menghapusnya. |
| Rincian laporan | Pemasukan menampilkan harga satuan akhir. Filter dan format XLSX mengikuti laporan yang sudah tersedia. |

---

## Kondisi sistem dan dampak

Analisis awal memakai `main` pada `ea81e91`. Implementasi memakai dasar gabungan backend `b2ae06c`, branch persiapan Slice 08 `b9a1910` yang sudah masuk melalui PR #25, dan frontend terbaru `3ed4046`.

| Area | Sebelum Slice 08 | Implementasi di branch dev |
| --- | --- | --- |
| Katalog Owner | `services.current_price` dan `products.sale_price` menyimpan harga katalog. Harga jual produk dapat kosong. Kedua katalog dibuka dari Pemasukan dan hanya Owner aktif yang dapat mengubahnya. | Tambah persen diskon opsional di form dan daftar kedua katalog. Tampilkan harga awal, persen, dan harga akhir. Aksi **Hapus diskon** mengosongkan persen pada form untuk disimpan. Item, harga awal, dan relasi transaksi tetap ada. |
| Form Kapster | `GET /kapster/tambah` dan `GET /kapster/produk` menyediakan katalog aktif. Form mengirim `quoted_price` per item dan menjumlahkan harga dalam rupiah utuh. | Server menyediakan harga awal, persen, dan harga akhir pada kedua form. Browser menampilkan nilai tersebut otomatis dan memakai harga akhir untuk pratinjau total. Kedua form membaca katalog dari controller dan memakai harga akhir. `GET /services/active` tetap menyediakan harga katalog asli melalui `current_price`. |
| Simpan transaksi | `RecordBarberIncome` membaca item dengan `sharedLock()`, membandingkan harga yang dikirim, menyimpan induk beserta rincian dalam satu transaksi, dan memakai `request_key` untuk mencegah duplikasi. | Hitung ulang harga akhir dari baris katalog yang terkunci. Gunakan `quoted_price` untuk mencocokkan harga akhir yang dilihat Kapster. Jika harga akhir berubah, tolak seluruh simpan dan minta Kapster meninjau harga baru. Jika harga akhir sama, simpan rincian harga katalog yang berlaku saat simpan. Pertahankan bentuk payload dan perilaku kirim ulang yang identik agar transaksi yang sudah tersimpan tetap satu. |
| Pemasukan, Rekap, Home, XLSX | `IncomeItems::query()` membaca satu baris per item. Layanan memakai `amount` dan produk memakai `quantity * unit_price`. `OwnerFinancialEntries` menyatukan sumber tersebut dengan pengeluaran. | Simpan harga akhir pada kolom yang sudah dijumlahkan. Semua keluaran membaca nominal tersimpan. Potongan tidak menjadi baris pengeluaran atau dikurangi lagi dari pemasukan. Hasil bersih tetap pemasukan aktual dikurangi pengeluaran. |
| Forecasting | Sumber operasional menjumlahkan `items.amount` dari `IncomeItems::query()` untuk tiap bulan WIB. Data impor historis dapat menjadi sumber bulan tersendiri. | Bulan dari transaksi operasional otomatis mencerminkan harga akhir setelah diskon. Target tetap pemasukan sebelum pengeluaran. Untuk data impor aktual, gunakan nominal penerimaan yang sudah tercatat pada berkas sumber. Pertahankan format CSV, fixture demo, kontrak v1, serta jendela tiga bulan dan satu prediksi. |

---

## Perubahan skema

Harga katalog dan nominal transaksi tetap menggunakan rupiah utuh. Gunakan aritmetika desimal eksak di Laravel, lalu kirim harga akhir dari server ke Blade sebagai string rupiah utuh. Pratinjau total dapat meneruskan penjumlahan `BigInt` yang ada.

| Tabel | Kolom pada migrasi 000012 | Pemakaian |
| --- | --- | --- |
| `services` | `discount_percent DECIMAL(5,2) NULL` | Persen aktif untuk `current_price`. |
| `products` | `discount_percent DECIMAL(5,2) NULL` | Persen aktif untuk `sale_price`. Produk dengan `sale_price IS NULL` secara logis tidak boleh menyimpan diskon. |
| `income_entries` | `original_unit_price DECIMAL(15,0) NULL`, `discount_percent DECIMAL(5,2) NULL` | Snapshot harga awal dan persen saat simpan layanan. `amount` tetap positif dan menyimpan harga akhir satu layanan. |
| `income_product_sales` | `original_unit_price DECIMAL(15,0) NULL`, `discount_percent DECIMAL(5,2) NULL` | Snapshot harga awal dan persen saat penjualan. `unit_price` tetap positif dan menyimpan harga akhir satu unit. |

- Pertahankan PK, FK, indeks, dan aturan penghapusan yang sudah ada. Tidak perlu tabel atau indeks diskon karena aturan hanya dibaca bersama item katalog yang sudah dipilih.
- Constraint `CHECK` memeriksa rentang persen, harga jual untuk produk berdiskon, harga akhir positif, dan kecocokan harga akhir dengan snapshot. Persen yang terisi mewajibkan snapshot harga awal. Laravel memakai pembulatan yang sama untuk penawaran harga dan validasi saat simpan. [Pembulatan MySQL](https://dev.mysql.com/doc/refman/8.4/en/precision-math-rounding.html)
- Simpan harga awal pada pencatatan Kapster baru, termasuk item tanpa diskon. Data lama dan impor tanpa rincian diskon boleh menyimpan kedua kolom snapshot sebagai `NULL`. Nominal asli tetap dibaca dari `amount` atau `unit_price`. Untuk tampilan, bila snapshot harga awal kosong, gunakan harga transaksi yang tersimpan dan tampilkan persen kosong. Jangan mengisi histori dari katalog masa kini.
- Migrasi `0001_01_01_000012_add_catalog_discounts.php` dijalankan setelah `000011`. Setiap perubahan tabel menambahkan kolom dan constraint sekaligus, sehingga percobaan ulang dapat melewati tabel yang telah selesai. Rollback diblokir jika ada diskon aktif atau snapshot transaksi berdiskon.

### Contoh hitung

Potongan per unit = pembulatan half-up dari harga awal × persen ÷ 100. Harga akhir per unit = harga awal dikurangi potongan. Untuk Rp10.005 dengan 10%, potongan Rp1.000,50 dibulatkan ke Rp1.001, sehingga harga akhir Rp9.004.

| Transaksi | Item | Harga awal per unit | Diskon | Jumlah | Harga akhir per unit | Nominal |
| --- | --- | ---: | ---: | ---: | ---: | ---: |
| A · Form Layanan | Potong rambut | Rp18.000 | 10% | 1 | Rp16.200 | Rp16.200 |
| A · Form Layanan | Keramas | Rp5.000 | — | 1 | Rp5.000 | Rp5.000 |
| A · Form Layanan | Hair Tonic | Rp15.000 | 15% | 2 | Rp12.750 | Rp25.500 |
| B · Form Produk | Pomade | Rp12.000 | 12,50% | 3 | Rp10.500 | Rp31.500 |

Pembanding menghasilkan dua transaksi, empat baris pemasukan, dan total Rp78.200. Jika pengeluaran pada periode yang sama Rp20.000, hasil bersihnya Rp58.200. Target selisih layar, grafik, dan XLSX terhadap pembanding adalah Rp0. Menghapus diskon Hair Tonic membuat dua unit berikutnya kembali Rp30.000, sementara baris A tetap Rp25.500.

---

## Paket pengerjaan dan kriteria selesai

| Urutan | Pekerjaan Slice 08 | Bukti yang diperiksa |
| --- | --- | --- |
| 1 | Siapkan migrasi, aturan hitung rupiah, dan validasi katalog pada MySQL 8.4. | Skema lama tetap terbaca. Uji persen kosong, pecahan, batas persen, harga akhir Rp0, dan produk tanpa harga jual. |
| 2 | Tambahkan pengelolaan diskon pada kedua pop-up katalog Owner. Gunakan alur tambah/ubah yang ada dan aksi hapus diskon yang jelas. | Owner aktif dapat menambah, mengubah, dan menghapus. Tamu, Kapster, atau akun Owner nonaktif tidak dapat mengubah diskon. Uji interaksi harga jual dan arsip sesuai keputusan yang disetujui. |
| 3 | Sambungkan harga akhir pada kedua form Kapster dan simpan snapshot atomik. | Uji layanan saja, produk saja, gabungan, kuantitas, pembulatan, harga yang berubah setelah form dibuka, payload harga yang dimanipulasi, kegagalan salah satu item, dan pengiriman ulang sesudah diskon diubah. |
| 4 | Jalankan regresi Pemasukan, Rekap, Home, XLSX, dan histori Forecasting. | Hitungan cocok Rp0 dengan pembanding. Tidak ada pemasukan ganda. Histori dan paket demo tetap terbaca. Input Forecasting dari aplikasi cocok dengan Rekap untuk bulan dan sumber yang sama. |
| 5 | Perbarui bukti uji dan jalankan peninjauan alur Owner serta Kapster. | Catatan Slice 08 memuat hasil uji aktual untuk KP-01 sampai KP-05 serta regresi KP-06. Simpan keputusan peninjauan untuk bukti KP-07. |

Implementasi memakai rute dan layout dari frontend terbaru. Penambahan Blade terbatas pada field diskon, isi sel harga katalog, dan harga pada form Kapster. Tema, sidebar, dan halaman Forecasting mengikuti `feature/ui-forecasting`.

[Acuan desain database](Desain-Database-MySQL-Barbershop.md#12-usulan-slice-08--diskon-katalog) · [Rencana backend](Rencana-Backend-Sistem-Operasional-Barbershop.md#2-urutan-pengerjaan-backend) · [README](../../README.md#status-pengerjaan-per-slice)

---

## Hasil pengujian dev

| Pemeriksaan | Hasil |
| --- | --- |
| Suite Laravel pada MySQL 8.4.3 | **79 tes dan 1.148 asersi lulus**, termasuk 4 tes khusus diskon dengan 128 asersi. |
| Migrasi | Pemasangan baru, upgrade dengan riwayat layanan dan produk, rollback aman, serta penolakan rollback saat diskon katalog tersimpan telah diperiksa di skema uji. |
| Katalog dan snapshot | Uji Owner aktif, akun nonaktif, Kapster, rentang persen, penghapusan, arsip, dan perubahan kuotasi. Pengiriman ulang memakai transaksi lama tanpa menambah item. |
| Rekonsiliasi | Dua transaksi menghasilkan empat baris. Pemasukan dan XLSX Rp78.200. Hasil bersih Rp58.200 setelah pengeluaran Rp20.000. Grafik harian dan input bulan Forecasting cocok dengan Rekap. |
| Frontend | Render Blade dan fungsi JavaScript pratinjau diuji. File layout dan halaman Forecasting dibandingkan langsung dengan sumber frontend dan identik. |

Review manual tim memakai [langkah Status Dev](Status-Dev.md#cara-uji-lokal).
