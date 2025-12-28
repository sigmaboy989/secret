<?php
/**
 * Super Admin Panel
 * Access Control: Discord ID 1207074565109456959 only
 * Features: User Management, Login Logs, Statistics
 */

require_once 'auth.php';
require_once 'auth_track.php';
require_once 'includes/functions.php';

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Super Admin Access Control
if (!isset($_SESSION['discord_id']) || !isSuperAdmin($_SESSION['discord_id'])) {
    http_response_code(403);
    die('
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Access Denied</title>
        <link rel="stylesheet" href="style.css">
    </head>
    <body>
        <div class="container" style="text-align: center; padding-top: 10rem;">
            <h1 style="font-size: 4rem; margin-bottom: 1rem;">🔒</h1>
            <h2>Access Denied</h2>
            <p>Super Admin access required.</p>
            <a href="input.php" class="btn-primary">← Back to App</a>
        </div>
    </body>
    </html>
    ');
}

// Get active tab
$tab = $_GET['tab'] ?? 'users';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action === 'toggle_user_status') {
        $user_id = $_POST['user_id'] ?? 0;
        $stmt = $pdo->prepare("UPDATE users SET is_active = NOT is_active WHERE id = :id");
        $stmt->execute([':id' => $user_id]);
        header('Location: super_admin.php?tab=users&success=User status updated');
        exit;
    }
    
    if ($action === 'change_role') {
        $user_id = $_POST['user_id'] ?? 0;
        $new_role = $_POST['role'] ?? 'staff';
       
        if (in_array($new_role, ['super_admin', 'admin', 'staff'])) {
            $stmt = $pdo->prepare("UPDATE users SET role = :role WHERE id = :id");
            $stmt->execute([':role' => $new_role, ':id' => $user_id]);
        }
        
        header('Location: super_admin.php?tab=users&success=Role updated');
        exit;
    }
}

// Query data based on active tab
if ($tab === 'users') {
    // Get all users
    $stmt = $pdo->query("
        SELECT * FROM users 
        ORDER BY 
            CASE role 
                WHEN 'super_admin' THEN 1 
                WHEN 'admin' THEN 2 
                ELSE 3 
            END, 
            last_login DESC
    ");
    $users = $stmt->fetchAll();
    
} elseif ($tab === 'logs') {
    // Get filters
    $user_filter = $_GET['user'] ?? '';
    $date_filter = $_GET['date'] ?? '';
    $ip_filter = $_GET['ip'] ?? '';
    
    $where_clauses = [];
    $params = [];
    
    if (!empty($user_filter)) {
        $where_clauses[] = "discord_id = :user";
        $params[':user'] = $user_filter;
    }
    
    if (!empty($date_filter)) {
        $where_clauses[] = "DATE(login_time) = :date";
        $params[':date'] = $date_filter;
    }
    
    if (!empty($ip_filter)) {
        $where_clauses[] = "ip_address LIKE :ip";
        $params[':ip'] = '%' . $ip_filter . '%';
    }
    
    $where_clause = !empty($where_clauses) ? 'WHERE ' . implode(' AND ', $where_clauses) : '';
    
    // Get login logs
    $stmt = $pdo->prepare("
        SELECT * FROM login_logs 
        $where_clause 
        ORDER BY login_time DESC 
        LIMIT 100
    ");
    $stmt->execute($params);
    $logs = $stmt->fetchAll();
    
    // Get all users for filter dropdown
    $all_users_stmt = $pdo->query("SELECT DISTINCT discord_id, discord_username FROM users ORDER BY discord_username");
    $all_users = $all_users_stmt->fetchAll();
    
} elseif ($tab === 'stats') {
    // Total users
    $total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    
    // Active users (last 7 days)
    $active_users = $pdo->query("
        SELECT COUNT(DISTINCT discord_id) FROM login_logs 
        WHERE login_time >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    ")->fetchColumn();
    
    // Total logins
    $total_logins = $pdo->query("SELECT COUNT(*) FROM login_logs")->fetchColumn();
    
    // Top countries
    $top_countries_stmt = $pdo->query("
        SELECT location_country, COUNT(*) as count 
        FROM login_logs 
        WHERE location_country IS NOT NULL AND location_country != 'Unknown'
        GROUP BY location_country 
        ORDER BY count DESC 
        LIMIT 5
    ");
    $top_countries = $top_countries_stmt->fetchAll();
    
    // Device breakdown
    $device_stats_stmt = $pdo->query("
        SELECT device_type, COUNT(*) as count 
        FROM login_logs 
        WHERE device_type IS NOT NULL
        GROUP BY device_type
    ");
    $device_stats = $device_stats_stmt->fetchAll();
    
    // Daily logins (last 7 days)
    $daily_logins_stmt = $pdo->query("
        SELECT DATE(login_time) as date, COUNT(*) as count 
        FROM login_logs 
        WHERE login_time >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        GROUP BY DATE(login_time)
        ORDER BY date ASC
    ");
    $daily_logins = $daily_logins_stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Super Admin Panel - Payment Proof System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>⚙️ Super Admin Panel</h1>
            <p>User Management & System Monitoring</p>
            <nav>
                <a href="admin.php" class="btn-secondary">📊 Dashboard</a>
                <a href="input.php" class="btn-secondary">📝 Input</a>
                <a href="profile.php" class="btn-secondary">👤 Profile</a>
            </nav>
        </header>

        <?php if (isset($_GET['success'])): ?>
        <div class="message success">
            <?php echo htmlspecialchars($_GET['success']); ?>
        </div>
        <?php endif; ?>

        <!-- Tab Navigation -->
        <div class="admin-tabs">
            <a href="?tab=users" class="admin-tab <?php echo $tab === 'users' ? 'active' : ''; ?>">
                👥 Manage Users
            </a>
            <a href="?tab=logs" class="admin-tab <?php echo $tab === 'logs' ? 'active' : ''; ?>">
                📋 Login Logs
            </a>
            <a href="?tab=stats" class="admin-tab <?php echo $tab === 'stats' ? 'active' : ''; ?>">
                📈 Statistics
            </a>
        </div>

        <!-- Tab Content -->
        <?php if ($tab === 'users'): ?>
            <div class="tab-content">
                <h2>User Management</h2>
                <p class="text-secondary">Manage user roles and access</p>
                
                <div style="margin-top: 2rem;">
                    <?php foreach ($users as $user): ?>
                    <div class="user-row">
                        <?php if ($user['discord_avatar']): ?>
                            <img src="https://cdn.discordapp.com/avatars/<?php echo htmlspecialchars($user['discord_id']); ?>/<?php echo htmlspecialchars($user['discord_avatar']); ?>.png?size=128" 
                                 alt="Avatar" 
                                 class="user-avatar-small">
                        <?php else: ?>
                            <div class="user-avatar-small" style="background: var(--bg-tertiary); display: flex; align-items: center; justify-content: center;">👤</div>
                        <?php endif; ?>
                        
                        <div class="user-info">
                            <div style="font-weight: 600; margin-bottom: 0.3rem;">
                                <?php echo htmlspecialchars($user['discord_username']); ?>
                            </div>
                            <div style="font-size: 0.85rem; color: var(--text-secondary); font-family: monospace;">
                                ID: <?php echo htmlspecialchars($user['discord_id']); ?>
                            </div>
                            <div style="margin-top: 0.5rem;">
                                <span class="badge badge-<?php echo $user['role']; ?>">
                                    <?php echo strtoupper(str_replace('_', ' ', $user['role'])); ?>
                                </span>
                                <span class="badge badge-<?php echo $user['is_active'] ? 'active' : 'inactive'; ?>">
                                    <?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?>
                                </span>
                            </div>
                            <div style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.5rem;">
                                Last Login: <?php echo $user['last_login'] ? formatLoginTime($user['last_login']) : 'Never'; ?> 
                                | Total Logins: <?php echo $user['total_logins']; ?>
                            </div>
                        </div>
                        
                        <div class="user-actions">
                            <?php if ($user['discord_id'] !== '1207074565109456959'): ?>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="action" value="toggle_user_status">
                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                    <button type="submit" class="btn-secondary" style="font-size: 0.85rem; padding: 0.5rem 1rem;">
                                        <?php echo $user['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                    </button>
                                </form>
                                
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="action" value="change_role">
                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                    <select name="role" onchange="this.form.submit()" style="padding: 0.5rem; font-size: 0.85rem;">
                                        <option value="staff" <?php echo $user['role'] === 'staff' ? 'selected' : ''; ?>>Staff</option>
                                        <option value="admin" <?php echo $user['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                        <option value="super_admin" <?php echo $user['role'] === 'super_admin' ? 'selected' : ''; ?>>Super Admin</option>
                                    </select>
                                </form>
                            <?php else: ?>
                                <span class="badge" style="background: rgba(255,215,0,0.3); color: #ffd700;">PROTECTED</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

        <?php elseif ($tab === 'logs'): ?>
            <div class="tab-content">
                <h2>Login Logs</h2>
                <p class="text-secondary">Complete login history for all users</p>
                
                <!-- Filters -->
                <div class="filter-section">
                    <form method="GET" class="filter-form">
                        <input type="hidden" name="tab" value="logs">
                        
                        <label>User:</label>
                        <select name="user">
                            <option value="">All Users</option>
                            <?php foreach ($all_users as $u): ?>
                            <option value="<?php echo htmlspecialchars($u['discord_id']); ?>" <?php echo $user_filter === $u['discord_id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($u['discord_username']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        
                        <label>Date:</label>
                        <input type="date" name="date" value="<?php echo htmlspecialchars($date_filter); ?>">
                        
                        <label>IP:</label>
                        <input type="text" name="ip" placeholder="Search IP..." value="<?php echo htmlspecialchars($ip_filter); ?>">
                        
                        <button type="submit" class="btn-primary">🔍 Filter</button>
                        <a href="?tab=logs" class="btn-secondary">🔄 Reset</a>
                    </form>
                </div>
                
                <div style="margin-top: 2rem;">
                    <?php if (empty($logs)): ?>
                        <div class="empty-state">
                            <p>No login logs found</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($logs as $log): ?>
                        <div class="log-entry">
                            <div style="display: flex; align-items: center; gap: 1rem;">
                                <?php if ($log['discord_avatar']): ?>
                                    <img src="https://cdn.discordapp.com/avatars/<?php echo htmlspecialchars($log['discord_id']); ?>/<?php echo htmlspecialchars($log['discord_avatar']); ?>.png?size=64" 
                                         alt="Avatar" 
                                         style="width: 40px; height: 40px; border-radius: 50%;">
                                <?php endif; ?>
                                
                                <div style="flex: 1;">
                                    <strong><?php echo htmlspecialchars($log['discord_username']); ?></strong>
                                    <span style="color: var(--text-muted); font-size: 0.9rem; margin-left: 0.5rem;">
                                        (<?php echo htmlspecialchars($log['discord_id']); ?>)
                                    </span>
                                </div>
                                
                                <div style="color: var(--success); font-weight: 600;">
                                    <?php echo formatLoginTime($log['login_time']); ?>
                                </div>
                            </div>
                            
                            <div class="log-meta">
                                🌍 <strong><?php echo htmlspecialchars($log['location_city']); ?>, <?php echo htmlspecialchars($log['location_country']); ?></strong>
                                &nbsp;|&nbsp; 
                                📍 <strong><?php echo htmlspecialchars($log['ip_address']); ?></strong>
                                &nbsp;|&nbsp; 
                                💻 <strong><?php echo htmlspecialchars($log['device_type']); ?></strong>
                                &nbsp;|&nbsp; 
                                🌐 <strong><?php echo htmlspecialchars($log['browser']); ?></strong>
                                &nbsp;|&nbsp; 
                                🖥️ <strong><?php echo htmlspecialchars($log['os']); ?></strong>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

        <?php elseif ($tab === 'stats'): ?>
            <div class="tab-content">
                <h2>System Statistics</h2>
                <p class="text-secondary">Overview of system activity</p>
                
                <div class="stats-container" style="margin-top: 2rem; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
                    <div class="stat-card">
                        <div class="stat-label">Total Users</div>
                        <div class="stat-value"><?php echo $total_users; ?></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">Active Users (7d)</div>
                        <div class="stat-value"><?php echo $active_users; ?></div>
                    </div>
                    <div class="stat-card highlight">
                        <div class="stat-label">Total Logins</div>
                        <div class="stat-value"><?php echo number_format($total_logins); ?></div>
                    </div>
                </div>
                
                <!-- Top Countries -->
                <div style="margin-top: 3rem;">
                    <h3>Top Countries</h3>
                    <?php foreach ($top_countries as $country): ?>
                    <div class="progress-bar-container" style="margin-bottom: 1rem;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                            <span><?php echo htmlspecialchars($country['location_country']); ?></span>
                            <span><?php echo $country['count']; ?> logins</span>
                        </div>
                        <div style="background: var(--bg-tertiary); height: 10px; border-radius: 5px; overflow: hidden;">
                            <div style="background: var(--accent-light); height: 100%; width: <?php echo min(100, ($country['count'] / $total_logins) * 100 * 10); ?>%; transition: width 0.5s ease;"></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Device Stats -->
                <div style="margin-top: 3rem;">
                    <h3>Device Breakdown</h3>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 1rem; margin-top: 1rem;">
                        <?php foreach ($device_stats as $device): ?>
                        <div class="stat-card">
                            <div class="stat-label"><?php echo htmlspecialchars($device['device_type']); ?></div>
                            <div class="stat-value" style="font-size: 1.5rem;"><?php echo $device['count']; ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <footer>
        <p>&copy; <?php echo date('Y'); ?> Payment Proof System - Super Admin Panel</p>
    </footer>
</body>
</html>
