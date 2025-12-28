# Payment Proof System

Sistem internal berbasis PHP native untuk pencatatan bukti pembayaran customer.

## 📋 Deskripsi

Sistem ini digunakan oleh staff internal untuk:
- Login menggunakan Discord OAuth 2.0 (whitelist)
- Menginput data pembayaran customer (staff auto-detected)
- Mengupload gambar bukti pembayaran
- Menyimpan data ke database dengan identitas Discord
- Memungkinkan owner melihat rekap pemasukan bulanan dan per-staff

## 🔐 Discord OAuth Integration

Sistem ini **MEMERLUKAN** Discord OAuth 2.0 yang sudah dikonfigurasi dengan:
- File `auth.php` untuk proteksi halaman
- Session variables: `$_SESSION['discord_id']`, `$_SESSION['discord_username']`, `$_SESSION['discord_avatar']`
- Whitelist Discord ID untuk akses terbatas

**Keuntungan Integrasi Discord:**
✅ **No Manual Input** - Nama staff otomatis dari Discord session  
✅ **No Manipulation** - Staff tidak bisa input nama orang lain  
✅ **Better Audit Trail** - Owner tahu pasti siapa yang input  
✅ **Per-Staff Analytics** - Rekap kinerja berdasarkan Discord ID  

## 🚀 Instalasi

### 1. Database Setup

```sql
-- Buat database baru
CREATE DATABASE payment_proof CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Import schema
mysql -u root -p payment_proof < database_schema.sql
```

Atau jalankan query dari file `database_schema.sql` langsung ke MySQL.

### 2. Migrasi Database (Jika Upgrade dari Versi Lama)

Jika Anda sudah memiliki tabel `payments` dari versi sebelumnya:

```bash
mysql -u root -p payment_proof < database_migration.sql
```

Script migration akan menambahkan kolom Discord tanpa menghapus data existing.

### 3. Konfigurasi Database

Edit file `config.php` dan sesuaikan kredensial database Anda:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'payment_proof');
define('DB_USER', 'root');
define('DB_PASS', '');
```

### 4. Set Permissions

Pastikan folder `uploads/` memiliki write permission:

```bash
chmod 755 uploads/
```

### 5. Discord OAuth Setup

Pastikan file `auth.php` sudah ada dan berfungsi. Sistem akan:
- Redirect ke login Discord jika session tidak valid
- Menyimpan Discord ID dan username ke session
- Whitelist hanya staff yang diizinkan

### 6. Web Server Setup

- Pastikan mod_rewrite Apache aktif (untuk .htaccess)
- PHP minimal versi 7.4
- Extension PDO MySQL aktif

## 📂 Struktur File

```
/payment-proof/
├── auth.php              # Discord OAuth handler (prerequisite)
├── database_migration.sql # Migration untuk upgrade
├── database_schema.sql   # SQL untuk membuat tabel (versi baru)
├── config.php            # Konfigurasi database
├── input.php             # Form input (Discord protected)
├── save.php              # Processing & validasi (Discord protected)
├── admin.php             # Dashboard rekap (Discord protected)
├── style.css             # Dark mode + Discord UI styling
├── uploads/              # Folder bukti pembayaran
│   └── .htaccess        # Security config
└── README.md            # Dokumentasi ini
```

## 🎯 Cara Penggunaan

### Input Pembayaran (Staff)

1. Login menggunakan Discord OAuth (jika belum)
2. Akses `input.php` (akan otomatis tampil info Discord Anda)
3. Isi form:
   - Nama Customer
   - Nominal Pembayaran
   - Upload Bukti (JPG/PNG)
   
   **Note:** Nama staff TIDAK perlu diinput, otomatis dari Discord!
3. Klik "Simpan Pembayaran"

### Lihat Rekap (Owner)

1. Login dengan Discord OAuth
2. Akses `admin.php`
3. Lihat:
   - Daftar semua pembayaran dengan info Discord staff
   - Rekap per-staff (transaksi & total)
4. Gunakan filter:
   - Filter bulan untuk periode tertentu
   - Filter staff untuk lihat data per orang
5. Total pemasukan otomatis terhitung

## 🔐 Fitur Keamanan

1. **Prepared Statement** - Mencegah SQL Injection
2. **Discord OAuth** - Hanya whitelisted Discord ID bisa akses
3. **Session Validation** - Semua halaman protected dengan auth.php
4. **File Validation** - Hanya JPG, JPEG, PNG yang diizinkan
5. **MIME Type Check** - Validasi tipe file sesungguhnya
6. **PHP Execution Disabled** - Di folder uploads via .htaccess
7. **Directory Listing Disabled** - Mencegah browsing file
8. **HTML Escaping** - Mencegah XSS
9. **No Manual Staff Input** - Mencegah manipulasi identitas

## 🎨 Fitur UI

- **Dark Mode** - Desain minimalis profesional
- **Discord Integration** - Avatar & username display
- **Per-Staff Analytics** - Rekap kinerja individual
- **Responsive** - Mobile friendly
- **Fast UX** - Minimal JavaScript
- **Clean Layout** - Fokus produktivitas staff

## 📊 Alur Sistem

### Alur Input Pembayaran (dengan Discord):

```
1. Staff login via Discord OAuth (whitelist check)
   ↓
2. Session Discord dibuat ($_SESSION['discord_id'], discord_username)
   ↓
3. Staff akses input.php (auth.php check)
   ↓
4. Tampilkan Discord info staff (avatar, username, ID)
   ↓
5. Staff isi form (TANPA input nama staff manual):
   - Nama Customer
   - Nominal
   - Upload Bukti
   ↓
6. Form di-submit ke save.php
   ↓
7. save.php (auth.php check) melakukan validasi:
   - Cek Discord session valid
   - Ambil staff_discord_id & staff_discord_username dari session
   - Validasi field required
   - Validasi nominal > 0
   - Validasi tipe file
   - Validasi ukuran file (max 5MB)
   ↓
8. File di-rename dengan pattern: timestamp_uniqid.ext
   ↓
9. File di-upload ke folder uploads/
   ↓
10. Data disimpan ke database dengan:
    - staff_discord_id (dari session)
    - staff_discord_username (dari session)
    - customer_name, nominal, bukti_image
    (prepared statement untuk security)
   ↓
11. Redirect ke input.php dengan pesan sukses/gagal
```

**Keuntungan:** Staff tidak bisa manipulasi nama, audit trail jelas!

### Alur View Dashboard:

```
1. Owner login via Discord OAuth
   ↓
2. Akses admin.php (auth.php check)
   ↓
3. (Optional) Pilih filter bulan / staff
   ↓
4. admin.php query database dengan/tanpa filter
   ↓
5. Hitung total pemasukan (global & per-staff)
   ↓
6. Tampilkan:
   - Stats cards (total pembayaran, total nominal, staff aktif)
   - Per-staff summary cards (transaksi count, total per staff)
   - Tabel detail dengan Discord username, ID, avatar info
   - Thumbnail bukti pembayaran
```

## 🛠️ Pengembangan Lebih Lanjut

Sistem ini didesain sederhana untuk kemudahan pengembangan. Beberapa ide pengembangan:

1. ✅ **Discord OAuth** - Sudah terintegrasi!
2. ✅ **Per-Staff Analytics** - Sudah ada!
3. **Export Excel** - Export data ke format Excel
4. **Delete/Edit** - Fitur edit dan hapus pembayaran
5. **Search** - Pencarian berdasarkan customer
6. **Pagination** - Untuk data yang banyak
7. **Categories** - Kategori jenis pembayaran
8. **Notifications** - Discord webhook untuk notif owner
9. **Backup** - Auto backup database

## 📝 Catatan Teknis

- **Authentication**: Discord OAuth 2.0 dengan whitelist
- **Database**: MySQL/MariaDB dengan PDO
- **PHP**: Native PHP (tanpa framework)
- **CSS**: Vanilla CSS (tanpa framework) + Discord UI
- **Security**: Discord auth + .htaccess + prepared statement + validation
- **Session**: PHP native session dari Discord OAuth
- **Timezone**: Asia/Jakarta (sesuaikan di config.php)

## 🐛 Troubleshooting

**Error: Discord session not found**
- Pastikan sudah login via Discord OAuth
- Cek file auth.php ada dan berfungsi
- Cek session Discord ID & username tersimpan

**Error: Connection failed**
- Cek kredensial database di config.php
- Pastikan MySQL service running

**Error: Unknown column 'staff_discord_id'**
- Jalankan database_migration.sql untuk update struktur
- Atau buat tabel baru dengan database_schema.sql (versi terbaru)

**Error: Upload failed**
- Cek permission folder uploads/ (755 atau 775)
- Cek php.ini: upload_max_filesize dan post_max_size

**Gambar tidak muncul**
- Cek path uploads/ accessible dari web
- Cek .htaccess tidak memblokir akses gambar

**SQL Error**
- Pastikan tabel sudah dibuat dari database_schema.sql
- Cek nama database di config.php

## 📄 Lisensi

Internal use only - Tidak untuk distribusi publik

---

**Dibuat dengan ❤️ untuk efisiensi tim internal**
