# Dokumentasi Desain Antarmuka Sistem Manajemen Operasional Barbershop

## 1. Deskripsi Project

Sistem Manajemen Operasional "Pangkas Rambut Upin Ipin 11" adalah aplikasi berbasis web untuk membantu pengelolaan operasional harian barbershop. Sistem ini mencakup pencatatan transaksi layanan dan penjualan produk oleh kapster, pencatatan pemasukan dan pengeluaran, pengelolaan katalog layanan dan produk beserta harganya, rekap laporan keuangan, serta fitur *forecasting* untuk memproyeksikan pemasukan bulan berikutnya. Sistem membedakan dua jenis pengguna yaitu:

- **Kapster** dapat login hanya dengan memasukkan username tanpa password dan berfokus mencatat transaksi dengan cepat.
- **Owner (pemilik)** dapat login dengan memasukkan username dan password untuk memantau keuangan serta mengelola data usaha.

Project ini dikerjakan secara berkelompok. Bagian yang dikerjakan dalam dokumentasi ini adalah perancangan dan implementasi desain antarmuka (UI/UX), sedangkan logika sistem, basis data, dan fitur backend dikerjakan oleh anggota tim lain.

### 1.1 Fokus Pekerjaan (Desain Antarmuka)

Desain mengusung tema Modern Classic Barbershop, yaitu perpaduan identitas barbershop yang klasik dengan tampilan antarmuka yang bersih dan modern. Tujuannya agar sistem terasa sesuai dengan karakter usaha, mudah dibaca, dan nyaman dipakai setiap hari. Beberapa prinsip yang dipegang:

- **Konsisten:** semua halaman memakai warna, font, dan pola komponen yang sama.
- **Fokus pada data:** tabel dan angka keuangan ditampilkan jelas dengan kontras yang cukup.
- **Layar penuh dan wadah tetap:** setiap halaman memenuhi layar, ukuran kontainer tidak berubah ubah, dan hanya isi tabel yang menggulir bila datanya banyak.
- **Responsif:** ukuran huruf menyesuaikan lebar layar, dan tampilan tetap rapi di laptop maupun ponsel.

### 1.2 Pemilihan Warna dan Karakteristiknya

Dibawah ini merupakan penjelasan dari warna, kode warna, pengunaan, dan karakteristik dari warna yang digunakan sehingga bisa cocok dengan tema yang dipilih: 
1. Charcoal (`#1C1C1E`) digunakan pada Latar halaman masuk dan beranda, sidebar owner, kartu total yang memiliki kesan maskulin, kokoh, profesional, dan elegan membuat warna emas tampak menonjol.
2. Emas / kuningan (`#C9A24B`) digunakan pada Tombol utama, menu aktif, logo, angka penting, ikon sehingga memiliki kesan premium dan hangat serta dapat menarik perhatian pada elemen yang perlu ditindaklanjuti.
3. Krem (`#F5F1EA`) untuk backgroung, (`#FAF7F1`) untuk permukaan yang digunkan pada Latar area konten owner, kolom filter dan pencarian yang terkesan lembut dan nyaman untuk dibaca lama juga lebih hangat daripada putih murni.
4. Burgundy (`#7A1F2B`) digunakan pada Pengeluaran, data prediksi, motif garis sehingga terkesan tegas dan klasik karena kontras dengan emas sehingga pemasukan dan pengeluaran mudah dibedakan.
5. Putih (`#FFFFFF`) digunakan pada Kartu dan tabel bersih sehingga dapat menjaga keterbacaan data.
6. Hijau (`#3F8F5B`) / kuning (`#D9A21B`) / merah (`#B5413B`) digunakan pada Notifikasi berhasil, peringatan, galat dengan Warna status yang sudah dikenal pengguna.
7. Motif garis barber pole memiliki Kombinasi emas, burgundy, dan putih dipakai sebagai garis diagonal pemisah pada halaman masuk dan pada bilah atas dashboard kapster. Motif ini mengacu pada tiang barbershop tradisional sebagai identitas visual.
8. Pembagian suasana pada Area kapster dan halaman masuk memakai tema gelap (cepat dikenali dan nyaman di ruang kerja), sedangkan area owner memakai sidebar gelap dengan konten terang agar tabel dan angka laporan mudah dibaca.

### 1.3 Tipografi

- **Playfair Display** (serif) untuk judul dan angka besar sehingga memberi nuansa klasik dan elegan.
- **Inter** (sans-serif) untuk isi teks, label, dan tabel sehingga terlihat bersih dan mudah dibaca pada ukuran kecil.

### 1.4 Teknologi yang Digunakan

Dibawah ini dijelaskan terkait teknologi apa saja yang digunakan beserta fungsinya:
1. Laravel Blade. Tampilan disusun dari satu layout dasar (`@extends`, `@section`, `@include`) dan komponen yang dipakai ulang, serta langsung terhubung dengan data dari backend.
2. HTML5. Struktur halaman semantik (header, nav, section, tabel, form)
3. CSS3. Seluruh penataan visual seperti Warna, font, dan jarak diatur lewat variabel CSS (*design token*) di blok `:root` sehingga tema mudah diubah dari satu tempat.
4. Flexbox dan CSS Grid. Tata letak sidebar, kartu statistik, dan form. 
5. Satuan`dvh`, `rem`, dan `clamp()`. Halaman memenuhi layar, ukuran huruf menyesuaikan lebar layar.
6. Media query. Penyesuaian untuk ponsel dan laptop berlayar pendek.
7. Google Fonts. Memuat Playfair Display dan Inter.
8. SVG inline. Ikon (gunting, menu, ekspor, dan lainnya) yang ringan dan mengikuti warna teks.
9. JavaScript. Interaksi grafik harian (batang/garis), dialog katalog, dan form dinamis.
10. Figma. Perancangan wireframe dan desain awal.
11. Git dan GitHub. Kolaborasi tim dengan branch fitur, pull request, dan review.
12. Jira. Pelaporan progres tugas.


## 2. Penjelasan Singkat Setiap Halaman

### 2.1 Halaman Umum

**1. Beranda (Halaman Masuk Kapster)**
![Sistem Manajemen Operasional Barbershop](Assets/Beranda.jpeg)
Halaman awal sistem dengan dua panel. Panel kiri berisi identitas "Pangkas Rambut Upin Ipin 11", slogan, dan tiga poin keunggulan sistem. Panel kanan berisi formulir "Nama Kapster" dengan tombol "Mulai sesi Kapster", serta tombol "Masuk Owner bagi pemilik. Garis barber pole memisahkan kedua panel.

**2. Halaman Masuk Owner**
![Sistem Manajemen Operasional Barbershop](Assets/Beranda-Login-Owner.jpeg)
Memakai tata letak yang sama dengan beranda agar konsisten. Panel kanan berisi form "Username" dan "Kata sandi", tombol "Masuk", dan tautan "Kembali ke beranda".

### 2.2 Area Kapster

**3. Dashboard Kapster**
![Sistem Manajemen Operasional Barbershop](Assets/dashboard-kapster.jpeg)
Halaman utama setelah kapster memulai sesi. Bilah atas menampilkan nama kapster dan tombol "Akhiri sesi". Terdapat dua kartu pilihan, "Layanan" dan "Produk", untuk memilih jenis pencatatan. Di bawahnya ada tabel "Pencatatan hari ini" (transaksi, waktu, nama pelanggan, item, jumlah, nilai) yang menggulir sendiri bila datanya banyak. Saat belum ada data, tampil keterangan "Belum ada pencatatan."

**4. Pencatatan Layanan**
![Sistem Manajemen Operasional Barbershop](Assets/dashboard-kapster-Pencatatan-layanan.jpeg)
Form untuk mencatat layanan yang dikerjakan kapster (pilihan layanan, nama pelanggan opsional, harga, dan produk yang dipakai). Pada tangkapan layar tampil kondisi awal "Belum ada layanan aktif" karena katalog layanan belum diisi owner. Tersedia tautan "Kembali ke dashboard".

**5. Penjualan Produk**
![Sistem Manajemen Operasional Barbershop](Assets/dashboard-kapster-Pencatatan-produk.jpeg)
Form untuk mencatat penjualan produk. Pada tangkapan layar tampil "Belum ada produk aktif dengan harga jual" karena produk belum memiliki harga jual di katalog.

### 2.3 Area Owner

Semua halaman owner memakai sidebar berisi logo, menu (Home, Pemasukan, Pengeluaran, Rekap, Forecasting), dan tombol Keluar. Menu yang sedang dibuka ditandai dengan warna emas.

**6. Home (Dashboard Owner)**
![Sistem Manajemen Operasional Barbershop](Assets/Dashboard-Owner-Beranda.jpeg)
Ringkasan keuangan bulan berjalan dalam tiga card yaitu Total Pemasukan (aksen emas), Total Pengeluaran (aksen burgundy), dan Total Hasil Bersih (kartu gelap). Di bawahnya ada Grafik harian pemasukan dan pengeluaran yang dapat diganti antara batang dan garis, dilengkapi keterangan warna dan tautan Lihat angka per hari.

**7. Pemasukan**
![Sistem Manajemen Operasional Barbershop](Assets/Dashboard-Owner-Pemasukan.jpeg)
Daftar seluruh pemasukan bulan berjalan. Terdapat tombol "Katalog layanan" dan "Katalog produk", kolom pencarian (item, kapster, pelanggan, atau ID transaksi), tombol "Cari" dan "Ekspor Excel", card "Total bulan berjalan", serta tabel rinci (ID transaksi, waktu, kapster, pelanggan, jenis, item, jumlah, harga satuan, nilai).

**8. Katalog Layanan**
Dialog yang muncul di atas halaman Pemasukan, sehingga owner tidak berpindah halaman. Berisi tombol "Tambah layanan" dan tabel layanan yang berisikan nama, harga, status, tindakan ubah, arsipkan, atau hapus.

**9. Tambah / Ubah Layanan**
Form berisi Nama layanan dan Harga (Rp) dengan tombol Simpan dan tautan Kembali ke katalog.

**10. Katalog Produk**
Sama seperti katalog layanan, tetapi untuk produk (nama, harga jual, status, tindakan).

**11. Tambah / Ubah Produk**
Form berisi Nama produk dan Harga jual (Rp). Terdapat petunjuk bahwa harga jual harus diisi agar produk muncul di form kapster.

**12. Pengeluaran**
![Sistem Manajemen Operasional Barbershop](Assets/Dashboard-Owner-Pengeluaran.jpeg)
Daftar pengeluaran bulan berjalan dengan tombol Tambah pengeluaran, pencarian (ID atau deskripsi), Ekspor Excel, kartu Total bulan berjalan, dan tabel (ID pengeluaran, tanggal, deskripsi, jumlah).

**13. Tambah Pengeluaran**
Form berisi Tanggal pengeluaran, Deskripsi, dan Jumlah (Rp) dengan tombol Simpan dan tautan kembali.

**14. Rekap**
![Sistem Manajemen Operasional Barbershop](Assets/Dashboard-Owner-Rekapitulasi.jpeg)
Laporan keuangan gabungan. Bagian filter berisi Bulan (WIB), Jenis rincian, dan Cari rincian, dengan tombol Terapkan filter dan Ekspor Excel. Di bawahnya ada ringkasan total pemasukan, pengeluaran, dan hasil bersih, serta tabel Rincian transaksi dengan baris total nominal, pendapatan kotor, dan pendapatan bersih.

**15. Forecasting**
![Sistem Manajemen Operasional Barbershop](Assets/Dashboard-Owner-Forecasting.jpeg)
Menampilkan proyeksi pemasukan bulan berikutnya. Terdapat tombol "Perbarui prediksi", notifikasi status yang ditandai dengan warna hijau untuk informasi dan kuning untuk peringatan, card prediksi, grafik pemasukan bulanan menggunakan diagran batang berwarna emas untuk data historis dan batang berwarna burgundy bergaris untuk prediksi, serta card evaluasi seperti bulan uji, MAE model, galat pembanding. Data forecasting ini akan muncul dengan membutuhkan data historis 3 bulan ke belakang.
