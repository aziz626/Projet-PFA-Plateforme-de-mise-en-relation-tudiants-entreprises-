<?php
session_start();

// TEMPORARY BYPASS FOR TESTING
$_SESSION['user_role'] = 'admin';
$_SESSION['user_name'] = 'Admin';
$_SESSION['user_id'] = 1;

require_once('../../../config/database.php');
require_once('../../../controller/admin_traitement.php');

$stats = admin_getDashboardStats($cnx);
$usersPerDay = admin_getUsersPerDay($cnx);
$usersByRole = admin_getUsersByRole($cnx);
$recentLogs = admin_getRecentLogs($cnx);
$page_title = "Dashboard";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - NextGen</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../shared/magic.css">
</head>
<body>
    <?php include('components/sidebar.php'); ?>
    
    <div class="main-content">
        <?php include('components/navbar.php'); ?>
        
        <div class="dashboard-container">
            <!-- KPI Cards -->
            <div class="kpi-grid">
                <div class="kpi-card">
                    <div class="icon"><i class="fas fa-user-graduate"></i></div>
                    <div class="details">
                        <h3>Total Students</h3>
                        <div class="value"><?php echo $stats['total_students']; ?></div>
                    </div>
                </div>
                <div class="kpi-card">
                    <div class="icon"><i class="fas fa-building"></i></div>
                    <div class="details">
                        <h3>Total Companies</h3>
                        <div class="value"><?php echo $stats['total_companies']; ?></div>
                        <div class="subtext"><?php echo $stats['verified_companies']; ?> Verified</div>
                    </div>
                </div>
                <div class="kpi-card">
                    <div class="icon" style="background:#fef3c7; color:#d97706;"><i class="fas fa-book-open"></i></div>
                    <div class="details">
                        <h3>Pending Courses</h3>
                        <div class="value"><?php echo $stats['pending_courses']; ?></div>
                    </div>
                </div>
                <div class="kpi-card">
                    <div class="icon" style="background:#d1fae5; color:#059669;"><i class="fas fa-briefcase"></i></div>
                    <div class="details">
                        <h3>Active Offers</h3>
                        <div class="value"><?php echo $stats['active_offers']; ?></div>
                    </div>
                </div>
                <div class="kpi-card">
                    <div class="icon" style="background:#e0e7ff; color:#4338ca;"><i class="fas fa-paper-plane"></i></div>
                    <div class="details">
                        <h3>Applications Today</h3>
                        <div class="value"><?php echo $stats['applications_today']; ?></div>
                    </div>
                </div>
                <div class="kpi-card">
                    <div class="icon" style="background:#fee2e2; color:#dc2626;"><i class="fas fa-flag"></i></div>
                    <div class="details">
                        <h3>Flagged XP</h3>
                        <div class="value"><?php echo $stats['flagged_xp']; ?></div>
                    </div>
                </div>
            </div>

            <!-- Charts Section -->
            <div class="charts-grid">
                <div class="chart-card">
                    <div style="display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 15px;">
                        <h3 style="margin-bottom: 0; border-bottom: none; padding-bottom: 0;">New Users Registered (Last 7 Days)</h3>
                        <span id="trendBadge" class="trend-badge" style="display: none;"></span>
                    </div>
                    <div id="lineChartMetrics" class="chart-metrics" style="display:flex; gap:10px; margin-bottom:15px;"></div>
                    <div style="height: 250px; position: relative;">
                        <canvas id="usersPerDayChart"></canvas>
                    </div>
                </div>
                <div class="chart-card">
                    <h3 style="margin-bottom: 15px; border-bottom: none; padding-bottom: 0;">Users by Role</h3>
                    <div class="doughnut-wrapper">
                        <canvas id="usersByRoleChart"></canvas>
                        <div class="doughnut-center">
                            <span id="roleTotal">—</span>
                            <small>total</small>
                        </div>
                    </div>
                    <div id="roleBreakdown" class="role-breakdown"></div>
                </div>
            </div>

            <!-- Recent Activity Section -->
            <div class="recent-activity">
                <h3>Recent Activity Logs</h3>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Action</th>
                                <th>Details</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentLogs)): ?>
                            <tr>
                                <td colspan="4" style="text-align:center;">No recent activity found.</td>
                            </tr>
                            <?php else: ?>
                                <?php foreach ($recentLogs as $log): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($log['user_name'] ?? 'System'); ?></td>
                                    <td><span class="badge"><?php echo htmlspecialchars($log['action']); ?></span></td>
                                    <td><?php echo htmlspecialchars($log['details']); ?></td>
                                    <td><?php echo date('M d, H:i', strtotime($log['created_at'])); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Pass data to JS -->
    <script>
        const usersPerDayData = <?php echo json_encode($usersPerDay); ?>;
        const usersByRoleData = <?php echo json_encode($usersByRole); ?>;
    </script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="js/dashboard.js"></script>
    <script src="../shared/magic.js"></script>
</body>
</html>
