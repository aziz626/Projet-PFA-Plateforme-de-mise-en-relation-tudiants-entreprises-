<?php
session_start();

// TEMPORARY BYPASS FOR TESTING
$_SESSION['user_role'] = 'admin';
$_SESSION['user_name'] = 'Admin';
$_SESSION['user_id'] = 1;

require_once('../../../config/database.php');
require_once('../../../controller/admin_traitement.php');

$page_title = "Activity Logs";
$page_num = (int)($_GET['page'] ?? 1);
if ($page_num < 1) $page_num = 1;

$action_filter = $_GET['action'] ?? null;
$logs = admin_getActivityLogs($cnx, $page_num, 20, null, $action_filter);

function getActionBadgeClass($action) {
    $action = strtolower($action);
    if (str_contains($action, 'login')) return 'action-blue';
    if (str_contains($action, 'logout')) return 'action-gray';
    if (str_contains($action, 'delete') || str_contains($action, 'reject') || str_contains($action, 'suspend')) return 'action-red';
    if (str_contains($action, 'create') || str_contains($action, 'approve') || str_contains($action, 'activate') || str_contains($action, 'verify')) return 'action-green';
    if (str_contains($action, 'update')) return 'action-orange';
    return 'action-gray';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?> - Admin NextGen</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="css/activity_logs.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../shared/magic.css">
</head>
<body>
    <?php include('components/sidebar.php'); ?>
    
    <div class="main-content">
        <?php include('components/navbar.php'); ?>
        
        <div class="page-container">
            <div class="header-actions">
                <h2><?= $page_title ?></h2>
            </div>
            
            <div class="filter-bar">
                <form action="activity_logs.php" method="GET" id="filter-form">
                    <div class="filter-group" style="flex: 1;">
                        <input type="text" name="action" placeholder="Filter by action keyword (e.g., delete, update...)" value="<?= htmlspecialchars($action_filter ?? '') ?>" style="width: 100%; max-width: 400px;">
                    </div>
                    <button type="submit" class="btn btn-primary" style="display:none;">Search</button>
                </form>
            </div>

            <div class="table-card">
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>User</th>
                                <th>Action</th>
                                <th>Details</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($logs)): ?>
                            <tr>
                                <td colspan="5" class="text-center">No logs found.</td>
                            </tr>
                            <?php else: ?>
                                <?php foreach ($logs as $l): ?>
                                <tr>
                                    <td style="color:#64748b;">#<?= $l['id'] ?></td>
                                    <td style="font-weight:600; color:#0f172a;"><?= htmlspecialchars($l['user_name'] ?? 'System') ?></td>
                                    <td>
                                        <span class="action-badge <?= getActionBadgeClass($l['action']) ?>">
                                            <?= htmlspecialchars(strtoupper($l['action'])) ?>
                                        </span>
                                    </td>
                                    <td style="color:#475569; max-width: 400px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="<?= htmlspecialchars($l['details']) ?>">
                                        <?= htmlspecialchars($l['details']) ?>
                                    </td>
                                    <td style="color:#64748b; font-size:0.85rem;"><?= date('M d, Y H:i:s', strtotime($l['created_at'])) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pagination -->
            <div class="pagination">
                <?php if ($page_num > 1): ?>
                    <a href="?page=<?= $page_num - 1 ?><?= $action_filter ? '&action='.urlencode($action_filter) : '' ?>" class="btn btn-secondary"><i class="fas fa-chevron-left"></i> Previous</a>
                <?php else: ?>
                    <button class="btn btn-secondary" disabled style="opacity: 0.5; cursor: not-allowed;"><i class="fas fa-chevron-left"></i> Previous</button>
                <?php endif; ?>
                
                <span class="page-info">Page <?= $page_num ?></span>
                
                <?php if (count($logs) == 20): ?>
                    <a href="?page=<?= $page_num + 1 ?><?= $action_filter ? '&action='.urlencode($action_filter) : '' ?>" class="btn btn-secondary">Next <i class="fas fa-chevron-right"></i></a>
                <?php else: ?>
                    <button class="btn btn-secondary" disabled style="opacity: 0.5; cursor: not-allowed;">Next <i class="fas fa-chevron-right"></i></button>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <script src="../shared/magic.js"></script>
</body>
</html>
