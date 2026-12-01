# Kontrak JSON Forecasting Owner v1

Frontend dapat memuat [fixture](fixtures/) untuk enam status halaman. [Skema respons](response.schema.json) menjadi acuan bentuk data. Pada Slice 12, endpoint `GET /owner/forecasting/data` memakai autentikasi Owner aktif. Tombol **Perbarui prediksi** memakai `POST /owner/forecasting/refresh` dengan CSRF dan redirect 303 ke halaman Forecasting. Status dapat diperiksa kembali dari endpoint GET. Grafik Batang dan Garis pada halaman acuan Forecasting memakai deret bulan dari respons yang sama. Tiga nilai historis dan satu prediksi saat tersedia ditampilkan menurut urutan periode. Frontend dapat mengganti presentasinya dengan mempertahankan periode, status, dan tipe nilai dalam kontrak ini.

---

## Status dan format respons

- `ready` memuat tiga bulan aktual lengkap berurutan dan satu bulan prediksi tepat sesudahnya. `stale` memuat hasil terakhir dengan periode dan waktu pembangkitan aslinya.
- `disabled`, `processing`, `insufficient_data`, dan `unavailable` membawa array prediksi kosong. `reason_code` dapat dipetakan ke pesan, dengan teks umum bila kode belum dikenal.
- Bulan memakai format `YYYY-MM` pada kalender WIB. Target nilai adalah pemasukan kotor layanan dan produk terjual. Nominal dikirim sebagai string desimal rupiah utuh. Untuk grafik, gunakan konversi numerik hanya pada tahap penggambaran.
- `data_kind` menyimpan klasifikasi internal. Histori dengan sumber unggahan memakai `uploaded`. Field `actual[].source` membantu UI menampilkan Impor file atau Transaksi aplikasi. `missing_months` memuat bulan yang diperlukan, dan `warnings` tetap tersedia sebagai array kosong.

---

## Contoh dan evaluasi

Angka pada fixture `ready` dan `stale` adalah contoh respons. Gunakan bulan pada respons untuk label grafik. Jika evaluasi tersedia, `test_month` dan `baseline_mae_idr` dapat menyertai metrik utama.

---

## Harga dalam transaksi berdiskon

Pemasukan dari transaksi operasional memakai harga akhir setelah diskon dan sebelum pengeluaran. Jendela bulan, field, status, dan tipe nilai tetap mengikuti v1. [Catatan Slice 08](../../../docs/pengerjaan-sistem/Catatan-Pengerjaan-Slice-08.md)
