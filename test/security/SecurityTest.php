<?php

namespace Tests\Security;

use PDO;
use PHPUnit\Framework\TestCase;

if (!defined('TESTING_MODE')) {
    define('TESTING_MODE', true);
}

if (!function_exists('AddUser')) {
    require_once __DIR__ . '/../../controller/traitement.php';
}
if (!function_exists('createOffer')) {
    require_once __DIR__ . '/../../controller/company_traitement.php';
}
if (!function_exists('admin_updateUserStatus')) {
    require_once __DIR__ . '/../../controller/admin_traitement.php';
}

class SecurityTest extends TestCase
{
    private PDO $cnx;

    protected function setUp(): void
    {
        $this->cnx = new PDO('sqlite::memory:');
        $this->cnx->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->cnx->sqliteCreateFunction('NOW', static fn() => date('Y-m-d H:i:s'), 0);
        $this->cnx->sqliteCreateFunction('CURDATE', static fn() => date('Y-m-d'), 0);
        $this->cnx->sqliteCreateFunction('DATE_FORMAT', static function ($date, $format) {
            $phpFormat = str_replace(['%H', '%i', '%Y', '%m', '%d'], ['H', 'i', 'Y', 'm', 'd'], $format);
            return date($phpFormat, strtotime($date));
        }, 2);

        $this->cnx->exec("
            CREATE TABLE users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT,
                email TEXT UNIQUE,
                password TEXT,
                avatar TEXT,
                role TEXT DEFAULT 'student',
                email_verified INTEGER DEFAULT 0,
                status TEXT DEFAULT 'active',
                created_at TEXT DEFAULT (datetime('now'))
            );
            CREATE TABLE students (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER UNIQUE,
                university TEXT DEFAULT '',
                specialty TEXT DEFAULT '',
                skills TEXT DEFAULT '',
                level TEXT DEFAULT '',
                bio TEXT DEFAULT '',
                rank TEXT DEFAULT 'Bronze',
                xp INTEGER DEFAULT 0,
                rating REAL DEFAULT 0,
                last_daily_xp TEXT,
                avatar_path TEXT
            );
            CREATE TABLE companies (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER,
                company_name TEXT,
                sector TEXT DEFAULT '',
                location TEXT DEFAULT '',
                description TEXT DEFAULT '',
                website TEXT DEFAULT '',
                phone TEXT DEFAULT '',
                size TEXT,
                founded_year INTEGER,
                linkedin TEXT DEFAULT '',
                logo TEXT,
                cover_image TEXT,
                status TEXT DEFAULT 'active',
                is_verified INTEGER DEFAULT 0,
                xp INTEGER DEFAULT 0,
                rating REAL DEFAULT 0
            );
            CREATE TABLE notifications (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER,
                title TEXT,
                message TEXT,
                type TEXT DEFAULT 'system',
                link TEXT,
                is_read INTEGER DEFAULT 0,
                created_at TEXT DEFAULT (datetime('now'))
            );
            CREATE TABLE offers (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                company_id INTEGER,
                title TEXT,
                description TEXT,
                type TEXT DEFAULT 'internship',
                location TEXT DEFAULT '',
                required_level TEXT DEFAULT 'Junior',
                skills TEXT DEFAULT '',
                budget REAL DEFAULT 0,
                deadline TEXT,
                slots INTEGER DEFAULT 1,
                remote INTEGER DEFAULT 0,
                status TEXT DEFAULT 'open',
                created_at TEXT DEFAULT (datetime('now'))
            );
            CREATE TABLE applications (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                offer_id INTEGER,
                student_id INTEGER,
                cover_letter TEXT DEFAULT '',
                status TEXT DEFAULT 'pending',
                match_score INTEGER DEFAULT 0,
                created_at TEXT DEFAULT (datetime('now'))
            );
            CREATE TABLE xp_transactions (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER,
                amount INTEGER,
                reason TEXT,
                created_at TEXT DEFAULT (datetime('now'))
            );
            CREATE TABLE courses (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                creator_id INTEGER,
                title TEXT,
                description TEXT,
                category TEXT,
                level TEXT,
                duration TEXT,
                lessons_count INTEGER DEFAULT 0,
                thumbnail TEXT,
                status TEXT DEFAULT 'pending',
                price REAL DEFAULT 0,
                min_rank TEXT DEFAULT 'Bronze',
                created_at TEXT DEFAULT (datetime('now'))
            );
            CREATE TABLE course_modules (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                course_id INTEGER,
                title TEXT,
                position INTEGER DEFAULT 1
            );
            CREATE TABLE lessons (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                module_id INTEGER,
                title TEXT,
                type TEXT,
                content TEXT,
                video_url TEXT,
                pdf_url TEXT,
                external_video_url TEXT
            );
            CREATE TABLE course_enrollments (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                course_id INTEGER,
                student_id INTEGER,
                progress INTEGER DEFAULT 0,
                completed INTEGER DEFAULT 0,
                created_at TEXT DEFAULT (datetime('now'))
            );
            CREATE TABLE favorites (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER,
                offer_id INTEGER
            );
            CREATE TABLE ratings (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                from_user INTEGER,
                to_user INTEGER,
                offer_id INTEGER,
                stars INTEGER,
                comment TEXT,
                created_at TEXT DEFAULT (datetime('now'))
            );
            CREATE TABLE activity_logs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER,
                action TEXT,
                details TEXT,
                created_at TEXT DEFAULT (datetime('now'))
            );
            CREATE TABLE projects (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                student_id INTEGER,
                title TEXT,
                description TEXT,
                link TEXT,
                created_at TEXT DEFAULT (datetime('now'))
            );
            CREATE TABLE student_certificates (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                student_id INTEGER,
                title TEXT,
                issuer TEXT,
                file_path TEXT,
                created_at TEXT DEFAULT (datetime('now'))
            );
            CREATE TABLE quiz_questions (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                lesson_id INTEGER,
                question TEXT,
                option_a TEXT,
                option_b TEXT,
                option_c TEXT,
                option_d TEXT,
                correct_option TEXT
            );
            CREATE TABLE xp_levels (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT,
                min_xp INTEGER,
                color TEXT
            );
            CREATE TABLE messages (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                sender_id INTEGER,
                receiver_id INTEGER,
                message TEXT,
                is_read INTEGER DEFAULT 0,
                created_at TEXT DEFAULT (datetime('now'))
            );
            CREATE TABLE contacts (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER,
                contact_id INTEGER,
                created_at TEXT DEFAULT (datetime('now')),
                UNIQUE(user_id, contact_id)
            );
            CREATE TABLE invitations (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                sender_id INTEGER,
                receiver_id INTEGER,
                status TEXT DEFAULT 'pending',
                created_at TEXT DEFAULT (datetime('now'))
            );
            CREATE TABLE interviews (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                application_id INTEGER,
                company_id INTEGER,
                student_id INTEGER,
                scheduled_at TEXT,
                type TEXT,
                link TEXT,
                notes TEXT,
                status TEXT DEFAULT 'scheduled',
                created_at TEXT DEFAULT (datetime('now'))
            );
        ");
    }

    /**
     * @group security
     */
    public function testAddUserHashesPasswordAndAllowsOnlyValidPassword(): void
    {
        $created = AddUser($this->cnx, [
            'user_name' => 'Secure Student',
            'email' => 'secure.student@test.com',
            'password' => 'plain-secret',
            'role' => 'student',
        ]);

        $storedPassword = $this->cnx
            ->query("SELECT password FROM users WHERE email = 'secure.student@test.com'")
            ->fetchColumn();

        $validLogin = ConnectUser($this->cnx, [
            'email' => 'secure.student@test.com',
            'password' => 'plain-secret',
        ]);
        $invalidLogin = ConnectUser($this->cnx, [
            'email' => 'secure.student@test.com',
            'password' => 'wrong-secret',
        ]);

        $this->assertTrue($created);
        $this->assertNotSame('plain-secret', $storedPassword);
        $this->assertTrue(password_verify('plain-secret', $storedPassword));
        $this->assertIsArray($validLogin);
        $this->assertFalse($invalidLogin);
    }

    /**
     * @group security
     */
    public function testBlockedUserCannotAuthenticate(): void
    {
        $this->cnx->prepare(
            "INSERT INTO users (name, email, password, role, status) VALUES (?, ?, ?, 'student', 'blocked')"
        )->execute(['Blocked User', 'blocked@test.com', password_hash('secret', PASSWORD_DEFAULT)]);

        $login = ConnectUser($this->cnx, [
            'email' => 'blocked@test.com',
            'password' => 'secret',
        ]);

        $this->assertSame('account_blocked', $login);
    }

    /**
     * @group security
     */
    public function testDuplicateEmailRegistrationFailsWithoutCreatingSecondAccount(): void
    {
        $payload = [
            'user_name' => 'Duplicate User',
            'email' => 'duplicate@test.com',
            'password' => 'secret',
            'role' => 'student',
        ];

        $firstCreated = AddUser($this->cnx, $payload);
        $this->cnx->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_SILENT);
        $secondCreated = AddUser($this->cnx, $payload);
        $this->cnx->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $this->assertTrue($firstCreated);
        $this->assertFalse($secondCreated);
        $this->assertSame(1, (int)$this->cnx->query("SELECT COUNT(*) FROM users WHERE email = 'duplicate@test.com'")->fetchColumn());
        $this->assertSame(1, (int)$this->cnx->query('SELECT COUNT(*) FROM students')->fetchColumn());
    }

    /**
     * @group security
     */
    public function testSearchUsersUsesPreparedStatementAgainstSqlInjection(): void
    {
        AddUser($this->cnx, [
            'user_name' => 'Alice Secure',
            'email' => 'alice.secure@test.com',
            'password' => 'secret',
            'role' => 'student',
        ]);

        $maliciousInput = "%' OR 1=1 --";
        $results = searchUsers($this->cnx, $maliciousInput);
        $usersTableStillExists = $this->cnx
            ->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name = 'users'")
            ->fetchColumn();

        $this->assertSame([], $results);
        $this->assertSame('users', $usersTableStillExists);
        $this->assertSame(1, (int)$this->cnx->query('SELECT COUNT(*) FROM users')->fetchColumn());
    }

    /**
     * @group security
     */
    public function testCreateNotificationStripsHtmlPayloads(): void
    {
        AddUser($this->cnx, [
            'user_name' => 'Notification User',
            'email' => 'notification.user@test.com',
            'password' => 'secret',
            'role' => 'student',
        ]);
        $userId = (int)$this->cnx->query("SELECT id FROM users WHERE email = 'notification.user@test.com'")->fetchColumn();

        $created = createNotification(
            $this->cnx,
            $userId,
            '<script>alert(1)</script> Important',
            '<img src=x onerror=alert(1)>Message <b>safe</b>',
            'system',
            '/safe-link'
        );
        $notification = getNotifications($this->cnx, $userId, 'all')[0];

        $this->assertTrue($created);
        $this->assertStringNotContainsString('<script', $notification['title']);
        $this->assertStringNotContainsString('<img', $notification['message']);
        $this->assertStringNotContainsString('<b>', $notification['message']);
        $this->assertStringContainsString('Important', $notification['title']);
        $this->assertStringContainsString('Message safe', $notification['message']);
        $this->assertSame('/safe-link', $notification['link']);
    }

    /**
     * @group security
     */
    public function testCompanyCannotUpdateOrDeleteAnotherCompanyOffer(): void
    {
        [$ownerCompanyId] = $this->createCompanyAccount('Owner Company');
        [$attackerCompanyId] = $this->createCompanyAccount('Attacker Company');

        $offerId = createOffer($this->cnx, $ownerCompanyId, [
            'title' => 'Original Offer',
            'description' => 'Sensitive description',
            'type' => 'internship',
            'location' => 'Tunis',
            'required_level' => 'Junior',
            'skills' => 'php, sql',
            'budget' => 500,
            'deadline' => '2026-12-31',
            'slots' => 2,
            'remote' => '1',
        ]);

        $updateAttempt = updateOffer($this->cnx, (int)$offerId, $attackerCompanyId, [
            'title' => 'Hijacked Offer',
            'description' => 'Changed by attacker',
            'type' => 'job',
            'location' => 'Remote',
            'required_level' => 'Senior',
            'skills' => 'security',
            'budget' => 9999,
            'deadline' => '2027-01-01',
            'slots' => 1,
            'remote' => '1',
        ]);
        $deleteAttempt = deleteOffer($this->cnx, (int)$offerId, $attackerCompanyId);

        $storedOffer = $this->cnx
            ->query("SELECT title, company_id FROM offers WHERE id = " . (int)$offerId)
            ->fetch(PDO::FETCH_ASSOC);

        $this->assertIsInt($offerId);
        $this->assertTrue($updateAttempt);
        $this->assertFalse($deleteAttempt);
        $this->assertSame('Original Offer', $storedOffer['title']);
        $this->assertSame($ownerCompanyId, (int)$storedOffer['company_id']);
    }

    /**
     * @group security
     */
    public function testAdminStatusUpdateTreatsSqlPayloadAsData(): void
    {
        AddUser($this->cnx, [
            'user_name' => 'Status Target',
            'email' => 'status.target@test.com',
            'password' => 'secret',
            'role' => 'student',
        ]);
        $userId = (int)$this->cnx->query("SELECT id FROM users WHERE email = 'status.target@test.com'")->fetchColumn();

        $payload = "suspended', role='admin";
        $updated = admin_updateUserStatus($this->cnx, $userId, $payload);
        $user = $this->cnx
            ->query("SELECT role, status FROM users WHERE id = $userId")
            ->fetch(PDO::FETCH_ASSOC);

        $this->assertTrue($updated);
        $this->assertSame('student', $user['role']);
        $this->assertSame($payload, $user['status']);
    }

    /**
     * @group security
     */
    public function testSensitiveHelpersRejectInvalidInputBeforeWriting(): void
    {
        [$companyId, $companyUserId] = $this->createCompanyAccount('Validation Company');

        $moduleCreated = AddModule($this->cnx, 0, 'Invalid Module', 1);
        $xpAdded = addCompanyXP($this->cnx, $companyId, $companyUserId, 0, 'Invalid XP grant');
        $negativeXpAdded = addCompanyXP($this->cnx, $companyId, $companyUserId, -50, 'Negative XP grant');

        $xpAfterAttempts = (int)$this->cnx
            ->query("SELECT xp FROM companies WHERE id = $companyId")
            ->fetchColumn();
        $xpTransactionCount = (int)$this->cnx
            ->query("SELECT COUNT(*) FROM xp_transactions WHERE user_id = $companyUserId")
            ->fetchColumn();

        $this->assertFalse($moduleCreated);
        $this->assertFalse($xpAdded);
        $this->assertFalse($negativeXpAdded);
        $this->assertSame(0, $xpAfterAttempts);
        $this->assertSame(0, $xpTransactionCount);
    }

    /**
     * @group security
     */
    public function testSearchOffersTreatsSqlPayloadAsPlainText(): void
    {
        [$companyId] = $this->createCompanyAccount('Verified Search Company');
        $this->cnx->exec("UPDATE companies SET is_verified = 1 WHERE id = $companyId");

        createOffer($this->cnx, $companyId, [
            'title' => 'Backend Security Internship',
            'description' => 'Prepared statements and access control',
            'type' => 'internship',
            'location' => 'Tunis',
            'required_level' => 'Junior',
            'skills' => 'php, sql',
            'budget' => 600,
            'deadline' => '2026-12-31',
            'slots' => 1,
        ]);

        $safeResults = searchOffers($this->cnx, 'Security');
        $maliciousResults = searchOffers($this->cnx, "%' OR 1=1 --");
        $offersTableStillExists = $this->cnx
            ->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name = 'offers'")
            ->fetchColumn();

        $this->assertCount(1, $safeResults);
        $this->assertSame('Backend Security Internship', $safeResults[0]['title']);
        $this->assertSame([], $maliciousResults);
        $this->assertSame('offers', $offersTableStillExists);
    }

    /**
     * @group security
     */
    public function testAdminUserFiltersTreatSqlPayloadsAsData(): void
    {
        AddUser($this->cnx, [
            'user_name' => 'Admin Visible Student',
            'email' => 'admin.visible.student@test.com',
            'password' => 'secret',
            'role' => 'student',
        ]);
        $this->createCompanyAccount('Admin Visible Company');

        $students = admin_getAllUsers($this->cnx, 'student', 'Visible');
        $rolePayloadResults = admin_getAllUsers($this->cnx, "student' OR '1'='1", null);
        $searchPayloadResults = admin_getAllUsers($this->cnx, 'all', "%' OR 1=1 --");

        $this->assertCount(1, $students);
        $this->assertSame('student', $students[0]['role']);
        $this->assertSame([], $rolePayloadResults);
        $this->assertSame([], $searchPayloadResults);
        $this->assertSame(2, (int)$this->cnx->query('SELECT COUNT(*) FROM users')->fetchColumn());
    }

    /**
     * @group security
     */
    public function testNotificationFiltersAndReadOperationsStayScopedToUser(): void
    {
        AddUser($this->cnx, [
            'user_name' => 'Scoped Notification User',
            'email' => 'scoped.notification@test.com',
            'password' => 'secret',
            'role' => 'student',
        ]);
        AddUser($this->cnx, [
            'user_name' => 'Other Notification User',
            'email' => 'other.notification@test.com',
            'password' => 'secret',
            'role' => 'student',
        ]);

        $userId = (int)$this->cnx->query("SELECT id FROM users WHERE email = 'scoped.notification@test.com'")->fetchColumn();
        $otherUserId = (int)$this->cnx->query("SELECT id FROM users WHERE email = 'other.notification@test.com'")->fetchColumn();

        createNotification($this->cnx, $userId, 'Application', 'Application update', 'application');
        createNotification($this->cnx, $userId, 'Message', 'Message update', 'message');
        createNotification($this->cnx, $otherUserId, 'Other', 'Other user update', 'system');

        $firstNotificationId = (int)$this->cnx
            ->query("SELECT id FROM notifications WHERE user_id = $userId AND type = 'application'")
            ->fetchColumn();
        $this->assertTrue(markNotificationAsRead($this->cnx, $firstNotificationId));

        $unreadForUser = getNotifications($this->cnx, $userId, 'unread');
        $messageForUser = getNotifications($this->cnx, $userId, 'message');

        $this->assertCount(1, $unreadForUser);
        $this->assertSame('Message', $unreadForUser[0]['title']);
        $this->assertCount(1, $messageForUser);
        $this->assertSame($userId, (int)$messageForUser[0]['user_id']);
        $this->assertSame(1, (int)getUnreadNotificationsCount($this->cnx, $otherUserId));

        $this->assertTrue(markAllNotificationsAsRead($this->cnx, $userId));
        $this->assertSame(0, (int)getUnreadNotificationsCount($this->cnx, $userId));
        $this->assertSame(1, (int)getUnreadNotificationsCount($this->cnx, $otherUserId));
    }

    /**
     * @group security
     */
    public function testOwnerCanDeleteOfferAndOnlyItsApplicationsAreRemoved(): void
    {
        [$companyId] = $this->createCompanyAccount('Cascade Owner Company');
        [$otherCompanyId] = $this->createCompanyAccount('Cascade Other Company');
        $studentId = $this->createStudentAccount('Cascade Student');

        $ownedOfferId = createOffer($this->cnx, $companyId, [
            'title' => 'Owned Offer',
            'description' => 'Owned description',
            'deadline' => '2026-12-31',
        ]);
        $otherOfferId = createOffer($this->cnx, $otherCompanyId, [
            'title' => 'Other Offer',
            'description' => 'Other description',
            'deadline' => '2026-12-31',
        ]);

        $this->cnx->prepare('INSERT INTO applications (offer_id, student_id, cover_letter) VALUES (?, ?, ?)')
            ->execute([$ownedOfferId, $studentId, 'Owned cover letter']);
        $this->cnx->prepare('INSERT INTO applications (offer_id, student_id, cover_letter) VALUES (?, ?, ?)')
            ->execute([$otherOfferId, $studentId, 'Other cover letter']);

        $deleted = deleteOffer($this->cnx, (int)$ownedOfferId, $companyId);

        $this->assertTrue($deleted);
        $this->assertSame(0, (int)$this->cnx->query("SELECT COUNT(*) FROM offers WHERE id = $ownedOfferId")->fetchColumn());
        $this->assertSame(0, (int)$this->cnx->query("SELECT COUNT(*) FROM applications WHERE offer_id = $ownedOfferId")->fetchColumn());
        $this->assertSame(1, (int)$this->cnx->query("SELECT COUNT(*) FROM applications WHERE offer_id = $otherOfferId")->fetchColumn());
    }

    /**
     * @group security
     */
    public function testApplicationStatusUpdateUsesPreparedStatementsAndKnownNotificationsOnly(): void
    {
        [$companyId] = $this->createCompanyAccount('Application Status Company');
        $studentId = $this->createStudentAccount('Application Status Student');
        $studentUserId = (int)$this->cnx
            ->query('SELECT user_id FROM students WHERE id = ' . $studentId)
            ->fetchColumn();

        $offerId = createOffer($this->cnx, $companyId, [
            'title' => 'Status Offer',
            'description' => 'Status description',
            'deadline' => '2026-12-31',
        ]);
        $this->cnx->prepare('INSERT INTO applications (offer_id, student_id, cover_letter) VALUES (?, ?, ?)')
            ->execute([$offerId, $studentId, 'Status cover letter']);
        $applicationId = (int)$this->cnx->lastInsertId();

        $updated = updateApplicationStatus($this->cnx, $applicationId, "accepted', cover_letter='hacked");
        $application = $this->cnx
            ->query("SELECT status, cover_letter FROM applications WHERE id = $applicationId")
            ->fetch(PDO::FETCH_ASSOC);
        $notificationCount = (int)$this->cnx
            ->query("SELECT COUNT(*) FROM notifications WHERE user_id = $studentUserId")
            ->fetchColumn();

        $this->assertTrue($updated);
        $this->assertSame("accepted', cover_letter='hacked", $application['status']);
        $this->assertSame('Status cover letter', $application['cover_letter']);
        $this->assertSame(0, $notificationCount);
        $this->assertFalse(updateApplicationStatus($this->cnx, 999999, 'accepted'));
    }

    /**
     * @group security
     */
    public function testCourseModuleSqlPayloadIsStoredAsData(): void
    {
        AddUser($this->cnx, [
            'user_name' => 'Course Creator',
            'email' => 'course.creator@test.com',
            'password' => 'secret',
            'role' => 'student',
        ]);
        $creatorUserId = (int)$this->cnx->query("SELECT id FROM users WHERE email = 'course.creator@test.com'")->fetchColumn();
        $this->cnx->prepare(
            'INSERT INTO courses (creator_id, title, description, category, level, duration, thumbnail) VALUES (?, ?, ?, ?, ?, ?, ?)'
        )->execute([$creatorUserId, 'Secure Course', 'Course description', 'Security', 'Beginner', '2h', 'thumb.png']);
        $courseId = (int)$this->cnx->lastInsertId();

        $payload = "Module', course_id = 999 --";
        $moduleId = AddModule($this->cnx, $courseId, $payload, 3);
        $module = $this->cnx
            ->query('SELECT course_id, title, position FROM course_modules WHERE id = ' . (int)$moduleId)
            ->fetch(PDO::FETCH_ASSOC);

        $this->assertIsNumeric($moduleId);
        $this->assertSame($courseId, (int)$module['course_id']);
        $this->assertSame($payload, $module['title']);
        $this->assertSame(3, (int)$module['position']);
    }

    /**
     * @group security
     */
    public function testStudentDashboardQueriesStayScopedToStudent(): void
    {
        [$companyId, $companyUserId] = $this->createCompanyAccount('Student Scope Company');
        $this->cnx->exec("UPDATE companies SET is_verified = 1 WHERE id = $companyId");
        $studentId = $this->createStudentAccount('Student Scope User');
        $otherStudentId = $this->createStudentAccount('Other Scope User');
        $studentUserId = $this->getUserIdByName('Student Scope User');
        $otherUserId = $this->getUserIdByName('Other Scope User');

        $offerId = createOffer($this->cnx, $companyId, [
            'title' => 'Scoped Offer',
            'description' => 'Visible only through prepared filters',
            'deadline' => '2026-12-31',
        ]);
        $otherOfferId = createOffer($this->cnx, $companyId, [
            'title' => 'Other Scoped Offer',
            'description' => 'Other offer',
            'deadline' => '2026-12-31',
        ]);

        $this->cnx->prepare('INSERT INTO applications (offer_id, student_id, cover_letter, status, match_score) VALUES (?, ?, ?, ?, ?)')
            ->execute([$offerId, $studentId, 'Scoped letter', 'accepted', 91]);
        $this->cnx->prepare('INSERT INTO applications (offer_id, student_id, cover_letter, status, match_score) VALUES (?, ?, ?, ?, ?)')
            ->execute([$otherOfferId, $otherStudentId, 'Other letter', 'pending', 13]);
        $this->cnx->prepare('INSERT INTO ratings (from_user, to_user, offer_id, stars, comment) VALUES (?, ?, ?, ?, ?)')
            ->execute([$studentUserId, $companyUserId, $offerId, 5, 'Great']);
        $this->cnx->prepare('INSERT INTO favorites (user_id, offer_id) VALUES (?, ?)')
            ->execute([$studentUserId, $offerId]);
        createNotification($this->cnx, $studentUserId, 'Unread', 'Unread scoped notification', 'system');
        createNotification($this->cnx, $otherUserId, 'Other unread', 'Other notification', 'system');

        $details = getStudentDetails($this->cnx, $studentUserId);
        $recommended = getRecommendedOffers($this->cnx, $studentId, 2);
        $applications = getStudentApplications($this->cnx, $studentId, 5);
        $stats = getStudentStats($this->cnx, $studentId);
        $allOffers = getAllOffers($this->cnx);
        $offerDetails = getOfferDetails($this->cnx, $offerId);
        $appliedIds = getAppliedOfferIds($this->cnx, $studentId);
        $favoriteIds = getFavoriteOfferIds($this->cnx, $studentUserId);
        $profile = getStudentProfile($this->cnx, $studentUserId);
        $notifications = getUserNotifications($this->cnx, $studentUserId, 1);

        $this->assertSame('SS', $details['initials']);
        $this->assertSame(20, (int)$this->cnx->query("SELECT xp FROM students WHERE user_id = $studentUserId")->fetchColumn());
        $this->assertCount(2, $recommended);
        $recommendedTitles = array_column($recommended, 'title');
        sort($recommendedTitles);
        $this->assertSame(['Other Scoped Offer', 'Scoped Offer'], $recommendedTitles);
        $this->assertCount(1, $applications);
        $this->assertSame($studentId, (int)$applications[0]['student_id']);
        $this->assertSame(5, (int)$applications[0]['my_rating']);
        $this->assertSame(2, (int)$stats['recommended_count']);
        $this->assertSame(1, (int)$stats['applications_sent']);
        $this->assertSame(1, (int)$stats['applications_accepted']);
        $this->assertSame(2, (int)$stats['unread_notifs']);
        $this->assertCount(2, $allOffers);
        $this->assertSame('Scoped Offer', $offerDetails['title']);
        $this->assertSame([$offerId], array_map('intval', $appliedIds));
        $this->assertSame([$offerId], array_map('intval', $favoriteIds));
        $this->assertSame($studentUserId, (int)$profile['user_id']);
        $this->assertCount(1, $notifications);
        $this->assertSame($studentUserId, (int)$notifications[0]['user_id']);
    }

    /**
     * @group security
     */
    public function testCompanyQueriesAndProfileUpdatesStayScopedToCompany(): void
    {
        [$companyId, $companyUserId] = $this->createCompanyAccount('Scoped Profile Company');
        [$otherCompanyId] = $this->createCompanyAccount('Other Profile Company');
        $studentId = $this->createStudentAccount('Scoped Applicant');

        $offerId = createOffer($this->cnx, $companyId, [
            'title' => 'Company Scoped Offer',
            'description' => 'Scoped company description',
            'deadline' => '2026-12-31',
        ]);
        $otherOfferId = createOffer($this->cnx, $otherCompanyId, [
            'title' => 'Other Company Offer',
            'description' => 'Should stay outside company scope',
            'deadline' => '2026-12-31',
        ]);
        $this->cnx->prepare('INSERT INTO applications (offer_id, student_id, cover_letter, status, match_score) VALUES (?, ?, ?, ?, ?)')
            ->execute([$offerId, $studentId, 'Company scoped letter', 'shortlisted', 82]);
        $this->cnx->prepare('INSERT INTO applications (offer_id, student_id, cover_letter, status, match_score) VALUES (?, ?, ?, ?, ?)')
            ->execute([$otherOfferId, $studentId, 'Other company letter', 'rejected', 11]);

        $payload = "Renamed', status='suspended";
        $updated = updateCompanyProfile($this->cnx, $companyId, [
            'company_name' => $payload,
            'sector' => 'Cybersecurity',
            'location' => 'Tunis',
            'description' => 'Profile update',
            'website' => 'https://example.test',
            'phone' => '+21600000000',
            'size' => '11-50',
            'founded_year' => '2020',
            'linkedin' => 'https://linkedin.test/company',
            'logo' => 'logo.png',
            'cover_image' => 'cover.png',
        ]);

        $details = getCompanyDetails($this->cnx, $companyUserId);
        $fallbackDetails = getCompanyDetails($this->cnx, 999999);
        $allCompanyOffers = getCompanyOffers($this->cnx, $companyId, 'all');
        $closedCompanyOffers = getCompanyOffers($this->cnx, $companyId, 'closed');
        $applications = getCompanyApplications($this->cnx, $companyId);
        $filteredApplications = getCompanyApplications($this->cnx, $companyId, $offerId);
        $payloadApplications = getCompanyApplications($this->cnx, $companyId, "%' OR 1=1 --");
        $stats = getCompanyStats($this->cnx, $companyId);

        $storedCompany = $this->cnx
            ->query("SELECT company_name, status, logo, cover_image FROM companies WHERE id = $companyId")
            ->fetch(PDO::FETCH_ASSOC);
        $otherCompanyStatus = $this->cnx
            ->query("SELECT status FROM companies WHERE id = $otherCompanyId")
            ->fetchColumn();

        $this->assertTrue($updated);
        $this->assertSame($payload, $storedCompany['company_name']);
        $this->assertSame('active', $storedCompany['status']);
        $this->assertSame('logo.png', $storedCompany['logo']);
        $this->assertSame('cover.png', $storedCompany['cover_image']);
        $this->assertSame('active', $otherCompanyStatus);
        $this->assertSame($payload, $details['company_name']);
        $this->assertSame('Company', $fallbackDetails['name']);
        $this->assertCount(1, $allCompanyOffers);
        $this->assertSame(1, (int)$allCompanyOffers[0]['application_count']);
        $this->assertSame([], $closedCompanyOffers);
        $this->assertCount(1, $applications);
        $this->assertCount(1, $filteredApplications);
        $this->assertSame([], $payloadApplications);
        $this->assertSame(1, $stats['total_offers']);
        $this->assertSame(1, $stats['open_offers']);
        $this->assertSame(1, $stats['total_applications']);
        $this->assertSame(1, $stats['shortlisted_applications']);
        $this->assertSame(82.0, (float)$stats['avg_match_score']);
    }

    /**
     * @group security
     */
    public function testAdminProfileAndCompanyActionsUseBoundIdentifiers(): void
    {
        $studentId = $this->createStudentAccount('Admin Profile Student');
        $studentUserId = $this->getUserIdByName('Admin Profile Student');
        [$companyId, $companyUserId] = $this->createCompanyAccount('Admin Profile Company');

        $studentProfile = admin_getUserById($this->cnx, $studentUserId);
        $companyProfile = admin_getUserById($this->cnx, $companyUserId);
        $missingProfile = admin_getUserById($this->cnx, 999999);

        $this->assertSame($studentId, (int)$studentProfile['student_id']);
        $this->assertSame($companyId, (int)$companyProfile['company_id']);
        $this->assertSame([], $missingProfile);

        $statusPayload = "active', role='admin";
        $this->assertTrue(admin_updateUser($this->cnx, [
            'user_id' => $studentUserId,
            'role' => 'student',
            'name' => 'Updated Admin Student',
            'email' => 'updated.admin.student@test.com',
            'university' => 'Secure University',
            'specialty' => 'Security',
            'bio' => 'Updated bio',
            'xp' => '150',
            'rank' => $statusPayload,
        ]));
        $this->assertTrue(admin_updateUser($this->cnx, [
            'user_id' => $companyUserId,
            'role' => 'company',
            'name' => 'Updated Admin Company',
            'email' => 'updated.admin.company@test.com',
            'company_name' => "Company', status='suspended",
            'sector' => 'Security',
            'website' => 'https://company.test',
            'description' => 'Updated company',
            'xp' => '250',
        ]));

        $this->assertTrue(admin_verifyCompany($this->cnx, $companyId, $companyUserId));
        $this->assertTrue(admin_unverifyCompany($this->cnx, $companyId));
        $this->assertTrue(admin_suspendCompany($this->cnx, $companyId, $companyUserId));

        $verifiedCompanies = admin_getAllCompanies($this->cnx, 'verified');
        $unverifiedCompanies = admin_getAllCompanies($this->cnx, 'unverified');
        $suspendedCompanies = admin_getAllCompanies($this->cnx, 'suspended');
        $payloadCompanies = admin_getAllCompanies($this->cnx, "verified' OR 1=1 --");
        $companyById = admin_getCompanyById($this->cnx, $companyId);

        $studentRow = $this->cnx
            ->query("SELECT u.role, s.rank, s.xp FROM users u JOIN students s ON s.user_id = u.id WHERE u.id = $studentUserId")
            ->fetch(PDO::FETCH_ASSOC);
        $companyRow = $this->cnx
            ->query("SELECT u.role, u.status AS user_status, c.company_name, c.status, c.is_verified, c.xp FROM users u JOIN companies c ON c.user_id = u.id WHERE u.id = $companyUserId")
            ->fetch(PDO::FETCH_ASSOC);

        $this->assertSame('student', $studentRow['role']);
        $this->assertSame($statusPayload, $studentRow['rank']);
        $this->assertSame(150, (int)$studentRow['xp']);
        $this->assertSame('company', $companyRow['role']);
        $this->assertSame("Company', status='suspended", $companyRow['company_name']);
        $this->assertSame('suspended', $companyRow['status']);
        $this->assertSame('suspended', $companyRow['user_status']);
        $this->assertSame(0, (int)$companyRow['is_verified']);
        $this->assertGreaterThanOrEqual(450, (int)$companyRow['xp']);
        $this->assertSame([], $verifiedCompanies);
        $this->assertCount(1, $unverifiedCompanies);
        $this->assertCount(1, $suspendedCompanies);
        $this->assertCount(1, $payloadCompanies);
        $this->assertSame($companyId, (int)$companyById['id']);
    }

    /**
     * @group security
     */
    public function testCourseAndOfferAdminQueriesTreatFiltersAsData(): void
    {
        $creatorUserId = $this->getUserIdByName('Course Creator Seed');
        if ($creatorUserId === 0) {
            $this->createStudentAccount('Course Creator Seed');
            $creatorUserId = $this->getUserIdByName('Course Creator Seed');
        }
        [$companyId] = $this->createCompanyAccount('Admin Offer Company');
        $studentId = $this->createStudentAccount('Admin Course Student');

        $courseId = AddCourse(
            $this->cnx,
            $creatorUserId,
            "Course', status='approved",
            'Admin course description',
            'Security',
            'Beginner',
            '3h',
            'course.png',
            0,
            'Bronze'
        );
        $moduleId = AddModule($this->cnx, (int)$courseId, 'Admin Module', 1);
        AddLesson($this->cnx, (int)$moduleId, 'Admin Lesson', 'text', 'Content');
        $this->cnx->prepare('INSERT INTO course_enrollments (course_id, student_id, progress) VALUES (?, ?, ?)')
            ->execute([$courseId, $studentId, 30]);

        $allCourses = admin_getAllCourses($this->cnx, 'all');
        $pendingCourses = admin_getAllCourses($this->cnx, 'pending');
        $payloadCourses = admin_getAllCourses($this->cnx, "pending' OR 1=1 --");
        $courseById = admin_getCourseById($this->cnx, (int)$courseId);

        $this->assertTrue(admin_updateCourseStatus($this->cnx, (int)$courseId, "approved', creator_id=999"));
        $updatedCourse = admin_getCourseById($this->cnx, (int)$courseId);

        $offerId = createOffer($this->cnx, $companyId, [
            'title' => 'Admin Offer',
            'description' => 'Offer for admin coverage',
            'deadline' => '2026-12-31',
        ]);
        $this->cnx->prepare('INSERT INTO applications (offer_id, student_id, cover_letter) VALUES (?, ?, ?)')
            ->execute([$offerId, $studentId, 'Admin offer letter']);

        $adminOffers = admin_getAllOffers($this->cnx);
        $adminOffer = admin_getOfferById($this->cnx, (int)$offerId);
        $this->assertTrue(admin_updateOfferStatus($this->cnx, (int)$offerId, "closed', company_id=999"));
        $updatedOffer = admin_getOfferById($this->cnx, (int)$offerId);
        $this->assertTrue(admin_deleteOffer($this->cnx, (int)$offerId));
        $this->assertTrue(admin_deleteCourse($this->cnx, (int)$courseId));

        $this->assertCount(1, $allCourses);
        $this->assertCount(1, $pendingCourses);
        $this->assertSame([], $payloadCourses);
        $this->assertSame((int)$courseId, (int)$courseById['id']);
        $this->assertSame(1, (int)$allCourses[0]['module_count']);
        $this->assertSame(1, (int)$allCourses[0]['enrolled_count']);
        $this->assertSame("approved', creator_id=999", $updatedCourse['status']);
        $this->assertSame($creatorUserId, (int)$updatedCourse['creator_id']);
        $this->assertCount(1, $adminOffers);
        $this->assertSame(1, (int)$adminOffers[0]['application_count']);
        $this->assertSame($offerId, (int)$adminOffer['id']);
        $this->assertSame("closed', company_id=999", $updatedOffer['status']);
        $this->assertSame($companyId, (int)$updatedOffer['company_id']);
        $this->assertSame(0, (int)$this->cnx->query("SELECT COUNT(*) FROM offers WHERE id = $offerId")->fetchColumn());
        $this->assertSame(0, (int)$this->cnx->query("SELECT COUNT(*) FROM courses WHERE id = $courseId")->fetchColumn());
    }

    /**
     * @group security
     */
    public function testModelConstructorsKeepPayloadsAsDataAndApplyDefaults(): void
    {
        $payload = "x', status='admin<script>alert(1)</script>";

        $user = new \User($payload, 'payload.user@test.com', 'hashed-password');
        $student = new \Student(11, $payload, $payload);
        $company = new \Company(12, $payload);
        $offer = new \Offer(13, $payload, $payload);
        $application = new \Application(14, 15, $payload);
        $course = new \Course(16, $payload, $payload);
        $lesson = new \Lesson(17, $payload, 'text', $payload);
        $notification = new \Notification(18, $payload, $payload);

        $this->assertSame($payload, $user->name);
        $this->assertSame('student', $user->role);
        $this->assertSame('active', $user->status);
        $this->assertSame($payload, $student->university);
        $this->assertSame($payload, $student->specialty);
        $this->assertSame(0, $student->xp);
        $this->assertSame($payload, $company->company_name);
        $this->assertSame('', $company->sector);
        $this->assertSame(0, $company->is_verified);
        $this->assertSame($payload, $offer->title);
        $this->assertSame('internship', $offer->type);
        $this->assertSame('open', $offer->status);
        $this->assertSame($payload, $application->cover_letter);
        $this->assertSame('pending', $application->status);
        $this->assertSame(0, $application->match_score);
        $this->assertSame($payload, $course->title);
        $this->assertSame('pending', $course->status);
        $this->assertSame($payload, $lesson->title);
        $this->assertSame('text', $lesson->type);
        $this->assertSame(0, $lesson->is_final);
        $this->assertSame($payload, $notification->title);
        $this->assertSame('system', $notification->type);
        $this->assertSame(0, $notification->is_read);
    }

    /**
     * @group security
     */
    public function testModelConstructorsRespectExplicitSecuritySensitiveStatuses(): void
    {
        $user = new \User('Blocked Model User', 'blocked.model@test.com', 'hash', 'company', 1, 'blocked', '2026-01-01 10:00:00');
        $company = new \Company(21, 'Verified Model Company', 'Security', 'Tunis', 1, 700, 4.8);
        $offer = new \Offer(22, 'Closed Offer', 'Description', 'job', 'Remote', 'closed');
        $application = new \Application(23, 24, 'Cover', 'accepted', 98);
        $course = new \Course(25, 'Approved Course', 'Description', 'Security', 'Advanced', 'thumb.png', 'approved');
        $lesson = new \Lesson(26, 'Final Lesson', 'quiz', 'Question content', 1);
        $notification = new \Notification(27, 'Read Notification', 'Message', 'application', 1);

        $this->assertSame('company', $user->role);
        $this->assertSame(1, $user->email_verified);
        $this->assertSame('blocked', $user->status);
        $this->assertSame('2026-01-01 10:00:00', $user->created_at);
        $this->assertSame(21, $company->user_id);
        $this->assertSame('Security', $company->sector);
        $this->assertSame(1, $company->is_verified);
        $this->assertSame(700, $company->xp);
        $this->assertSame(4.8, $company->rating);
        $this->assertSame('job', $offer->type);
        $this->assertSame('Remote', $offer->location);
        $this->assertSame('closed', $offer->status);
        $this->assertSame('accepted', $application->status);
        $this->assertSame(98, $application->match_score);
        $this->assertSame('Security', $course->category);
        $this->assertSame('Advanced', $course->level);
        $this->assertSame('approved', $course->status);
        $this->assertSame('quiz', $lesson->type);
        $this->assertSame(1, $lesson->is_final);
        $this->assertSame('application', $notification->type);
        $this->assertSame(1, $notification->is_read);
    }

    /**
     * @group security
     */
    public function testUserModelMappingFromQueriesDoesNotEscalatePayloadRoles(): void
    {
        AddUser($this->cnx, [
            'user_name' => "Mapped User', role='admin",
            'email' => 'mapped.user@test.com',
            'password' => 'secret',
            'role' => 'student',
        ]);
        AddUser($this->cnx, [
            'user_name' => 'Mapped Company User',
            'email' => 'mapped.company@test.com',
            'password' => 'secret',
            'role' => 'company',
            'company_name' => 'Mapped Company',
        ]);

        $allUsers = getAllUsers($this->cnx);
        $searchResults = searchUsers($this->cnx, "role='admin");
        $studentUserId = $this->getUserIdByName("Mapped User', role='admin");
        $mappedUser = getUserById($this->cnx, $studentUserId);

        $this->assertCount(2, $allUsers);
        $this->assertContainsOnlyInstancesOf(\User::class, $allUsers);
        $this->assertCount(1, $searchResults);
        $this->assertInstanceOf(\User::class, $mappedUser);
        $this->assertSame("Mapped User', role='admin", $mappedUser->name);
        $this->assertSame('student', $mappedUser->role);
        $this->assertSame('active', $mappedUser->status);
        $this->assertSame('company', $allUsers[1]->role);
    }

    /**
     * @group security
     */
    public function testStudentPortfolioCourseAndLeaderboardQueriesStayScoped(): void
    {
        $studentId = $this->createStudentAccount('Learning Scope Student');
        $otherStudentId = $this->createStudentAccount('Learning Other Student');
        $studentUserId = $this->getUserIdByName('Learning Scope Student');
        $otherUserId = $this->getUserIdByName('Learning Other Student');

        $payload = "Portfolio', student_id=$otherStudentId --";
        $this->assertTrue(AddStudentProject($this->cnx, $studentId, $payload, '<b>Project</b>', 'https://example.test/project'));
        $this->assertTrue(AddStudentExternalCertificate($this->cnx, $studentId, $payload, "Issuer', student_id=$otherStudentId", '/cert.pdf'));
        $this->assertTrue(UpdateStudentAvatar($this->cnx, $studentId, "avatar', user_id=$otherUserId.png"));

        $courseId = AddCourse(
            $this->cnx,
            $studentUserId,
            "Secure Course $payload",
            'Course description',
            'Security',
            'Beginner',
            '2h',
            'thumb.png',
            0,
            'Bronze'
        );
        $moduleId = AddModule($this->cnx, (int)$courseId, "Module $payload", 1);
        $lessonId = AddLesson($this->cnx, (int)$moduleId, "Lesson $payload", 'quiz', 'Lesson content');
        $this->assertTrue(AddQuizQuestion($this->cnx, (int)$lessonId, $payload, 'A', 'B', 'C', 'D', 'A'));
        $this->assertTrue(enrollStudent($this->cnx, (int)$courseId, $studentId));
        $this->assertTrue(enrollStudent($this->cnx, (int)$courseId, $studentId));
        $this->assertTrue(UpdateEnrollmentProgress($this->cnx, 1, 100, 1));
        $this->cnx->exec("UPDATE courses SET status = 'approved', lessons_count = 1 WHERE id = " . (int)$courseId);
        $this->cnx->exec("UPDATE students SET xp = 900 WHERE id = $studentId");
        $this->cnx->exec("UPDATE students SET xp = 100 WHERE id = $otherStudentId");

        $projects = getStudentProjects($this->cnx, $studentId);
        $certificates = getStudentExternalCertificates($this->cnx, $studentId);
        $allCourses = getAllCourses($this->cnx);
        $enrollments = getStudentEnrollments($this->cnx, $studentId, 5);
        $enrolledCourses = getEnrolledCourses($this->cnx, $studentId);
        $createdCourses = getMyCreatedCourses($this->cnx, $studentUserId);
        $courseDetails = getCourseDetails($this->cnx, (int)$courseId);
        $curriculum = getCourseCurriculum($this->cnx, (int)$courseId);
        $enrollment = checkEnrollment($this->cnx, (int)$courseId, $studentUserId);
        $lesson = getLessonDetails($this->cnx, (int)$lessonId);
        $questions = getQuizQuestions($this->cnx, (int)$lessonId);
        $searchedCourses = searchCourses($this->cnx, 'Secure');
        $leaderboard = getLeaderboard($this->cnx);
        $rank = getStudentRank($this->cnx, $studentId);

        $this->assertCount(1, $projects);
        $this->assertSame($payload, $projects[0]['title']);
        $this->assertCount(1, $certificates);
        $this->assertSame($payload, $certificates[0]['title']);
        $this->assertSame("avatar', user_id=$otherUserId.png", $this->cnx->query("SELECT avatar_path FROM students WHERE id = $studentId")->fetchColumn());
        $this->assertSame('', (string)$this->cnx->query("SELECT avatar_path FROM students WHERE id = $otherStudentId")->fetchColumn());
        $this->assertCount(1, $allCourses);
        $this->assertCount(1, $enrollments);
        $this->assertCount(1, $enrolledCourses);
        $this->assertCount(1, $createdCourses);
        $this->assertSame(1, (int)$createdCourses[0]['total_lessons']);
        $this->assertSame("Secure Course $payload", $courseDetails['title']);
        $this->assertCount(1, $curriculum);
        $this->assertCount(1, $curriculum[0]['lessons']);
        $this->assertSame($studentId, (int)$enrollment['student_id']);
        $this->assertSame("Lesson $payload", $lesson['title']);
        $this->assertCount(1, $questions);
        $this->assertSame($payload, $questions[0]['question']);
        $this->assertCount(1, $searchedCourses);
        $this->assertSame($studentId, (int)$leaderboard[0]['student_id']);
        $this->assertSame(1, $rank);
        $this->assertSame(1000, getTotalDistributedXP($this->cnx));
        $this->assertSame(2, getTotalStudentCount($this->cnx));
        $this->assertSame('Very Active', getActivityLevel(6, 2));
        $this->assertSame('Active', getActivityLevel(5, 0));
        $this->assertSame('Moderate', getActivityLevel(2, 0));
        $this->assertSame('Low', getActivityLevel(1, 0));
        $this->assertSame('New', getActivityLevel(0, 0));
    }

    /**
     * @group security
     */
    public function testApplicationCrudAndCourseCrudUseBoundValues(): void
    {
        [$companyId, $companyUserId] = $this->createCompanyAccount('Crud Scope Company');
        $studentId = $this->createStudentAccount('Crud Scope Student');
        $studentUserId = $this->getUserIdByName('Crud Scope Student');
        $offerId = createOffer($this->cnx, $companyId, [
            'title' => 'Crud Offer',
            'description' => 'Crud description',
            'deadline' => '2026-12-31',
        ]);

        $payload = "Cover', status='accepted";
        $this->assertTrue(AddApplication($this->cnx, [
            'offer_id' => $offerId,
            'student_id' => $studentId,
            'cover_letter' => $payload,
            'status' => "pending', student_id=999",
        ]));
        $applicationId = (int)$this->cnx->lastInsertId();

        $allApplications = getAllApplications($this->cnx);
        $byStudent = getApplicationsByStudent($this->cnx, $studentId);
        $byOffer = getApplicationsByOffer($this->cnx, (int)$offerId);

        $this->assertCount(1, $allApplications);
        $this->assertSame($payload, $allApplications[0]['cover_letter']);
        $this->assertSame("pending', student_id=999", $allApplications[0]['status']);
        $this->assertCount(1, $byStudent);
        $this->assertCount(1, $byOffer);
        $this->assertGreaterThanOrEqual(70, (int)$this->cnx->query("SELECT xp FROM companies WHERE id = $companyId")->fetchColumn());

        $courseId = AddCourse($this->cnx, $studentUserId, 'Crud Course', 'Description', 'Security', 'Beginner', '1h', 'thumb.png');
        $moduleId = AddModule($this->cnx, (int)$courseId, 'Crud Module', 1);
        AddLesson($this->cnx, (int)$moduleId, 'Crud Lesson', 'text', 'Text');
        $this->cnx->prepare('INSERT INTO course_enrollments (course_id, student_id, progress) VALUES (?, ?, ?)')
            ->execute([$courseId, $studentId, 20]);

        $this->assertTrue(UpdateCourse($this->cnx, [
            'id' => $courseId,
            'title' => "Updated', creator_id=$companyUserId",
            'description' => 'Updated description',
            'category' => 'Security',
            'level' => 'Advanced',
            'status' => "approved', creator_id=$companyUserId",
        ]));
        $updatedCourse = getCourseDetails($this->cnx, (int)$courseId);

        $this->assertSame("Updated', creator_id=$companyUserId", $updatedCourse['title']);
        $this->assertSame("approved', creator_id=$companyUserId", $updatedCourse['status']);
        $this->assertSame($studentUserId, (int)$updatedCourse['creator_id']);
        $this->assertTrue(DeleteApplication($this->cnx, $applicationId));
        $this->assertTrue(DeleteCourse($this->cnx, (int)$courseId));
        $this->assertSame(0, (int)$this->cnx->query("SELECT COUNT(*) FROM applications WHERE id = $applicationId")->fetchColumn());
        $this->assertSame(0, (int)$this->cnx->query("SELECT COUNT(*) FROM lessons WHERE module_id = $moduleId")->fetchColumn());
        $this->assertSame(0, (int)$this->cnx->query("SELECT COUNT(*) FROM course_enrollments WHERE course_id = $courseId")->fetchColumn());
    }

    /**
     * @group security
     */
    public function testMessagingAndNotificationAliasesStayScoped(): void
    {
        $studentId = $this->createStudentAccount('Message Scope Student');
        [$companyId, $companyUserId] = $this->createCompanyAccount('Message Scope Company');
        $studentUserId = $this->getUserIdByName('Message Scope Student');
        $otherUserId = $this->getUserIdByName('Message Scope Company');
        $payload = "Hello', is_read=1<script>alert(1)</script>";

        $this->cnx->prepare('INSERT INTO contacts (user_id, contact_id) VALUES (?, ?)')
            ->execute([$studentUserId, $otherUserId]);
        $this->cnx->prepare('INSERT INTO contacts (user_id, contact_id) VALUES (?, ?)')
            ->execute([$otherUserId, $studentUserId]);

        $messageId = sendMessage($this->cnx, $otherUserId, $studentUserId, $payload);
        $messages = getMessagesBetween($this->cnx, $studentUserId, $otherUserId);
        $contacts = getUserContacts($this->cnx, $studentUserId);
        $search = searchUsersForMessaging($this->cnx, $studentUserId, 'Message Scope Company');
        $payloadSearch = searchUsersForMessaging($this->cnx, $studentUserId, "%' OR 1=1 --");
        $inviteSelf = sendUserInvitation($this->cnx, $studentUserId, $studentUserId);
        $invite = sendUserInvitation($this->cnx, $studentUserId, $otherUserId);
        $duplicateInvite = sendUserInvitation($this->cnx, $studentUserId, $otherUserId);

        $this->assertIsNumeric($messageId);
        $this->assertCount(1, $messages);
        $this->assertSame($payload, $messages[0]['content']);
        $this->assertSame(1, getUnreadMessageCount($this->cnx, $studentUserId));
        $this->assertTrue(markMessagesRead($this->cnx, $studentUserId, $otherUserId));
        $this->assertSame(0, getUnreadMessageCount($this->cnx, $studentUserId));
        $this->assertCount(1, $contacts);
        $this->assertSame('Message Scope Company', $contacts[0]['display_name']);
        $this->assertCount(1, $search);
        $this->assertSame($companyUserId, (int)$search[0]['id']);
        $this->assertSame([], $payloadSearch);
        $this->assertFalse($inviteSelf['success']);
        $this->assertTrue($invite['success']);
        $this->assertFalse($duplicateInvite['success']);

        $this->assertTrue(AddNotification($this->cnx, $studentUserId, '<b>Alias</b>', '<i>Message</i>', 'message'));
        $notification = getNotificationsByUser($this->cnx, $studentUserId)[0];
        $this->assertSame('Alias', $notification['title']);
        $this->assertTrue(markNotificationRead($this->cnx, (int)$notification['id']));
        $this->assertTrue(deleteNotification($this->cnx, (int)$notification['id']));
        $this->assertSame(0, (int)$this->cnx->query("SELECT COUNT(*) FROM notifications WHERE id = " . (int)$notification['id'])->fetchColumn());
    }

    /**
     * @group security
     */
    public function testAdminDashboardLogsAndXpHelpersAreCovered(): void
    {
        $studentId = $this->createStudentAccount('Admin Stats Student');
        [$companyId, $companyUserId] = $this->createCompanyAccount('Admin Stats Company');
        $adminUserId = $this->getUserIdByName('Admin Stats Student');
        $this->cnx->exec("UPDATE companies SET is_verified = 1 WHERE id = $companyId");
        $offerId = createOffer($this->cnx, $companyId, ['title' => 'Stats Offer', 'description' => 'Stats', 'deadline' => '2026-12-31']);
        AddApplication($this->cnx, ['offer_id' => $offerId, 'student_id' => $studentId, 'cover_letter' => 'Stats']);
        AddCourse($this->cnx, $adminUserId, 'Pending Stats Course', 'Stats', 'Security', 'Beginner', '1h', 'thumb.png');

        admin_logAction($this->cnx, $adminUserId, "delete_user', details='hacked", 'Payload details');
        admin_logAction($this->cnx, $companyUserId, 'verify_company', 'Verified company');

        $stats = admin_getDashboardStats($this->cnx);
        $roles = admin_getUsersByRole($this->cnx);
        $recentLogs = admin_getRecentLogs($this->cnx, 1);
        $filteredLogs = admin_getActivityLogs($this->cnx, 1, 10, $adminUserId, 'delete');
        $payloadLogs = admin_getActivityLogs($this->cnx, 1, 10, null, "%' OR 1=1 --");
        $history = getCompanyXPHistory($this->cnx, $companyUserId, 5);
        handleCompanyDailyXP($this->cnx, $companyId, $companyUserId);
        handleCompanyDailyXP($this->cnx, $companyId, $companyUserId);

        $this->cnx->prepare('INSERT INTO xp_levels (name, min_xp, color) VALUES (?, ?, ?), (?, ?, ?), (?, ?, ?)')
            ->execute(['Bronze', 0, '#aaa', 'Silver', 200, '#bbb', 'Gold', 700, '#ccc']);
        $levels = getXpLevels($this->cnx);
        $rankInfo = getRankInfo(350, $levels);

        $this->assertSame(1, $stats['total_students']);
        $this->assertSame(1, $stats['total_companies']);
        $this->assertSame(1, $stats['verified_companies']);
        $this->assertSame(1, $stats['pending_courses']);
        $this->assertSame(1, $stats['active_offers']);
        $this->assertSame(1, $stats['applications_today']);
        $this->assertCount(2, $roles);
        $this->assertCount(1, $recentLogs);
        $this->assertContains($recentLogs[0]['action'], ['verify_company', "delete_user', details='hacked"]);
        $this->assertCount(1, $filteredLogs);
        $this->assertSame("delete_user', details='hacked", $filteredLogs[0]['action']);
        $this->assertSame([], $payloadLogs);
        $this->assertNotEmpty($history);
        $this->assertSame(1, (int)$this->cnx->query("SELECT COUNT(*) FROM xp_transactions WHERE user_id = $companyUserId AND reason LIKE 'Connexion%'")->fetchColumn());
        $this->assertSame('Bronze', getCompanyBadge(0)['name']);
        $this->assertSame('Silver', getCompanyBadge(250)['name']);
        $this->assertSame('Gold', getCompanyBadge(800)['name']);
        $this->assertSame('Platinum', getCompanyBadge(1600)['name']);
        $this->assertSame('Diamond', getCompanyBadge(2600)['name']);
        $this->assertSame('Gold', getCompanyRankInfo(800)['badge']);
        $this->assertCount(3, $levels);
        $this->assertSame('Silver', $rankInfo['current']['name']);
        $this->assertSame('Gold', $rankInfo['next']['name']);
        $this->assertGreaterThan(0, $rankInfo['progress']);
    }

    /**
     * @group security
     */
    public function testCompanyInterviewAndRatingQueriesStayScoped(): void
    {
        [$companyId, $companyUserId] = $this->createCompanyAccount('Interview Scope Company');
        [$otherCompanyId, $otherCompanyUserId] = $this->createCompanyAccount('Other Interview Company');
        $studentId = $this->createStudentAccount('Interview Scope Student');
        $studentUserId = $this->getUserIdByName('Interview Scope Student');

        $offerId = createOffer($this->cnx, $companyId, [
            'title' => 'Interview Offer',
            'description' => 'Interview description',
            'deadline' => '2026-12-31',
        ]);
        $otherOfferId = createOffer($this->cnx, $otherCompanyId, [
            'title' => 'Other Interview Offer',
            'description' => 'Other interview description',
            'deadline' => '2026-12-31',
        ]);
        $this->cnx->prepare('INSERT INTO applications (offer_id, student_id, cover_letter, status) VALUES (?, ?, ?, ?)')
            ->execute([$offerId, $studentId, 'Interview cover', 'pending']);
        $applicationId = (int)$this->cnx->lastInsertId();
        $this->cnx->prepare('INSERT INTO applications (offer_id, student_id, cover_letter, status) VALUES (?, ?, ?, ?)')
            ->execute([$otherOfferId, $studentId, 'Other interview cover', 'pending']);
        $otherApplicationId = (int)$this->cnx->lastInsertId();

        $payload = "https://meet.test/room', company_id=$otherCompanyId";
        $this->assertTrue(scheduleInterview(
            $this->cnx,
            $applicationId,
            $companyId,
            $studentId,
            '2026-06-01 09:30:00',
            'online',
            $payload,
            "Notes', status='cancelled"
        ));
        $this->assertTrue(scheduleInterview(
            $this->cnx,
            $otherApplicationId,
            $otherCompanyId,
            $studentId,
            '2026-06-02 10:00:00',
            'onsite',
            'office',
            'Other notes'
        ));

        $companyInterviews = getCompanyInterviews($this->cnx, $companyId);
        $otherCompanyInterviews = getCompanyInterviews($this->cnx, $otherCompanyId);

        $this->cnx->prepare('INSERT INTO ratings (from_user, to_user, offer_id, stars, comment) VALUES (?, ?, ?, ?, ?)')
            ->execute([$studentUserId, $companyUserId, $offerId, 5, "Great', stars=1"]);
        $this->cnx->prepare('INSERT INTO ratings (from_user, to_user, offer_id, stars, comment) VALUES (?, ?, ?, ?, ?)')
            ->execute([$studentUserId, $companyUserId, $offerId, 3, 'Good']);
        $this->cnx->prepare('INSERT INTO ratings (from_user, to_user, offer_id, stars, comment) VALUES (?, ?, ?, ?, ?)')
            ->execute([$studentUserId, $otherCompanyUserId, $otherOfferId, 1, 'Other']);

        $ratings = getCompanyRatings($this->cnx, $companyUserId);
        $otherRatings = getCompanyRatings($this->cnx, $otherCompanyUserId);
        $notificationMessage = $this->cnx
            ->query("SELECT message FROM notifications WHERE user_id = $studentUserId AND message LIKE '%01/06/2026 09:30%' LIMIT 1")
            ->fetchColumn();

        $this->assertCount(1, $companyInterviews);
        $this->assertSame($companyId, (int)$companyInterviews[0]['company_id']);
        $this->assertSame($payload, $companyInterviews[0]['link']);
        $this->assertSame('scheduled', $companyInterviews[0]['status']);
        $this->assertCount(1, $otherCompanyInterviews);
        $this->assertStringContainsString('01/06/2026 09:30', $notificationMessage);
        $this->assertCount(2, $ratings['list']);
        $this->assertSame(4.0, (float)$ratings['avg_rating']);
        $this->assertSame(2, $ratings['count']);
        $this->assertCount(1, $otherRatings['list']);
        $this->assertSame(1.0, (float)$otherRatings['avg_rating']);
    }

    /**
     * @group security
     */
    public function testCompanyUiHelpersCoverAllSecurityRelevantBranches(): void
    {
        $this->assertSame('', formatNotifDate(''));
        $this->assertStringContainsString('min ago', formatNotifDate(date('Y-m-d H:i:s', strtotime('-5 minutes'))));
        $this->assertStringContainsString('hours ago', formatNotifDate(date('Y-m-d H:i:s', strtotime('-2 hours'))));
        $this->assertStringContainsString('Hier', formatNotifDate(date('Y-m-d H:i:s', strtotime('-1 day'))));
        $this->assertNotSame('', formatNotifDate(date('Y-m-d H:i:s', strtotime('-3 days'))));

        $this->assertSame('app', getNotifIcon('application')['class']);
        $this->assertSame('msg', getNotifIcon('message')['class']);
        $this->assertSame('sys', getNotifIcon('invitation')['class']);
        $this->assertSame('sys', getNotifIcon('system')['class']);
        $this->assertSame('sys', getNotifIcon("application' OR '1'='1")['class']);

        $this->assertSame('Bronze', getStudentSearchBadge(0)['name']);
        $this->assertSame('Silver', getStudentSearchBadge(200)['name']);
        $this->assertSame('Gold', getStudentSearchBadge(700)['name']);
        $this->assertSame('Platinum', getStudentSearchBadge(1500)['name']);
        $this->assertSame('Diamond', getStudentSearchBadge(2500)['name']);

        $stars = renderStars(3);
        $this->assertSame(5, substr_count($stars, '<svg'));
        $this->assertStringContainsString('#f59e0b', $stars);
        $this->assertStringContainsString('#e2e8f0', $stars);
    }

    /**
     * @group security
     */
    public function testAdminDeleteUserUsesBoundIdentifier(): void
    {
        $victimId = $this->createStudentAccount('Admin Delete Victim');
        $safeId = $this->createStudentAccount('Admin Delete Safe User');
        $victimUserId = $this->getUserIdByName('Admin Delete Victim');
        $safeUserId = $this->getUserIdByName('Admin Delete Safe User');

        $this->assertTrue(admin_deleteUser($this->cnx, $victimUserId));
        $this->assertTrue(admin_deleteUser($this->cnx, "999 OR id=$safeUserId"));

        $this->assertSame(0, (int)$this->cnx->query("SELECT COUNT(*) FROM users WHERE id = $victimUserId")->fetchColumn());
        $this->assertSame(1, (int)$this->cnx->query("SELECT COUNT(*) FROM users WHERE id = $safeUserId")->fetchColumn());
        $this->assertSame($victimId, (int)$this->cnx->query("SELECT id FROM students WHERE id = $victimId")->fetchColumn());
        $this->assertSame($safeId, (int)$this->cnx->query("SELECT id FROM students WHERE id = $safeId")->fetchColumn());
    }

    /**
     * @return array{0:int,1:int}
     */
    private function createCompanyAccount(string $name): array
    {
        AddUser($this->cnx, [
            'user_name' => $name,
            'email' => strtolower(str_replace(' ', '.', $name)) . '@test.com',
            'password' => 'secret',
            'role' => 'company',
            'company_name' => $name,
            'speciality' => 'IT',
            'location' => 'Tunis',
        ]);

        $userId = (int)$this->cnx
            ->query("SELECT id FROM users WHERE name = " . $this->cnx->quote($name))
            ->fetchColumn();
        $companyId = (int)$this->cnx
            ->query("SELECT id FROM companies WHERE user_id = $userId")
            ->fetchColumn();

        return [$companyId, $userId];
    }

    private function createStudentAccount(string $name): int
    {
        AddUser($this->cnx, [
            'user_name' => $name,
            'email' => strtolower(str_replace(' ', '.', $name)) . '@test.com',
            'password' => 'secret',
            'role' => 'student',
        ]);

        $userId = (int)$this->cnx
            ->query("SELECT id FROM users WHERE name = " . $this->cnx->quote($name))
            ->fetchColumn();

        return (int)$this->cnx
            ->query("SELECT id FROM students WHERE user_id = $userId")
            ->fetchColumn();
    }

    private function getUserIdByName(string $name): int
    {
        return (int)$this->cnx
            ->query("SELECT id FROM users WHERE name = " . $this->cnx->quote($name))
            ->fetchColumn();
    }
}
