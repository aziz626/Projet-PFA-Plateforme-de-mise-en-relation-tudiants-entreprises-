<?php 
require_once(__DIR__ . "/../config/database.php");
require_once(__DIR__ . "/../model/User.php");
require_once(__DIR__ . "/../model/Student.php");
require_once(__DIR__ . "/../model/Company.php");
require_once(__DIR__ . "/../model/Offer.php");
require_once(__DIR__ . "/../model/Application.php");
require_once(__DIR__ . "/../model/Course.php");
require_once(__DIR__ . "/../model/Lesson.php");
require_once(__DIR__ . "/../model/Notification.php");

/**
 * Ajoute un nouvel utilisateur à la base de données (style TP4).
 * Gère également la création des entrées dans les tables 'students' ou 'companies' selon le rôle.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param array $data Données de l'utilisateur (nom, email, mot de passe, rôle, etc.).
 * @return bool True si l'ajout a réussi.
 */
function AddUser($cnx, $data) {
    $role     = $data['role'] ?? 'student';
    $password = password_hash($data['password'], PASSWORD_DEFAULT);

    $req = $cnx->prepare("INSERT INTO users(name, email, password, role, email_verified, status, created_at)
                          VALUES (:name, :email, :password, :role, 0, 'active', NOW())");

    $res = $req->execute([
        ':name'     => $data['user_name'],
        ':email'    => $data['email'],
        ':password' => $password,
        ':role'     => $role
    ]);

    if ($res) {
        $userId = $cnx->lastInsertId();

        if ($role === 'student') {
            $req2 = $cnx->prepare("INSERT INTO students (user_id, xp, rating, university, specialty, level)
                                   VALUES (:user_id, 0, 0, :university, :specialty, :level)");
            $req2->execute([
                ':user_id'    => $userId,
                ':university' => $data['university']      ?? '',
                ':specialty'  => $data['field_of_study']  ?? '',
                ':level'      => $data['grade']            ?? ''
            ]);
        }

        if ($role === 'company') {
            $req2 = $cnx->prepare("INSERT INTO companies (user_id, xp, rating, company_name, sector, location)
                                   VALUES (:user_id, 0, 0, :company_name, :sector, :location)");
            $req2->execute([
                ':user_id'      => $userId,
                ':company_name' => $data['company_name'] ?? $data['user_name'],
                ':sector'       => $data['speciality']   ?? '',
                ':location'     => $data['location']     ?? ''
            ]);
        }

        return true;
    }

    return false;
}

/**
 * Récupère tous les utilisateurs et les mappe vers des objets User.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @return User[] Liste des objets utilisateurs.
 */
function getAllUsers($cnx) {
    $req = $cnx->prepare("SELECT * FROM users");
    $req->execute();
    $rows = $req->fetchAll(PDO::FETCH_ASSOC);

    $users = [];
    foreach($rows as $row) {
        $user = new User(
            $row['name'],
            $row['email'],
            $row['password'],
            $row['role'],
            $row['email_verified'],
            $row['status'],
            $row['created_at']
        );
        $user->id = $row['id'];
        $users[] = $user;
    }
    return $users;
}

/**
 * Recherche des utilisateurs par nom et les mappe vers des objets User.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param string $name Le nom à rechercher.
 * @return User[] Liste des utilisateurs trouvés.
 */
function searchUsers($cnx, $name) {
    $req = $cnx->prepare("SELECT * FROM users WHERE name LIKE :name");
    $req->execute([
        ':name' => "%".$name."%"
    ]);
    $rows = $req->fetchAll(PDO::FETCH_ASSOC);

    $users = [];
    foreach($rows as $row) {
        $user = new User(
            $row['name'],
            $row['email'],
            $row['password'],
            $row['role'],
            $row['email_verified'],
            $row['status'],
            $row['created_at']
        );
        $user->id = $row['id'];
        $users[] = $user;
    }
    return $users;
}

/**
 * Gère la connexion d'un utilisateur en vérifiant l'email, le mot de passe et le statut.
 * Supporte le hachage de mot de passe et les textes bruts (legacy).
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param array $data Identifiants de connexion (email, password).
 * @return array|string|bool Retourne les données de l'utilisateur, "account_blocked", ou false.
 */
function ConnectUser($cnx, $data) {
    $req = $cnx->prepare("SELECT * FROM users WHERE email = :email");
    $req->execute([
        ':email' => $data['email']
    ]);
    $user = $req->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        // Block if not active
        if ($user['status'] !== 'active') {
            return "account_blocked";
        }

        // Support both hashed and plain text for legacy data
        if (password_verify($data['password'], $user['password']) || $data['password'] === $user['password']) {
            return $user;
        }
    }
    return false;
}

/**
 * Récupère les détails complets d'un étudiant (jointure users et students).
 * Déclenche également le gain d'XP quotidien.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $userId ID de l'utilisateur.
 * @return array Données de l'étudiant avec ses initiales.
 */
function getStudentDetails($cnx, $userId) {
    $req = $cnx->prepare("SELECT u.*, s.*, s.id as student_id 
                          FROM users u 
                          LEFT JOIN students s ON u.id = s.user_id 
                          WHERE u.id = :userId");
    $req->execute([':userId' => $userId]);
    $student = $req->fetch(PDO::FETCH_ASSOC);

    if ($student) {
        // Calculate initials
        $words = explode(' ', $student['name']);
        $initials = '';
        foreach ($words as $w) if(!empty($w)) $initials .= strtoupper($w[0]);
        $student['initials'] = substr($initials, 0, 2) ?: 'UK';
        
        // Trigger Daily XP
        handleDailyXP($cnx, $userId);
        
        return $student;
    }
    
    return ['name' => 'User', 'xp' => 0, 'student_id' => 0, 'initials' => 'UK', 'role' => 'student'];
}

/**
 * Récupère des offres recommandées pour un étudiant (offres récentes ouvertes).
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $studentId ID de l'étudiant.
 * @param int $limit Nombre maximum d'offres à retourner.
 * @return array Liste des offres recommandées.
 */
function getRecommendedOffers($cnx, $studentId, $limit = 6) {
    // Basic recommendation: get latest open offers
    $req = $cnx->prepare("SELECT o.*, c.company_name 
                          FROM offers o 
                          JOIN companies c ON o.company_id = c.id 
                          WHERE o.status = 'open' AND c.is_verified = 1
                          ORDER BY o.created_at DESC 
                          LIMIT :limit");
    $req->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
    $req->execute();
    return $req->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Récupère les candidatures d'un étudiant avec les détails du poste et de l'entreprise.
 * Inclut également la note éventuellement donnée par l'étudiant.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $studentId ID de l'étudiant.
 * @param int $limit Nombre maximum de candidatures à récupérer.
 * @return array Liste des candidatures.
 */
function getStudentApplications($cnx, $studentId, $limit = 5) {
    $req = $cnx->prepare("SELECT a.*, o.title as job_title, c.company_name, c.user_id as company_user_id,
                          (SELECT r.stars FROM ratings r 
                           WHERE r.from_user = (SELECT user_id FROM students WHERE id = a.student_id)
                             AND r.to_user = c.user_id AND r.offer_id = a.offer_id LIMIT 1) as my_rating
                          FROM applications a 
                          JOIN offers o ON a.offer_id = o.id 
                          JOIN companies c ON o.company_id = c.id 
                          WHERE a.student_id = :studentId 
                          ORDER BY a.created_at DESC 
                          LIMIT :limit");
    $req->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
    $req->bindValue(':studentId', (int)$studentId, PDO::PARAM_INT);
    $req->execute();
    return $req->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Récupère les inscriptions aux cours pour un étudiant spécifique.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $studentId ID de l'étudiant.
 * @param int $limit Nombre maximum d'inscriptions à récupérer.
 * @return array Liste des cours auxquels l'étudiant est inscrit.
 */
function getStudentEnrollments($cnx, $studentId, $limit = 3) {
    $req = $cnx->prepare("SELECT ce.*, c.title as course_title 
                          FROM course_enrollments ce 
                          JOIN courses c ON ce.course_id = c.id 
                          WHERE ce.student_id = :studentId 
                          ORDER BY ce.created_at DESC 
                          LIMIT :limit");
    $req->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
    $req->bindValue(':studentId', (int)$studentId, PDO::PARAM_INT);
    $req->execute();
    return $req->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Récupère les notifications système pour un utilisateur donné.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $userId ID de l'utilisateur.
 * @param int $limit Nombre maximum de notifications à récupérer.
 * @return array Liste des notifications.
 */
function getUserNotifications($cnx, $userId, $limit = 5) {
    $req = $cnx->prepare("SELECT * FROM notifications 
                          WHERE user_id = :userId 
                          ORDER BY created_at DESC 
                          LIMIT :limit");
    $req->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
    $req->bindValue(':userId', (int)$userId, PDO::PARAM_INT);
    $req->execute();
    return $req->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Récupère des statistiques agrégées pour l'étudiant (offres, candidatures envoyées/acceptées, notifications non lues).
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $studentId ID de l'étudiant.
 * @return array Tableau associatif des statistiques.
 */
function getStudentStats($cnx, $studentId) {
    $stats = [];
    
    // 1. Total recommended offers (just use count of all open for now)
    $req = $cnx->prepare("SELECT COUNT(*) FROM offers WHERE status = 'open'");
    $req->execute();
    $stats['recommended_count'] = $req->fetchColumn();
    
    // 2. Sent applications
    $req = $cnx->prepare("SELECT COUNT(*) FROM applications WHERE student_id = :studentId");
    $req->execute([':studentId' => $studentId]);
    $stats['applications_sent'] = $req->fetchColumn();
    
    // 3. Accepted applications
    $req = $cnx->prepare("SELECT COUNT(*) FROM applications WHERE student_id = :studentId AND status = 'accepted'");
    $req->execute([':studentId' => $studentId]);
    $stats['applications_accepted'] = $req->fetchColumn();
    
    // 4. Notifications unread count
    $req = $cnx->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = (SELECT user_id FROM students WHERE id = :studentId) AND is_read = 0");
    $req->execute([':studentId' => $studentId]);
    $stats['unread_notifs'] = $req->fetchColumn();
    
    return $stats;
}

/**
 * Récupère toutes les offres ouvertes publiées par des entreprises vérifiées.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @return array Liste de toutes les offres d'emploi/stage actives.
 */
function getAllOffers($cnx) {
    $req = $cnx->prepare("SELECT o.*, c.company_name, c.is_verified 
                          FROM offers o 
                          JOIN companies c ON o.company_id = c.id 
                          WHERE o.status = 'open' AND c.is_verified = 1
                          ORDER BY o.created_at DESC");
    $req->execute();
    return $req->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Récupère les détails d'une offre spécifique par son ID.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $offerId ID de l'offre.
 * @return array|null Détails de l'offre ou null si non trouvée.
 */
function getOfferDetails($cnx, $offerId) {
    $req = $cnx->prepare("SELECT o.*, c.company_name, c.is_verified 
                          FROM offers o 
                          JOIN companies c ON o.company_id = c.id 
                          WHERE o.id = :id");
    $req->execute([':id' => $offerId]);
    return $req->fetch(PDO::FETCH_ASSOC);
}

/**
 * Récupère la liste des IDs des offres auxquelles l'étudiant a déjà postulé.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $studentId ID de l'étudiant.
 * @return int[] Liste des IDs d'offres.
 */
function getAppliedOfferIds($cnx, $studentId) {
    $req = $cnx->prepare("SELECT offer_id FROM applications WHERE student_id = :studentId");
    $req->execute([':studentId' => $studentId]);
    return $req->fetchAll(PDO::FETCH_COLUMN);
}

/**
 * Récupère la liste des IDs des offres marquées comme favorites par l'utilisateur.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $userId ID de l'utilisateur.
 * @return int[] Liste des IDs d'offres favorites.
 */
function getFavoriteOfferIds($cnx, $userId) {
    $req = $cnx->prepare("SELECT offer_id FROM favorites WHERE user_id = :userId");
    $req->execute([':userId' => $userId]);
    return $req->fetchAll(PDO::FETCH_COLUMN);
}

/**
 * Récupère le profil d'un étudiant par son ID utilisateur.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $userId ID de l'utilisateur.
 * @return array|bool Données du profil ou false.
 */
function getStudentProfile($cnx, $userId) {
    $req = $cnx->prepare("SELECT u.*, s.* FROM users u JOIN students s ON u.id = s.user_id WHERE u.id = :userId");
    $req->execute([':userId' => $userId]);
    return $req->fetch(PDO::FETCH_ASSOC);
}

/**
 * Récupère tous les cours approuvés disponibles sur la plateforme.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @return array Liste des cours.
 */
function getAllCourses($cnx) {
    $req = $cnx->prepare("SELECT c.*, u.name as creator_name 
                          FROM courses c 
                          JOIN users u ON c.creator_id = u.id 
                          WHERE c.status = 'approved'
                          ORDER BY c.created_at DESC");
    $req->execute();
    return $req->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Récupère les cours dans lesquels un étudiant est inscrit, incluant les détails du créateur.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $studentId ID de l'étudiant.
 * @return array Liste des cours suivis.
 */
function getEnrolledCourses($cnx, $studentId) {
    $req = $cnx->prepare("SELECT ce.*, c.title, c.category, c.level, c.duration, c.lessons_count, c.thumbnail, u.name as creator_name 
                          FROM course_enrollments ce 
                          JOIN courses c ON ce.course_id = c.id 
                          JOIN users u ON c.creator_id = u.id 
                          WHERE ce.student_id = :studentId 
                          ORDER BY ce.created_at DESC");
    $req->execute([':studentId' => $studentId]);
    return $req->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Récupère les cours créés par un utilisateur spécifique.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $userId ID de l'utilisateur créateur.
 * @return array Liste des cours créés.
 */
function getMyCreatedCourses($cnx, $userId) {
    if (!$userId) return [];
    $req = $cnx->prepare("SELECT c.*, u.name as creator_name, (SELECT COUNT(*) FROM lessons l JOIN course_modules m ON l.module_id = m.id WHERE m.course_id = c.id) as total_lessons
                          FROM courses c 
                          JOIN users u ON c.creator_id = u.id 
                          WHERE c.creator_id = :userId 
                          ORDER BY c.created_at DESC");
    $req->execute([':userId' => $userId]);
    return $req->fetchAll(PDO::FETCH_ASSOC);
}
/**
 * Récupère les projets d'un étudiant.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $studentId ID de l'étudiant.
 * @return array Liste des projets.
 */
function getStudentProjects($cnx, $studentId) {
    if (!$studentId) return [];
    $req = $cnx->prepare("SELECT * FROM projects WHERE student_id = :studentId ORDER BY created_at DESC");
    $req->execute([':studentId' => $studentId]);
    return $req->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Récupère les certificats externes (hors plateforme) d'un étudiant.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $studentId ID de l'étudiant.
 * @return array Liste des certificats externes.
 */
function getStudentExternalCertificates($cnx, $studentId) {
    if (!$studentId) return [];
    $req = $cnx->prepare("SELECT * FROM student_certificates WHERE student_id = :studentId ORDER BY created_at DESC");
    $req->execute([':studentId' => $studentId]);
    return $req->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Ajoute un nouveau projet pour un étudiant et lui attribue de l'XP.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $studentId ID de l'étudiant.
 * @param string $title Titre du projet.
 * @param string $description Description du projet.
 * @param string $link Lien vers le projet (GitHub, Portfolio, etc.).
 * @return bool True si l'ajout a réussi.
 */
function AddStudentProject($cnx, $studentId, $title, $description, $link) {
    $req = $cnx->prepare("INSERT INTO projects (student_id, title, description, link) VALUES (:studentId, :title, :description, :link)");
    $res = $req->execute([
        ":studentId" => $studentId,
        ":title" => $title,
        ":description" => $description,
        ":link" => $link
    ]);
    
    if ($res) {
        $userIdReq = $cnx->prepare("SELECT user_id FROM students WHERE id = :id");
        $userIdReq->execute([':id' => $studentId]);
        $userId = $userIdReq->fetchColumn();
        addXP($cnx, $userId, 100, "adding a new project");
    }
    return $res;
}

/**
 * Ajoute un certificat externe pour un étudiant et lui attribue de l'XP.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $studentId ID de l'étudiant.
 * @param string $title Nom de la certification.
 * @param string $issuer Organisme émetteur.
 * @param string $filePath Chemin vers le fichier du certificat.
 * @return bool True si l'ajout a réussi.
 */
function AddStudentExternalCertificate($cnx, $studentId, $title, $issuer, $filePath) {
    $req = $cnx->prepare("INSERT INTO student_certificates (student_id, title, issuer, file_path) VALUES (:studentId, :title, :issuer, :filePath)");
    $res = $req->execute([
        ":studentId" => $studentId,
        ":title" => $title,
        ":issuer" => $issuer,
        ":filePath" => $filePath
    ]);
    
    if ($res) {
        $userIdReq = $cnx->prepare("SELECT user_id FROM students WHERE id = :id");
        $userIdReq->execute([':id' => $studentId]);
        $userId = $userIdReq->fetchColumn();
        addXP($cnx, $userId, 100, "adding a certification");
    }
    return $res;
}
/**
 * Met à jour le chemin de l'avatar d'un étudiant.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $studentId ID de l'étudiant.
 * @param string $avatarPath Nouveau chemin de l'image.
 * @return bool True si la mise à jour a réussi.
 */
function UpdateStudentAvatar($cnx, $studentId, $avatarPath) {
    $req = $cnx->prepare("UPDATE students SET avatar_path = :path WHERE id = :id");
    return $req->execute([':path' => $avatarPath, ':id' => $studentId]);
}
/**
 * Crée un nouveau cours sur la plateforme (en attente d'approbation).
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $creatorId ID de l'utilisateur créateur.
 * @param string $title Titre du cours.
 * @param string $description Description détaillée.
 * @param string $category Catégorie du cours.
 * @param string $level Niveau requis (Beginner, Intermediate, Advanced).
 * @param string $duration Durée estimée.
 * @param string $thumbnail Chemin vers l'image de couverture.
 * @param int $price Prix du cours (0 pour gratuit).
 * @param string $minRank Rang minimum requis pour accéder au cours.
 * @return int|bool ID du cours créé ou false.
 */
function AddCourse($cnx, $creatorId, $title, $description, $category, $level, $duration, $thumbnail, $price = 0, $minRank = 'Bronze') {
    $req = $cnx->prepare("INSERT INTO courses (creator_id, title, description, category, level, duration, thumbnail, status, price, min_rank) 
                          VALUES (:creatorId, :title, :description, :category, :level, :duration, :thumbnail, 'pending', :price, :minRank)");
    $res = $req->execute([
        ':creatorId' => $creatorId,
        ':title' => $title,
        ':description' => $description,
        ':category' => $category,
        ':level' => $level,
        ':duration' => $duration,
        ':thumbnail' => $thumbnail,
        ':price' => $price,
        ':minRank' => $minRank
    ]);
    if ($res) {
        $courseId = $cnx->lastInsertId();
        addXP($cnx, $creatorId, 200, "creating a new course");
        return $courseId;
    }
    return false;
}

/**
 * Ajoute un module à un cours existant.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $courseId ID du cours.
 * @param string $title Titre du module.
 * @param int $position Position du module dans le cours (ordre d'affichage).
 * @return int|bool ID du module créé ou false.
 */
function AddModule($cnx, $courseId, $title, $position = 1) {
    if (!$courseId) return false;
    $req = $cnx->prepare("INSERT INTO course_modules (course_id, title, position) VALUES (:courseId, :title, :position)");
    $req->execute([':courseId' => $courseId, ':title' => $title, ':position' => $position]);
    return $cnx->lastInsertId();
}

/**
 * Ajoute une leçon à un module.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $moduleId ID du module.
 * @param string $title Titre de la leçon.
 * @param string $type Type de contenu (video, text, pdf, quiz).
 * @param string $content Contenu textuel (si applicable).
 * @param string $videoUrl URL de la vidéo interne.
 * @param string $pdfUrl URL du fichier PDF.
 * @param string $externalVideo URL d'une vidéo externe (YouTube, etc.).
 * @return int|bool ID de la leçon créée ou false.
 */
function AddLesson($cnx, $moduleId, $title, $type, $content = '', $videoUrl = '', $pdfUrl = '', $externalVideo = '') {
    $req = $cnx->prepare("INSERT INTO lessons (module_id, title, type, content, video_url, pdf_url, external_video_url) 
                          VALUES (:moduleId, :title, :type, :content, :videoUrl, :pdfUrl, :externalVideo)");
    $req->execute([
        ':moduleId' => $moduleId,
        ':title' => $title,
        ':type' => $type,
        ':content' => $content,
        ':videoUrl' => $videoUrl,
        ':pdfUrl' => $pdfUrl,
        ':externalVideo' => $externalVideo
    ]);
    return $cnx->lastInsertId();
}

/**
 * Ajoute une question de quiz à une leçon de type quiz.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $lessonId ID de la leçon.
 * @param string $question Libellé de la question.
 * @param string $optA Option A.
 * @param string $optB Option B.
 * @param string $optC Option C.
 * @param string $optD Option D.
 * @param string $correct Lettre de la bonne réponse (A, B, C ou D).
 * @return bool True si l'ajout a réussi.
 */
function AddQuizQuestion($cnx, $lessonId, $question, $optA, $optB, $optC, $optD, $correct) {
    $req = $cnx->prepare("INSERT INTO quiz_questions (lesson_id, question, option_a, option_b, option_c, option_d, correct_option) 
                          VALUES (:lessonId, :question, :a, :b, :c, :d, :correct)");
    return $req->execute([
        ':lessonId' => $lessonId,
        ':question' => $question,
        ':a' => $optA,
        ':b' => $optB,
        ':c' => $optC,
        ':d' => $optD,
        ':correct' => $correct
    ]);
}

/**
 * Récupère les informations détaillées d'un cours par son ID.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $courseId ID du cours.
 * @return array|null Données du cours ou null.
 */
function getCourseDetails($cnx, $courseId) {
    if (!$courseId) return null;
    $req = $cnx->prepare("SELECT c.*, u.name as creator_name, (SELECT COUNT(*) FROM lessons l JOIN course_modules m ON l.module_id = m.id WHERE m.course_id = c.id) as total_lessons
                          FROM courses c 
                          JOIN users u ON c.creator_id = u.id 
                          WHERE c.id = :id");
    $req->execute([':id' => $courseId]);
    return $req->fetch(PDO::FETCH_ASSOC);
}

/**
 * Récupère le programme complet d'un cours (Modules et leurs Leçons).
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $courseId ID du cours.
 * @return array Liste structurée des modules et leçons.
 */
function getCourseCurriculum($cnx, $courseId) {
    if (!$courseId) return [];
    $req = $cnx->prepare("SELECT * FROM course_modules WHERE course_id = :id ORDER BY position ASC");
    $req->execute([':id' => $courseId]);
    $modules = $req->fetchAll(PDO::FETCH_ASSOC);

    foreach ($modules as &$m) {
        $r = $cnx->prepare("SELECT * FROM lessons WHERE module_id = :mid ORDER BY id ASC");
        $r->execute([':mid' => $m['id']]);
        $m['lessons'] = $r->fetchAll(PDO::FETCH_ASSOC);
    }
    return $modules;
}

/**
 * Vérifie si un étudiant est inscrit à un cours donné.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $courseId ID du cours.
 * @param int $userId ID de l'utilisateur.
 * @return array|bool Données de l'inscription ou false.
 */
function checkEnrollment($cnx, $courseId, $userId) {
    if (!$courseId || !$userId) return false;
    $req = $cnx->prepare("SELECT ce.* FROM course_enrollments ce 
                          JOIN students s ON ce.student_id = s.id 
                          WHERE ce.course_id = :cid AND s.user_id = :uid");
    $req->execute([':cid' => $courseId, ':uid' => $userId]);
    return $req->fetch(PDO::FETCH_ASSOC);
}

/**
 * Inscrit un étudiant à un cours.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $courseId ID du cours.
 * @param int $studentId ID de l'étudiant.
 * @return bool True si l'inscription a réussi ou existait déjà.
 */
function enrollStudent($cnx, $courseId, $studentId) {
    if (!$courseId || !$studentId) return false;
    
    // Check if already enrolled
    $req = $cnx->prepare("SELECT id FROM course_enrollments WHERE course_id = :cid AND student_id = :sid");
    $req->execute([':cid' => $courseId, ':sid' => $studentId]);
    if ($req->fetch()) return true;

    $req = $cnx->prepare("INSERT INTO course_enrollments (course_id, student_id, progress, completed) VALUES (:cid, :sid, 0, 0)");
    return $req->execute([':cid' => $courseId, ':sid' => $studentId]);
}

/**
 * Récupère les détails d'une leçon par son ID.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $lessonId ID de la leçon.
 * @return array|null Données de la leçon ou null.
 */
function getLessonDetails($cnx, $lessonId) {
    if (!$lessonId) return null;
    $req = $cnx->prepare("SELECT * FROM lessons WHERE id = :id");
    $req->execute([':id' => $lessonId]);
    return $req->fetch(PDO::FETCH_ASSOC);
}

/**
 * Récupère les questions de quiz pour une leçon spécifique.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $lessonId ID de la leçon.
 * @return array Liste des questions de quiz.
 */
function getQuizQuestions($cnx, $lessonId) {
    if (!$lessonId) return [];
    $req = $cnx->prepare("SELECT * FROM quiz_questions WHERE lesson_id = :lid");
    $req->execute([':lid' => $lessonId]);
    return $req->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Marque une leçon comme terminée pour une inscription donnée.
 * Calcule la nouvelle progression du cours, attribue de l'XP et gère le bonus de fin de cours.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $enrollmentId ID de l'inscription au cours.
 * @param int $lessonId ID de la leçon terminée.
 * @return int Nouveau pourcentage de progression (0-100).
 */
function CompleteLesson($cnx, $enrollmentId, $lessonId) {
    // Record completion
    $req = $cnx->prepare("INSERT IGNORE INTO lesson_completions (enrollment_id, lesson_id) VALUES (:eid, :lid)");
    $req->execute([':eid' => $enrollmentId, ':lid' => $lessonId]);

    // Calculate progress
    $req = $cnx->prepare("SELECT course_id, student_id, completed FROM course_enrollments WHERE id = :eid");
    $req->execute([':eid' => $enrollmentId]);
    $enrollment = $req->fetch(PDO::FETCH_ASSOC);
    $courseId = $enrollment['course_id'];
    $studentId = $enrollment['student_id'];
    $alreadyCompleted = $enrollment['completed'];

    $req = $cnx->prepare("SELECT COUNT(*) FROM lessons l JOIN course_modules m ON l.module_id = m.id WHERE m.course_id = :cid");
    $req->execute([':cid' => $courseId]);
    $totalLessons = $req->fetchColumn();

    $req = $cnx->prepare("SELECT COUNT(*) FROM lesson_completions WHERE enrollment_id = :eid");
    $req->execute([':eid' => $enrollmentId]);
    $completedLessons = $req->fetchColumn();

    $progress = ($totalLessons > 0) ? round(($completedLessons / $totalLessons) * 100) : 0;
    $isCompleted = ($progress >= 100) ? 1 : 0;

    $req = $cnx->prepare("UPDATE course_enrollments SET progress = :prog, completed = :comp WHERE id = :eid");
    $req->execute([':prog' => $progress, ':comp' => $isCompleted, ':eid' => $enrollmentId]);

    // Reward XP for lesson completion
    $userIdReq = $cnx->prepare("SELECT user_id FROM students WHERE id = :id");
    $userIdReq->execute([':id' => $studentId]);
    $userId = $userIdReq->fetchColumn();
    addXP($cnx, $userId, 10, "completing a lesson");

    // Reward bonus XP for course completion
    if ($isCompleted && !$alreadyCompleted) {
        addXP($cnx, $userId, 300, "finishing the entire course! <i class='bi bi-mortarboard-fill'></i>");
    }

    return $progress;
}

/**
 * Met à jour manuellement la progression d'une inscription.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $enrollmentId ID de l'inscription.
 * @param int $progress Pourcentage de progression.
 * @param int $isCompleted Statut de complétion (0 ou 1).
 * @return bool True si la mise à jour a réussi.
 */
function UpdateEnrollmentProgress($cnx, $enrollmentId, $progress, $isCompleted = 0) {
    $req = $cnx->prepare("UPDATE course_enrollments SET progress = :progress, completed = :completed WHERE id = :id");
    return $req->execute([':progress' => $progress, ':completed' => $isCompleted, ':id' => $enrollmentId]);
}

/* ══════════════════════════════════════════════════════════════════════════
   MESSAGING FUNCTIONS
═══════════════════════════════════════════════════════════════════════════ */

/**
 * Récupère tous les contacts d'un utilisateur, incluant les infos d'entreprise, les messages non lus et le dernier message.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $userId ID de l'utilisateur.
 * @return array Liste des contacts triée par activité récente.
 */
function getUserContacts($cnx, $userId) {
    $req = $cnx->prepare("
        SELECT c.contact_id as id, u.name, u.role, u.avatar,
               comp.company_name,
               (SELECT COUNT(*) FROM messages m 
                WHERE m.sender_id = c.contact_id AND m.receiver_id = :uid AND m.is_read = 0) as unread,
               (SELECT m2.message FROM messages m2 
                WHERE (m2.sender_id = :uid2 AND m2.receiver_id = c.contact_id) 
                   OR (m2.sender_id = c.contact_id AND m2.receiver_id = :uid3) 
                ORDER BY m2.created_at DESC LIMIT 1) as last_message,
               (SELECT m3.created_at FROM messages m3 
                WHERE (m3.sender_id = :uid4 AND m3.receiver_id = c.contact_id) 
                   OR (m3.sender_id = c.contact_id AND m3.receiver_id = :uid5) 
                ORDER BY m3.created_at DESC LIMIT 1) as last_message_time
        FROM contacts c
        JOIN users u ON c.contact_id = u.id
        LEFT JOIN companies comp ON u.id = comp.user_id AND u.role = 'company'
        WHERE c.user_id = :uid6
        ORDER BY last_message_time DESC, c.created_at DESC
    ");
    $req->execute([
        ':uid'  => $userId, ':uid2' => $userId, ':uid3' => $userId,
        ':uid4' => $userId, ':uid5' => $userId, ':uid6' => $userId
    ]);
    $contacts = $req->fetchAll(PDO::FETCH_ASSOC);

    foreach ($contacts as &$c) {
        $c['display_name'] = ($c['role'] === 'company' && $c['company_name']) 
            ? $c['company_name'] 
            : $c['name'];
    }
    return $contacts;
}

/**
 * Récupère l'historique des messages entre deux utilisateurs.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $userId ID du premier utilisateur.
 * @param int $contactId ID du second utilisateur.
 * @param int $sinceId Filtrer par ID de message supérieur (pour polling/rafraîchissement).
 * @return array Liste des messages.
 */
function getMessagesBetween($cnx, $userId, $contactId, $sinceId = 0) {
    $req = $cnx->prepare("
        SELECT m.id, m.sender_id, m.receiver_id, m.message as content, m.is_read,
               DATE_FORMAT(m.created_at, '%H:%i') as time_fmt,
               DATE_FORMAT(m.created_at, '%Y-%m-%d') as date_key,
               m.created_at
        FROM messages m
        WHERE ((m.sender_id = :uid AND m.receiver_id = :cid) 
            OR (m.sender_id = :cid2 AND m.receiver_id = :uid2))
          AND m.id > :since
        ORDER BY m.created_at ASC
    ");
    $req->execute([
        ':uid' => $userId, ':cid' => $contactId,
        ':cid2' => $contactId, ':uid2' => $userId,
        ':since' => (int)$sinceId
    ]);
    return $req->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Envoie un nouveau message entre deux utilisateurs.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $senderId ID de l'expéditeur.
 * @param int $receiverId ID du destinataire.
 * @param string $message Contenu du message.
 * @return int|bool ID du message envoyé ou false.
 */
function sendMessage($cnx, $senderId, $receiverId, $message) {
    $req = $cnx->prepare("INSERT INTO messages (sender_id, receiver_id, message, is_read) VALUES (:sid, :rid, :msg, 0)");
    $req->execute([':sid' => $senderId, ':rid' => $receiverId, ':msg' => $message]);
    return $cnx->lastInsertId();
}

/**
 * Marque tous les messages reçus d'un contact spécifique comme "lus".
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $userId ID de l'utilisateur qui lit les messages.
 * @param int $contactId ID de l'expéditeur.
 * @return bool True si l'opération a réussi.
 */
function markMessagesRead($cnx, $userId, $contactId) {
    $req = $cnx->prepare("UPDATE messages SET is_read = 1 WHERE sender_id = :cid AND receiver_id = :uid AND is_read = 0");
    return $req->execute([':cid' => $contactId, ':uid' => $userId]);
}

/**
 * Ajoute une relation bidirectionnelle entre deux utilisateurs dans la table des contacts.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $userId ID du premier utilisateur.
 * @param int $contactId ID du second utilisateur.
 * @return bool True si l'ajout a été tenté (utilise INSERT IGNORE).
 */
function addUserContact($cnx, $userId, $contactId) {
    if ($userId == $contactId) return false;

    $req = $cnx->prepare("INSERT IGNORE INTO contacts (user_id, contact_id) VALUES (:uid, :cid)");
    $req->execute([':uid' => $userId, ':cid' => $contactId]);

    $req2 = $cnx->prepare("INSERT IGNORE INTO contacts (user_id, contact_id) VALUES (:cid, :uid)");
    $req2->execute([':cid' => $contactId, ':uid' => $userId]);

    return true;
}

/**
 * Recherche des utilisateurs (étudiants ou entreprises) pour démarrer une conversation.
 * Exclut l'utilisateur actuel et les comptes inactifs.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $userId ID de l'utilisateur qui effectue la recherche.
 * @param string $query Terme de recherche.
 * @return array Liste des utilisateurs correspondants avec leur nom d'affichage.
 */
function searchUsersForMessaging($cnx, $userId, $query) {
    $req = $cnx->prepare("
        SELECT u.id, u.name, u.role, u.avatar, comp.company_name
        FROM users u
        LEFT JOIN companies comp ON u.id = comp.user_id AND u.role = 'company'
        WHERE u.id != :uid 
          AND u.status = 'active'
          AND (u.name LIKE :q OR comp.company_name LIKE :q2)
        LIMIT 15
    ");
    $req->execute([':uid' => $userId, ':q' => "%$query%", ':q2' => "%$query%"]);
    $users = $req->fetchAll(PDO::FETCH_ASSOC);

    foreach ($users as &$u) {
        $u['display_name'] = ($u['role'] === 'company' && $u['company_name']) 
            ? $u['company_name'] 
            : $u['name'];
    }
    return $users;
}

/**
 * Envoie une invitation de contact à un autre utilisateur.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $senderId ID de l'expéditeur.
 * @param int $receiverId ID du destinataire.
 * @return array Résultat de l'opération (success: bool, message: string optionnel).
 */
function sendUserInvitation($cnx, $senderId, $receiverId) {
    if ($senderId == $receiverId) return ['success' => false, 'message' => 'Cannot invite yourself'];
    
    // Check for existing invitation
    $req = $cnx->prepare("SELECT id FROM invitations WHERE sender_id = :sid AND receiver_id = :rid AND status = 'pending'");
    $req->execute([':sid' => $senderId, ':rid' => $receiverId]);
    if ($req->fetch()) return ['success' => false, 'message' => 'Invitation already sent'];

    $req = $cnx->prepare("INSERT INTO invitations (sender_id, receiver_id, status) VALUES (:sid, :rid, 'pending')");
    $req->execute([':sid' => $senderId, ':rid' => $receiverId]);
    return ['success' => true];
}

/**
 * Compte le nombre total de messages non lus pour un utilisateur donné.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $userId ID de l'utilisateur.
 * @return int Nombre de messages non lus.
 */
function getUnreadMessageCount($cnx, $userId) {
    $req = $cnx->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = :uid AND is_read = 0");
    $req->execute([':uid' => $userId]);
    return (int)$req->fetchColumn();
}

/* ══════════════════════════════════════════════════════════════════════════
   LEADERBOARD FUNCTIONS
═══════════════════════════════════════════════════════════════════════════ */

/**
 * Récupère tous les étudiants actifs classés par XP décroissant pour le classement général.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @return array Liste des étudiants avec leurs stats de progression.
 */
function getLeaderboard($cnx) {
    $req = $cnx->prepare("
        SELECT u.id as user_id, u.name, u.avatar, u.created_at,
               s.id as student_id, s.xp, s.university, s.specialty, s.rating,
               (SELECT COUNT(*) FROM applications a WHERE a.student_id = s.id) as total_apps,
               (SELECT COUNT(*) FROM course_enrollments ce WHERE ce.student_id = s.id AND ce.completed = 1) as courses_completed
        FROM users u
        JOIN students s ON u.id = s.user_id
        WHERE u.role = 'student' AND u.status = 'active'
        ORDER BY s.xp DESC
    ");
    $req->execute();
    return $req->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Calcule le rang (position numérique) d'un étudiant spécifique dans le classement.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $studentId ID de l'étudiant.
 * @return int Position dans le classement (1 étant le premier).
 */
function getStudentRank($cnx, $studentId) {
    $students = getLeaderboard($cnx);
    foreach ($students as $i => $s) {
        if ((int)$s['student_id'] === (int)$studentId) {
            return $i + 1;
        }
    }
    return count($students);
}

/**
 * Récupère tous les niveaux d'XP définis en base de données.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @return array Liste des paliers d'XP.
 */
function getXpLevels($cnx) {
    $req = $cnx->prepare("SELECT * FROM xp_levels ORDER BY min_xp ASC");
    $req->execute();
    return $req->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Calcule les informations de rang basées sur un montant d'XP (rang actuel, prochain rang, progression).
 * 
 * @param int $xp Montant d'XP actuel.
 * @param array $xpLevels Liste des paliers d'XP.
 * @return array Détails du rang et progression vers le suivant.
 */
function getRankInfo($xp, $xpLevels) {
    $current = $xpLevels[0]; // Default to first level
    $next = null;
    
    for ($i = 0; $i < count($xpLevels); $i++) {
        if ($xp >= $xpLevels[$i]['min_xp']) {
            $current = $xpLevels[$i];
            $next = isset($xpLevels[$i + 1]) ? $xpLevels[$i + 1] : null;
        }
    }
    
    return [
        'current' => $current,
        'next' => $next,
        'xp_to_next' => $next ? ($next['min_xp'] - $xp) : 0,
        'progress' => $next ? min(100, (($xp - $current['min_xp']) / ($next['min_xp'] - $current['min_xp'])) * 100) : 100
    ];
}

/**
 * Calcule le montant total d'XP distribué à tous les étudiants de la plateforme.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @return int Somme totale des XP.
 */
function getTotalDistributedXP($cnx) {
    $req = $cnx->prepare("SELECT COALESCE(SUM(xp), 0) FROM students");
    $req->execute();
    return (int)$req->fetchColumn();
}

/**
 * Compte le nombre total d'étudiants actifs sur la plateforme.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @return int Nombre d'étudiants.
 */
function getTotalStudentCount($cnx) {
    $req = $cnx->prepare("SELECT COUNT(*) FROM students s JOIN users u ON s.user_id = u.id WHERE u.role = 'student' AND u.status = 'active'");
    $req->execute();
    return (int)$req->fetchColumn();
}

/**
 * Détermine le niveau d'activité d'un étudiant selon ses candidatures et ses cours terminés.
 * 
 * @param int $totalApps Nombre de candidatures.
 * @param int $coursesCompleted Nombre de cours terminés.
 * @return string Niveau d'activité (ex: 'Very Active', 'New').
 */
function getActivityLevel($totalApps, $coursesCompleted) {
    $score = $totalApps + ($coursesCompleted * 2);
    if ($score >= 10) return 'Very Active';
    if ($score >= 5) return 'Active';
    if ($score >= 2) return 'Moderate';
    if ($score >= 1) return 'Low';
    return 'New';
}

/* ─── NOTIFICATION FUNCTIONS ────────────────────────────────────────── */

/**
 * Récupère les notifications d'un utilisateur avec possibilité de filtrer par type ou statut de lecture.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $userId ID de l'utilisateur.
 * @param string $filter Filtre de recherche ('unread', 'application', 'message', 'system', 'all').
 * @return array Liste des notifications filtrées.
 */
function getNotifications($cnx, $userId, $filter = 'all') {
    if ($filter === 'unread') {
        $req = $cnx->prepare("SELECT * FROM notifications
                              WHERE user_id = :uid AND is_read = 0
                              ORDER BY created_at DESC");
        $req->execute([':uid' => $userId]);
    } elseif (in_array($filter, ['application', 'message', 'system'])) {
        $req = $cnx->prepare("SELECT * FROM notifications
                              WHERE user_id = :uid AND type = :type
                              ORDER BY created_at DESC");
        $req->execute([':uid' => $userId, ':type' => $filter]);
    } else {
        $req = $cnx->prepare("SELECT * FROM notifications
                              WHERE user_id = :uid
                              ORDER BY created_at DESC");
        $req->execute([':uid' => $userId]);
    }
    return $req->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Crée et enregistre une nouvelle notification pour un utilisateur.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $userId ID du destinataire.
 * @param string $title Titre de la notification.
 * @param string $message Corps du message (HTML nettoyé).
 * @param string $type Type de notification ('system', 'application', 'message').
 * @param string|null $link Lien optionnel vers une page spécifique.
 * @return bool True si la création a réussi.
 */
function createNotification($cnx, $userId, $title, $message, $type = 'system', $link = null) {
    $req = $cnx->prepare("INSERT INTO notifications (user_id, title, message, type, link, is_read, created_at)
                          VALUES (:user_id, :title, :message, :type, :link, 0, NOW())");
    $res = $req->execute([
        ':user_id' => $userId,
        ':title'   => strip_tags($title),
        ':message' => strip_tags($message),
        ':type'    => $type,
        ':link'    => $link
    ]);
    return $res;
}

/**
 * Marque une notification spécifique comme lue.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $notifId ID de la notification.
 * @return bool True si l'opération a réussi.
 */
function markNotificationAsRead($cnx, $notifId) {
    $sql = "UPDATE notifications SET is_read = 1 WHERE id = ?";
    $stmt = $cnx->prepare($sql);
    return $stmt->execute([$notifId]);
}

/**
 * Marque toutes les notifications d'un utilisateur comme lues.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $userId ID de l'utilisateur.
 * @return bool True si l'opération a réussi.
 */
function markAllNotificationsAsRead($cnx, $userId) {
    $sql = "UPDATE notifications SET is_read = 1 WHERE user_id = ?";
    $stmt = $cnx->prepare($sql);
    return $stmt->execute([$userId]);
}

/**
 * Supprime une notification de la base de données.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $notifId ID de la notification.
 * @return bool True si la suppression a réussi.
 */
function deleteNotification($cnx, $notifId) {
    $sql = "DELETE FROM notifications WHERE id = ?";
    $stmt = $cnx->prepare($sql);
    return $stmt->execute([$notifId]);
}

/**
 * Compte le nombre de notifications non lues pour un utilisateur.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $userId ID de l'utilisateur.
 * @return int Nombre de notifications non lues.
 */
function getUnreadNotificationsCount($cnx, $userId) {
    $sql = "SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0";
    $stmt = $cnx->prepare($sql);
    $stmt->execute([$userId]);
    return $stmt->fetchColumn();
}

/**
 * Ajoute de l'XP à un étudiant, envoie une notification et gère le changement de rang/badge si nécessaire.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $userId ID de l'utilisateur.
 * @param int $amount Montant d'XP à ajouter.
 * @param string $reason Raison du gain d'XP (pour la notification).
 * @return bool True si l'opération a réussi.
 */
function addXP($cnx, $userId, $amount, $reason = "") {
    if ($amount <= 0) return false;

    $reqCurrent = $cnx->prepare("SELECT xp FROM students WHERE user_id = :userId");
    $reqCurrent->execute([':userId' => $userId]);
    $oldXp = (int)$reqCurrent->fetchColumn();
    $newXp = $oldXp + $amount;

    $req = $cnx->prepare("UPDATE students SET xp = :newXp WHERE user_id = :userId");
    $res = $req->execute([':newXp' => $newXp, ':userId' => $userId]);

    if ($res && $reason) {
        createNotification($cnx, $userId, "XP Gagné ✨", "Tu as gagné +$amount XP pour $reason.", "system");

        $oldRank = calculateBadge($oldXp);
        $newRank = calculateBadge($newXp);
        if ($oldRank !== $newRank) {
            createNotification($cnx, $userId, "Rang supérieur 🏆", "Félicitations ! Tu es maintenant $newRank.", "system");
        }
        return true;
    }

    return false;
}

/**
 * Gère l'attribution quotidienne d'XP pour l'activité/connexion.
 * Vérifie si l'utilisateur a déjà reçu son bonus aujourd'hui.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $userId ID de l'utilisateur.
 * @return bool True si l'XP a été attribuée aujourd'hui.
 */
function handleDailyXP($cnx, $userId) {
    // Check if user already got XP today
    $req = $cnx->prepare("SELECT last_daily_xp FROM students WHERE user_id = :userId");
    $req->execute([':userId' => $userId]);
    $lastDaily = $req->fetchColumn();

    $today = date('Y-m-d');
    if ($lastDaily !== $today) {
        // Update last_daily_xp and add 20 XP
        $reqUpdate = $cnx->prepare("UPDATE students SET last_daily_xp = :today WHERE user_id = :userId");
        if ($reqUpdate->execute([':today' => $today, ':userId' => $userId])) {
            addXP($cnx, $userId, 20, "daily activity");
            return true;
        }
    }
    return false;
}

/**
 * Détermine le nom du badge/rang basé sur le montant total d'XP.
 * 
 * @param int $xp Montant d'XP.
 * @return string Nom du badge (Bronze, Silver, Gold, Platinum, Diamond).
 */
function calculateBadge($xp) {
    if ($xp >= 2500) return 'Diamond';
    if ($xp >= 1500) return 'Platinum';
    if ($xp >= 700) return 'Gold';
    if ($xp >= 200) return 'Silver';
    return 'Bronze';
}

/* ============================================================
   USERS — TP4 CRUD COMPLET
============================================================ */

/**
 * Récupère un utilisateur par son ID et retourne un objet User (style TP4).
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $id ID de l'utilisateur.
 * @return User|bool Objet User ou false si non trouvé.
 */
function getUserById($cnx, $id) {
    $req = $cnx->prepare("SELECT * FROM users WHERE id = :id");
    $req->execute([':id' => $id]);
    $row = $req->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        $user = new User(
            $row['name'],
            $row['email'],
            $row['password'],
            $row['role'],
            $row['email_verified'],
            $row['status'],
            $row['created_at']
        );
        $user->id = $row['id'];
        return $user;
    }
    return false;
}

/**
 * Met à jour les informations de base d'un utilisateur (style TP4).
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param array $data Données de mise à jour (id, name, email, role, status).
 * @return bool True si la mise à jour a réussi.
 */
function UpdateUser($cnx, $data) {
    $req = $cnx->prepare("UPDATE users SET name = :name, email = :email, role = :role, status = :status WHERE id = :id");
    $res = $req->execute([
        ':name'   => $data['name'],
        ':email'  => $data['email'],
        ':role'   => $data['role'],
        ':status' => $data['status'],
        ':id'     => $data['id']
    ]);
    return $res;
}

/**
 * Supprime un utilisateur de la base de données (style TP4).
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $id ID de l'utilisateur à supprimer.
 * @return bool True si la suppression a réussi.
 */
function DeleteUser($cnx, $id) {
    $req = $cnx->prepare("DELETE FROM users WHERE id = :id");
    $res = $req->execute([':id' => $id]);
    return $res;
}

/* ============================================================
   OFFERS — TP4 CRUD (fonctions non-dupliquées)
   NOTE: createOffer(), updateOffer(), deleteOffer() sont dans
         company_traitement.php — NE PAS les redéclarer ici.
============================================================ */

/**
 * Recherche des offres par mot-clé dans le titre ou la description (style TP4).
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param string $keyword Mot-clé de recherche.
 * @return array Liste des offres correspondantes.
 */
function searchOffers($cnx, $keyword) {
    $req = $cnx->prepare("SELECT o.*, c.company_name, c.is_verified 
                          FROM offers o 
                          JOIN companies c ON o.company_id = c.id 
                          WHERE (o.title LIKE :kw OR o.description LIKE :kw2) 
                            AND o.status = 'open' AND c.is_verified = 1
                          ORDER BY o.created_at DESC");
    $req->execute([':kw' => "%" . $keyword . "%", ':kw2' => "%" . $keyword . "%"]);
    return $req->fetchAll(PDO::FETCH_ASSOC);
}

/* ============================================================
   APPLICATIONS — TP4 CRUD (fonctions non-dupliquées)
   NOTE: updateApplicationStatus() est dans company_traitement.php
============================================================ */

/**
 * Ajoute une nouvelle candidature pour une offre (style TP4).
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param array $data Données de la candidature (offer_id, student_id, cover_letter, status).
 * @return bool True si l'ajout a réussi.
 */
function AddApplication($cnx, $data) {
    $req = $cnx->prepare("INSERT INTO applications (offer_id, student_id, cover_letter, status, created_at) 
                          VALUES (:offer_id, :student_id, :cover_letter, :status, NOW())");
    $res = $req->execute([
        ':offer_id'     => $data['offer_id'],
        ':student_id'   => $data['student_id'],
        ':cover_letter' => $data['cover_letter'] ?? '',
        ':status'       => $data['status'] ?? 'pending'
    ]);

    if ($res) {
        // Reward XP to the company for receiving an application
        $reqComp = $cnx->prepare("SELECT o.company_id, c.user_id 
                                  FROM offers o 
                                  JOIN companies c ON o.company_id = c.id 
                                  WHERE o.id = :oid");
        $reqComp->execute([':oid' => $data['offer_id']]);
        $compInfo = $reqComp->fetch(PDO::FETCH_ASSOC);
        
        if ($compInfo) {
            if (function_exists('addCompanyXP')) {
                addCompanyXP($cnx, $compInfo['company_id'], $compInfo['user_id'], 20, "Réception d'une nouvelle candidature");
            } else {
                $cnx->prepare("UPDATE companies SET xp = xp + 20 WHERE id = ?")->execute([$compInfo['company_id']]);
            }
        }
    }

    return $res;
}

/**
 * Récupère toutes les candidatures de la plateforme (style TP4).
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @return array Liste de toutes les candidatures.
 */
function getAllApplications($cnx) {
    $req = $cnx->prepare("SELECT a.*, o.title AS job_title, u.name AS student_name 
                          FROM applications a 
                          JOIN offers o ON a.offer_id = o.id 
                          JOIN students s ON a.student_id = s.id 
                          JOIN users u ON s.user_id = u.id 
                          ORDER BY a.created_at DESC");
    $req->execute();
    return $req->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Récupère les candidatures déposées par un étudiant spécifique (style TP4).
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $studentId ID de l'étudiant.
 * @return array Liste des candidatures de l'étudiant.
 */
function getApplicationsByStudent($cnx, $studentId) {
    $req = $cnx->prepare("SELECT a.*, o.title AS job_title, c.company_name 
                          FROM applications a 
                          JOIN offers o ON a.offer_id = o.id 
                          JOIN companies c ON o.company_id = c.id 
                          WHERE a.student_id = :sid 
                          ORDER BY a.created_at DESC");
    $req->execute([':sid' => $studentId]);
    return $req->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Récupère les candidatures reçues pour une offre spécifique (style TP4).
 * Triées par score de correspondance (match_score) et date.
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $offerId ID de l'offre.
 * @return array Liste des candidatures pour cette offre.
 */
function getApplicationsByOffer($cnx, $offerId) {
    $req = $cnx->prepare("SELECT a.*, u.name AS student_name, u.email AS student_email 
                          FROM applications a 
                          JOIN students s ON a.student_id = s.id 
                          JOIN users u ON s.user_id = u.id 
                          WHERE a.offer_id = :oid 
                          ORDER BY a.match_score DESC, a.created_at DESC");
    $req->execute([':oid' => $offerId]);
    return $req->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Supprime une candidature (style TP4).
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $id ID de la candidature.
 * @return bool True si la suppression a réussi.
 */
function DeleteApplication($cnx, $id) {
    $req = $cnx->prepare("DELETE FROM applications WHERE id = :id");
    $res = $req->execute([':id' => $id]);
    return $res;
}

/* ============================================================
   COURSES — TP4 CRUD (fonctions non-dupliquées)
   NOTE: admin_deleteCourse() est dans admin_traitement.php
============================================================ */

/**
 * Recherche des cours par mot-clé (style TP4).
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param string $keyword Mot-clé de recherche.
 * @return array Liste des cours trouvés.
 */
function searchCourses($cnx, $keyword) {
    $req = $cnx->prepare("SELECT c.*, u.name as creator_name 
                          FROM courses c 
                          JOIN users u ON c.creator_id = u.id 
                          WHERE (c.title LIKE :kw OR c.description LIKE :kw2) 
                            AND c.status = 'approved'
                          ORDER BY c.created_at DESC");
    $req->execute([':kw' => "%" . $keyword . "%", ':kw2' => "%" . $keyword . "%"]);
    return $req->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Met à jour les informations d'un cours (style TP4).
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param array $data Données de mise à jour (id, title, description, category, level, status).
 * @return bool True si la mise à jour a réussi.
 */
function UpdateCourse($cnx, $data) {
    $req = $cnx->prepare("UPDATE courses 
                          SET title = :title, description = :description, 
                              category = :category, level = :level, status = :status 
                          WHERE id = :id");
    $res = $req->execute([
        ':title'       => $data['title'],
        ':description' => $data['description'],
        ':category'    => $data['category'],
        ':level'       => $data['level'],
        ':status'      => $data['status'],
        ':id'          => $data['id']
    ]);
    return $res;
}

/**
 * Supprime un cours et toutes ses données liées : modules, leçons et inscriptions (style TP4).
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $id ID du cours à supprimer.
 * @return bool True si la suppression complète a réussi.
 */
function DeleteCourse($cnx, $id) {
    // Delete related enrollments, modules, lessons
    $modules = $cnx->prepare("SELECT id FROM course_modules WHERE course_id = :id");
    $modules->execute([':id' => $id]);
    $moduleIds = $modules->fetchAll(PDO::FETCH_COLUMN);

    if (!empty($moduleIds)) {
        $placeholders = implode(',', array_fill(0, count($moduleIds), '?'));
        $req0 = $cnx->prepare("DELETE FROM lessons WHERE module_id IN ($placeholders)");
        $req0->execute($moduleIds);
    }

    $req1 = $cnx->prepare("DELETE FROM course_modules WHERE course_id = :id");
    $req1->execute([':id' => $id]);

    $req2 = $cnx->prepare("DELETE FROM course_enrollments WHERE course_id = :id");
    $req2->execute([':id' => $id]);

    $req3 = $cnx->prepare("DELETE FROM courses WHERE id = :id");
    $res = $req3->execute([':id' => $id]);
    return $res;
}

/* ============================================================
   NOTIFICATIONS — TP4 ALIASES
============================================================ */

/**
 * Ajoute une notification (Alias style TP4 pour createNotification).
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $userId ID du destinataire.
 * @param string $title Titre.
 * @param string $message Message.
 * @param string $type Type d'info.
 * @return bool
 */
function AddNotification($cnx, $userId, $title, $message, $type = 'info') {
    return createNotification($cnx, $userId, $title, $message, $type);
}

/**
 * Récupère les notifications d'un utilisateur (Alias style TP4 pour getNotifications).
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $userId ID de l'utilisateur.
 * @return array
 */
function getNotificationsByUser($cnx, $userId) {
    return getNotifications($cnx, $userId, 'all');
}

/**
 * Marque une notification comme lue (Alias style TP4 pour markNotificationAsRead).
 * 
 * @param PDO $cnx Connexion à la base de données.
 * @param int $id ID de la notification.
 * @return bool
 */
function markNotificationRead($cnx, $id) {
    return markNotificationAsRead($cnx, $id);
}

?>


