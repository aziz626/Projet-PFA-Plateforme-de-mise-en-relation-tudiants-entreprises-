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

$page_title = "Edit User: " . $user['name'];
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
        .edit-card {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05);
            padding: 30px;
            max-width: 800px;
            margin: 0 auto;
        }
        .form-section {
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid #f1f5f9;
        }
        .form-section:last-child {
            border-bottom: none;
        }
        .section-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            font-size: 0.85rem;
            font-weight: 600;
            color: #64748b;
            margin-bottom: 8px;
            text-transform: uppercase;
        }
        .form-control {
            width: 100%;
            padding: 12px 16px;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            font-size: 1rem;
            transition: all 0.2s;
        }
        .form-control:focus {
            outline: none;
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }
        .btn-save {
            background: #6366f1;
            color: white;
            padding: 14px 28px;
            border-radius: 12px;
            font-weight: 700;
            border: none;
            cursor: pointer;
            width: 100%;
            font-size: 1rem;
            transition: all 0.2s;
        }
        .btn-save:hover {
            background: #4f46e5;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(79, 70, 229, 0.3);
        }
    </style>
</head>
<body>
    <?php include('components/sidebar.php'); ?>
    
    <div class="main-content">
        <?php include('components/navbar.php'); ?>
        
        <div class="page-container" style="padding: 30px;">
            <div class="breadcrumb mb-4" style="max-width: 800px; margin: 0 auto 20px;">
                <a href="user_detail.php?id=<?= $userId ?>" style="color: #64748b; text-decoration: none; font-weight: 600;">
                    <i class="bi bi-arrow-left"></i> Back to Details
                </a>
            </div>

            <div class="edit-card">
                <h2 style="margin-bottom: 30px; font-weight: 800; color: #1e293b;">Edit User Information</h2>
                
                <form action="action.php" method="POST">
                    <input type="hidden" name="admin_action" value="update_user">
                    <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                    <input type="hidden" name="role" value="<?= $user['role'] ?>">
                    <input type="hidden" name="redirect" value="user_detail?id=<?= $user['id'] ?>">

                    <!-- Global Info -->
                    <div class="form-section">
                        <h3 class="section-title"><i class="bi bi-person"></i> Account Information</h3>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Full Name</label>
                                    <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($user['name']) ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Email Address</label>
                                    <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" required>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Role Specific Info -->
                    <?php if ($user['role'] === 'student'): ?>
                    <div class="form-section">
                        <h3 class="section-title"><i class="bi bi-mortarboard"></i> Student Details</h3>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>University / School</label>
                                    <input type="text" name="university" class="form-control" value="<?= htmlspecialchars($user['university'] ?? '') ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Specialty</label>
                                    <input type="text" name="specialty" class="form-control" value="<?= htmlspecialchars($user['specialty'] ?? '') ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>XP Points</label>
                                    <input type="number" name="xp" class="form-control" value="<?= $user['xp'] ?? 0 ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Rank</label>
                                    <select name="rank" class="form-control">
                                        <option value="Bronze" <?= ($user['rank'] ?? '') === 'Bronze' ? 'selected' : '' ?>>Bronze</option>
                                        <option value="Silver" <?= ($user['rank'] ?? '') === 'Silver' ? 'selected' : '' ?>>Silver</option>
                                        <option value="Gold" <?= ($user['rank'] ?? '') === 'Gold' ? 'selected' : '' ?>>Gold</option>
                                        <option value="Platinum" <?= ($user['rank'] ?? '') === 'Platinum' ? 'selected' : '' ?>>Platinum</option>
                                        <option value="Diamond" <?= ($user['rank'] ?? '') === 'Diamond' ? 'selected' : '' ?>>Diamond</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Bio</label>
                            <textarea name="bio" class="form-control" rows="3"><?= htmlspecialchars($user['bio'] ?? '') ?></textarea>
                        </div>
                    </div>
                    <?php elseif ($user['role'] === 'company'): ?>
                    <div class="form-section">
                        <h3 class="section-title"><i class="bi bi-building"></i> Company Details</h3>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Company Name</label>
                                    <input type="text" name="company_name" class="form-control" value="<?= htmlspecialchars($user['company_name'] ?? '') ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Sector / Industry</label>
                                    <input type="text" name="sector" class="form-control" value="<?= htmlspecialchars($user['sector'] ?? '') ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Website</label>
                                    <input type="url" name="website" class="form-control" value="<?= htmlspecialchars($user['website'] ?? '') ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>XP Points</label>
                                    <input type="number" name="xp" class="form-control" value="<?= $user['xp'] ?? 0 ?>">
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Description</label>
                            <textarea name="description" class="form-control" rows="3"><?= htmlspecialchars($user['description'] ?? '') ?></textarea>
                        </div>
                    </div>
                    <?php endif; ?>

                    <button type="submit" class="btn-save">
                        <i class="bi bi-check-lg"></i> Update User Information
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script src="../shared/magic.js"></script>
</body>
</html>
