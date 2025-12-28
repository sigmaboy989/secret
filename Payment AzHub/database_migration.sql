-- Database Migration Script
-- Menambahkan kolom Discord OAuth ke tabel payments
-- BACKUP DATABASE SEBELUM MENJALANKAN SCRIPT INI!

USE payment_proof;

-- Tambah kolom untuk Discord ID (unique identifier)
ALTER TABLE payments 
ADD COLUMN staff_discord_id VARCHAR(50) NOT NULL DEFAULT '' AFTER id;

-- Tambah kolom untuk Discord Username (display name)
ALTER TABLE payments 
ADD COLUMN staff_discord_username VARCHAR(100) NOT NULL DEFAULT '' AFTER staff_discord_id;

-- Tambah index untuk performa query
ALTER TABLE payments 
ADD INDEX idx_staff_discord_id (staff_discord_id);

-- Optional: Update existing records jika ada data lama
-- Set nilai default untuk record yang sudah ada
-- UPDATE payments SET staff_discord_id = 'legacy', staff_discord_username = staff_name WHERE staff_discord_id = '';

-- Verifikasi struktur tabel setelah migration
DESCRIBE payments;

-- Expected output:
-- id                      INT AUTO_INCREMENT PRIMARY KEY
-- staff_discord_id        VARCHAR(50) NOT NULL
-- staff_discord_username  VARCHAR(100) NOT NULL
-- staff_name              VARCHAR(100) NOT NULL (deprecated, for backward compatibility)
-- customer_name           VARCHAR(100) NOT NULL
-- nominal                 INT NOT NULL
-- bukti_image             VARCHAR(255) NOT NULL
-- created_at              TIMESTAMP DEFAULT CURRENT_TIMESTAMP
