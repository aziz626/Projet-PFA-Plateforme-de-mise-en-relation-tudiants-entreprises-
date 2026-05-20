<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'company') {
    header("Location: ../public/login.php"); exit();
}
require_once __DIR__ . "/../../../config/database.php";
require_once __DIR__ . "/../../../config/ai_config.php";
require_once __DIR__ . "/../../../controller/traitement.php";
require_once __DIR__ . "/../../../controller/company_traitement.php";
require_once __DIR__ . "/../../../controller/ai_recommendation.php";

$userId    = $_SESSION['user_id'];
$company   = getCompanyDetails($cnx, $userId);
$companyId = $company['company_id'];

// Récupère les offres ouvertes de cette entreprise
$myOffers = getCompanyOffers($cnx, $companyId);
$openOffers = array_filter($myOffers, fn($o) => $o['status'] === 'open');

// Si une offre est sélectionnée
$selectedOfferId = isset($_GET['offer_id']) ? (int)$_GET['offer_id'] : null;
$aiStudents = [];
if ($selectedOfferId) {
    $aiStudents = getAIRecommendedStudentsForOffer($cnx, $selectedOfferId);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <script>(function(){var t=localStorage.getItem('nextgen_theme')||'original';document.documentElement.setAttribute('data-theme',t);})();</script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NextGen Entreprise — Étudiants par IA</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../student/css/dashboard.css">
    <link rel="stylesheet" href="../student/css/modern-navbar.css">
    <link rel="stylesheet" href="../shared/magic.css">
    <style>
        .hero-section {
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.1), rgba(6, 182, 212, 0.1));
            border-radius: 16px;
            padding: 2.5rem 2rem;
            margin-bottom: 2rem;
            border: 1px solid rgba(16, 185, 129, 0.2);
            text-align: center;
        }
        .ai-icon {
            font-size: 3rem;
            background: -webkit-linear-gradient(135deg, #10b981, #06b6d4);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 1rem;
            display: inline-block;
        }
        .student-card {
            background: var(--surface, #fff);
            border-radius: 16px;
            border: 1px solid var(--border-color, #e2e8f0);
            height: 100%;
            display: flex;
            flex-direction: column;
            transition: transform 0.2s, box-shadow 0.2s;
            overflow: hidden;
        }
        .student-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.05);
        }
        .student-header {
            padding: 1.5rem 1.5rem 0;
            display: flex;
            gap: 1rem;
            align-items: center;
            margin-bottom: 1rem;
        }
        .student-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, #10b981, #06b6d4);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            font-weight: 700;
        }
        .student-info h3 {
            margin: 0 0 0.25rem 0;
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--text-color, #1e293b);
        }
        .student-info p {
            margin: 0;
            font-size: 0.9rem;
            color: var(--text-muted, #64748b);
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }
        .score-badge-wrap {
            position: absolute;
            top: 1.5rem;
            right: 1.5rem;
        }
        .score-badge {
            font-weight: 700;
            padding: 0.4rem 0.75rem;
            border-radius: 20px;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }
        .student-body {
            padding: 0 1.5rem 1.5rem;
            flex-grow: 1;
        }
        .ai-reason {
            background: rgba(16, 185, 129, 0.05);
            border-left: 3px solid #10b981;
            padding: 0.75rem 1rem;
            border-radius: 0 8px 8px 0;
            font-size: 0.85rem;
            color: var(--text-color, #334155);
            margin-bottom: 1.25rem;
            font-style: italic;
        }
        .tags-container {
            display: flex;
            flex-wrap: wrap;
            gap: 0.4rem;
        }
        .student-footer {
            padding: 1rem 1.5rem;
            border-top: 1px solid var(--border-color, #f1f5f9);
            display: flex;
            gap: 0.75rem;
            background: var(--surface-alt, #f8fafc);
        }
        .btn-invite {
            flex-grow: 1;
            background: #10b981;
            color: white;
            border: none;
            padding: 0.6rem;
            border-radius: 8px;
            font-weight: 600;
            transition: background 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        .btn-invite:hover { background: #059669; }
        .btn-profile {
            padding: 0.6rem;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            background: white;
            color: #475569;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .btn-profile:hover { background: #f1f5f9; color: #1e293b; }
        
        .selector-card {
            background: var(--surface, #fff);
            border-radius: 12px;
            border: 1px solid var(--border-color, #e2e8f0);
            padding: 1.5rem;
            margin-bottom: 2rem;
            display: flex;
            align-items: flex-end;
            gap: 1rem;
        }
    </style>
</head>
<body>

<?php require_once "components/navbar.php"; ?>

<main class="main-content" style="max-width: 1200px; margin: 0 auto; padding: 2rem 1rem;">
    
    <div class="hero-section">
        <i class="bi bi-robot ai-icon"></i>
        <h1 class="fw-bold mb-3" style="font-family: 'Sora', sans-serif;">Sourcing par IA</h1>
        <p class="text-muted mb-0" style="max-width: 600px; margin: 0 auto;">
            Sélectionnez l'une de vos offres ouvertes. Notre assistant IA parcourra tous les profils étudiants pour vous recommander les candidats les plus compatibles avec vos exigences.
        </p>
    </div>

    <!-- Offres selector -->
    <div class="selector-card">
        <div class="flex-grow-1">
            <label for="offerSelect" class="form-label fw-bold">Sélectionnez une offre à analyser :</label>
            <select class="form-select" id="offerSelect" style="border-radius: 8px; border-color: #cbd5e1; padding: 0.6rem 1rem;">
                <option value="">-- Choisir une offre ouverte --</option>
                <?php foreach($openOffers as $o): ?>
                    <option value="<?= $o['id'] ?>" <?= ($selectedOfferId === (int)$o['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($o['title']) ?> (<?= htmlspecialchars($o['location']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <button type="button" class="btn btn-primary px-4" style="background: #0f172a; border-color: #0f172a; border-radius: 8px; padding: 0.6rem 1rem;" onclick="analyzeOffer()">
                <i class="bi bi-magic me-2"></i> Analyser
            </button>
        </div>
    </div>

    <?php if ($selectedOfferId): ?>
        <h3 class="mb-4" style="font-family: 'Sora', sans-serif; font-size: 1.5rem;">
            Étudiants recommandés pour : 
            <?php 
                $selectedOfferTitle = "l'offre";
                foreach($openOffers as $o) { if ((int)$o['id'] === $selectedOfferId) $selectedOfferTitle = $o['title']; }
                echo '<span class="text-primary">'.htmlspecialchars($selectedOfferTitle).'</span>';
            ?>
        </h3>

        <?php if (empty($aiStudents)): ?>
            <div class="alert alert-warning d-flex align-items-center" role="alert" style="border-radius: 12px;">
                <i class="bi bi-exclamation-triangle-fill fs-4 me-3"></i>
                <div>
                    <strong>Aucune correspondance trouvée par l'IA.</strong><br>
                    Il se peut qu'aucun étudiant ne remplisse les critères spécifiques de cette offre actuellement.
                </div>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($aiStudents as $student): 
                    $score = $student['score'] ?? 0;
                    $badgeClass = $score >= 80 ? 'bg-success text-white' : ($score >= 60 ? 'bg-warning text-dark' : 'bg-secondary text-white');
                    $initials = strtoupper(substr($student['name'], 0, 2));
                ?>
                <div class="col-md-6 col-lg-4">
                    <div class="student-card position-relative">
                        <div class="score-badge-wrap">
                            <div class="score-badge <?= $badgeClass ?>">
                                <i class="bi bi-bullseye"></i> <?= $score ?>%
                            </div>
                        </div>
                        <div class="student-header">
                            <div class="student-avatar"><?= $initials ?></div>
                            <div class="student-info">
                                <h3><?= htmlspecialchars($student['name']) ?></h3>
                                <p><i class="bi bi-mortarboard"></i> <?= htmlspecialchars($student['level'] ?? 'Niveau non défini') ?></p>
                            </div>
                        </div>
                        <div class="student-body">
                            <p class="text-muted mb-3" style="font-size: 0.9rem;">
                                <i class="bi bi-book text-primary"></i> <?= htmlspecialchars($student['specialty'] ?? 'Spécialité non définie') ?><br>
                                <i class="bi bi-building text-primary"></i> <?= htmlspecialchars($student['university'] ?? 'Université non définie') ?>
                            </p>
                            
                            <div class="ai-reason">
                                <i class="bi bi-stars" style="color: #10b981;"></i> <?= htmlspecialchars($student['reason']) ?>
                            </div>
                            
                            <div class="tags-container">
                                <?php 
                                    $skills = array_map('trim', explode(',', $student['skills'] ?? ''));
                                    foreach(array_slice($skills, 0, 4) as $skill): 
                                        if(empty($skill)) continue;
                                ?>
                                    <span class="badge bg-light text-dark border"><?= htmlspecialchars($skill) ?></span>
                                <?php endforeach; ?>
                                <?php if(count($skills) > 4): ?>
                                    <span class="badge bg-light text-muted border">+<?= count($skills) - 4 ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="student-footer">
                            <a href="student_profile.php?id=<?= $student['id'] ?>" class="btn-profile" title="Voir le profil">
                                <i class="bi bi-person"></i>
                            </a>
                            <form method="POST" action="../../../controller/action.php" class="w-100 m-0">
                                <input type="hidden" name="action" value="invite_student_ai">
                                <input type="hidden" name="offer_id" value="<?= $selectedOfferId ?>">
                                <input type="hidden" name="student_id" value="<?= $student['id'] ?>">
                                <button type="submit" class="btn-invite w-100">
                                    <i class="bi bi-envelope-plus"></i> Inviter à postuler
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>

</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="../student/js/modern-navbar.js"></script>
<script>
function analyzeOffer() {
    const offerId = document.getElementById('offerSelect').value;
    if (offerId) {
        window.location.href = '?offer_id=' + offerId;
    }
}
</script>
<script src="../shared/magic.js"></script>
</body>
</html>
