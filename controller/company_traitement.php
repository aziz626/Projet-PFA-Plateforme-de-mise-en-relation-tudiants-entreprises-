<?php
/**
 * company_traitement.php — Logique métier du module entreprise (style TP4)
 * Utilise PDO $cnx (injecté depuis database.php)
 * NOTE : getUnreadNotificationsCount() et getUnreadMessageCount() sont déjà
 * déclarés dans traitement.php — ne PAS les redéclarer ici.
 */

// ─── DÉTAILS DE L'ENTREPRISE ──────────────────────────────────────────────────

/**
 * Récupère les détails complets d'une entreprise pour un user_id donné.
 * Génère également les initiales pour l'avatar par défaut.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $userId ID de l'utilisateur.
 * @return array Données de l'entreprise avec initiales.
 */
function getCompanyDetails($cnx, $userId) {
    $req = $cnx->prepare(
        "SELECT u.*, c.*, c.id AS company_id
         FROM users u
         LEFT JOIN companies c ON u.id = c.user_id
         WHERE u.id = :userId"
    );
    $req->execute([':userId' => $userId]);
    $company = $req->fetch(PDO::FETCH_ASSOC);

    if ($company) {
        $sourceName = !empty($company['company_name']) ? $company['company_name'] : $company['name'];
        $words = explode(' ', trim($sourceName));
        $initials = '';
        foreach ($words as $w) {
            if (!empty($w)) $initials .= strtoupper($w[0]);
        }
        $company['initials'] = substr($initials, 0, 2) ?: 'CO';
        return $company;
    }

    return [
        'name'         => 'Company',
        'company_name' => 'Company',
        'company_id'   => 0,
        'initials'     => 'CO',
    ];
}

/* ============================================================
   OFFRES — CRUD TP4
   ============================================================ */

/**
 * Récupère toutes les offres d'une entreprise avec le nombre de candidatures reçues.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $companyId ID technique de l'entreprise.
 * @param string $status Statut à filtrer ('open', 'closed', 'all').
 * @return array Liste des offres de l'entreprise.
 */
function getCompanyOffers($cnx, $companyId, $status = 'all') {
    $sql = "SELECT o.*, COUNT(a.id) AS application_count
            FROM offers o
            LEFT JOIN applications a ON o.id = a.offer_id
            WHERE o.company_id = :cid";

    $params = [':cid' => $companyId];

    if ($status !== 'all') {
        $sql .= " AND o.status = :status";
        $params[':status'] = $status;
    }

    $sql .= " GROUP BY o.id ORDER BY o.created_at DESC";

    $req = $cnx->prepare($sql);
    $req->execute($params);
    return $req->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Crée une nouvelle offre d'emploi ou de stage.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $companyId ID technique de l'entreprise créatrice.
 * @param array $data Données de l'offre (titre, description, type, budget, etc.).
 * @return int|bool ID de l'offre créée ou false en cas d'échec.
 */
function createOffer($cnx, $companyId, $data) {
    $req = $cnx->prepare(
        "INSERT INTO offers
            (company_id, title, description, type, location, required_level,
             skills, budget, deadline, slots, remote, status, created_at)
         VALUES
            (:company_id, :title, :description, :type, :location, :required_level,
             :skills, :budget, :deadline, :slots, :remote, 'open', NOW())"
    );

    $res = $req->execute([
        ':company_id'     => $companyId,
        ':title'          => trim($data['title']          ?? ''),
        ':description'    => trim($data['description']    ?? ''),
        ':type'           => $data['type']                ?? 'job',
        ':location'       => trim($data['location']       ?? ''),
        ':required_level' => $data['required_level']      ?? 'Junior',
        ':skills'         => trim($data['skills']         ?? ''),
        ':budget'         => (float)($data['budget']      ?? 0),
        ':deadline'       => $data['deadline']            ?? null,
        ':slots'          => max(1, (int)($data['slots']  ?? 1)),
        ':remote'         => isset($data['remote']) ? 1 : 0,
    ]);

    if ($res) {
        $lastId = (int)$cnx->lastInsertId();
        // Reward XP for creating an offer
        $reqUser = $cnx->prepare("SELECT user_id FROM companies WHERE id = :cid");
        $reqUser->execute([':cid' => $companyId]);
        $companyUserId = $reqUser->fetchColumn();
        if ($companyUserId) {
            addCompanyXP($cnx, $companyId, $companyUserId, 50, "Création d'une nouvelle offre");
        }
        return $lastId;
    }
    return false;
}

/**
 * Met à jour une offre existante appartenant à l'entreprise.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $offerId ID de l'offre à modifier.
 * @param int $companyId ID technique de l'entreprise (pour sécurité).
 * @param array $data Nouvelles données de l'offre.
 * @return bool Résultat de l'exécution.
 */
function updateOffer($cnx, $offerId, $companyId, $data) {
    $req = $cnx->prepare(
        "UPDATE offers SET
            title          = :title,
            description    = :description,
            type           = :type,
            location       = :location,
            required_level = :required_level,
            skills         = :skills,
            budget         = :budget,
            deadline       = :deadline,
            slots          = :slots,
            remote         = :remote
         WHERE id = :id AND company_id = :cid"
    );

    $res = $req->execute([
        ':title'          => trim($data['title']          ?? ''),
        ':description'    => trim($data['description']    ?? ''),
        ':type'           => $data['type']                ?? 'job',
        ':location'       => trim($data['location']       ?? ''),
        ':required_level' => $data['required_level']      ?? 'Junior',
        ':skills'         => trim($data['skills']         ?? ''),
        ':budget'         => (float)($data['budget']      ?? 0),
        ':deadline'       => $data['deadline']            ?? null,
        ':slots'          => max(1, (int)($data['slots']  ?? 1)),
        ':remote'         => isset($data['remote']) ? 1 : 0,
        ':id'             => $offerId,
        ':cid'            => $companyId,
    ]);

    return $res;
}

/**
 * Supprime une offre et toutes les candidatures qui y sont liées.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $offerId ID de l'offre.
 * @param int $companyId ID technique de l'entreprise.
 * @return bool Résultat de l'exécution.
 */
function deleteOffer($cnx, $offerId, $companyId) {
    // Vérifier que l'offre appartient à la company
    $chk = $cnx->prepare("SELECT id FROM offers WHERE id = :id AND company_id = :cid");
    $chk->execute([':id' => $offerId, ':cid' => $companyId]);
    if (!$chk->fetch()) return false;

    // Supprimer les candidatures liées
    $req1 = $cnx->prepare("DELETE FROM applications WHERE offer_id = :id");
    $req1->execute([':id' => $offerId]);

    // Supprimer l'offre
    $req2 = $cnx->prepare("DELETE FROM offers WHERE id = :id AND company_id = :cid");
    $res  = $req2->execute([':id' => $offerId, ':cid' => $companyId]);

    return $res;
}

/* ============================================================
   CANDIDATURES (APPLICATIONS)
   ============================================================ */

/**
 * Récupère les candidatures pour une entreprise, éventuellement filtrées par offre.
 * Trie par score de correspondance (match_score) décroissant.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $companyId ID technique de l'entreprise.
 * @param int|null $offerId ID de l'offre spécifique (optionnel).
 * @return array Liste des candidatures avec détails de l'étudiant.
 */
function getCompanyApplications($cnx, $companyId, $offerId = null) {
    $sql = "SELECT a.*, o.title AS job_title,
                   u.name AS student_name, u.email AS student_email,
                   s.avatar_path AS avatar, s.university, s.specialty
            FROM applications a
            JOIN offers o ON a.offer_id = o.id
            JOIN students s ON a.student_id = s.id
            JOIN users u ON s.user_id = u.id
            WHERE o.company_id = :cid";

    $params = [':cid' => $companyId];

    if ($offerId !== null) {
        $sql .= " AND a.offer_id = :oid";
        $params[':oid'] = $offerId;
    }

    $sql .= " ORDER BY a.match_score DESC, a.created_at DESC";

    $req = $cnx->prepare($sql);
    $req->execute($params);
    return $req->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Met à jour le statut d'une candidature et envoie une notification à l'étudiant.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $applicationId ID de la candidature.
 * @param string $newStatus Nouveau statut ('accepted', 'rejected', 'shortlisted').
 * @return bool Succès de l'opération.
 */
function updateApplicationStatus($cnx, $applicationId, $newStatus) {
    // Récupération candidature + titre offre + user_id étudiant
    $req = $cnx->prepare(
        "SELECT a.*, o.title AS offer_title, s.user_id AS student_user_id
         FROM applications a
         JOIN offers o ON a.offer_id = o.id
         JOIN students s ON a.student_id = s.id
         WHERE a.id = :id"
    );
    $req->execute([':id' => $applicationId]);
    $app = $req->fetch(PDO::FETCH_ASSOC);
    if (!$app) return false;

    // Mise à jour du statut
    $req2 = $cnx->prepare("UPDATE applications SET status = :s WHERE id = :id");
    $req2->execute([':s' => $newStatus, ':id' => $applicationId]);

    // Construction du message de notification
    $title = $app['offer_title'];
    $messages = [
        'accepted'   => "Félicitations ! Votre candidature pour \"$title\" a été acceptée !",
        'rejected'   => "Votre candidature pour \"$title\" n'a pas été retenue.",
        'shortlisted'=> "Votre candidature pour \"$title\" est en shortlist !",
    ];

    if (isset($messages[$newStatus])) {
        $req3 = $cnx->prepare(
            "INSERT INTO notifications (user_id, message, is_read, created_at)
             VALUES (:uid, :msg, 0, NOW())"
        );
        $req3->execute([
            ':uid' => $app['student_user_id'],
            ':msg' => $messages[$newStatus],
        ]);
    }

    return true;
}

/* ============================================================
   PROFIL DE L'ENTREPRISE
   ============================================================ */

/**
 * Met à jour les champs du profil de l'entreprise.
 * Gère également les logos et images de couverture si fournis.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $companyId ID technique de l'entreprise.
 * @param array $data Données du formulaire de profil.
 * @return bool Résultat de l'exécution.
 */
function updateCompanyProfile($cnx, $companyId, $data) {
    $req = $cnx->prepare("UPDATE companies SET
                            company_name  = :company_name,
                            sector        = :sector,
                            location      = :location,
                            description   = :description,
                            website       = :website,
                            phone         = :phone,
                            size          = :size,
                            founded_year  = :founded_year,
                            linkedin      = :linkedin
                          WHERE id = :cid");

    $res = $req->execute([
        ':company_name' => trim($data['company_name'] ?? ''),
        ':sector'       => trim($data['sector']       ?? ''),
        ':location'     => trim($data['location']     ?? ''),
        ':description'  => trim($data['description']  ?? ''),
        ':website'      => trim($data['website']      ?? ''),
        ':phone'        => trim($data['phone']        ?? ''),
        ':size'         => $data['size']              ?? null,
        ':founded_year' => !empty($data['founded_year']) ? (int)$data['founded_year'] : null,
        ':linkedin'     => trim($data['linkedin']     ?? ''),
        ':cid'          => $companyId,
    ]);

    // Logo
    if ($res && !empty($data['logo'])) {
        $req2 = $cnx->prepare("UPDATE companies SET logo = :logo WHERE id = :cid");
        $req2->execute([':logo' => $data['logo'], ':cid' => $companyId]);
    }

    // Cover
    if ($res && !empty($data['cover_image'])) {
        $req3 = $cnx->prepare("UPDATE companies SET cover_image = :cover WHERE id = :cid");
        $req3->execute([':cover' => $data['cover_image'], ':cid' => $companyId]);
    }

    return $res;
}

/* ============================================================
   STATISTIQUES
   ============================================================ */

/**
 * Récupère les statistiques agrégées pour le tableau de bord entreprise.
 * (Offres ouvertes/fermées, candidatures par statut, score de correspondance moyen).
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $companyId ID technique de l'entreprise.
 * @return array Tableau associatif des statistiques.
 */
function getCompanyStats($cnx, $companyId) {
    $stats = [];

    $req = $cnx->prepare("SELECT COUNT(*) FROM offers WHERE company_id = :cid");
    $req->execute([':cid' => $companyId]);
    $stats['total_offers'] = (int)$req->fetchColumn();

    $req = $cnx->prepare("SELECT COUNT(*) FROM offers WHERE company_id = :cid AND status = 'open'");
    $req->execute([':cid' => $companyId]);
    $stats['open_offers'] = (int)$req->fetchColumn();

    $stats['closed_offers'] = $stats['total_offers'] - $stats['open_offers'];

    $req = $cnx->prepare(
        "SELECT COUNT(*) FROM applications a
         JOIN offers o ON a.offer_id = o.id
         WHERE o.company_id = :cid"
    );
    $req->execute([':cid' => $companyId]);
    $stats['total_applications'] = (int)$req->fetchColumn();

    foreach (['pending', 'shortlisted', 'accepted', 'rejected'] as $s) {
        $req = $cnx->prepare(
            "SELECT COUNT(*) FROM applications a
             JOIN offers o ON a.offer_id = o.id
             WHERE o.company_id = :cid AND a.status = :s"
        );
        $req->execute([':cid' => $companyId, ':s' => $s]);
        $stats["{$s}_applications"] = (int)$req->fetchColumn();
    }

    $req = $cnx->prepare(
        "SELECT ROUND(AVG(a.match_score), 1) FROM applications a
         JOIN offers o ON a.offer_id = o.id
         WHERE o.company_id = :cid AND a.match_score IS NOT NULL"
    );
    $req->execute([':cid' => $companyId]);
    $stats['avg_match_score'] = $req->fetchColumn() ?? 0;

    return $stats;
}

/* ============================================================
   ENTRETIENS (INTERVIEWS)
   ============================================================ */

/**
 * Planifie un entretien et notifie l'étudiant concerné.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $applicationId ID de la candidature liée.
 * @param int $companyId ID technique de l'entreprise.
 * @param int $studentId ID technique de l'étudiant.
 * @param string $scheduledAt Date et heure de l'entretien.
 * @param string $type Type d'entretien ('online', 'onsite', 'phone').
 * @param string $link Lien de réunion (pour online).
 * @param string $notes Notes additionnelles.
 * @return bool Succès de l'opération.
 */
function scheduleInterview($cnx, $applicationId, $companyId, $studentId, $scheduledAt, $type, $link, $notes) {
    $req = $cnx->prepare(
        "INSERT INTO interviews
            (application_id, company_id, student_id, scheduled_at, type, link, notes, status, created_at)
         VALUES
            (:app_id, :cid, :sid, :sat, :type, :link, :notes, 'scheduled', NOW())"
    );

    $res = $req->execute([
        ':app_id' => $applicationId,
        ':cid'    => $companyId,
        ':sid'    => $studentId,
        ':sat'    => $scheduledAt,
        ':type'   => $type,
        ':link'   => $link,
        ':notes'  => $notes,
    ]);

    if ($res) {
        // ID utilisateur de l'étudiant
        $req2 = $cnx->prepare("SELECT user_id FROM students WHERE id = :id");
        $req2->execute([':id' => $studentId]);
        $studentUserId = $req2->fetchColumn();

        // Formatage date notification
        $dt = new DateTime($scheduledAt);
        $formatted = $dt->format('d/m/Y H:i');
        $typeLabel = ['online' => 'en ligne', 'onsite' => 'sur site', 'phone' => 'téléphonique'][$type] ?? $type;

        $req3 = $cnx->prepare(
            "INSERT INTO notifications (user_id, message, is_read, created_at) VALUES (:uid, :msg, 0, NOW())"
        );
        $req3->execute([
            ':uid' => $studentUserId,
            ':msg' => "Un entretien $typeLabel est planifié pour le $formatted",
        ]);

        return true;
    }

    return false;
}

/**
 * Récupère tous les entretiens planifiés pour une entreprise, triés par date.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $companyId ID technique de l'entreprise.
 * @return array Liste des entretiens.
 */
function getCompanyInterviews($cnx, $companyId) {
    $req = $cnx->prepare(
        "SELECT i.*,
                u.name AS student_name,
                o.title AS job_title
         FROM interviews i
         JOIN students s ON i.student_id = s.id
         JOIN users u ON s.user_id = u.id
         JOIN applications a ON i.application_id = a.id
         JOIN offers o ON a.offer_id = o.id
         WHERE i.company_id = :cid
         ORDER BY i.scheduled_at ASC"
    );
    $req->execute([':cid' => $companyId]);
    return $req->fetchAll(PDO::FETCH_ASSOC);
}

/* ============================================================
   ÉVALUATIONS (RATINGS)
   ============================================================ */

/**
 * Récupère les évaluations reçues par une entreprise, avec la moyenne globale.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $companyUserId ID utilisateur (compte entreprise).
 * @return array Liste des évaluations et statistiques (moyenne, total).
 */
function getCompanyRatings($cnx, $companyUserId) {
    $req = $cnx->prepare(
        "SELECT r.*, u.name AS student_name
         FROM ratings r
         JOIN users u ON r.from_user = u.id
         WHERE r.to_user = :uid
         ORDER BY r.created_at DESC"
    );
    $req->execute([':uid' => $companyUserId]);
    $ratings = $req->fetchAll(PDO::FETCH_ASSOC);

    $avgReq = $cnx->prepare("SELECT ROUND(AVG(stars), 1) FROM ratings WHERE to_user = :uid");
    $avgReq->execute([':uid' => $companyUserId]);
    $avg = $avgReq->fetchColumn();

    return [
        'list'       => $ratings,
        'avg_rating' => $avg ?: 0,
        'count'      => count($ratings),
    ];
}

/* ============================================================
   XP ENTREPRISE (Style TP4)
   ============================================================ */

/**
 * Ajoute de l'XP à une entreprise.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $companyId ID technique de l'entreprise.
 * @param int $userId ID utilisateur associé.
 * @param int $amount Montant d'XP à ajouter.
 * @param string $reason Raison du gain d'XP.
 * @return int|bool Nouveau montant total d'XP ou false.
 */
function addCompanyXP($cnx, $companyId, $userId, $amount, $reason = "") {
    if ($amount <= 0) return false;

    $req = $cnx->prepare("UPDATE companies SET xp = xp + :amount WHERE id = :cid");
    $res = $req->execute([':amount' => $amount, ':cid' => $companyId]);

    if ($res) {
        // Log transaction
        $reqLog = $cnx->prepare("INSERT INTO xp_transactions (user_id, amount, reason, created_at) VALUES (:uid, :amt, :msg, NOW())");
        $reqLog->execute([':uid' => $userId, ':amt' => $amount, ':msg' => $reason]);

        // Notify user
        $reqNotif = $cnx->prepare("INSERT INTO notifications (user_id, title, message, type, is_read, created_at) VALUES (:uid, :title, :msg, 'system', 0, NOW())");
        $reqNotif->execute([
            ':uid' => $userId,
            ':title' => "XP Entreprise Gagné ✨",
            ':msg' => "Votre entreprise a gagné +$amount XP pour : $reason."
        ]);

        $req2 = $cnx->prepare("SELECT xp FROM companies WHERE id = :cid");
        $req2->execute([':cid' => $companyId]);
        return (int)$req2->fetchColumn();
    }

    return false;
}

/**
 * Retourne le badge de l'entreprise basé sur son XP.
 * 
 * @param int $xp Montant d'XP.
 * @return array Nom et classe CSS du badge.
 */
function getCompanyBadge($xp) {
    if ($xp >= 2500) return ['name' => 'Diamond', 'class' => 'diamond'];
    if ($xp >= 1500) return ['name' => 'Platinum', 'class' => 'platinum'];
    if ($xp >= 700)  return ['name' => 'Gold', 'class' => 'gold'];
    if ($xp >= 200)  return ['name' => 'Silver', 'class' => 'silver'];
    return ['name' => 'Bronze', 'class' => 'bronze'];
}

/**
 * Calcule les infos de rang pour une entreprise (badge, prochain palier, barre de progression).
 * 
 * @param int $xp Montant d'XP.
 * @return array Détails du rang.
 */
function getCompanyRankInfo($xp) {
    $badge = getCompanyBadge($xp)['name'];
    $nextMilestone = 200;

    if ($xp >= 2500) { $nextMilestone = 5000; }
    elseif ($xp >= 1500) { $nextMilestone = 2500; }
    elseif ($xp >= 700) { $nextMilestone = 1500; }
    elseif ($xp >= 200) { $nextMilestone = 700; }

    $ratio = ($xp >= 5000) ? 100 : min(100, ($xp / $nextMilestone) * 100);

    return [
        'badge' => $badge,
        'xp_actuel' => $xp,
        'prochain_palier' => $nextMilestone,
        'ratio_pourcentage' => round($ratio, 1)
    ];
}

/**
 * Récupère l'historique des transactions d'XP pour une entreprise.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $userId ID utilisateur.
 * @param int $limit Limite de résultats.
 * @return array Liste des transactions.
 */
function getCompanyXPHistory($cnx, $userId, $limit = 10) {
    $req = $cnx->prepare("SELECT * FROM xp_transactions WHERE user_id = :uid ORDER BY created_at DESC LIMIT :limit");
    $req->bindValue(':uid', $userId, PDO::PARAM_INT);
    $req->bindValue(':limit', $limit, PDO::PARAM_INT);
    $req->execute();
    return $req->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Gère le gain d'XP quotidien pour la connexion d'une entreprise.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $companyId ID technique de l'entreprise.
 * @param int $userId ID utilisateur.
 * @return void
 */
function handleCompanyDailyXP($cnx, $companyId, $userId) {
    $req = $cnx->prepare("SELECT id FROM xp_transactions WHERE user_id = :uid AND reason = 'Connexion journalière' AND DATE(created_at) = CURDATE()");
    $req->execute([':uid' => $userId]);

    if (!$req->fetch()) {
        addCompanyXP($cnx, $companyId, $userId, 10, "Connexion journalière");
    }
}

/* ============================================================
   UI HELPERS (utilitaires purs)
   ============================================================ */

/**
 * Formate une date de notification de manière relative (ex: "Hier à 10:00").
 * 
 * @param string $dateStr Date SQL.
 * @return string Libellé formaté.
 */
function formatNotifDate($dateStr) {
    if (!$dateStr) return "";
    $date = new DateTime($dateStr);
    $now = new DateTime();
    $diff = $now->diff($date);

    if ($diff->days == 0) {
        if ($diff->h == 0) {
            if ($diff->i == 0) return "À l'instant";
            return $diff->i . " min ago";
        }
        return $diff->h . " hours ago";
    } elseif ($diff->days == 1) {
        return "Hier à " . $date->format('H:i');
    } else {
        return $date->format('d M Y à H:i');
    }
}

/**
 * Retourne l'icône et la classe CSS associée à un type de notification.
 * 
 * @param string $type Type de notification.
 * @return array Icone HTML et classe CSS.
 */
function getNotifIcon($type) {
    switch ($type) {
        case 'application': return ['icon' => '<i class="bi bi-file-earmark-text-fill"></i>', 'class' => 'app'];
        case 'message': return ['icon' => '<i class="bi bi-chat-dots-fill"></i>', 'class' => 'msg'];
        case 'invitation': return ['icon' => '<i class="bi bi-handshake"></i>', 'class' => 'sys'];
        case 'system': return ['icon' => '<i class="bi bi-stars"></i>', 'class' => 'sys'];
        default: return ['icon' => '<i class="bi bi-bell-fill"></i>', 'class' => 'sys'];
    }
}

/**
 * Retourne le badge et la couleur pour la recherche d'étudiants (basé sur l'XP).
 * 
 * @param int $xp Montant d'XP.
 * @return array Nom et couleur du badge.
 */
function getStudentSearchBadge($xp) {
    if($xp >= 2500) return ['name' => 'Diamond',  'color' => '#8b5cf6'];
    if($xp >= 1500) return ['name' => 'Platinum', 'color' => '#06b6d4'];
    if($xp >= 700)  return ['name' => 'Gold',     'color' => '#f59e0b'];
    if($xp >= 200)  return ['name' => 'Silver',   'color' => '#94a3b8'];
    return ['name' => 'Bronze', 'color' => '#cd7f32'];
}

/**
 * Génère le HTML pour afficher une note sous forme d'étoiles.
 * 
 * @param float $avg Moyenne des notes.
 * @return string HTML des étoiles SVG.
 */
function renderStars($avg) {
    $html = '';
    for ($i = 1; $i <= 5; $i++) {
        $fill = $i <= round($avg) ? '#f59e0b' : '#e2e8f0';
        $html .= "<svg width='16' height='16' viewBox='0 0 24 24' fill='$fill' stroke='$fill' stroke-width='1'><polygon points='12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2'/></svg>";
    }
    return $html;
}
