<?php
require_once __DIR__ . "/../../../config/database.php";
require_once __DIR__ . "/../../../controller/traitement.php";

session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'student') {
    header("Location: ../public/login.php");
    exit();
}

$userId = $_SESSION['user_id'];
$student = getStudentDetails($cnx, $userId);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <script>(function(){var t=localStorage.getItem('nextgen_theme')||'original';document.documentElement.setAttribute('data-theme',t);})();</script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings — <?php echo htmlspecialchars($student['name']); ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700;800&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/settings.css">
    <link rel="stylesheet" href="css/premium-effects.css">
    <link rel="stylesheet" href="css/modern-navbar.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../shared/magic.css">
</head>
<body>

<?php require_once "components/navbar.php"; ?>

<main class="main-content">
    <div class="content-wrapper" style="max-width:800px; margin:0 auto;">

        <div class="settings-header" style="margin-bottom:32px;">
            <h1 class="settings-title">Paramètres</h1>
            <p class="settings-desc">Manage your account preferences, theme, and notifications.</p>
        </div>

        <div class="settings-card">
            <h2>Appearance</h2>
            <div class="setting-item">
                <div class="setting-info">
                    <div class="setting-name">Dark Mode</div>
                    <div class="setting-sub">Switch between the light and dark dashboard themes.</div>
                </div>
                <div class="setting-action">
                    <label class="switch">
                        <input type="checkbox" id="settingsThemeToggle">
                        <span class="slider"></span>
                    </label>
                </div>
            </div>
        </div>

        <div class="settings-card">
            <h2>Notifications</h2>
            <div class="setting-item">
                <div class="setting-info">
                    <div class="setting-name">Email Alerts</div>
                    <div class="setting-sub">Receive emails when your applications are updated.</div>
                </div>
                <div class="setting-action">
                    <label class="switch">
                        <input type="checkbox" checked>
                        <span class="slider"></span>
                    </label>
                </div>
            </div>
            <div class="setting-item">
                <div class="setting-info">
                    <div class="setting-name">Marketing Emails</div>
                    <div class="setting-sub">Receive tips, course recommendations, and promotions.</div>
                </div>
                <div class="setting-action">
                    <label class="switch">
                        <input type="checkbox">
                        <span class="slider"></span>
                    </label>
                </div>
            </div>
        </div>

        <div class="settings-card">
            <h2>Account Security</h2>
            <div class="setting-item">
                <div class="setting-info">
                    <div class="setting-name">Password</div>
                    <div class="setting-sub">Change your secure password.</div>
                </div>
                <div class="setting-action">
                    <button class="theme-btn-demo">Update</button>
                </div>
            </div>
            <div class="setting-item">
                <div class="setting-info">
                    <div class="setting-name">Two-Factor Authentication</div>
                    <div class="setting-sub">Add an extra layer of security to your account.</div>
                </div>
                <div class="setting-action">
                    <button class="theme-btn-demo">Enable</button>
                </div>
            </div>
        </div>

        <div class="settings-card">
            <h2>Privacy</h2>
            <div class="setting-item">
                <div class="setting-info">
                    <div class="setting-name">Profile Visibility</div>
                    <div class="setting-sub">Allow companies to discover your profile in searches.</div>
                </div>
                <div class="setting-action">
                    <label class="switch">
                        <input type="checkbox" checked>
                        <span class="slider"></span>
                    </label>
                </div>
            </div>
            <div class="setting-item">
                <div class="setting-info">
                    <div class="setting-name">Show Application History</div>
                    <div class="setting-sub">Display your past applications on your public profile.</div>
                </div>
                <div class="setting-action">
                    <label class="switch">
                        <input type="checkbox">
                        <span class="slider"></span>
                    </label>
                </div>
            </div>
        </div>

        <div class="settings-card">
            <h2>Danger Zone</h2>
            <div class="setting-item">
                <div class="setting-info">
                    <div class="setting-name" style="color:#ef4444;">Delete Account</div>
                    <div class="setting-sub">Permanently delete your account and all associated data. This action cannot be undone.</div>
                </div>
                <div class="setting-action">
                    <button class="theme-btn-demo" style="background:#ef4444;color:#fff;border-color:#ef4444;">Delete</button>
                </div>
            </div>
        </div>

    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="js/dashboard.js"></script>
<script src="js/settings.js"></script>

<div id="footer-placeholder"></div>

<script src="js/student-core.js"></script>
<script src="js/components.js"></script>
<script src="js/modern-navbar.js"></script>

    <script src="../shared/magic.js"></script>
</body>
</html>
