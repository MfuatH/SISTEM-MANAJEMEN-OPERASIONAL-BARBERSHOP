# Deploy demo di Railway Free

Railway menjalankan Laravel, tampilan Blade, dan Python dalam satu layanan web. MySQL 8.4 memakai satu layanan privat dengan volume. GitHub Actions memicu pemutakhiran bulanan lewat HTTPS. Railway Free memberi kredit pemakaian bersama USD 1 per bulan. Ukur pemakaian setelah demo berjalan. [Paket Free Railway](https://docs.railway.com/pricing/free-plan)

## 1. Siapkan MySQL

1. Buat proyek pada paket **Free**. Tambahkan layanan MySQL. Gunakan image resmi `mysql:8.4` dan pasang satu volume di `/var/lib/mysql`. Template MySQL dapat menyiapkan volume dan variabel database. Pilih versi 8.4 sebelum membuat data.
2. Pastikan database tersedia melalui jaringan privat dalam proyek yang sama. Matikan TCP proxy publik jika template mengaktifkannya.
3. Catat nama layanan database untuk referensi variabel pada langkah berikut. Bila MySQL mencapai batas RAM saat uji, mulai dengan opsi `--innodb-buffer-pool-size=64M --performance-schema=OFF` pada perintah `mysqld`, lalu ukur ulang.

[MySQL di Railway](https://docs.railway.com/databases/mysql)

## 2. Deploy Laravel

1. Hubungkan repositori ke layanan web Railway. Pilih branch `chore/deploy-railway` untuk deploy awal. Setelah branch ini masuk ke `main`, proyek dapat diarahkan ke `main` untuk rilis berikutnya. Direktori sumber adalah root repositori. Railway mendeteksi `Dockerfile`.
2. Pada layanan web, aktifkan domain bawaan Railway. Gunakan URL `https://...up.railway.app` sebagai `APP_URL`.
3. Masukkan variabel berikut pada **Variables** layanan web. Contoh referensi mengasumsikan layanan database bernama `MySQL`. Sesuaikan nama jika berbeda. Gunakan akun database aplikasi dari template atau akun terpisah yang berwenang menjalankan migrasi.

   ```dotenv
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://GANTI.up.railway.app
   APP_KEY=GANTI_DENGAN_KUNCI_BARU
   LOG_CHANNEL=stderr
   DB_CONNECTION=mysql
   DB_HOST=${{MySQL.MYSQLHOST}}
   DB_PORT=${{MySQL.MYSQLPORT}}
   DB_DATABASE=${{MySQL.MYSQLDATABASE}}
   DB_USERNAME=${{MySQL.MYSQLUSER}}
   DB_PASSWORD=${{MySQL.MYSQLPASSWORD}}
   SESSION_DRIVER=database
   SESSION_SECURE_COOKIE=true
   CACHE_STORE=database
   FORECAST_ENABLED=true
   FORECAST_SCHEDULE_TOKEN=GANTI_DENGAN_TOKEN_BARU
   ```

   Buat kunci dan token berbeda dengan PowerShell. Simpan keduanya di pengaturan layanan.

   ```powershell
   'base64:' + [Convert]::ToBase64String([Security.Cryptography.RandomNumberGenerator]::GetBytes(32))
   [Convert]::ToHexString([Security.Cryptography.RandomNumberGenerator]::GetBytes(32))
   ```

   Dockerfile sudah memilih Python dan penyimpanan hasil di MySQL. Pertahankan `APP_KEY` saat redeploy agar sesi yang ada tetap bisa dibaca.

4. Di **Settings → Deploy**, set **Pre-deploy Command** ke `php artisan migrate --force`, **Healthcheck Path** ke `/up`, dan beri healthcheck serta pre-deploy timeout sekitar 120 detik bila tersedia. Gunakan start command bawaan Dockerfile. Redeploy setelah variabel dan pengaturan lengkap.
5. Setelah deploy aktif, buka shell layanan web lewat Railway SSH dari direktori proyek aplikasi. Buat akun Owner dan isi kata sandi ketika diminta.

   ```sh
   cd /app
   php artisan owner:create pemilik --name="Pemilik"
   php artisan migrate:status
   ```

[Dockerfile Railway](https://docs.railway.com/builds/dockerfiles) · [Pre-deploy](https://docs.railway.com/deployments/pre-deploy-command) · [Healthcheck](https://docs.railway.com/deployments/healthchecks) · [Railway SSH](https://docs.railway.com/cli/ssh)

## 3. Uji demo dan Forecasting

Workflow **Uji image Railway** menyiapkan environment khusus pengujian dan membuat `APP_KEY`, sandi MySQL, serta token Forecasting sementara untuk setiap run. Kontainer web membaca file environment sementara dari runner. Variabel dan kredensial layanan Railway tetap diatur melalui tab **Variables** pada tahap 2.

1. Buka beranda serta login Owner melalui domain Railway. Uji katalog, pencatatan Kapster, dan Rekap dengan data contoh.
2. Buka **Forecasting → Unggah histori**. Gunakan CSV atau XLSX dengan tiga bulan WIB yang sudah selesai, tinjau pratinjau, konfirmasi sumber per bulan, lalu klik **Perbarui prediksi**. Contoh Juli–Oktober di repositori cocok untuk memeriksa periode historis. Untuk target Desember 2026, gunakan file yang mencakup September–November.
3. Redeploy layanan web dan buka ulang Forecasting. Hasil terakhir tersimpan di tabel `forecast_snapshots`. Jalur lokal tetap memakai snapshot file secara bawaan.
4. Untuk memeriksa pembaruan bulanan tanpa menunggu workflow, jalankan `php artisan forecast:refresh --monthly` dari layanan web. `ready` menandakan hasil baru, `up_to_date` hasil sudah tersedia, dan `insufficient_data` berarti histori perlu dilengkapi.

## 4. Aktifkan jadwal GitHub Actions

1. Di repositori GitHub, buka **Settings → Secrets and variables → Actions**. Tambahkan variabel `FORECAST_BASE_URL` berisi URL HTTPS Railway dan secret `FORECAST_SCHEDULE_TOKEN` berisi token yang sama dengan layanan web.
2. Workflow **Forecasting bulanan** tersedia untuk trigger dan jadwal setelah file workflow masuk ke default branch `main`. Gunakan **Run workflow** untuk pengujian pertama. Jadwal mencoba pukul 00.17 WIB pada tanggal 1–3. Hasilnya satu prediksi siap per bulan sampai Owner memperbaruinya kembali secara manual.
3. Biarkan Railway tidur saat idle. Gunakan workflow ini sebagai pemicu terjadwal untuk Railway dan `schedule:work` untuk uji lokal. Siapkan akses manual Owner sebagai cadangan apabila jadwal GitHub tertunda.

[Jadwal GitHub Actions](https://docs.github.com/en/actions/reference/workflows-and-actions/events-that-trigger-workflows#schedule)

Gunakan demo publik dengan data contoh. Alur Kapster saat ini menerima nama tanpa login. Batasi akses ke petugas atau perangkat yang berwenang sebelum mencatat transaksi nyata melalui internet.
