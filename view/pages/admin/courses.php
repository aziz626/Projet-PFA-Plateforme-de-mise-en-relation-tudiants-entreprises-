<?php
session_start();

// TEMPORARY BYPASS FOR TESTING
$_SESSION['user_role'] = 'admin';
$_SESSION['user_name'] = 'Admin';
$_SESSION['user_id'] = 1;

require_once('../../../config/database.php');
require_once('../../../controller/admin_traitement.php');

$page_title = "Courses Management";

$status_filter = $_GET['status'] ?? 'all';
$courses = admin_getAllCourses($cnx, $status_filter);

$pendingCount = 0;
foreach(admin_getAllCourses($cnx, 'all') as $c) {
    if ($c['status'] === 'pending') $pendingCount++;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?> - Admin NextGen</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="css/courses.css">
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
                <span class="user-count"><?= count($courses) ?> courses found</span>
            </div>
            
            <div class="filter-bar">
                <form action="courses.php" method="GET" id="filter-form">
                    <div class="filter-group">
                        <!-- ── Python Search Engine — Admin Courses search bar ── -->
                        <input
                            type="text"
                            id="adminCourseSearch"
                            placeholder="Rechercher un cours…"
                            autocomplete="off"
                            style="padding:8px 14px;border:1px solid #cbd5e1;border-radius:8px;
                                   font-size:14px;outline:none;min-width:220px;"
                        >
                    </div>
                    <div class="filter-group">
                        <select name="status" id="status-filter">
                            <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>Pending Review <?= $pendingCount > 0 ? "($pendingCount)" : "" ?></option>
                            <option value="all" <?= $status_filter === 'all' ? 'selected' : '' ?>>All Statuses</option>
                            <option value="approved" <?= $status_filter === 'approved' ? 'selected' : '' ?>>Approved / Published</option>
                            <option value="rejected" <?= $status_filter === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                        </select>
                        <?php if($pendingCount > 0): ?><span class="pending-count-badge"><?= $pendingCount ?> pending</span><?php endif; ?>
                    </div>
                </form>
            </div>

            <div class="table-card">
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Thumbnail</th>
                                <th>Title</th>
                                <th>Creator</th>
                                <th>Modules</th>
                                <th>Enrolled</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($courses)): ?>
                            <tr>
                                <td colspan="8" class="text-center">No courses found.</td>
                            </tr>
                            <?php else: ?>
                                <?php foreach ($courses as $c): ?>
                                <tr>
                                    <td>
                                        <img src="/prjpfa/uploads/courses/<?= htmlspecialchars($c['thumbnail']) ?>" class="course-thumb" onerror="this.src='https://via.placeholder.com/48x36/e2e8f0/64748b?text=N'">
                                    </td>
                                    <td style="font-weight:600; color:#0f172a; max-width: 200px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="<?= htmlspecialchars($c['title']) ?>">
                                        <?= htmlspecialchars($c['title']) ?>
                                    </td>
                                    <td><?= htmlspecialchars($c['creator_name'] ?? 'Unknown') ?></td>
                                    <td><?= $c['module_count'] ?></td>
                                    <td style="font-weight:600; color:#10b981;"><?= $c['enrolled_count'] ?></td>
                                    <td>
                                        <?php if ($c['status'] === 'pending'): ?>
                                            <span class="status-badge" style="background:#fef3c7;color:#d97706;">⏳ Pending</span>
                                        <?php elseif ($c['status'] === 'approved' || $c['status'] === 'published'): ?>
                                            <span class="status-badge" style="background:#d1fae5;color:#059669;"><i class="bi bi-check-circle-fill" style="color:#22c55e"></i> Approved</span>
                                        <?php else: ?>
                                            <span class="status-badge" style="background:#fee2e2;color:#dc2626;"><i class="bi bi-x-circle-fill" style="color:#ef4444"></i> Rejected</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= date('M d, Y', strtotime($c['created_at'])) ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="course_preview.php?id=<?= $c['id'] ?>" class="btn-icon" style="color: #64748b; background: #f1f5f9; display: inline-flex; align-items: center; justify-content: center; text-decoration: none;" title="Aperçu du cours"><i class="fas fa-eye"></i></a>
                                            <?php if ($c['status'] === 'pending'): ?>
                                                <form action="action.php" method="POST" class="inline-form">
                                                    <input type="hidden" name="admin_action" value="approve_course">
                                                    <input type="hidden" name="course_id" value="<?= $c['id'] ?>">
                                                    <input type="hidden" name="redirect" value="courses">
                                                    <button type="submit" class="btn-icon btn-activate" title="Approuver"><i class="fas fa-check"></i></button>
                                                </form>
                                                <form action="action.php" method="POST" class="inline-form reject-form">
                                                    <input type="hidden" name="admin_action" value="reject_course">
                                                    <input type="hidden" name="course_id" value="<?= $c['id'] ?>">
                                                    <input type="hidden" name="redirect" value="courses">
                                                    <input type="hidden" name="reason" value="Non conforme" class="reason-input">
                                                    <button type="button" class="btn-icon btn-delete reject-btn" title="Refuser"><i class="fas fa-times"></i></button>
                                                </form>
                                            <?php elseif ($c['status'] === 'approved'): ?>
                                                <form action="action.php" method="POST" class="inline-form">
                                                    <input type="hidden" name="admin_action" value="delete_course">
                                                    <input type="hidden" name="course_id" value="<?= $c['id'] ?>">
                                                    <input type="hidden" name="redirect" value="courses">
                                                    <button type="submit" class="btn-icon btn-delete delete-btn" title="Supprimer">
                                                        <i class="fas fa-trash-alt"></i>
                                                    </button>
                                                </form>
                                            <?php elseif ($c['status'] === 'rejected'): ?>
                                                <form action="action.php" method="POST" class="inline-form">
                                                    <input type="hidden" name="admin_action" value="approve_course">
                                                    <input type="hidden" name="course_id" value="<?= $c['id'] ?>">
                                                    <input type="hidden" name="redirect" value="courses">
                                                    <button type="submit" class="btn-icon btn-activate" title="Re-review (Approuver)"><i class="fas fa-check"></i></button>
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

    <!-- Reject Modal -->
    <div id="rejectModal" class="modal">
        <div class="modal-content">
            <h3 id="modalTitle">Refuser le cours</h3>
            <p id="modalMessage">Veuillez indiquer la raison du refus :</p>
            <textarea id="rejectReason" placeholder="Raison du refus..." style="width:100%; height:80px; margin-bottom:15px; padding:10px; border-radius:8px; border:1px solid #cbd5e1;"></textarea>
            <div class="modal-actions">
                <button type="button" class="btn btn-secondary" id="cancelBtn">Annuler</button>
                <button type="button" class="btn btn-danger" id="confirmBtn">Confirmer</button>
            </div>
        </div>
    </div>

    <script src="js/courses.js"></script>
    <script src="../shared/search-client.js"></script>
    <script>
    // ── Python Search Engine — Admin Courses page ─────────────────────────
    // The search input (#adminCourseSearch) queries the Python engine for
    // courses matching title + description + category, then shows/hides rows.
    SearchClient.connect('adminCourseSearch', null, {
        type:     'course',
        debounce: 300,
        onResults: function (results, total, query) {
            const rows = document.querySelectorAll('tbody tr');
            if (!query) {
                rows.forEach(r => r.style.display = '');
                const countEl = document.querySelector('.user-count, .header-actions span');
                if (countEl) countEl.textContent = rows.length + ' courses found';
                return;
            }
            // Engine hit IDs
            const hitIds = new Set(results.map(r => String(r.doc_id)));
            const q = query.toLowerCase();
            let shown = 0;
            rows.forEach(row => {
                // The title column is the 2nd <td>
                const titleCell = row.querySelectorAll('td')[1];
                const title = titleCell ? titleCell.textContent.toLowerCase().trim() : '';
                // Use engine hit when available, otherwise client-side title match
                const show = hitIds.size > 0
                    ? results.some(r => title.includes((r.title || '').toLowerCase().substring(0, 12)))
                    : title.includes(q);
                row.style.display = show ? '' : 'none';
                if (show) shown++;
            });
            const countEl = document.querySelector('.user-count');
            if (countEl) countEl.textContent = shown + ' courses found';
        },
        onError: function () {
            // Engine unavailable — graceful degradation: show all rows
        },
    });
    </script>
    <script src="../shared/magic.js"></script></body>
</html>
