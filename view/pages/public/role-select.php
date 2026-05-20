<?php
session_start();

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    switch ($_SESSION['user_role'] ?? '') {
        case 'admin': header("Location: ../admin/dashboard.php"); break;
        case 'company': header("Location: ../company/dashboard.php"); break;
        default: header("Location: ../student/dashboard.php"); break;
    }
    exit();
}

$action = $_GET['action'] ?? 'login'; // 'login' or 'register'
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome | NextGen</title>
    <meta name="description" content="NextGen — Join as a Student or Company to access internships, offers, and career opportunities.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/auth.css?v=2">
    <link rel="stylesheet" href="../shared/magic.css">
</head>
<body>
    <div class="bg-mesh">
        <div class="mesh-ball ball-1"></div>
        <div class="mesh-ball ball-2"></div>
        <div class="mesh-ball ball-3"></div>
    </div>

    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <div class="logo-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="width:28px; color:#030712">
                        <path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/>
                    </svg>
                </div>
                <h1>Welcome to NextGen</h1>
                <p>Who are you joining as?</p>
            </div>

            <div class="role-cards-large" id="roleCardsLarge">
                <div class="role-card-large" data-role="student" id="card-student">
                    <span class="role-icon"><i class="bi bi-mortarboard-fill"></i></span>
                    <span class="role-name">Student</span>
                    <span class="role-desc">Find internships & build your career</span>
                    <span class="role-check"><i class="bi bi-check-circle-fill"></i></span>
                </div>
                <div class="role-card-large" data-role="company" id="card-company">
                    <span class="role-icon"><i class="bi bi-building-fill"></i></span>
                    <span class="role-name">Company</span>
                    <span class="role-desc">Post offers & discover top talent</span>
                    <span class="role-check"><i class="bi bi-check-circle-fill"></i></span>
                </div>
            </div>

            <button type="button" class="btn-auth" id="continueBtn" disabled>
                Continue
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="width:20px"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
            </button>

            <div class="auth-footer">
                <?php if ($action === 'register'): ?>
                    Already have an account? <a href="role-select.php?action=login">Sign in</a>
                <?php else: ?>
                    Don't have an account? <a href="role-select.php?action=register">Create one</a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <script src="js/auth.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const cards = document.querySelectorAll('.role-card-large');
        const continueBtn = document.getElementById('continueBtn');
        const action = '<?= htmlspecialchars($action) ?>';
        let selectedRole = null;

        cards.forEach(card => {
            card.addEventListener('click', () => {
                // Deselect all
                cards.forEach(c => c.classList.remove('selected'));
                // Select clicked
                card.classList.add('selected');
                selectedRole = card.dataset.role;
                // Enable button
                continueBtn.disabled = false;
            });
        });

        continueBtn.addEventListener('click', () => {
            if (!selectedRole) return;
            const target = action === 'register' ? 'register.php' : 'login.php';
            window.location.href = target + '?role=' + selectedRole;
        });
    });
    </script>
    <script src="../shared/magic.js"></script>
</body>
</html>
