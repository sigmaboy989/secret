# Discord OAuth Setup Guide

## Langkah-Langkah Setup Discord OAuth

### 1. Buat Discord Application

1. Kunjungi [Discord Developer Portal](https://discord.com/developers/applications)
2. Login dengan akun Discord Anda
3. Klik "New Application"
4. Beri nama aplikasi (contoh: "Payment Proof System")
5. Klik "Create"

### 2. Konfigurasi OAuth2

1. Di sidebar kiri, pilih **OAuth2**
2. Di bagian **Redirects**, tambahkan URL redirect Anda:
   - Development: `http://localhost/payment-proof/login.php`
   - Production: `https://yourdomain.com/payment-proof/login.php`
   
   ⚠️ **Penting**: URL harus EXACT match, termasuk trailing slash!

3. **Scopes** yang dibutuhkan: `identify` (sudah otomatis di kode)

### 3. Copy Credentials

1. Masih di halaman **OAuth2**
2. Copy **Client ID**
3. Copy **Client Secret** (klik "Reset Secret" jika perlu)

### 4. Update discord_config.php

Buka file `discord_config.php` dan update:

```php
// Ganti dengan credentials Anda
define('DISCORD_CLIENT_ID', 'YOUR_CLIENT_ID_HERE');
define('DISCORD_CLIENT_SECRET', 'YOUR_CLIENT_SECRET_HERE');
define('DISCORD_REDIRECT_URI', 'http://localhost/payment-proof/login.php'); // Sesuaikan URL

// Whitelist Discord IDs
$DISCORD_WHITELIST = [
    '1207074565109456959', // Your super admin ID
    // Tambahkan Discord ID staff lain di sini
];

// Role mapping (opsional)
$DISCORD_ROLE_MAPPING = [
    '1207074565109456959' => 'super_admin',
    // Tambahkan mapping role lain
];
```

### 5. Cara Mendapatkan Discord ID

**Untuk diri sendiri:**
1. Buka Discord aplikasi atau web
2. Klik Settings (gear icon)
3. Advanced → Enable "Developer Mode"
4. Klik profile Anda → Copy ID

**Untuk user lain:**
1. Enable Developer Mode (seperti di atas)
2. Right-click pada user → Copy User ID

### 6. Testing Login Flow

1. Pastikan web server running (Apache/Nginx + PHP)
2. Buka browser, akses `http://localhost/payment-proof/login.php`
3. Klik "Sign in with Discord"
4. Discord akan minta permission → Klik "Authorize"
5. Anda akan di-redirect kembali dan login otomatis

### 7. Troubleshooting

**Error: Invalid redirect URI**
- Pastikan DISCORD_REDIRECT_URI di `discord_config.php` sama persis dengan yang ada di Discord Developer Portal

**Error: Access Denied (Not Whitelisted)**
- Tambahkan Discord ID Anda ke array `$DISCORD_WHITELIST` di `discord_config.php`

**Error: Failed to exchange code for token**
- Cek CLIENT_ID dan CLIENT_SECRET sudah benar
- Pastikan curl extension PHP aktif

**Error: Invalid state parameter**
- Pastikan PHP session berfungsi
- Clear browser cookies dan coba lagi

### 8. Production Deployment

Untuk production:

1. Update `DISCORD_REDIRECT_URI` ke domain production Anda
2. Tambahkan redirect URI di Discord Developer Portal
3. Pastikan HTTPS aktif (Discord OAuth memerlukan HTTPS untuk production)
4. Update credentials di `discord_config.php`

### 9. Keamanan

✅ **CSRF Protection**: State token divalidasi
✅ **Whitelist**: Hanya Discord ID tertentu bisa login
✅ **Role-Based**: Role auto-assign berdasarkan Discord ID
✅ **Session Management**: 7-day persistent sessions

### 10. Menambah User Baru

Untuk menambah staff baru:

1. Minta Discord ID mereka
2. Tambahkan ke `$DISCORD_WHITELIST` array
3. (Opsional) Set role di `$DISCORD_ROLE_MAPPING`
4. Mereka bisa langsung login

## FAQ

**Q: Apakah perlu membuat Discord Bot?**
A: Tidak! Untuk OAuth login, Bot tidak diperlukan. Cukup Application saja.

**Q: Berapa lama session login?**
A: 7 hari. Setelah itu user perlu login ulang.

**Q: Bagaimana cara logout user tertentu?**
A: Hapus Discord ID mereka dari whitelist, atau set `is_active = 0` di database.

**Q: Bisa pakai domain custom?**
A: Ya! Update `DISCORD_REDIRECT_URI` dan tambahkan di Discord Developer Portal.

---

**Setup selesai!** Sekarang sistem sudah menggunakan Discord OAuth yang sebenarnya! 🎉
