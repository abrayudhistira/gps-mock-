# Absensi Minimalist — Sistem Presensi Berbasis GPS & Geolocation

Sistem Informasi Presensi Pegawai berbasis web yang dibangun menggunakan **Framework Laravel 11** dan **Tailwind CSS**. Sistem ini dirancang dengan pendekatan arsitektur yang bersih (*clean architecture*), menjamin integritas data melalui mekanisme *Database Transaction*, serta mengadopsi estetika antarmuka *High-End Minimalism* untuk memastikan pengalaman pengguna (UX) yang profesional, presisi, dan bebas dari distorsi visual (*low clutter*).

---

## 1. Spesifikasi Teknis & Lingkungan

* **Backend Framework**: Laravel 11.x
* **Frontend Engine**: Blade Template Engine & Vite Asset Bundler
* **CSS Framework**: Tailwind CSS (Menggunakan font *Inter* via Google Fonts)
* **Bahasa Pemrograman**: PHP >= 8.2 & JavaScript (ES6 Terintegrasi Geolocation API)
* **Engine Database**: MySQL >= 8.0 (Storage Engine: InnoDB wajib untuk fitur *ACID Transaction*)

---

## 2. Struktur Basis Data (Database Schema)

Perancangan basis data menggunakan MySQL dengan relasi yang dinormalisasi untuk menjaga konsistensi data (*Data Integrity*).

### A. Tabel `users`
Menyimpan entitas utama data fungsional pegawai.
* `id` (BigInt, Primary Key, Auto Increment)
* `nomor_pegawai` (String, Unique)
* `name` (String)
* `jabatan` (String)
* `password` (String)

### B. Tabel `roles` & `role_user` (Pivot)
Mendukung relasi *Many-to-Many* untuk fleksibilitas manajemen hak akses.
* `roles`: `id`, `name` ('admin', 'pegawai')
* `role_user`: `id`, `user_id` (Foreign Key), `role_id` (Foreign Key)

### C. Tabel `attendances`
Menyimpan log waktu presensi beserta titik koordinat spasial perangkat.
* `id` (BigInt, Primary Key)
* `user_id` (Foreign Key -> users, onDelete: cascade)
* `date` (Date)
* `clock_in` / `clock_out` (Time, Nullable)
* `latitude_in` / `longitude_in` (Decimal 10,7, Nullable)
* `latitude_out` / `longitude_out` (Decimal 10,7, Nullable)
* `status` (Enum: 'present', 'late', 'absent')

---

## 3. Detail Fitur Sistem Berdasarkan Otoritas

### A. Autentikasi Global
* **Login Berbasis Kredensial Unik**: Otentikasi masuk menggunakan kombinasi `nomor_pegawai` dan `password` (bukan menggunakan email).
* **Proteksi Akses Kontrol (RBAC)**: Kustom `RoleMiddleware` mengunci rute aplikasi secara ketat. Jika user `pegawai` memaksa masuk ke halaman admin, sistem otomatis mengembalikan respon `403 Unauthorized`.

### B. Fitur Role Pegawai (`pegawai`)
* **Live Digital Clock**: Sinkronisasi waktu nyata (*real-time*) detik, menit, dan jam berbasis Javascript pada *focal point* dashboard.
* **Smart GPS Locking**: Memanfaatkan *HTML5 Geolocation API* dengan parameter `{ enableHighAccuracy: true }` untuk mengunci koordinat perangkat. Tombol absen terkunci (*disabled*) hingga koordinat GPS berhasil didapatkan secara valid.
* **Aturan Regulasi Presensi (WIB)**:
    * **Batas Jam Masuk (08:00 WIB)**: Melakukan *Clock-In* sebelum pukul 08:00 dicatat dengan status **Tepat Waktu** (`present`). Lewat dari 08:00 otomatis terklasifikasi sebagai **Terlambat** (`late`).
    * **Batas Jam Pulang (17:00 WIB)**: Pegawai tidak diizinkan melakukan *Clock-Out* sebelum pukul 17:00 WIB. Sistem backend akan menolak dan memunculkan notifikasi proteksi regulasi.
* **Riwayat Personal**: Menampilkan log ringkas 7 riwayat kehadiran terakhir milik pegawai bersangkutan.

### C. Fitur Role Admin (`admin`)
* **Log Monitor Global**: Memantau seluruh aktivitas *Clock-In* dan *Clock-Out* pegawai secara *real-time* dalam satu tabel berdensitas tinggi (*high density, low clutter*).
* **Pemetaan Google Maps**: Setiap koordinat GPS masuk dan keluar otomatis dikonversi menjadi tautan (*hyperlink*) aktif yang mengarah langsung ke titik presensi di Google Maps.
* **Moderasi Hapus Log Presensi**: Admin memiliki otoritas penuh untuk menghapus baris log presensi jika terjadi kesalahan input atau kegagalan perangkat pada sisi pegawai.
* **CRUD Manajemen Pegawai (Inline Form)**:
    * Membuat akun pegawai baru langsung dari panel admin.
    * Memperbarui informasi `nomor_pegawai`, `name`, `jabatan`, maupun `password` melalui form interaktif *inline row* (tanpa pop-up modal yang berat).
    * Menghapus akun pegawai secara permanen (otomatis menghapus seluruh riwayat presensi yang terikat menggunakan konstrain `onDelete('cascade')`).

---

## 4. Panduan Instalasi & Konfigurasi Lingkungan

Ikuti urutan instruksi berikut untuk melakukan instalasi awal aplikasi pada lingkungan pengembangan lokal (*local development environment*):

### Langkah 1: Klon Proyek & Instal Dependensi
Pastikan utilitas `composer` dan `npm` telah terinstalasi pada sistem operasi Anda, kemudian eksekusi perintah berikut di dalam direktori proyek:
```bash
# Mengunduh paket dependensi PHP (Backend Engine)
composer install

```

# Mengunduh paket dependensi JavaScript & CSS (Frontend Engine)
```bash
npm install
```

### Langkah 2: Konfigurasi Environment File (.env)
Salin berkas template .env.example menjadi berkas konfigurasi aktif .env:

```bash
cp .env.example .env
```

Buka berkas .env menggunakan teks editor pilihan Anda, kemudian sesuaikan parameter basis data dan sinkronisasi zona waktu nasional sesuai dengan regulasi takwim WIB:

```bash 

APP_NAME="Sistem Presensi"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=[http://127.0.0.1:8000](http://127.0.0.1:8000)

# Sinkronisasi Waktu Resmi Berdasarkan Regulasi Sistem (WIB)
APP_TIMEZONE=Asia/Jakarta

# Konfigurasi Koneksi Database MySQL
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=db-gps-atendance
DB_USERNAME=root
DB_PASSWORD=isi_password_mysql_anda

# Driver Session (Direkomendasikan menggunakan file untuk menghindari tabel korup)
SESSION_DRIVER=file
```

### Catatan: Pastikan Anda telah membuat sebuah skema basis data kosong bernama db-gps-atendance melalui DBMS (seperti phpMyAdmin atau TablePlus) sebelum melangkah ke tahap berikutnya.


### Langkah 3: Generate Application Encryption Key 

### Jalankan perintah berikut untuk mengamankan enkripsi session dan cookie aplikasi:

``` bash
php artisan key:generate
```

### 5. Prosedur Inisialisasi Basis Data

### Gunakan perintah Artisan berikut untuk mengonfigurasi skema database dan akun otoritas sistem:

### Langkah 1: Eksekusi Migrasi Struktur & Penyemaian Data Master (Seeding)
### Perintah ini akan membentuk seluruh arsitektur tabel relasional, foreign key kekang (constraints), sekaligus menyuntikkan entitas data induk hak akses (admin dan pegawai) ke dalam tabel roles:

``` bash
php artisan migrate --seed
```

### Langkah 2: Penyuntikan Akun Administrator Utama (Via Laravel Tinker)
### Untuk proteksi sistem, pendaftaran melalui halaman interface publik ditutup secara ketat dan hanya menghasilkan hak akses sebagai pegawai. Gunakan Laravel Tinker (REPL konsol interaktif) untuk menyuntikkan satu akun Admin utama:

```bash
php artisan tinker
```
### Setelah konsol interaktif Tinker aktif, salin dan eksekusi baris perintah Eloquent ORM di bawah ini secara berurutan:

PHP
```bash
// 1. Instansiasi baris data user Admin
$admin = App\Models\User::create([
    'nomor_pegawai' => 'ADMIN-001',
    'name' => 'Administrator Utama',
    'jabatan' => 'IT Administrator',
    'password' => Hash::make('password123')
]);

// 2. Pengambilan objek role admin dari database
$adminRole = App\Models\Role::where('name', 'admin')->first();

// 3. Sinkronisasi data ke dalam tabel pivot (role_user)
$admin->roles()->attach($adminRole->id);

// 4. Keluar dari sesi Tinker
exit;

```
### 6. Prosedur Menjalankan Aplikasi (Running the Application)
### Aplikasi ini mengadopsi arsitektur modern bundler, sehingga membutuhkan dua proses server lokal yang berjalan secara bersamaan (simultan) pada jendela terminal terpisah:

### Terminal 1: Menjalankan Laravel Web Server (Backend)
### Perintah ini digunakan untuk melayani permintaan lalu lintas data HTTP dan pemrosesan logika PHP:

```bash
php artisan serve
Backend server secara default berjalan pada alamat: http://127.0.0.1:8000
```

### Terminal 2: Menjalankan Vite Development Server (Frontend Bundler)
### Perintah ini digunakan untuk mengompilasi utilitas Tailwind CSS, memantau perubahan desain, serta menyuplai aset visual secara instan (Hot Module Replacement):

```bash
npm run dev
```
### Setelah kedua server berjalan aktif, buka peramban (browser) Anda dan akses aplikasi secara langsung melalui tautan resmi:
👉 http://127.0.0.1:8000/login

### 7. Kredensial Akun Pengujian (Testing Accounts)
### Gunakan akun di bawah ini untuk melakukan uji coba fungsionalitas sistem:

### A. Hak Akses Manajemen (Super Admin)
```bash
URL: http://127.0.0.1:8000/login

Nomor Pegawai: ADMIN-001

Kata Sandi: password123
```

### B. Hak Akses Staff (Pegawai)
### Akun pegawai dapat dibuat secara mandiri menggunakan fitur Daftar Pegawai pada halaman antarmuka publik, atau didaftarkan secara internal oleh administrator melalui menu Manajemen Pegawai di dalam panel admin.

### Screenshot
![alt text](image.png)
![alt text](image-1.png)
![alt text](image-2.png)
![alt text](image-6.png)
![alt text](image-4.png)
![alt text](image-7.png)
![alt text](image-5.png)