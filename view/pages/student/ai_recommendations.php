<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'student') {
    header("Location: ../public/login.php"); exit();
}
require_once __DIR__ . "/../../../config/database.php";
require_once __DIR__ . "/../../../config/ai_config.php";
require_once __DIR__ . "/../../../controller/traitement.php";
require_once __DIR__ . "/../../../controller/ai_recommendation.php";

$userId    = $_SESSION['user_id'];
$student   = getStudentDetails($cnx, $userId);
$studentId = $student['student_id'];

$recommendations = getAIRecommendedOffersForStudent($cnx, $studentId);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <script>(function(){var t=localStorage.getItem('nextgen_theme')||'original';document.documentElement.setAttribute('data-theme',t);})();</script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NextGen — Recommandations IA</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/modern-navbar.css">
    <link rel="stylesheet" href="../shared/magic.css">
    <style>
        .hero-section {
            background: linear-gradient(135deg, rgba(99, 102, 241, 0.1), rgba(168, 85, 247, 0.1));
            border-radius: 16px;
            padding: 2.5rem 2rem;
            margin-bottom: 2rem;
            border: 1px solid rgba(99, 102, 241, 0.2);
            text-align: center;
        }
        .ai-icon {
            font-size: 3rem;
            background: -webkit-linear-gradient(135deg, #6366f1, #a855f7);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 1rem;
            display: inline-block;
        }
        .offer-card {
            background: var(--surface, #fff);
            border-radius: 16px;
            border: 1px solid var(--border-color, #e2e8f0);
            height: 100%;
            display: flex;
            flex-direction: column;
            transition: transform 0.2s, box-shadow 0.2s;
            overflow: hidden;
        }
        .offer-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.05);
        }
        .offer-card-header {
            background: linear-gradient(135deg, #1e3a8a, #3b82f6);
            color: white;
            padding: 1rem 1.25rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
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
        .offer-card-body {
            padding: 1.25rem;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }
        .offer-title {
            font-size: 1.15rem;
            font-weight: 700;
            margin-bottom: 0.25rem;
            color: var(--text-color, #1e293b);
        }
        .company-name {
            font-size: 0.9rem;
            color: var(--text-muted, #64748b);
            margin-bottom: 1rem;
            font-weight: 500;
        }
        .ai-reason {
            background: rgba(99, 102, 241, 0.05);
            border-left: 3px solid #6366f1;
            padding: 0.75rem 1rem;
            border-radius: 0 8px 8px 0;
            font-size: 0.85rem;
            color: var(--text-color, #334155);
            margin-bottom: 1rem;
            font-style: italic;
        }
        .tags-container {
            margin-bottom: 1.25rem;
            display: flex;
            flex-wrap: wrap;
            gap: 0.4rem;
        }
        .offer-card-footer {
            padding: 1rem 1.25rem;
            border-top: 1px solid var(--border-color, #f1f5f9);
            display: flex;
            gap: 0.5rem;
            background: var(--surface-alt, #f8fafc);
        }
        .btn-apply {
            flex-grow: 1;
            background: #3b82f6;
            color: white;
            border: none;
            padding: 0.5rem;
            border-radius: 8px;
            font-weight: 600;
            transition: background 0.2s;
        }
        .btn-apply:hover { background: #2563eb; }
        .btn-view {
            padding: 0.5rem 1rem;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            background: white;
            color: #475569;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.2s;
        }
        .btn-view:hover { background: #f1f5f9; color: #1e293b; }
    </style>
</head>
<body>

<?php require_once "components/navbar.php"; ?>

<main class="main-content" style="max-width: 1200px; margin: 0 auto; padding: 2rem 1rem;">
    
    <div class="hero-section">
        <i class="bi bi-robot ai-icon"></i>
        <h1 class="fw-bold mb-3">Recommandations IA</h1>
        <p class="text-muted mb-0" style="max-width: 600px; margin: 0 auto;">
            Notre assistant IA a analysé votre profil (compétences, niveau, spécialité) et l'a comparé aux offres actuellement ouvertes. Voici les correspondances les plus prometteuses pour vous.
        </p>
    </div>

    <?php if (empty($recommendations)): ?>
        <div class="alert alert-warning d-flex align-items-center" role="alert" style="border-radius: 12px;">
            <i class="bi bi-exclamation-triangle-fill fs-4 me-3"></i>
            <div>
                <strong>L'IA n'a pas pu générer de recommandations pour le moment.</strong><br>
                Assurez-vous que votre profil est complet (compétences, bio, spécialité) pour de meilleurs résultats, ou revenez plus tard quand de nouvelles offres seront publiées.
            </div>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($recommendations as $offer): 
                $score = $offer['score'] ?? 0;
                $badgeClass = $score >= 80 ? 'bg-success text-white' : ($score >= 60 ? 'bg-warning text-dark' : 'bg-secondary text-white');
            ?>
            <div class="col-md-6 col-lg-4">
                <div class="offer-card">
                    <div class="offer-card-header">
                        <span class="badge bg-light text-dark text-uppercase" style="font-size: 0.7rem; letter-spacing: 0.5px;">
                            <?= htmlspecialchars($offer['type']) ?>
                        </span>
                        <div class="score-badge <?= $badgeClass ?>">
                            <i class="bi bi-bullseye"></i> <?= $score ?>% Match
                        </div>
                    </div>
                    <div class="offer-card-body">
                        <div class="offer-title"><?= htmlspecialchars($offer['title']) ?></div>
                        <div class="company-name"><i class="bi bi-building me-1"></i> <?= htmlspecialchars($offer['company_name']) ?></div>
                        
                        <div class="ai-reason">
                            <i class="bi bi-stars" style="color: #6366f1;"></i> <?= htmlspecialchars($offer['reason']) ?>
                        </div>
                        
                        <div class="mt-auto">
                            <div class="d-flex text-muted small mb-2 gap-3">
                                <span><i class="bi bi-geo-alt me-1"></i> <?= htmlspecialchars($offer['location']) ?></span>
                                <span><i class="bi bi-mortarboard me-1"></i> <?= htmlspecialchars($offer['required_level']) ?></span>
                            </div>
                            <div class="tags-container">
                                <?php 
                                    $skills = array_map('trim', explode(',', $offer['skills']));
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
                    </div>
                    <div class="offer-card-footer">
                        <a href="offer_detail.php?offer_id=<?= $offer['id'] ?>" class="btn-view text-center">Voir détails</a>
                        <form method="POST" action="../../../controller/action.php" class="w-100 m-0">
                            <input type="hidden" name="action" value="apply">
                            <input type="hidden" name="offer_id" value="<?= $offer['id'] ?>">
                            <input type="hidden" name="redirect" value="../view/pages/student/ai_recommendations.php">
                            <!-- On passe une lettre de motiv par défaut, l'étudiant peut utiliser la modal sur d'autres pages pour un message custom -->
                            <input type="hidden" name="proposal" value="Je postule suite à une recommandation IA car mon profil correspond à vos attentes.">
                            <button type="submit" class="btn-apply w-100">Postuler</button>
                        </form>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="js/modern-navbar.js"></script>
<script src="../shared/magic.js"></script>
</body>
</html>
