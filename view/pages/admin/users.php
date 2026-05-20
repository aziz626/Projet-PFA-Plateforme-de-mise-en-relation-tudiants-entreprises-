<?php
session_start();

// TEMPORARY BYPASS FOR TESTING
$_SESSION['user_role'] = 'admin';
$_SESSION['user_name'] = 'Admin';
$_SESSION['user_id'] = 1;

require_once('../../../config/database.php');
require_once('../../../controller/admin_traitement.php');

$role_filter = $_GET['role'] ?? 'all';
$search_query = $_GET['search'] ?? '';

$users = admin_getAllUsers($cnx, $role_filter, $search_query);
$page_title = "Users Management";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Admin NextGen</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="css/users.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../shared/magic.css">
</head>
<body>
    <?php include('components/sidebar.php'); ?>
    
    <div class="main-content">
        <?php include('components/navbar.php'); ?>
        
        <div class="page-container">
            <!-- Toast notification container -->
            <?php if (isset($_GET['success'])): ?>
                <div class="toast toast-success" id="toast-message">Action completed successfully.</div>
            <?php endif; ?>
            <?php if (isset($_GET['error'])): ?>
                <div class="toast toast-error" id="toast-message">An error occurred.</div>
            <?php endif; ?>

            <div class="header-actions" style="display: flex; align-items: baseline;">
                <h2><?= $page_title ?></h2>
                <span class="user-count" style="font-size: 0.9rem; color: #64748b; margin-left: 12px; font-weight: 500;"><?= count($users) ?> users found</span>
            </div>
            
            <div class="filter-bar">
                <form action="users.php" method="GET" id="filter-form">
                    <div class="filter-group">
                        <input type="text" name="search" placeholder="Search name or email..." value="<?php echo htmlspecialchars($search_query); ?>">
                    </div>
                    <div class="filter-group">
                        <select name="role" id="role-filter">
                            <option value="all" <?php echo $role_filter === 'all' ? 'selected' : ''; ?>>All Roles</option>
                            <option value="student" <?php echo $role_filter === 'student' ? 'selected' : ''; ?>>Students</option>
                            <option value="company" <?php echo $role_filter === 'company' ? 'selected' : ''; ?>>Companies</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary" style="display: none;">Apply Filters</button>
                </form>
            </div>

            <div class="table-card">
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Avatar</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Joined</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($users)): ?>
                            <tr>
                                <td colspan="8" class="text-center">No users found.</td>
                            </tr>
                            <?php else: ?>
                                <?php foreach ($users as $u): ?>
                                <tr>
                                    <td>#<?php echo $u['id']; ?></td>
                                    <td>
                                        <div class="avatar-sm <?= strtolower($u['role']) ?>"><?php echo strtoupper(substr($u['name'], 0, 1)); ?></div>
                                    </td>
                                    <td><?php echo htmlspecialchars($u['name']); ?></td>
                                    <td><?php echo htmlspecialchars($u['email']); ?></td>
                                    <td>
                                        <span class="role-badge role-<?php echo strtolower($u['role']); ?>">
                                            <?php echo ucfirst($u['role']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?php echo $u['status'] === 'suspended' ? 'suspended' : 'active'; ?>">
                                            <?php echo ucfirst($u['status'] ?? 'active'); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($u['created_at'])); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="user_detail.php?id=<?php echo $u['id']; ?>" class="btn-icon btn-view" title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            
                                            <!-- Action Form wrapper so we don't break HTML layout -->
                                            <form action="action.php" method="POST" class="inline-form">
                                                <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                                <input type="hidden" name="redirect" value="users">
                                                
                                                <?php if ($u['status'] === 'suspended'): ?>
                                                    <input type="hidden" name="admin_action" value="activate_user">
                                                    <button type="submit" class="btn-icon btn-activate" title="Activate User">
                                                        <i class="fas fa-check-circle"></i>
                                                    </button>
                                                <?php else: ?>
                                                    <input type="hidden" name="admin_action" value="suspend_user">
                                                    <button type="submit" class="btn-icon btn-suspend suspend-btn" title="Suspend User">
                                                        <i class="fas fa-ban"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </form>

                                            <form action="action.php" method="POST" class="inline-form form-delete">
                                                <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                                <input type="hidden" name="redirect" value="users">
                                                <input type="hidden" name="admin_action" value="delete_user">
                                                <button type="button" class="btn-icon btn-delete delete-btn" title="Delete User">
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

    <script src="js/users.js"></script>
    <script src="../shared/search-client.js"></script>
    <script>
    // ── Python Search Engine — Admin Users page ─────────────────────────
    // Adds live row-level filtering on top of the server-side GET search.
    // When the user types, the Python engine scores rows in real time.
    // The GET form submission still works normally for page reloads.
    (function () {
        const inp = document.querySelector('input[name="search"]');
        const roleSelect = document.getElementById('role-filter');
        if (!inp) return;

        // Give the input an id so SearchClient can find it
        inp.id = 'adminUserSearch';

        // Read the current role filter to pass to the engine
        function getRole() {
            return roleSelect ? roleSelect.value : 'all';
        }

        SearchClient.connect('adminUserSearch', null, {
            type:    '', // resolved dynamically per search call
            debounce: 320,
            onResults: function (results, total, query) {
                const rows = document.querySelectorAll('tbody tr');
                if (!query) {
                    rows.forEach(r => r.style.display = '');
                    document.querySelector('.user-count') &&
                        (document.querySelector('.user-count').textContent = rows.length + ' users found');
                    return;
                }
                // Match by doc_id against the first column (#ID)
                const hitIds = new Set(results.map(r => String(r.doc_id)));
                let shown = 0;
                rows.forEach(row => {
                    const idCell = row.querySelector('td');
                    const cellId = idCell ? idCell.textContent.replace('#', '').trim() : '';
                    const show = hitIds.has(cellId);
                    row.style.display = show ? '' : 'none';
                    if (show) shown++;
                });
                const countEl = document.querySelector('.user-count');
                if (countEl) countEl.textContent = shown + ' users found';
            },
            onError: function () {
                // Engine unavailable — let GET form handle it
            },
        });

        // When the role dropdown changes, trigger a new search
        if (roleSelect) {
            roleSelect.addEventListener('change', function () {
                inp.dispatchEvent(new Event('input'));
            });
        }
    })();
    </script>
    <script src="../shared/magic.js"></script></body>
</html>
