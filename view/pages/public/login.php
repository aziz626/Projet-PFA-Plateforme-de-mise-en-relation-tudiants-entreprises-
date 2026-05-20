<?php
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../controller/traitement.php';

session_start();

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    redirectByUserRole($_SESSION['user_role']);
}

// Pre-select role from URL (coming from role-select.php)
$selectedRole = strtolower($_GET['role'] ?? 'student');
if (!in_array($selectedRole, ['student', 'company'])) $selectedRole = 'student';

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $user = ConnectUser($cnx, $_POST);
    
    if (is_array($user)) {
        // Check if the selected role matches the user's role
        // Allow admins to bypass this if they use a specific role or just log in
        if ($user['role'] !== $_POST['role'] && $user['role'] !== 'admin') {
            $error = "No " . htmlspecialchars($_POST['role']) . " account found with this email.";
        } else {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role'] = $user['role'];

            redirectByUserRole($user['role']);
        }
    } else if ($user === "account_blocked") {
        $error = "Your account has been suspended. Please contact support.";
    } else {
        $error = "Invalid email or password.";
    }
}

function redirectByUserRole($role) {
    switch ($role) {
        case 'admin': header("Location: ../admin/dashboard.php"); break;
        case 'company': header("Location: ../company/dashboard.php"); break;
        default: header("Location: ../student/dashboard.php"); break;
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="original">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | NextGen</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="../global.css">
    <script>
        (function(){var t=localStorage.getItem('nextgen_theme')||'original';document.documentElement.setAttribute('data-theme',t);})();
    </script>
    <style>
        .auth-layout {
            display: flex;
            min-height: 100vh;
        }
        .auth-brand {
            flex: 1;
            background: rgba(10, 15, 30, 0.4);
            backdrop-filter: blur(20px);
            border-right: 1px solid var(--border);
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 4rem;
            position: relative;
            overflow: hidden;
        }
        .auth-brand h1 {
            font-size: 3rem;
            margin-bottom: 1rem;
        }
        .auth-stats {
            display: flex;
            gap: 2rem;
            margin-top: 3rem;
        }
        .auth-stat h3 {
            color: var(--accent);
            font-size: 2rem;
            margin-bottom: 0.25rem;
        }
        .auth-stat p {
            color: var(--text-muted);
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .auth-form-container {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            background: var(--bg);
        }
        .auth-form-box {
            width: 100%;
            max-width: 440px;
        }
        .role-cards {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        .role-card {
            flex: 1;
            cursor: pointer;
        }
        .role-card input {
            display: none;
        }
        .role-card-ui {
            padding: 1rem;
            border: 1px solid var(--border);
            border-radius: var(--r-md);
            text-align: center;
            color: var(--text-muted);
            transition: all var(--dur) var(--ease);
            background: rgba(255,255,255,0.02);
        }
        .role-card-ui i {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
            display: block;
        }
        .role-card input:checked + .role-card-ui {
            border-color: var(--accent);
            color: var(--accent);
            background: rgba(0,210,255,0.05);
            box-shadow: 0 0 15px rgba(0,210,255,0.1);
        }
        .error-msg {
            background: rgba(239, 68, 68, 0.1);
            color: var(--red);
            padding: 1rem;
            border-radius: var(--r-md);
            border: 1px solid rgba(239, 68, 68, 0.2);
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
            text-align: center;
        }
        
        @media (max-width: 900px) {
            .auth-layout { flex-direction: column; }
            .auth-brand { display: none; }
            .auth-form-container { padding: 4rem 1rem; }
        }
    </style>
</head>
<body>
    <div class="bg-mesh">
        <div class="mesh-ball ball-1"></div>
        <div class="mesh-ball ball-2"></div>
        <div class="mesh-ball ball-3"></div>
    </div>

    <div class="auth-layout">
        <!-- Left Brand Section -->
        <div class="auth-brand">
            <div class="mb-4">
                <i class="bi bi-lightning-charge-fill text-accent" style="font-size: 3rem;"></i>
            </div>
            <h1>NextGen Platform</h1>
            <p style="color: var(--text-muted); font-size: 1.2rem; max-width: 400px; line-height: 1.6;">
                Connectez-vous pour accéder à votre espace personnalisé. Le meilleur outil pour matcher les talents et les entreprises en Tunisie.
            </p>
            
            <div class="auth-stats">
                <div class="auth-stat">
                    <h3>2400+</h3>
                    <p>Students</p>
                </div>
                <div class="auth-stat">
                    <h3>380+</h3>
                    <p>Companies</p>
                </div>
                <div class="auth-stat">
                    <h3>1100+</h3>
                    <p>Offers</p>
                </div>
            </div>
        </div>

        <!-- Right Form Section -->
        <div class="auth-form-container">
            <div class="auth-form-box card-nextgen" style="background: var(--bg-panel); border: none;">
                <div style="margin-bottom: 2rem; text-align: center;">
                    <h2 style="font-size: 2rem; margin-bottom: 0.5rem;">Welcome Back</h2>
                    <p class="text-muted">Enter your details to access your space</p>
                </div>

                <?php if ($error): ?>
                    <div class="error-msg"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <form action="login.php" method="POST">
                    <div style="margin-bottom: 1.5rem;">
                        <label class="form-label">I am a...</label>
                        <div class="role-cards">
                            <label class="role-card">
                                <input type="radio" name="role" value="student" <?= $selectedRole === 'student' ? 'checked' : '' ?>>
                                <div class="role-card-ui">
                                    <i class="bi bi-person-workspace"></i>
                                    <span style="font-weight: 600;">Student</span>
                                </div>
                            </label>
                            <label class="role-card">
                                <input type="radio" name="role" value="company" <?= $selectedRole === 'company' ? 'checked' : '' ?>>
                                <div class="role-card-ui">
                                    <i class="bi bi-building"></i>
                                    <span style="font-weight: 600;">Company</span>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div style="margin-bottom: 1.5rem;">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" class="form-control" placeholder="name@example.com" required autocomplete="email">
                    </div>

                    <div style="margin-bottom: 2rem;">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" placeholder="••••••••" required autocomplete="current-password">
                    </div>

                    <button type="submit" name="login" class="btn-primary-nextgen w-100" style="padding: 14px;">
                        Sign In <i class="bi bi-arrow-right"></i>
                    </button>
                </form>

                <div style="margin-top: 2rem; text-align: center; color: var(--text-muted); font-size: 0.9rem;">
                    Don't have an account? <a href="register.php?role=<?= htmlspecialchars($selectedRole) ?>" class="text-accent" style="font-weight: 600;">Create one</a>
                </div>
                <div style="margin-top: 1rem; text-align: center;">
                    <a href="index.php" class="text-muted" style="font-size: 0.85rem;"><i class="bi bi-arrow-left"></i> Back to Home</a>
                </div>
            </div>
        </div>
    </div>
    
    <?php require_once __DIR__ . '/../../../config/flash.php'; ?>
</body>
</html>
