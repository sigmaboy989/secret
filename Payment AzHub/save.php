<?php
/**
 * Save Payment Data
 * Processing script untuk validasi dan menyimpan data pembayaran
 * Staff info auto-captured from Discord OAuth session
 */

// Proteksi halaman dengan auth Discord
require_once 'auth.php';
require_once 'auth_track.php';

// Start session jika belum dimulai
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config.php';

// Helper function untuk redirect dengan pesan
function redirectWithMessage($message, $type = 'error') {
    $_SESSION['message'] = $message;
    $_SESSION['message_type'] = $type;
    header('Location: input.php');
    exit;
}

// Pastikan request adalah POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectWithMessage('Metode request tidak valid');
}

// Validasi session Discord - WAJIB ADA
if (!isset($_SESSION['discord_id']) || !isset($_SESSION['discord_username'])) {
    redirectWithMessage('Session Discord tidak valid. Silakan login ulang.');
}

// Ambil data staff dari session Discord
$staff_discord_id = $_SESSION['discord_id'];
$staff_discord_username = $_SESSION['discord_username'];

// Validasi input dari form
$customer_name = trim($_POST['customer_name'] ?? '');
$nominal = trim($_POST['nominal'] ?? '');

if (empty($customer_name) || empty($nominal)) {
    redirectWithMessage('Semua field harus diisi');
}

// Validasi nominal
if (!is_numeric($nominal) || $nominal <= 0) {
    redirectWithMessage('Nominal harus berupa angka lebih dari 0');
}

$nominal = (int)$nominal;

// Validasi file upload
if (!isset($_FILES['bukti_image']) || $_FILES['bukti_image']['error'] !== UPLOAD_ERR_OK) {
    redirectWithMessage('File bukti pembayaran harus diupload');
}

$file = $_FILES['bukti_image'];
$allowed_types = ['image/jpeg', 'image/jpg', 'image/png'];
$allowed_extensions = ['jpg', 'jpeg', 'png'];
$max_size = 5 * 1024 * 1024; // 5MB

// Cek tipe file
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime_type = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

if (!in_array($mime_type, $allowed_types)) {
    redirectWithMessage('File harus berupa gambar JPG, JPEG, atau PNG');
}

// Cek ukuran file
if ($file['size'] > $max_size) {
    redirectWithMessage('Ukuran file maksimal 5MB');
}

// Cek ekstensi file
$file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
if (!in_array($file_extension, $allowed_extensions)) {
    redirectWithMessage('Ekstensi file tidak diizinkan');
}

// Generate nama file unik
$new_filename = time() . '_' . uniqid() . '.' . $file_extension;
$upload_path = 'uploads/' . $new_filename;

// Buat folder uploads jika belum ada
if (!is_dir('uploads')) {
    mkdir('uploads', 0755, true);
}

// Upload file
if (!move_uploaded_file($file['tmp_name'], $upload_path)) {
    redirectWithMessage('Gagal mengupload file');
}

// Simpan ke database dengan Discord info
try {
    $stmt = $pdo->prepare("
        INSERT INTO payments (
            staff_discord_id, 
            staff_discord_username, 
            staff_name,
            customer_name, 
            nominal, 
            bukti_image, 
            created_at
        )
        VALUES (
            :staff_discord_id, 
            :staff_discord_username, 
            :staff_name,
            :customer_name, 
            :nominal, 
            :bukti_image, 
            NOW()
        )
    ");
    
    $stmt->execute([
        ':staff_discord_id' => $staff_discord_id,
        ':staff_discord_username' => $staff_discord_username,
        ':staff_name' => $staff_discord_username, // For backward compatibility
        ':customer_name' => $customer_name,
        ':nominal' => $nominal,
        ':bukti_image' => $new_filename
    ]);
    
    redirectWithMessage('✅ Data pembayaran berhasil disimpan!', 'success');
    
} catch (PDOException $e) {
    // Hapus file jika gagal simpan ke database
    if (file_exists($upload_path)) {
        unlink($upload_path);
    }
    redirectWithMessage('Gagal menyimpan data: ' . $e->getMessage());
}
