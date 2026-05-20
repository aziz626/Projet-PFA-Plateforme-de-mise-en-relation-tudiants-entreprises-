<?php
session_start();

// TEMPORARY BYPASS FOR TESTING
$_SESSION['user_role'] = 'admin';
$_SESSION['user_name'] = 'Admin';
$_SESSION['user_id'] = 1;

require_once('../../../config/database.php');
require_once('../../../controller/admin_traitement.php');

$page_title = "Offers Management";

$offers = admin_getAllOffers($cnx);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?> - Admin NextGen</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="css/offers.css">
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
                <h2><?= $page_title ?></h2>
                <span class="user-count"><?= count($offers) ?> offers found</span>
            </div>

            <div class="table-card">
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Title</th>
                                <th>Company</th>
                                <th>Type</th>
                                <th>Slots</th>
                                <th>Applications</th>
                                <th>Status</th>
                                <th>Posted</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($offers)): ?>
                            <tr>
                                <td colspan="9" class="text-center">No offers found.</td>
                            </tr>
                            <?php else: ?>
                                <?php foreach ($offers as $o): ?>
                                <tr>
                                    <td style="color:#64748b; font-weight:500;">#<?= $o['id'] ?></td>
                                    <td style="font-weight:600; color:#0f172a;"><?= htmlspecialchars($o['title']) ?></td>
                                    <td><?= htmlspecialchars($o['company_name']) ?></td>
                                    <td>
                                        <span class="offer-type-badge offer-type-<?= strtolower($o['type']) ?>">
                                            <?= htmlspecialchars(ucfirst($o['type'])) ?>
                                        </span>
                                    </td>
                                    <td><?= $o['slots'] ?></td>
                                    <td style="font-weight:600; color:#3b82f6;"><?= $o['application_count'] ?></td>
                                    <td>
                                        <span class="status-badge status-<?= $o['status'] === 'closed' ? 'suspended' : 'active' ?>">
                                            <?= ucfirst($o['status']) ?>
                                        </span>
                                    </td>
                                    <td><?= date('M d, Y', strtotime($o['created_at'])) ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <!-- Toggle Status -->
                                            <form action="/view/pages/admin/action.php" method="POST" class="inline-form">
                                                <input type="hidden" name="offer_id" value="<?= $o['id'] ?>">
                                                <input type="hidden" name="redirect" value="offers">
                                                
                                                <?php if ($o['status'] === 'closed'): ?>
                                                    <input type="hidden" name="admin_action" value="activate_offer">
                                                    <button type="submit" class="btn-icon btn-activate" title="Activate Offer">
                                                        <i class="fas fa-play"></i>
                                                    </button>
                                                <?php else: ?>
                                                    <input type="hidden" name="admin_action" value="close_offer">
                                                    <button type="submit" class="btn-icon btn-suspend" title="Close Offer">
                                                        <i class="fas fa-stop"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </form>

                                            <!-- Delete -->
                                            <form action="/view/pages/admin/action.php" method="POST" class="inline-form">
                                                <input type="hidden" name="admin_action" value="delete_offer">
                                                <input type="hidden" name="offer_id" value="<?= $o['id'] ?>">
                                                <input type="hidden" name="redirect" value="offers">
                                                <button type="button" class="btn-icon btn-delete delete-btn" title="Delete Offer">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </form>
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

    <script src="js/offers.js"></script>
    <script src="../shared/magic.js"></script>
</body>
</html>
