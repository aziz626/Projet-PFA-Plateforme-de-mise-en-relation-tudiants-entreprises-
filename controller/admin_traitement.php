<?php
/**
 * admin_traitement.php — Logique métier du module administrateur (style TP4)
 * Toutes les requêtes utilisent des requêtes préparées PDO.
 */

/* ============================================================
   TABLEAU DE BORD (DASHBOARD)
   ============================================================ */

/**
 * Récupère les statistiques globales pour le tableau de bord administrateur.
 * (Nombre d'étudiants, d'entreprises, cours en attente, offres actives, etc.)
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @return array Tableau associatif contenant les compteurs statistiques.
 */
function admin_getDashboardStats($cnx) {
    $stats = [];

    $req = $cnx->prepare("SELECT COUNT(*) FROM users WHERE role = 'student'");
    $req->execute();
    $stats['total_students'] = (int)$req->fetchColumn();

    $req = $cnx->prepare("SELECT COUNT(*) FROM users WHERE role = 'company'");
    $req->execute();
    $stats['total_companies'] = (int)$req->fetchColumn();

    $req = $cnx->prepare("SELECT COUNT(*) FROM companies WHERE is_verified = 1");
    $req->execute();
    $stats['verified_companies'] = (int)$req->fetchColumn();

    $req = $cnx->prepare("SELECT COUNT(*) FROM courses WHERE status = 'pending'");
    $req->execute();
    $stats['pending_courses'] = (int)$req->fetchColumn();

    $req = $cnx->prepare("SELECT COUNT(*) FROM offers WHERE status = 'open'");
    $req->execute();
    $stats['active_offers'] = (int)$req->fetchColumn();

    $req = $cnx->prepare("SELECT COUNT(*) FROM applications WHERE DATE(created_at) = CURDATE()");
    $req->execute();
    $stats['applications_today'] = (int)$req->fetchColumn();

    $stats['flagged_xp'] = 0;

    return $stats;
}

/**
 * Récupère le nombre d'inscriptions par jour sur une période donnée.
 * Utile pour les graphiques de progression.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $days Nombre de jours à remonter (par défaut 7).
 * @return array Liste des inscriptions groupées par date.
 */
function admin_getUsersPerDay($cnx, $days = 7) {
    $req = $cnx->prepare("
        SELECT DATE(created_at) as date, COUNT(*) as count 
        FROM users 
        WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL :days DAY)
        GROUP BY DATE(created_at)
        ORDER BY date ASC
    ");
    $req->bindValue(':days', $days - 1, PDO::PARAM_INT);
    $req->execute();
    return $req->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Récupère la répartition des utilisateurs par rôle (étudiant vs entreprise).
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @return array Liste des rôles avec leurs compteurs respectifs.
 */
function admin_getUsersByRole($cnx) {
    $req = $cnx->prepare("
        SELECT role, COUNT(*) as count 
        FROM users 
        WHERE role IN ('student', 'company')
        GROUP BY role
    ");
    $req->execute();
    return $req->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Récupère les derniers logs d'activité enregistrés.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $limit Nombre de logs à récupérer (par défaut 10).
 * @return array Liste des logs avec le nom de l'utilisateur associé.
 */
function admin_getRecentLogs($cnx, $limit = 10) {
    $req = $cnx->prepare("
        SELECT l.*, u.name as user_name 
        FROM activity_logs l
        LEFT JOIN users u ON l.user_id = u.id
        ORDER BY l.created_at DESC 
        LIMIT :limit
    ");
    $req->bindValue(':limit', $limit, PDO::PARAM_INT);
    $req->execute();
    return $req->fetchAll(PDO::FETCH_ASSOC);
}

/* ============================================================
   GESTION DES UTILISATEURS (USERS)
   ============================================================ */

/**
 * Récupère tous les utilisateurs avec possibilité de filtrer par rôle ou recherche textuelle.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param string|null $role Rôle à filtrer ('student', 'company' ou 'all').
 * @param string|null $search Terme de recherche (nom ou email).
 * @return array Liste des utilisateurs correspondants.
 */
function admin_getAllUsers($cnx, $role = null, $search = null) {
    $sql = "SELECT * FROM users WHERE 1=1";
    $params = [];

    if ($role && $role !== 'all') {
        $sql .= " AND role = :role";
        $params[':role'] = $role;
    }

    if ($search) {
        $sql .= " AND (name LIKE :search OR email LIKE :search)";
        $params[':search'] = '%' . $search . '%';
    }

    $sql .= " ORDER BY created_at DESC";

    $req = $cnx->prepare($sql);
    $req->execute($params);
    return $req->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Récupère un utilisateur complet par son ID, incluant ses données de profil spécifiques (étudiant ou entreprise).
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $id ID de l'utilisateur.
 * @return array Données fusionnées (base + profil spécifique) ou tableau vide si non trouvé.
 */
function admin_getUserById($cnx, $id) {
    $req = $cnx->prepare("SELECT * FROM users WHERE id = :id");
    $req->execute([':id' => $id]);
    $user = $req->fetch(PDO::FETCH_ASSOC);
    if (!$user) return [];

    // Récupération des données spécifiques selon le rôle
    if ($user['role'] === 'student') {
        $reqStudent = $cnx->prepare("SELECT *, id AS student_id FROM students WHERE user_id = :id");
        $reqStudent->execute([':id' => $id]);
        $studentData = $reqStudent->fetch(PDO::FETCH_ASSOC);
        if ($studentData) {
            $user = array_merge($studentData, $user);
        }
    } elseif ($user['role'] === 'company') {
        $reqCompany = $cnx->prepare("SELECT *, id AS company_id FROM companies WHERE user_id = :id");
        $reqCompany->execute([':id' => $id]);
        $companyData = $reqCompany->fetch(PDO::FETCH_ASSOC);
        if ($companyData) {
            $user = array_merge($companyData, $user);
        }
    }

    return $user;
}

/**
 * Met à jour les informations d'un utilisateur (base et profil spécifique).
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param array $data Données soumises par le formulaire (name, email, university, sector, xp, etc.).
 * @return bool True si la mise à jour a réussi.
 */
function admin_updateUser($cnx, $data) {
    $userId = (int)$data['user_id'];
    $role = $data['role'];

    // 1. Mise à jour de la table de base 'users'
    $req = $cnx->prepare("UPDATE users SET name = :name, email = :email WHERE id = :id");
    $resUsers = $req->execute([
        ':name' => $data['name'],
        ':email' => $data['email'],
        ':id' => $userId
    ]);

    // 2. Mise à jour des tables de profil selon le rôle
    if ($role === 'student') {
        $reqS = $cnx->prepare("UPDATE students SET university = :uni, specialty = :spec, bio = :bio, xp = :xp, rank = :rank WHERE user_id = :uid");
        $reqS->execute([
            ':uni' => $data['university'] ?? '',
            ':spec' => $data['specialty'] ?? '',
            ':bio' => $data['bio'] ?? '',
            ':xp' => (int)($data['xp'] ?? 0),
            ':rank' => $data['rank'] ?? 'Bronze',
            ':uid' => $userId
        ]);
    } elseif ($role === 'company') {
        $reqC = $cnx->prepare("UPDATE companies SET company_name = :cname, sector = :sector, website = :web, description = :descr, xp = :xp WHERE user_id = :uid");
        $reqC->execute([
            ':cname' => $data['company_name'] ?? '',
            ':sector' => $data['sector'] ?? '',
            ':web' => $data['website'] ?? '',
            ':descr' => $data['description'] ?? '',
            ':xp' => (int)($data['xp'] ?? 0),
            ':uid' => $userId
        ]);
    }
    return true;
}

/**
 * Change le statut d'un utilisateur (actif, suspendu, etc.).
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $id ID de l'utilisateur.
 * @param string $status Nouveau statut.
 * @return bool Résultat de l'exécution.
 */
function admin_updateUserStatus($cnx, $id, $status) {
    $req = $cnx->prepare("UPDATE users SET status = :status WHERE id = :id");
    $res = $req->execute([':status' => $status, ':id' => $id]);
    return $res;
}

/**
 * Supprime définitivement un utilisateur de la base de données.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $id ID de l'utilisateur.
 * @return bool Résultat de l'exécution.
 */
function admin_deleteUser($cnx, $id) {
    $req = $cnx->prepare("DELETE FROM users WHERE id = :id");
    $res = $req->execute([':id' => $id]);
    return $res;
}

/* ============================================================
   GESTION DES ENTREPRISES (COMPANIES)
   ============================================================ */

/**
 * Récupère toutes les entreprises avec leurs informations d'utilisateur liées.
 * Possibilité de filtrer par statut de vérification ou suspension.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param string|null $filter Filtre ('verified', 'unverified', 'suspended').
 * @return array Liste des entreprises.
 */
function admin_getAllCompanies($cnx, $filter = null) {
    $sql = "SELECT c.*, u.name, u.email, u.status as user_status, u.created_at 
            FROM companies c 
            JOIN users u ON c.user_id = u.id";
    $params = [];

    if ($filter) {
        if ($filter === 'verified') {
            $sql .= " WHERE c.is_verified = 1";
        } elseif ($filter === 'unverified') {
            $sql .= " WHERE c.is_verified = 0";
        } elseif ($filter === 'suspended') {
            $sql .= " WHERE c.status = 'suspended' OR u.status = 'suspended'";
        }
    }

    $sql .= " ORDER BY c.id DESC";

    $req = $cnx->prepare($sql);
    $req->execute($params);
    return $req->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Récupère une entreprise spécifique par son ID technique.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $id ID de l'entreprise.
 * @return array Données de l'entreprise ou tableau vide.
 */
function admin_getCompanyById($cnx, $id) {
    $req = $cnx->prepare("
        SELECT c.*, u.name, u.email, u.status as user_status, u.created_at as joined_at
        FROM companies c
        JOIN users u ON c.user_id = u.id
        WHERE c.id = :id
    ");
    $req->execute([':id' => $id]);
    return $req->fetch(PDO::FETCH_ASSOC) ?: [];
}

/**
 * Vérifie officiellement une entreprise et envoie une notification à son propriétaire.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $company_id ID de l'entreprise.
 * @param int $user_id ID de l'utilisateur propriétaire.
 * @return bool Succès de l'opération.
 */
function admin_verifyCompany($cnx, $company_id, $user_id) {
    $req = $cnx->prepare("UPDATE companies SET is_verified = 1 WHERE id = :id");
    $success = $req->execute([':id' => $company_id]);

    if ($success) {
        // Reward XP for verification
        if (function_exists('addCompanyXP')) {
            addCompanyXP($cnx, $company_id, $user_id, 200, "Vérification officielle de l'entreprise");
        } else {
            // Fallback if function not loaded (should be handled by includes)
            $cnx->prepare("UPDATE companies SET xp = xp + 200 WHERE id = ?")->execute([$company_id]);
        }
        
        admin_sendNotification($cnx, $user_id, "Votre entreprise a été vérifiée par l'administrateur. Vos offres sont désormais visibles.");
    }

    return $success;
}

/**
 * Retire le statut de vérification d'une entreprise.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $company_id ID de l'entreprise.
 * @return bool Succès de l'opération.
 */
function admin_unverifyCompany($cnx, $company_id) {
    $req = $cnx->prepare("UPDATE companies SET is_verified = 0 WHERE id = :id");
    $res = $req->execute([':id' => $company_id]);
    return $res;
}

/**
 * Suspend une entreprise ainsi que le compte utilisateur associé.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $company_id ID de l'entreprise.
 * @param int $user_id ID de l'utilisateur.
 * @return bool True si les deux mises à jour ont réussi.
 */
function admin_suspendCompany($cnx, $company_id, $user_id) {
    $req1 = $cnx->prepare("UPDATE companies SET status = 'suspended' WHERE id = :id");
    $res1 = $req1->execute([':id' => $company_id]);

    $req2 = $cnx->prepare("UPDATE users SET status = 'suspended' WHERE id = :id");
    $res2 = $req2->execute([':id' => $user_id]);

    return $res1 && $res2;
}

/* ============================================================
   GESTION DES COURS (COURSES)
   ============================================================ */

/**
 * Récupère tous les cours avec le nom de leur créateur et des compteurs (modules, inscrits).
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param string|null $status Statut à filtrer ('pending', 'approved', 'rejected', 'all').
 * @return array Liste des cours.
 */
function admin_getAllCourses($cnx, $status = null) {
    $sql = "SELECT c.*, u.name as creator_name 
            FROM courses c
            LEFT JOIN users u ON c.creator_id = u.id";
    $params = [];

    if ($status && $status !== 'all') {
        $sql .= " WHERE c.status = :status";
        $params[':status'] = $status;
    }

    $sql .= " ORDER BY c.created_at DESC";

    $req = $cnx->prepare($sql);
    $req->execute($params);
    $courses = $req->fetchAll(PDO::FETCH_ASSOC);

    foreach ($courses as &$course) {
        $req2 = $cnx->prepare("SELECT COUNT(*) FROM course_modules WHERE course_id = :id");
        $req2->execute([':id' => $course['id']]);
        $course['module_count'] = (int)$req2->fetchColumn();

        $req3 = $cnx->prepare("SELECT COUNT(*) FROM course_enrollments WHERE course_id = :id");
        $req3->execute([':id' => $course['id']]);
        $course['enrolled_count'] = (int)$req3->fetchColumn();
    }

    return $courses;
}

/**
 * Récupère un cours spécifique par son ID.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $id ID du cours.
 * @return array Données du cours ou tableau vide.
 */
function admin_getCourseById($cnx, $id) {
    $req = $cnx->prepare("
        SELECT c.*, u.name as creator_name 
        FROM courses c
        LEFT JOIN users u ON c.creator_id = u.id
        WHERE c.id = :id
    ");
    $req->execute([':id' => $id]);
    return $req->fetch(PDO::FETCH_ASSOC) ?: [];
}

/**
 * Met à jour le statut d'un cours (approbation, rejet).
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $id ID du cours.
 * @param string $status Nouveau statut.
 * @return bool Résultat de l'exécution.
 */
function admin_updateCourseStatus($cnx, $id, $status) {
    $req = $cnx->prepare("UPDATE courses SET status = :status WHERE id = :id");
    $res = $req->execute([':status' => $status, ':id' => $id]);
    return $res;
}

/**
 * Supprime un cours de la plateforme.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $id ID du cours.
 * @return bool Résultat de l'exécution.
 */
function admin_deleteCourse($cnx, $id) {
    $req = $cnx->prepare("DELETE FROM courses WHERE id = :id");
    $res = $req->execute([':id' => $id]);
    return $res;
}

/* ============================================================
   GESTION DES OFFRES (OFFERS)
   ============================================================ */

/**
 * Récupère toutes les offres d'emploi/stage avec le nom de l'entreprise et le nombre de candidatures.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @return array Liste des offres.
 */
function admin_getAllOffers($cnx) {
    $req = $cnx->prepare("SELECT o.*, c.company_name 
                          FROM offers o
                          JOIN companies c ON o.company_id = c.id
                          ORDER BY o.created_at DESC");
    $req->execute();
    $offers = $req->fetchAll(PDO::FETCH_ASSOC);

    foreach ($offers as &$offer) {
        $req2 = $cnx->prepare("SELECT COUNT(*) FROM applications WHERE offer_id = :id");
        $req2->execute([':id' => $offer['id']]);
        $offer['application_count'] = (int)$req2->fetchColumn();
    }

    return $offers;
}

/**
 * Récupère une offre spécifique par son ID.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $id ID de l'offre.
 * @return array Données de l'offre.
 */
function admin_getOfferById($cnx, $id) {
    $req = $cnx->prepare("
        SELECT o.*, c.company_name 
        FROM offers o
        JOIN companies c ON o.company_id = c.id
        WHERE o.id = :id
    ");
    $req->execute([':id' => $id]);
    return $req->fetch(PDO::FETCH_ASSOC) ?: [];
}

/**
 * Met à jour le statut d'une offre (active, fermée, etc.).
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $id ID de l'offre.
 * @param string $status Nouveau statut.
 * @return bool Résultat de l'exécution.
 */
function admin_updateOfferStatus($cnx, $id, $status) {
    $req = $cnx->prepare("UPDATE offers SET status = :status WHERE id = :id");
    $res = $req->execute([':status' => $status, ':id' => $id]);
    return $res;
}

/**
 * Supprime une offre de la plateforme.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $id ID de l'offre.
 * @return bool Résultat de l'exécution.
 */
function admin_deleteOffer($cnx, $id) {
    $req = $cnx->prepare("DELETE FROM offers WHERE id = :id");
    $res = $req->execute([':id' => $id]);
    return $res;
}

/* ============================================================
   NOTIFICATIONS
   ============================================================ */

/**
 * Envoie une notification système à un utilisateur spécifique.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $user_id ID de l'utilisateur destinataire.
 * @param string $message Contenu de la notification.
 * @return bool Résultat de l'insertion.
 */
function admin_sendNotification($cnx, $user_id, $message) {
    $req = $cnx->prepare("
        INSERT INTO notifications (user_id, message, is_read, created_at) 
        VALUES (:uid, :msg, 0, NOW())
    ");
    $res = $req->execute([':uid' => $user_id, ':msg' => $message]);
    return $res;
}

/* ============================================================
   LOGS D'ACTIVITÉ (ACTIVITY LOGS)
   ============================================================ */

/**
 * Récupère les logs d'activité avec pagination et filtres optionnels.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $page Numéro de la page (pour pagination).
 * @param int $limit Nombre de résultats par page.
 * @param int|null $user_id Filtrer par un utilisateur spécifique.
 * @param string|null $action Filtrer par type d'action.
 * @return array Liste des logs d'activité.
 */
function admin_getActivityLogs($cnx, $page = 1, $limit = 20, $user_id = null, $action = null) {
    $offset = ($page - 1) * $limit;
    $sql = "SELECT l.*, u.name as user_name 
            FROM activity_logs l
            LEFT JOIN users u ON l.user_id = u.id
            WHERE 1=1";
    $params = [];

    if ($user_id) {
        $sql .= " AND l.user_id = :uid";
        $params[':uid'] = $user_id;
    }

    if ($action) {
        $sql .= " AND l.action LIKE :action";
        $params[':action'] = '%' . $action . '%';
    }

    $sql .= " ORDER BY l.created_at DESC LIMIT :limit OFFSET :offset";

    $req = $cnx->prepare($sql);
    foreach ($params as $key => $val) {
        $req->bindValue($key, $val);
    }
    
    // bindValue obligatoire pour LIMIT/OFFSET car ce sont des entiers
    $req->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
    $req->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
    $req->execute();

    return $req->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Enregistre une action effectuée par un administrateur dans les logs.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $admin_id ID de l'administrateur.
 * @param string $action Nom de l'action (ex: 'delete_user').
 * @param string $details Détails textuels de l'action.
 * @return void
 */
function admin_logAction($cnx, $admin_id, $action, $details) {
    $req = $cnx->prepare("
        INSERT INTO activity_logs (user_id, action, details, created_at) 
        VALUES (:uid, :action, :details, NOW())
    ");
    $req->execute([
        ':uid' => $admin_id,
        ':action' => $action,
        ':details' => $details
    ]);
}
