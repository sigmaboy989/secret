-- Database Schema untuk Payment Proof System
-- Jalankan query ini untuk membuat database dan tabel

-- Buat database (optional, sesuaikan dengan kebutuhan)
CREATE DATABASE IF NOT EXISTS payment_proof CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE payment_proof;

-- Tabel untuk menyimpan data pembayaran dengan Discord OAuth integration
CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    staff_discord_id VARCHAR(50) NOT NULL,
    staff_discord_username VARCHAR(100) NOT NULL,
    staff_name VARCHAR(100) NOT NULL DEFAULT '',
    customer_name VARCHAR(100) NOT NULL,
    nominal INT NOT NULL,
    bukti_image VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_created_at (created_at),
    INDEX idx_staff_name (staff_name),
    INDEX idx_staff_discord_id (staff_discord_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
