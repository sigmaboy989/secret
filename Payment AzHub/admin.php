<?php
/**
 * Admin Dashboard
 * Halaman untuk owner melihat rekap pembayaran
 * Protected by Discord OAuth
 */

// Proteksi halaman dengan auth Discord
require_once 'auth.php';
require_once 'auth_track.php';
require_once 'includes/functions.php';

// Start session jika belum dimulai
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config.php';

// ==================== ROLE-BASED ACCESS CONTROL ====================
// Get user info and role
$current_user = getUserByDiscordId($_SESSION['discord_id']);
$user_role = $current_user['role'] ?? 'staff';
$is_super_admin = isSuperAdmin($_SESSION['discord_id']);
$can_view_all = in_array($user_role, ['admin', 'super_admin']);

// STRICT RBAC: Staff users cannot access admin dashboard
if ($user_role === 'staff') {
    header('Location: input.php');
    exit;
}

// Ambil filter bulan dan staff dari parameter GET
$month_filter = $_GET['month'] ?? '';
$staff_filter = $_GET['staff'] ?? '';
$where_clauses = [];
$params = [];

// STAFF: Hanya bisa lihat data sendiri
if ($user_role === 'staff') {
    $where_clauses[] = "staff_discord_id = :current_user";
    $params[':current_user'] = $_SESSION['discord_id'];
}

if (!empty($month_filter) && preg_match('/^\d{4}-\d{2}$/', $month_filter)) {
    $where_clauses[] = "DATE_FORMAT(created_at, '%Y-%m') = :month";
    $params[':month'] = $month_filter;
}

// Filter staff hanya untuk admin/super admin
if ($can_view_all && !empty($staff_filter)) {
    $where_clauses[] = "staff_discord_id = :staff";
    $params[':staff'] = $staff_filter;
}

$where_clause = !empty($where_clauses) ? 'WHERE ' . implode(' AND ', $where_clauses) : '';

// Query untuk mengambil data pembayaran dengan Discord info
$query = "SELECT * FROM payments $where_clause ORDER BY created_at DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$payments = $stmt->fetchAll();

// Hitung total pemasukan
$total_query = "SELECT SUM(nominal) as total FROM payments $where_clause";
$total_stmt = $pdo->prepare($total_query);
$total_stmt->execute($params);
$total_result = $total_stmt->fetch();
$total_nominal = $total_result['total'] ?? 0;

// Query untuk per-staff summary
$staff_summary_query = "
    SELECT 
        staff_discord_id,
        staff_discord_username,
        COUNT(*) as total_transaksi,
        SUM(nominal) as total_nominal
    FROM payments
    $where_clause
    GROUP BY staff_discord_id, staff_discord_username
    ORDER BY total_nominal DESC
";
$staff_summary_stmt = $pdo->prepare($staff_summary_query);
$staff_summary_stmt->execute($params);
$staff_summaries = $staff_summary_stmt->fetchAll();

// Get all unique staff for filter dropdown
$all_staff_query = "SELECT DISTINCT staff_discord_id, staff_discord_username FROM payments ORDER BY staff_discord_username";
$all_staff_stmt = $pdo->query($all_staff_query);
$all_staff = $all_staff_stmt->fetchAll();

// Helper function untuk format rupiah
function formatRupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

// Helper function untuk format tanggal
function formatTanggal($datetime) {
    return date('d/m/Y H:i', strtotime($datetime));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Payment Proof System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>📊 Dashboard Admin</h1>
            <p>Rekap Pembayaran Customer</p>
            <nav>
                <a href="input.php" class="btn-secondary">📝 Input Pembayaran</a>
                <a href="profile.php" class="btn-secondary">👤 Profile</a>
                <?php if ($is_super_admin): ?>
                <a href="super_admin.php" class="btn-primary" style="background: rgba(255,215,0,0.2); color: #ffd700; border: 1px solid rgba(255,215,0,0.3);">⚙️ Super Admin</a>
                <?php endif; ?>
            </nav>
        </header>

        <div class="filter-section">
            <form method="GET" class="filter-form">
                <label for="month">Filter Bulan:</label>
                <input 
                    type="month" 
                    id="month" 
                    name="month" 
                    value="<?php echo htmlspecialchars($month_filter); ?>"
                >
                
                <?php if ($can_view_all): ?>
                <label for="staff">Filter Staff:</label>
                <select id="staff" name="staff">
                    <option value="">Semua Staff</option>
                    <?php foreach ($all_staff as $staff): ?>
                    <option value="<?php echo htmlspecialchars($staff['staff_discord_id']); ?>" 
                            <?php echo $staff_filter === $staff['staff_discord_id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($staff['staff_discord_username']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <?php endif; ?>
                
                <button type="submit" class="btn-primary">🔍 Filter</button>
                <a href="admin.php" class="btn-secondary">🔄 Reset</a>
            </form>
        </div>

        <div class="stats-container">
            <div class="stat-card">
                <div class="stat-label">Total Pembayaran</div>
                <div class="stat-value"><?php echo count($payments); ?></div>
            </div>
            <div class="stat-card highlight">
                <div class="stat-label">Total Pemasukan</div>
                <div class="stat-value"><?php echo formatRupiah($total_nominal); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Total Staff Aktif</div>
                <div class="stat-value"><?php echo count($staff_summaries); ?></div>
            </div>
        </div>

        <!-- Per-Staff Summary - Only for Admin and Super Admin -->
        <?php if ($can_view_all && !empty($staff_summaries) && count($staff_summaries) > 1): ?>
        <div class="staff-summary-section">
            <h2>📈 Rekap per Staff</h2>
            <div class="staff-summary-grid">
                <?php foreach ($staff_summaries as $summary): ?>
                <div class="staff-summary-card">
                    <div class="staff-summary-name">
                        <?php echo htmlspecialchars($summary['staff_discord_username']); ?>
                    </div>
                    <div class="staff-summary-stats">
                        <div class="summary-item">
                            <span class="summary-label">Transaksi:</span>
                            <span class="summary-value"><?php echo $summary['total_transaksi']; ?>x</span>
                        </div>
                        <div class="summary-item">
                            <span class="summary-label">Total:</span>
                            <span class="summary-value-money"><?php echo formatRupiah($summary['total_nominal']); ?></span>
                        </div>
                    </div>
                    <a href="?staff=<?php echo urlencode($summary['staff_discord_id']); ?>" class="btn-link">
                        Lihat Detail →
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if (empty($payments)): ?>
        <div class="empty-state">
            <p>📭 Belum ada data pembayaran</p>
            <?php if ($month_filter || $staff_filter): ?>
            <small>untuk filter yang dipilih</small>
            <?php endif; ?>
        </div>
        <?php else: ?>
        <div class="table-container">
            <table class="payment-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Tanggal</th>
                        <th>Staff</th>
                        <th>Customer</th>
                        <th>Nominal</th>
                        <th>Bukti</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($payments as $index => $payment): ?>
                    <tr>
                        <td data-label="No"><?php echo $index + 1; ?></td>
                        <td data-label="Tanggal"><?php echo formatTanggal($payment['created_at']); ?></td>
                        <td data-label="Staff">
                            <div class="staff-cell">
                                <div class="staff-badge">
                                    👤 <?php echo htmlspecialchars($payment['staff_discord_username']); ?>
                                </div>
                                <div class="staff-discord-id">
                                    ID: <?php echo htmlspecialchars($payment['staff_discord_id']); ?>
                                </div>
                            </div>
                        </td>
                        <td data-label="Customer"><?php echo htmlspecialchars($payment['customer_name']); ?></td>
                        <td data-label="Nominal" class="nominal"><?php echo formatRupiah($payment['nominal']); ?></td>
                        <td data-label="Bukti">
                            <a href="uploads/<?php echo htmlspecialchars($payment['bukti_image']); ?>" 
                               target="_blank" 
                               class="image-link">
                                <img 
                                    src="uploads/<?php echo htmlspecialchars($payment['bukti_image']); ?>" 
                                    alt="Bukti Pembayaran"
                                    class="thumbnail"
                                >
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <footer>
        <p>&copy; <?php echo date('Y'); ?> Payment Proof System - Internal Use Only</p>
    </footer>
</body>
</html>
