---

# Product Requirement Document (PRD)

## Modul Ekstensi Filament v3: Impersonate, Policies, & Attendance Pin-Point

---

## 1. Pendahuluan & Latar Belakang

Dokumen ini merinci spesifikasi teknis dan fungsional untuk pembaruan sistem manajemen presensi pegawai berbasis **Laravel 11** dan **Filament v3 Admin Panel**. Pengembangan ini ditujukan untuk memenuhi standarisasi sistem enterprise terkait aspek *user-debugging* (Impersonation), keamanan akses data (Laravel Policies), serta keakuratan penandaan lokasi presensi di lapangan (*Geo-location Pin-Point*).

---

## 2. Tujuan Sistem

* Memberikan kemampuan kepada Administrator untuk mensimulasikan sesi pengguna (Pegawai) guna mempercepat penanganan kendala teknis operasional.
* Mengamankan seluruh *resource* data di dalam database menggunakan layer otorisasi berbasis kebijakan (*Policy-driven authorization*).
* Menggantikan input koordinat teks manual menjadi antarmuka pemetaan visual (peta interaktif) untuk meminimalisasi kecurangan lokasi presensi (*GPS spoofing* ringan).

---

## 3. Spesifikasi Arsitektur & Teknologi

* **Kerangka Kerja Utama:** Laravel 11.x & Filament v3.x
* **Plugin Autentikasi:** `stephenjude/filament-impersonate`
* **Plugin Pemetaan:** `dotswan/filament-map-picker` (Berbasis OpenStreetMap/Leaflet, bebas biaya API *Key*) atau `cheesegrits/filament-google-maps`.
* **Sistem Otorisasi:** Laravel Gate & Policies terintegrasi dengan Model Spatie Role.

---

## 4. Kebutuhan Fungsional (Functional Requirements)

### 4.1. Fitur Impersonate (Simulasi Pengguna)

* **Aktor Utama:** Administrator.
* **Deskripsi:** Admin dapat masuk ke dalam akun milik Pegawai secara instan dari tabel `UserResource` tanpa melalui proses pertukaran kredensial kata sandi.
* **Aturan Bisnis:**
* Tombol "Impersonate" hanya muncul pada baris pengguna dengan level peran (*role*) `pegawai`.
* Pegawai **dilarang keras** memiliki akses untuk melakukan impersonate kepada akun lain maupun sesama pegawai.
* Sistem harus menyediakan spanduk/banner indikator di bagian atas layar selama sesi impersonation aktif, lengkap dengan tombol "Exit Impersonation" untuk kembali ke akun Admin asli.



### 4.2. Fitur Keamanan & Otorisasi (Laravel Policies)

* **Deskripsi:** Pembatasan hak operasi data (*Create, Read, Update, Delete*) pada tingkat komponen Filament Resource.
* **Matriks Hak Akses (Access Control Matrix):**

| Resource / Model | Operasi | Peran: Administrator | Peran: Pegawai |
| --- | --- | --- | --- |
| **User (Pegawai)** | View Any / View | ya (Semua data) | Tidak |
|  | Create / Update / Delete | Ya | Tidak |
| **Attendance (Presensi)** | View Any / View | ya (Semua log pegawai) | Ya (Hanya milik diri sendiri) |
|  | Create (Clock-In/Out) | Tidak | Ya |
|  | Update / Delete | Ya | Tidak |

### 4.3. Fitur Presensi + Pin-Point (Map Picker)

* **Aktor Utama:** Pegawai.
* **Deskripsi:** Pencatatan log kehadiran harian memanfaatkan komponen peta visual di dalam form `AttendanceResource`.
* **Aturan Bisnis:**
* **Koordinat Terkunci (Locked Location):** Pengguna diwajibkan menekan tombol 'Get Lokasi' untuk mengambil koordinat GPS (*latitude* & *longitude*) secara otomatis via perangkat. Pengguna **tidak diizinkan** mengubah, menggeser pin, atau menyentuh peta secara manual (anti-spoofing).
* **Validasi Tombol Absen:** Tombol aksi utama (*Clock-In* dan *Clock-Out*) akan berada dalam status *disabled* (tidak bisa diklik) hingga sistem berhasil mengunci koordinat lokasi aktual pegawai secara *real-time*.
* **Logika Keterlambatan (Clock-In):** Diadopsi dari sistem lama; jam masuk $> 08:00$ WIB otomatis berstatus `late`, sedangkan $\le 08:00$ WIB berstatus `present`.
* **Logika Batas Pulang (Clock-Out):** Sistem menolak pencatatan *Clock-Out* jika waktu pelaporan $< 17:00$ WIB.



---

## 5. Skema Struktur Data (Database Schema & Model)

Tidak ada perubahan masif pada tabel database utama (`attendances`), namun pastikan atribut berikut terakomodasi di dalam skema migrasi:

```
Table: attendances
┌──────────────────┬──────────────────┬───────────────────────────┐
│ Field Name       │ Data Type        │ Constraints               │
├──────────────────┼──────────────────┼───────────────────────────┤
│ id               │ bigint           │ Primary Key, Auto Increment│
│ user_id          │ bigint           │ Foreign Key (users.id)    │
│ date             │ date             │ Y-M-D                     │
│ clock_in         │ time             │ Nullable                  │
│ latitude_in      │ decimal(10, 8)   │ Nullable                  │
│ longitude_in     │ decimal(11, 8)   │ Nullable                  │
│ clock_out        │ time             │ Nullable                  │
│ latitude_out     │ decimal(10, 8)   │ Nullable                  │
│ longitude_out    │ decimal(11, 8)   │ Nullable                  │
│ status           │ enum             │ ['present', 'late']       │
└──────────────────┴──────────────────┴───────────────────────────┘

```

---

## 6. Alur Pengalaman Pengguna (User Journey)

### 6.1. Alur Pegawai (Melakukan Presensi dengan Peta)

1. Pegawai membuka Panel Filament -> Masuk ke Menu **Attendances** -> Klik **Create**.
2. Form menampilkan peta interaktif. Sistem meminta izin akses lokasi peramban (*browser location permission*).
3. Peta otomatis bergeser (*center*) ke titik lokasi pegawai saat itu.
4. Pegawai memastikan pin tepat pada posisinya, kemudian menekan tombol **Save**.
5. Sistem menyimpan data ke database dan mengevaluasi status ketepatan waktu.

### 6.2. Alur Admin (Impersonate Pegawai Kendala)

1. Admin masuk ke Panel Filament -> Menu **Users**.
2. Pada tabel daftar pegawai, Admin mengklik *Action Button* berlambang **Impersonate** di baris nama pegawai sasaran.
3. Alur dialihkan ke dasbor tampilan pegawai secara instan.
4. Admin melakukan peninjauan data/debugging seolah-olah bertindak sebagai pegawai tersebut.
5. Selesai *debugging*, Admin mengklik **Leave Impersonation** pada baris atas layar untuk kembali ke hak akses Admin semula.

---

## 7. Kriteria Penerimaan (Acceptance Criteria)

* **AC 1:** Tombol Impersonate tidak dapat diakses atau diakali oleh pengguna berlevel peran non-admin.
* **AC 2:** Kebijakan keamanan (`AttendancePolicy`) berhasil menyembunyikan log data milik pegawai lain ketika akun pegawai biasa sedang masuk.
* **AC 3:** Peta visual pada Filament Form berhasil merender peta dunia (OpenStreetMap/Google Maps) dan menyimpan nilai desimal koordinat presensi secara presisi ke dalam database saat form disubmit.