<?php
session_start();

// Redirect if not admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../public/login.php");
    exit();
}

require_once('../../../config/database.php');
require_once('../../../controller/admin_traitement.php');

$userId = (int)($_GET['id'] ?? 0);
if (!$userId) {
    header("Location: users.php");
    exit();
}

$user = admin_getUserById($cnx, $userId);
if (empty($user)) {
    header("Location: users.php?error=not_found");
    exit();
}

$page_title = "User Details: " . $user['name'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?> - Admin NextGen</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/shared.css">
    <link rel="stylesheet" href="../shared/magic.css">
    <style>
        .detail-card {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05);
            padding: 30px;
            margin-bottom: 24px;
        }
        .profile-header {
            display: flex;
            align-items: center;
            gap: 24px;
            margin-bottom: 30px;
            padding-bottom: 24px;
            border-bottom: 1px solid #f1f5f9;
        }
        .profile-avatar {
            width: 100px;
            height: 100px;
            border-radius: 20px;
            background: linear-gradient(135deg, #6366f1, #a855f7);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2.5rem;
            font-weight: 800;
            box-shadow: 0 8px 16px rgba(99, 102, 241, 0.2);
        }
        .profile-info h1 {
            font-size: 1.8rem;
            font-weight: 800;
            margin: 0 0 8px;
            color: #1e293b;
        }
        .profile-info .role-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 99px;
            font-size: 0.8rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .role-student { background: rgba(16, 185, 129, 0.1); color: #10b981; }
        .role-company { background: rgba(59, 130, 246, 0.1); color: #3b82f6; }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 24px;
        }
        .info-item {
            display: flex;
            flex-direction: column;
        }
        .info-label {
            font-size: 0.75rem;
            color: #94a3b8;
            font-weight: 700;
            text-transform: uppercase;
            margin-bottom: 4px;
        }
        .info-value {
            font-size: 1rem;
            color: #334155;
            font-weight: 500;
        }
        .status-active { color: #10b981; }
        .status-suspended { color: #ef4444; }

        .section-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .section-title i { color: #6366f1; }

        .stat-box {
            background: #f8fafc;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
        }
        .stat-value {
            font-size: 1.5rem;
            font-weight: 800;
            color: #1e293b;
            margin-bottom: 4px;
        }
        .stat-label {
            font-size: 0.75rem;
            color: #64748b;
            font-weight: 600;
            text-transform: uppercase;
        }

        .action-bar {
            display: flex;
            gap: 12px;
            margin-top: 30px;
            padding-top: 24px;
            border-top: 1px solid #f1f5f9;
        }
        .btn {
            padding: 10px 20px;
            border-radius: 10px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            transition: all 0.2s;
            border: none;
            cursor: pointer;
        }
        .btn-secondary { background: #f1f5f9; color: #64748b; }
        .btn-danger { background: #fee2e2; color: #ef4444; }
        .btn-success { background: #dcfce7; color: #10b981; }
        .btn:hover { transform: translateY(-2px); filter: brightness(0.95); }
    </style>
</head>
<body>
    <?php include('components/sidebar.php'); ?>
    
    <div class="main-content">
        <?php include('components/navbar.php'); ?>
        
        <div class="page-container" style="padding: 30px;">
            <div class="breadcrumb mb-4">
                <a href="users.php" style="color: #6366f1; text-decoration: none; font-weight: 600;">
                    <i class="bi bi-arrow-left"></i> Back to Users
                </a>
            </div>

            <div class="detail-card">
                <div class="profile-header">
                    <div class="profile-avatar">
                        <?= strtoupper(substr($user['name'], 0, 1)) ?>
                    </div>
                    <div class="profile-info">
                        <h1><?= htmlspecialchars($user['name']) ?></h1>
                        <span class="role-badge role-<?= strtolower($user['role']) ?>">
                            <?= ucfirst($user['role']) ?>
                        </span>
                        <div style="margin-top: 10px; font-size: 0.9rem; color: #64748b;">
                            <i class="bi bi-envelope me-1"></i> <?= htmlspecialchars($user['email']) ?>
                        </div>
                    </div>
                    <div style="margin-left: auto;">
                        <span class="status-badge status-<?= $user['status'] === 'suspended' ? 'suspended' : 'active' ?>" style="font-size: 1rem; padding: 6px 16px; border-radius: 99px;">
                            <i class="bi bi-circle-fill me-1" style="font-size: 0.6rem;"></i>
                            <?= ucfirst($user['status'] ?? 'active') ?>
                        </span>
                    </div>
                </div>

                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">User ID</span>
                        <span class="info-value">#<?= $user['id'] ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Joined Date</span>
                        <span class="info-value"><?= date('F d, Y', strtotime($user['created_at'])) ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Last Login</span>
                        <span class="info-value"><?= isset($user['last_login']) && $user['last_login'] ? date('M d, H:i', strtotime($user['last_login'])) : 'Never' ?></span>
                    </div>
                    <?php if ($user['role'] === 'student'): ?>
                    <div class="info-item">
                        <span class="info-label">XP Points</span>
                        <span class="info-value"><?= number_format($user['xp'] ?? 0) ?> XP</span>
                    </div>
                    <?php elseif ($user['role'] === 'company'): ?>
                    <div class="info-item">
                        <span class="info-label">Verification</span>
                        <span class="info-value <?= $user['is_verified'] ? 'status-active' : 'status-suspended' ?>">
                            <?= $user['is_verified'] ? 'Verified ✅' : 'Unverified ⏳' ?>
                        </span>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="action-bar">
                    <form action="action.php" method="POST" style="margin:0">
                        <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                        <input type="hidden" name="redirect" value="user_detail.php?id=<?= $user['id'] ?>">
                        <?php if ($user['status'] === 'suspended'): ?>
                            <input type="hidden" name="admin_action" value="activate_user">
                            <button type="submit" class="btn btn-success"><i class="bi bi-check-circle"></i> Activate User</button>
                        <?php else: ?>
                            <input type="hidden" name="admin_action" value="suspend_user">
                            <button type="submit" class="btn btn-danger"><i class="bi bi-ban"></i> Suspend User</button>
                        <?php endif; ?>
                    </form>
                    
                    <?php if ($user['role'] === 'company' && isset($user['company_id']) && !$user['is_verified']): ?>
                    <form action="action.php" method="POST" style="margin:0">
                        <input type="hidden" name="admin_action" value="verify_company">
                        <input type="hidden" name="company_id" value="<?= $user['company_id'] ?>">
                        <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                        <input type="hidden" name="redirect" value="user_detail.php?id=<?= $user['id'] ?>">
                        <button type="submit" class="btn btn-success"><i class="bi bi-patch-check"></i> Verify Company</button>
                    </form>
                    <?php endif; ?>

                    <form action="action.php" method="POST" style="margin:0" onsubmit="return confirm('Permanently delete this user?')">
                        <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                        <input type="hidden" name="admin_action" value="delete_user">
                        <input type="hidden" name="redirect" value="users">
                        <button type="submit" class="btn btn-danger" style="background:#fff1f1;"><i class="bi bi-trash"></i> Delete Account</button>
                    </form>

                    <a href="user_edit.php?id=<?= $user['id'] ?>" class="btn btn-secondary" style="margin-left: auto; background: #6366f1; color: #fff;">
                        <i class="bi bi-pencil-square"></i> Edit Information
                    </a>
                </div>
            </div>

            <?php if ($user['role'] === 'student'): ?>
            <div class="row">
                <div class="col-md-8">
                    <div class="detail-card">
                        <h3 class="section-title"><i class="bi bi-person-badge"></i> Academic Profile</h3>
                        <div class="info-grid">
                            <div class="info-item">
                                <span class="info-label">Full Name</span>
                                <span class="info-value"><?= htmlspecialchars($user['name']) ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Specialization</span>
                                <span class="info-value"><?= htmlspecialchars($user['specialty'] ?? 'Not specified') ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Location</span>
                                <span class="info-value"><?= htmlspecialchars($user['location'] ?? 'Not specified') ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Bio</span>
                                <span class="info-value" style="font-size: 0.9rem;"><?= nl2br(htmlspecialchars($user['bio'] ?? 'No bio provided.')) ?></span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="detail-card">
                        <h3 class="section-title"><i class="bi bi-lightning-charge"></i> Stats</h3>
                        <div class="row g-3">
                            <div class="col-6">
                                <div class="stat-box">
                                    <div class="stat-value"><?= $user['xp'] ?? 0 ?></div>
                                    <div class="stat-label">Total XP</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="stat-box">
                                    <div class="stat-value"><?= ucfirst($user['rank'] ?? 'Bronze') ?></div>
                                    <div class="stat-label">Rank</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php elseif ($user['role'] === 'company'): ?>
            <div class="row">
                <div class="col-md-8">
                    <div class="detail-card">
                        <h3 class="section-title"><i class="bi bi-building"></i> Company Profile</h3>
                        <div class="info-grid">
                            <div class="info-item">
                                <span class="info-label">Company Name</span>
                                <span class="info-value"><?= htmlspecialchars($user['company_name'] ?? 'Not specified') ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Website</span>
                                <span class="info-value">
                                    <?php if($user['website']): ?>
                                        <a href="<?= htmlspecialchars($user['website']) ?>" target="_blank" style="color: #6366f1;"><?= htmlspecialchars($user['website']) ?></a>
                                    <?php else: ?>
                                        Not specified
                                    <?php endif; ?>
                                </span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Industry</span>
                                <span class="info-value"><?= htmlspecialchars($user['sector'] ?? 'Not specified') ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Description</span>
                                <span class="info-value" style="font-size: 0.9rem;"><?= nl2br(htmlspecialchars($user['description'] ?? 'No description.')) ?></span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="detail-card">
                        <h3 class="section-title"><i class="bi bi-star"></i> Performance</h3>
                        <div class="row g-3">
                            <div class="col-6">
                                <div class="stat-box">
                                    <div class="stat-value"><?= number_format($user['rating'] ?? 0, 1) ?> <i class="bi bi-star-fill text-warning" style="font-size: 1.1rem;"></i></div>
                                    <div class="stat-label">Rating</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="stat-box">
                                    <div class="stat-value"><?= ucfirst($user['rank'] ?? 'Bronze') ?></div>
                                    <div class="stat-label">Rank</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="../shared/magic.js"></script>
</body>
</html>
