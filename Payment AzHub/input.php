<?php
/**
 * Form Input Pembayaran
 * Halaman untuk staff menginput data pembayaran dan upload bukti
 * Protected by Discord OAuth - Staff info auto-captured from session
 */

// Proteksi halaman dengan auth Discord
require_once 'auth.php';
require_once 'auth_track.php';
require_once 'includes/functions.php';

// Start session jika belum dimulai oleh auth.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Validasi session Discord
if (!isset($_SESSION['discord_id']) || !isset($_SESSION['discord_username'])) {
    die('Error: Discord session not found. Please login again.');
}

// Ambil data Discord dari session
$discord_id = $_SESSION['discord_id'];
$discord_username = $_SESSION['discord_username'];
$discord_avatar = $_SESSION['discord_avatar'] ?? null;

// Get user role for navigation
$current_user = getUserByDiscordId($discord_id);
$user_role = $current_user['role'] ?? 'staff';
$is_super_admin = isSuperAdmin($discord_id);

// Ambil pesan sukses/error dari session
$message = $_SESSION['message'] ?? '';
$message_type = $_SESSION['message_type'] ?? '';
unset($_SESSION['message'], $_SESSION['message_type']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Input Pembayaran - Payment Proof System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>📝 Input Pembayaran</h1>
            <p>Sistem Pencatatan Bukti Pembayaran</p>
            <nav>
                <?php if ($user_role !== 'staff'): ?>
                <a href="admin.php" class="btn-secondary">📈 Lihat Rekap</a>
                <?php endif; ?>
                <a href="profile.php" class="btn-secondary">👤 Profile</a>
                <?php if ($is_super_admin): ?>
                <a href="super_admin.php" class="btn-primary" style="background: rgba(255,215,0,0.2); color: #ffd700; border: 1px solid rgba(255,215,0,0.3);">⚙️ Super Admin</a>
                <?php endif; ?>
            </nav>
        </header>

        <!-- Staff Info Card -->
        <div class="staff-info-card">
            <div class="staff-avatar">
                <?php if ($discord_avatar): ?>
                    <img src="https://cdn.discordapp.com/avatars/<?php echo htmlspecialchars($discord_id); ?>/<?php echo htmlspecialchars($discord_avatar); ?>.png?size=128" 
                         alt="Avatar" 
                         class="discord-avatar">
                <?php else: ?>
                    <div class="discord-avatar-placeholder">👤</div>
                <?php endif; ?>
            </div>
            <div class="staff-details">
                <div class="staff-label">Staff Login:</div>
                <div class="staff-username"><?php echo htmlspecialchars($discord_username); ?></div>
                <div class="staff-id">Discord ID: <?php echo htmlspecialchars($discord_id); ?></div>
            </div>
        </div>

        <?php if ($message): ?>
        <div class="message <?php echo htmlspecialchars($message_type); ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
        <?php endif; ?>

        <div class="form-container">
            <form action="save.php" method="POST" enctype="multipart/form-data">
                <!-- Staff info disembunyikan, diambil dari session -->
                
                <div class="form-group">
                    <label for="customer_name">Nama Customer <span class="required">*</span></label>
                    <input 
                        type="text" 
                        id="customer_name" 
                        name="customer_name" 
                        placeholder="Masukkan nama customer"
                        required
                        maxlength="100"
                    >
                </div>

                <div class="form-group">
                    <label for="nominal">Nominal Pembayaran <span class="required">*</span></label>
                    <input 
                        type="number" 
                        id="nominal" 
                        name="nominal" 
                        placeholder="Contoh: 500000"
                        required
                        min="1"
                        step="1"
                    >
                    <small>Masukkan nominal dalam Rupiah (tanpa titik/koma)</small>
                </div>

                <div class="form-group">
                    <label for="bukti_image">Upload Bukti Pembayaran <span class="required">*</span></label>
                    <input 
                        type="file" 
                        id="bukti_image" 
                        name="bukti_image" 
                        accept="image/jpeg,image/jpg,image/png"
                        required
                    >
                    <small>Format: JPG, JPEG, PNG. Maksimal 5MB</small>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn-primary">💾 Simpan Pembayaran</button>
                    <button type="reset" class="btn-secondary">🔄 Reset Form</button>
                </div>
            </form>
        </div>
    </div>

    <footer>
        <p>&copy; <?php echo date('Y'); ?> Payment Proof System - Internal Use Only</p>
    </footer>
</body>
</html>
