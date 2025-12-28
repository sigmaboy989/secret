<?php
/**
 * User Profile Page
 * Displays user information, statistics, and activity
 */

require_once 'auth.php';
require_once 'auth_track.php';
require_once 'includes/functions.php';

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config.php';

// Get current user data
$user = getUserByDiscordId($_SESSION['discord_id']);
$discord_id = $_SESSION['discord_id'];
$discord_username = $_SESSION['discord_username'];
$discord_avatar = $_SESSION['discord_avatar'] ?? null;

// Get user statistics
$stats_query = "
    SELECT 
        COUNT(*) as total_payments,
        SUM(nominal) as total_amount
    FROM payments 
    WHERE staff_discord_id = :discord_id
";
$stats_stmt = $pdo->prepare($stats_query);
$stats_stmt->execute([':discord_id' => $discord_id]);
$stats = $stats_stmt->fetch();

// Get recent payments (last 5)
$recent_payments_query = "
    SELECT * FROM payments 
    WHERE staff_discord_id = :discord_id 
    ORDER BY created_at DESC 
    LIMIT 5
";
$recent_stmt = $pdo->prepare($recent_payments_query);
$recent_stmt->execute([':discord_id' => $discord_id]);
$recent_payments = $recent_stmt->fetchAll();

// Get recent logins (last 5)
$recent_logins_query = "
    SELECT * FROM login_logs 
    WHERE discord_id = :discord_id 
    ORDER BY login_time DESC 
    LIMIT 5
";
$login_stmt = $pdo->prepare($recent_logins_query);
$login_stmt->execute([':discord_id' => $discord_id]);
$recent_logins = $login_stmt->fetchAll();

// Helper functions
function formatRupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

function formatTanggal($datetime) {
    return date('d/m/Y H:i', strtotime($datetime));
}

function getRoleBadgeClass($role) {
    $classes = [
        'super_admin' => 'badge-super-admin',
        'admin' => 'badge-admin',
        'staff' => 'badge-staff'
    ];
    return $classes[$role] ?? 'badge-staff';
}

function getRoleLabel($role) {
    $labels = [
        'super_admin' => 'SUPER ADMIN',
        'admin' => 'ADMIN',
        'staff' => 'STAFF'
    ];
    return $labels[$role] ?? 'STAFF';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - <?php echo htmlspecialchars($discord_username); ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>👤 User Profile</h1>
            <p>Your Account Information</p>
            <nav>
                <a href="input.php" class="btn-secondary">📝 Input Pembayaran</a>
                <?php if ($user['role'] !== 'staff'): ?>
                <a href="admin.php" class="btn-secondary">📈 Dashboard</a>
                <?php endif; ?>
                <?php if (isSuperAdmin($discord_id)): ?>
                <a href="super_admin.php" class="btn-primary" style="background: rgba(255,215,0,0.2); color: #ffd700; border: 1px solid rgba(255,215,0,0.3);">⚙️ Super Admin</a>
                <?php endif; ?>
            </nav>
        </header>

        <!-- Profile Card -->
        <div class="profile-container">
            <div class="profile-header glass-card">
                <div class="profile-avatar-large">
                    <?php if ($discord_avatar): ?>
                        <img src="https://cdn.discordapp.com/avatars/<?php echo htmlspecialchars($discord_id); ?>/<?php echo htmlspecialchars($discord_avatar); ?>.png?size=256" 
                             alt="Avatar" 
                             class="avatar-large">
                    <?php else: ?>
                        <div class="avatar-placeholder-large">👤</div>
                    <?php endif; ?>
                </div>
                
                <div class="profile-info">
                    <h2 class="profile-username"><?php echo htmlspecialchars($discord_username); ?></h2>
                    <div class="profile-discord-id">Discord ID: <?php echo htmlspecialchars($discord_id); ?></div>
                    <div class="profile-badges">
                        <span class="badge <?php echo getRoleBadgeClass($user['role']); ?>">
                            <?php echo getRoleLabel($user['role']); ?>
                        </span>
                        <span class="badge <?php echo $user['is_active'] ? 'badge-active' : 'badge-inactive'; ?>">
                            <?php echo $user['is_active'] ? 'ACTIVE' : 'INACTIVE'; ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="stats-container" style="margin-top: 2rem;">
                <div class="stat-card">
                    <div class="stat-label">Total Pembayaran</div>
                    <div class="stat-value"><?php echo $stats['total_payments'] ?? 0; ?></div>
                </div>
                <div class="stat-card highlight">
                    <div class="stat-label">Total Amount</div>
                    <div class="stat-value" style="font-size: 1.8rem;"><?php echo formatRupiah($stats['total_amount'] ?? 0); ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Total Logins</div>
                    <div class="stat-value"><?php echo $user['total_logins'] ?? 0; ?></div>
                </div>
            </div>

            <!-- Account Information -->
            <div class="glass-card" style="padding: 2rem; margin-top: 2rem;">
                <h3 style="margin-bottom: 1.5rem; color: var(--accent-light);">📋 Account Information</h3>
                
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">First Login</div>
                        <div class="info-value"><?php echo $user['first_login'] ? formatTanggal($user['first_login']) : 'N/A'; ?></div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-label">Last Login</div>
                        <div class="info-value"><?php echo $user['last_login'] ? formatTanggal($user['last_login']) : 'N/A'; ?></div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-label">Account Status</div>
                        <div class="info-value"><?php echo $user['is_active'] ? '✅ Active' : '❌ Inactive'; ?></div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-label">Role</div>
                        <div class="info-value"><?php echo getRoleLabel($user['role']); ?></div>
                    </div>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="glass-card" style="padding: 2rem; margin-top: 2rem;">
                <h3 style="margin-bottom: 1.5rem; color: var(--accent-light);">💳 Recent Payments</h3>
                
                <?php if (empty($recent_payments)): ?>
                    <div class="empty-state" style="padding: 2rem;">
                        <p>No payment records yet</p>
                    </div>
                <?php else: ?>
                    <div class="activity-list">
                        <?php foreach ($recent_payments as $payment): ?>
                        <div class="activity-item">
                            <div class="activity-icon">💰</div>
                            <div class="activity-details">
                                <div class="activity-title">
                                    <strong><?php echo htmlspecialchars($payment['customer_name']); ?></strong>
                                    <span class="activity-amount"><?php echo formatRupiah($payment['nominal']); ?></span>
                                </div>
                                <div class="activity-meta">
                                    <?php echo formatTanggal($payment['created_at']); ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Login History -->
            <div class="glass-card" style="padding: 2rem; margin-top: 2rem;">
                <h3 style="margin-bottom: 1.5rem; color: var(--accent-light);">🔐 Recent Logins</h3>
                
                <?php if (empty($recent_logins)): ?>
                    <div class="empty-state" style="padding: 2rem;">
                        <p>No login records</p>
                    </div>
                <?php else: ?>
                    <div class="activity-list">
                        <?php foreach ($recent_logins as $login): ?>
                        <div class="activity-item">
                            <div class="activity-icon">🔑</div>
                            <div class="activity-details">
                                <div class="activity-title">
                                    <strong><?php echo htmlspecialchars($login['location_city']); ?>, <?php echo htmlspecialchars($login['location_country']); ?></strong>
                                </div>
                                <div class="activity-meta">
                                    📍 <?php echo htmlspecialchars($login['ip_address']); ?> | 
                                    💻 <?php echo htmlspecialchars($login['device_type']); ?> | 
                                    🌐 <?php echo htmlspecialchars($login['browser']); ?> | 
                                    <?php echo formatTanggal($login['login_time']); ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <footer>
        <p>&copy; <?php echo date('Y'); ?> Payment Proof System - Profile Page</p>
    </footer>
</body>
</html>
