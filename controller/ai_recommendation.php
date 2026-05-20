<?php
/**
 * BFS Recommendation Controller
 * Remplace l'API externe par un algorithme local basé sur les graphes (Breadth-First Search).
 * Connecte les entités via leurs compétences communes.
 */

require_once __DIR__ . '/../config/database.php';

// Helper: Extraire les compétences sous forme de tableau
function parse_skills(string $skillsStr): array {
    $arr = explode(',', $skillsStr);
    $clean = [];
    foreach ($arr as $s) {
        $val = strtolower(trim($s));
        if ($val !== '') $clean[] = $val;
    }
    return $clean;
}

// Ajoute une connexion (edge) entre deux noeuds
function add_edge_bfs(array &$graph, string $from, string $to, string $reason): void {
    $graph[$from] ??= [];
    $graph[$from][$to] ??= [];
    if (!in_array($reason, $graph[$from][$to], true)) {
        $graph[$from][$to][] = $reason;
    }
}

// ── BFS POUR LES OFFRES ──────────────────────────────────────────

// Construit un graphe d'offres basé sur les compétences communes
function build_offer_graph(array $offersById): array {
    $graph = [];
    $offersBySkill = [];

    // Remplir l'index inversé Skill -> Offers
    foreach ($offersById as $offerId => $offer) {
        $skills = parse_skills($offer['skills'] ?? '');
        foreach ($skills as $skill) {
            $offersBySkill[$skill][] = $offerId;
        }
    }

    // Connecter les offres ayant des compétences communes
    foreach ($offersBySkill as $skill => $offerIds) {
        $uniqueOfferIds = array_values(array_unique($offerIds));
        $count = count($uniqueOfferIds);

        for ($i = 0; $i < $count; $i++) {
            for ($j = $i + 1; $j < $count; $j++) {
                $reason = 'Compétence ' . ucfirst($skill);
                add_edge_bfs($graph, (string)$uniqueOfferIds[$i], (string)$uniqueOfferIds[$j], $reason);
                add_edge_bfs($graph, (string)$uniqueOfferIds[$j], (string)$uniqueOfferIds[$i], $reason);
            }
        }
    }
    return $graph;
}

// Algorithme BFS pour recommandations d'offres
function bfs_recommend_offers(string $startId, array $offersById, array $graph, int $limit): array {
    if (!isset($offersById[$startId])) return [];

    $queue = [[$startId, 0]];
    $visited = [$startId => true];
    $results = [];

    while ($queue !== [] && count($results) < $limit) {
        [$currentId, $distance] = array_shift($queue);
        $neighbors = array_keys($graph[$currentId] ?? []);
        
        // Randomiser un peu pour ne pas toujours avoir exactement les mêmes résultats à distance égale
        shuffle($neighbors);

        foreach ($neighbors as $neighborId) {
            if (isset($visited[$neighborId]) || !isset($offersById[$neighborId])) continue;

            $visited[$neighborId] = true;
            $queue[] = [$neighborId, $distance + 1];

            $offer = $offersById[$neighborId];
            
            // Calcul d'un score basé sur la proximité dans le graphe (distance 1 = 85%, 2 = 70%, etc)
            $score = max(50, 100 - ($distance * 15));
            $offer['score'] = $score;
            
            $reasons = array_slice($graph[$currentId][$neighborId] ?? [], 0, 2);
            $offer['reason'] = "Découvert via BFS : " . implode(', ', $reasons);

            $results[] = $offer;

            if (count($results) >= $limit) break;
        }
    }
    return $results;
}

/**
 * Fonction A : Recommander des offres à un étudiant via Graphe BFS
 */
function getAIRecommendedOffersForStudent(PDO $cnx, int $studentId): array {
    // 1. Récupère le profil étudiant
    $stmt = $cnx->prepare("SELECT s.*, u.name FROM students s JOIN users u ON u.id = s.user_id WHERE s.id = :id");
    $stmt->execute(['id' => $studentId]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$student) return [];

    // 2. Récupère toutes les offres ouvertes
    $stmt = $cnx->query("SELECT o.*, c.company_name, c.sector FROM offers o JOIN companies c ON c.id = o.company_id WHERE o.status = 'open'");
    $allOffers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (empty($allOffers)) return [];

    $offersById = array_column($allOffers, null, 'id');
    
    // 3. Trouver le point de départ (les offres qui partagent des compétences avec l'étudiant)
    $studentSkills = parse_skills($student['skills'] ?? '');
    $startId = null;
    $maxShared = -1;
    $directMatches = []; 

    foreach ($offersById as $oId => $offer) {
        $offerSkills = parse_skills($offer['skills'] ?? '');
        $shared = array_intersect($studentSkills, $offerSkills);
        $countShared = count($shared);
        
        if ($countShared > 0) {
            $offer['score'] = min(100, 70 + ($countShared * 10)); // Match direct = score élevé
            $offer['reason'] = "Match direct : " . implode(', ', $shared);
            $directMatches[] = $offer;
        }

        if ($countShared > $maxShared) {
            $maxShared = $countShared;
            $startId = (string)$oId;
        }
    }

    // 4. Si aucun match direct, prendre une offre au hasard pour initialiser le BFS
    if (!$startId) {
        $keys = array_keys($offersById);
        $startId = (string)$keys[array_rand($keys)];
    }

    // 5. Construire le graphe et faire le BFS
    $graph = build_offer_graph($offersById);
    $bfsMatches = bfs_recommend_offers($startId, $offersById, $graph, 5);

    // 6. Fusionner matchs directs (prioritaires) et recommandations indirectes BFS
    $final = [];
    $seen = [];
    
    usort($directMatches, fn($a, $b) => $b['score'] <=> $a['score']);
    
    foreach ($directMatches as $dm) {
        if (!isset($seen[$dm['id']])) {
            $final[] = $dm;
            $seen[$dm['id']] = true;
        }
    }
    
    foreach ($bfsMatches as $bm) {
        if (!isset($seen[$bm['id']])) {
            $final[] = $bm;
            $seen[$bm['id']] = true;
        }
    }

    return array_slice($final, 0, 6);
}

// ── BFS POUR LES ETUDIANTS ───────────────────────────────────────

function build_student_graph(array $studentsById): array {
    $graph = [];
    $studentsBySkill = [];

    foreach ($studentsById as $sId => $student) {
        $skills = parse_skills($student['skills'] ?? '');
        foreach ($skills as $skill) {
            $studentsBySkill[$skill][] = $sId;
        }
    }

    foreach ($studentsBySkill as $skill => $studentIds) {
        $uniqueStudentIds = array_values(array_unique($studentIds));
        $count = count($uniqueStudentIds);

        for ($i = 0; $i < $count; $i++) {
            for ($j = $i + 1; $j < $count; $j++) {
                $reason = 'Compétence ' . ucfirst($skill);
                add_edge_bfs($graph, (string)$uniqueStudentIds[$i], (string)$uniqueStudentIds[$j], $reason);
                add_edge_bfs($graph, (string)$uniqueStudentIds[$j], (string)$uniqueStudentIds[$i], $reason);
            }
        }
    }
    return $graph;
}

function bfs_recommend_students(string $startId, array $studentsById, array $graph, int $limit): array {
    if (!isset($studentsById[$startId])) return [];

    $queue = [[$startId, 0]];
    $visited = [$startId => true];
    $results = [];

    while ($queue !== [] && count($results) < $limit) {
        [$currentId, $distance] = array_shift($queue);
        $neighbors = array_keys($graph[$currentId] ?? []);
        shuffle($neighbors);

        foreach ($neighbors as $neighborId) {
            if (isset($visited[$neighborId]) || !isset($studentsById[$neighborId])) continue;

            $visited[$neighborId] = true;
            $queue[] = [$neighborId, $distance + 1];

            $student = $studentsById[$neighborId];
            
            $score = max(50, 100 - ($distance * 15));
            $student['score'] = $score;
            
            $reasons = array_slice($graph[$currentId][$neighborId] ?? [], 0, 2);
            $student['reason'] = "Découvert via BFS : " . implode(', ', $reasons);

            $results[] = $student;

            if (count($results) >= $limit) break;
        }
    }
    return $results;
}

/**
 * Fonction B : Recommander des étudiants pour une offre via Graphe BFS
 */
function getAIRecommendedStudentsForOffer(PDO $cnx, int $offerId): array {
    // 1. Récupère l'offre
    $stmt = $cnx->prepare("SELECT o.*, c.company_name FROM offers o JOIN companies c ON c.id = o.company_id WHERE o.id = :id");
    $stmt->execute(['id' => $offerId]);
    $offer = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$offer) return [];

    // 2. Récupère tous les étudiants actifs
    $stmt = $cnx->query("SELECT s.*, u.name FROM students s JOIN users u ON u.id = s.user_id WHERE u.status = 'active'");
    $allStudents = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (empty($allStudents)) return [];

    $studentsById = array_column($allStudents, null, 'id');
    
    // 3. Trouver le point de départ
    $offerSkills = parse_skills($offer['skills'] ?? '');
    $startId = null;
    $maxShared = -1;
    $directMatches = [];

    foreach ($studentsById as $sId => $student) {
        $studentSkills = parse_skills($student['skills'] ?? '');
        $shared = array_intersect($offerSkills, $studentSkills);
        $countShared = count($shared);
        
        if ($countShared > 0) {
            $student['score'] = min(100, 70 + ($countShared * 10));
            $student['reason'] = "Match direct : " . implode(', ', $shared);
            $directMatches[] = $student;
        }

        if ($countShared > $maxShared) {
            $maxShared = $countShared;
            $startId = (string)$sId;
        }
    }

    if (!$startId) {
        $keys = array_keys($studentsById);
        $startId = (string)$keys[array_rand($keys)];
    }

    $graph = build_student_graph($studentsById);
    $bfsMatches = bfs_recommend_students($startId, $studentsById, $graph, 5);

    $final = [];
    $seen = [];
    
    usort($directMatches, fn($a, $b) => $b['score'] <=> $a['score']);
    foreach ($directMatches as $dm) {
        if (!isset($seen[$dm['id']])) {
            $final[] = $dm;
            $seen[$dm['id']] = true;
        }
    }
    
    foreach ($bfsMatches as $bm) {
        if (!isset($seen[$bm['id']])) {
            $final[] = $bm;
            $seen[$bm['id']] = true;
        }
    }

    return array_slice($final, 0, 6);
}
