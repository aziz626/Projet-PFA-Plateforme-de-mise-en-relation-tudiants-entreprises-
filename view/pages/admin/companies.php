<?php
session_start();

// TEMPORARY BYPASS FOR TESTING
$_SESSION['user_role'] = 'admin';
$_SESSION['user_name'] = 'Admin';
$_SESSION['user_id'] = 1;

require_once('../../../config/database.php');
require_once('../../../controller/admin_traitement.php');

$page_title = "Companies Management";

$filter = $_GET['filter'] ?? 'all';
$companies = admin_getAllCompanies($cnx, $filter);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Companies Management - Admin NextGen</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="css/companies.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../shared/magic.css">
</head>
<body>
    <?php include('components/sidebar.php'); ?>
    
    <div class="main-content">
        <?php include('components/navbar.php'); ?>
        
        <div class="page-container">
            <?php if (isset($_GET['success'])): ?>
                <div class="toast toast-success" id="toast-message"><i class="fas fa-check-circle"></i> Action completed successfully.</div>
            <?php endif; ?>

            <div class="header-actions">
                <h2>Companies Management</h2>
                <span class="user-count"><?= count($companies) ?> companies found</span>
            </div>
            
            <div class="filter-bar">
                <form action="companies.php" method="GET" id="filter-form">
                    <div class="filter-group">
                        <select name="filter" id="role-filter">
                            <option value="all" <?= $filter === 'all' ? 'selected' : '' ?>>All Companies</option>
                            <option value="verified" <?= $filter === 'verified' ? 'selected' : '' ?>>Verified Only</option>
                            <option value="unverified" <?= $filter === 'unverified' ? 'selected' : '' ?>>Unverified</option>
                            <option value="suspended" <?= $filter === 'suspended' ? 'selected' : '' ?>>Suspended</option>
                        </select>
                    </div>
                </form>
            </div>

            <div class="table-card">
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Logo</th>
                                <th>Company Name</th>
                                <th>Sector</th>
                                <th>Owner (user name)</th>
                                <th>Status</th>
                                <th>Verified</th>
                                <th>Joined</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($companies)): ?>
                            <tr>
                                <td colspan="7" class="text-center">No companies found.</td>
                            </tr>
                            <?php else: ?>
                                <?php foreach ($companies as $c): ?>
                                <tr>
                                    <td>
                                        <?php if (!empty($c['logo'])): ?>
                                            <img src="/prjpfa/uploads/logos/<?= htmlspecialchars($c['logo']) ?>" class="company-logo">
                                        <?php else: ?>
                                            <div class="avatar-sm" style="background:linear-gradient(135deg,#be185d,#db2777)">
                                                <?= strtoupper(substr($c['company_name'] ?: 'C', 0, 1)) ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td style="font-weight:600; color:#0f172a;"><?= htmlspecialchars($c['company_name']) ?></td>
                                    <td><?= htmlspecialchars($c['sector'] ?? 'N/A') ?></td>
                                    <td><?= htmlspecialchars($c['name'] ?? 'Unknown') ?></td>
                                    <td>
                                        <span class="status-badge status-<?= ($c['user_status'] === 'suspended' || $c['status'] === 'suspended') ? 'suspended' : 'active' ?>">
                                            <?= ucfirst(($c['user_status'] === 'suspended' || $c['status'] === 'suspended') ? 'suspended' : 'active') ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($c['is_verified']): ?>
                                            <span class="verified-badge verified-yes"><i class="fas fa-check-circle"></i> Verified</span>
                                        <?php else: ?>
                                            <span class="verified-badge verified-no"><i class="fas fa-clock"></i> Pending</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= date('M d, Y', strtotime($c['created_at'])) ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <?php if (!$c['is_verified']): ?>
                                            <form method="POST" action="action.php" class="inline-form">
                                                <input type="hidden" name="admin_action" value="verify_company">
                                                <input type="hidden" name="company_id" value="<?= $c['id'] ?>">
                                                <input type="hidden" name="user_id" value="<?= $c['user_id'] ?>">
                                                <input type="hidden" name="redirect" value="companies">
                                                <button class="btn-icon btn-activate" title="Vérifier l'entreprise">
                                                    <i class="fas fa-check-circle"></i>
                                                </button>
                                            </form>
                                            <?php else: ?>
                                            <form method="POST" action="action.php" class="inline-form">
                                                <input type="hidden" name="admin_action" value="unverify_company">
                                                <input type="hidden" name="company_id" value="<?= $c['id'] ?>">
                                                <input type="hidden" name="redirect" value="companies">
                                                <button class="btn-icon btn-suspend" title="Retirer la vérification">
                                                    <i class="fas fa-times-circle"></i>
                                                </button>
                                            </form>
                                            <?php endif; ?>

                                            <!-- Suspend -->
                                            <?php if ($c['status'] !== 'suspended' && $c['user_status'] !== 'suspended'): ?>
                                                <form action="action.php" method="POST" class="inline-form">
                                                    <input type="hidden" name="admin_action" value="suspend_company">
                                                    <input type="hidden" name="company_id" value="<?= $c['id'] ?>">
                                                    <input type="hidden" name="user_id" value="<?= $c['user_id'] ?>">
                                                    <input type="hidden" name="redirect" value="companies">
                                                    <button type="button" class="btn-icon btn-delete suspend-btn suspend-company-btn" title="Suspendre">
                                                        <i class="fas fa-ban"></i>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Confirm Modal -->
    <div id="confirmModal" class="modal">
        <div class="modal-content">
            <h3 id="modalTitle">Confirm Action</h3>
            <p id="modalMessage">Are you sure you want to proceed?</p>
            <div class="modal-actions">
                <button type="button" class="btn btn-secondary" id="cancelBtn">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmBtn">Confirm</button>
            </div>
        </div>
    </div>

    <script src="js/companies.js"></script>
    <script src="../shared/magic.js"></script>
</body>
</html>
