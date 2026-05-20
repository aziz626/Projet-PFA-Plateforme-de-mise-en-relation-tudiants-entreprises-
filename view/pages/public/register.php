<?php
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../controller/traitement.php';

session_start();

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    redirectByUserRole($_SESSION['user_role']);
}

// Pre-select role from URL
$selectedRole = strtolower($_GET['role'] ?? 'student');
if (!in_array($selectedRole, ['student', 'company'])) $selectedRole = 'student';

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['signup'])) {
    // Check if email already exists
    $req = $cnx->prepare("SELECT id FROM users WHERE email = :email");
    $req->execute([':email' => $_POST['email']]);
    if ($req->fetch()) {
        $error = "Email already exists.";
    } else {
        $success = AddUser($cnx, $_POST);
        if ($success) {
            // Auto login
            $user = ConnectUser($cnx, $_POST);
            if ($user) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role'] = $user['role'];

                redirectByUserRole($user['role']);
            }
        } else {
            $error = "Registration failed. Please try again.";
        }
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
    <title>Sign Up | NextGen</title>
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
            flex: 1.2;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            background: var(--bg);
            overflow-y: auto;
        }
        .auth-form-box {
            width: 100%;
            max-width: 500px;
            margin: auto 0;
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
            <h1>Join NextGen Platform</h1>
            <p style="color: var(--text-muted); font-size: 1.2rem; max-width: 400px; line-height: 1.6;">
                Créez un compte gratuitement et rejoignez la plus grande communauté d'étudiants et d'entreprises en Tunisie.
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
                    <h3>100%</h3>
                    <p>Gratuit</p>
                </div>
            </div>
        </div>

        <!-- Right Form Section -->
        <div class="auth-form-container">
            <div class="auth-form-box card-nextgen" style="background: var(--bg-panel); border: none; padding: 2rem;">
                <div style="margin-bottom: 2rem; text-align: center;">
                    <h2 style="font-size: 2rem; margin-bottom: 0.5rem;">Start Your Journey</h2>
                    <p class="text-muted">Create an account to explore opportunities</p>
                </div>

                <?php if ($error): ?>
                    <div class="error-msg"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <form action="register.php" method="POST" id="register-form">
                    <div style="margin-bottom: 1.5rem;">
                        <label class="form-label">I am a...</label>
                        <div class="role-cards">
                            <label class="role-card">
                                <input type="radio" name="role" value="student" <?= $selectedRole === 'student' ? 'checked' : '' ?> onchange="toggleRoleFields('student')">
                                <div class="role-card-ui">
                                    <i class="bi bi-person-workspace"></i>
                                    <span style="font-weight: 600;">Student</span>
                                </div>
                            </label>
                            <label class="role-card">
                                <input type="radio" name="role" value="company" <?= $selectedRole === 'company' ? 'checked' : '' ?> onchange="toggleRoleFields('company')">
                                <div class="role-card-ui">
                                    <i class="bi bi-building"></i>
                                    <span style="font-weight: 600;">Company</span>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div style="margin-bottom: 1.5rem;">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="user_name" class="form-control" placeholder="Ahmed Ben Ali" required>
                    </div>

                    <!-- ============ STUDENT-ONLY FIELDS ============ -->
                    <div id="student-fields" style="display: <?= $selectedRole === 'student' ? 'block' : 'none' ?>;">
                        <div style="margin-bottom: 1.5rem;">
                            <label class="form-label">University / Institution</label>
                            <input type="text" name="university" id="university" class="form-control" placeholder="ESPRIT, ISET Tunis, FST...">
                        </div>

                        <div style="margin-bottom: 1.5rem;">
                            <label class="form-label">Licence / Field of Study</label>
                            <select name="field_of_study" id="field_of_study" class="form-select">
                                <option value="" disabled selected>— Select your field —</option>
                                <option value="Informatique / Développement web">Informatique / Développement web</option>
                                <option value="Réseaux & Systèmes">Réseaux & Systèmes</option>
                                <option value="Génie logiciel">Génie logiciel</option>
                                <option value="Intelligence artificielle">Intelligence artificielle</option>
                                <option value="Gestion / Finance">Gestion / Finance</option>
                                <option value="Marketing / Commerce">Marketing / Commerce</option>
                                <option value="Droit / Sciences politiques">Droit / Sciences politiques</option>
                                <option value="Médecine / Pharmacie">Médecine / Pharmacie</option>
                                <option value="Architecture / Design">Architecture / Design</option>
                                <option value="Autre">Autre</option>
                            </select>
                        </div>

                        <div style="margin-bottom: 1.5rem;">
                            <label class="form-label">Grade / Academic Year</label>
                            <select name="grade" id="grade" class="form-select">
                                <option value="" disabled selected>— Select your grade —</option>
                                <option value="L1">L1</option>
                                <option value="L2">L2</option>
                                <option value="L3">L3</option>
                                <option value="M1">M1</option>
                                <option value="M2">M2</option>
                                <option value="Doctorat">Doctorat</option>
                                <option value="Ingénieur">Ingénieur</option>
                            </select>
                        </div>
                    </div>

                    <!-- ============ COMPANY-ONLY FIELDS ============ -->
                    <div id="company-fields" style="display: <?= $selectedRole === 'company' ? 'block' : 'none' ?>;">
                        <div style="margin-bottom: 1.5rem;">
                            <label class="form-label">Company Name</label>
                            <input type="text" name="company_name" id="company_name" class="form-control" placeholder="ex: Vermeg, Telnet, Sofrecom...">
                        </div>

                        <div style="margin-bottom: 1.5rem;">
                            <label class="form-label">Speciality / Sector</label>
                            <select name="speciality" id="speciality" class="form-select">
                                <option value="" disabled selected>— Select sector —</option>
                                <option value="Informatique & Technologies">Informatique & Technologies</option>
                                <option value="Finance & Banque">Finance & Banque</option>
                                <option value="Ressources Humaines">Ressources Humaines</option>
                                <option value="Marketing & Communication">Marketing & Communication</option>
                                <option value="Santé & Pharmaceutique">Santé & Pharmaceutique</option>
                                <option value="Industrie & Ingénierie">Industrie & Ingénierie</option>
                                <option value="Audit & Conseil">Audit & Conseil</option>
                                <option value="Éducation & Formation">Éducation & Formation</option>
                                <option value="Logistique & Transport">Logistique & Transport</option>
                                <option value="Autre">Autre</option>
                            </select>
                        </div>

                        <div style="margin-bottom: 1.5rem;">
                            <label class="form-label">Location / City</label>
                            <input type="text" name="location" id="location" class="form-control" placeholder="Tunis, Sfax, Sousse...">
                        </div>
                    </div>

                    <div style="margin-bottom: 1.5rem;">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" class="form-control" placeholder="name@example.com" required>
                    </div>

                    <div style="margin-bottom: 2rem;">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" placeholder="••••••••" required minlength="8">
                    </div>

                    <button type="submit" name="signup" class="btn-primary-nextgen w-100" style="padding: 14px;">
                        Create Account <i class="bi bi-arrow-right"></i>
                    </button>
                </form>

                <div style="margin-top: 2rem; text-align: center; color: var(--text-muted); font-size: 0.9rem;">
                    Already have an account? <a href="login.php?role=<?= htmlspecialchars($selectedRole) ?>" class="text-accent" style="font-weight: 600;">Sign in</a>
                </div>
                <div style="margin-top: 1rem; text-align: center;">
                    <a href="index.php" class="text-muted" style="font-size: 0.85rem;"><i class="bi bi-arrow-left"></i> Back to Home</a>
                </div>
            </div>
        </div>
    </div>
    
    <?php require_once __DIR__ . '/../../../config/flash.php'; ?>
    
    <script>
        function toggleRoleFields(role) {
            const studentFields = document.getElementById('student-fields');
            const companyFields = document.getElementById('company-fields');
            
            if (role === 'student') {
                studentFields.style.display = 'block';
                companyFields.style.display = 'none';
                
                // Add required attribute
                document.getElementById('university').required = true;
                document.getElementById('field_of_study').required = true;
                document.getElementById('grade').required = true;
                
                // Remove required attribute
                document.getElementById('company_name').required = false;
                document.getElementById('speciality').required = false;
            } else {
                studentFields.style.display = 'none';
                companyFields.style.display = 'block';
                
                // Remove required attribute
                document.getElementById('university').required = false;
                document.getElementById('field_of_study').required = false;
                document.getElementById('grade').required = false;
                
                // Add required attribute
                document.getElementById('company_name').required = true;
                document.getElementById('speciality').required = true;
            }
        }
        
        // Initial setup on load based on default checked
        document.addEventListener('DOMContentLoaded', () => {
            const role = document.querySelector('input[name="role"]:checked').value;
            toggleRoleFields(role);
        });
    </script>
</body>
</html>
