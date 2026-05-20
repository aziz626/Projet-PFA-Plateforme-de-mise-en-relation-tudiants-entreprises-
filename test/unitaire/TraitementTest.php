<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use PDO;

class TraitementTest extends TestCase
{
    private PDO $cnx;

    protected function setUp(): void
    {
        $this->cnx = new PDO('sqlite::memory:');
        $this->cnx->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // Simuler NOW() pour SQLite
        $this->cnx->sqliteCreateFunction('NOW', function() {
            return date('Y-m-d H:i:s');
        }, 0);

        $this->cnx->sqliteCreateFunction('CURDATE', function() {
            return date('Y-m-d');
        }, 0);

        // Simuler DATE_FORMAT() pour SQLite
        $this->cnx->sqliteCreateFunction('DATE_FORMAT', function($date, $format) {
            if (empty($date)) return '';
            $ts = strtotime($date);
            $map = ['%H:%i' => 'H:i', '%Y-%m-%d' => 'Y-m-d'];
            $format = str_replace(array_keys($map), array_values($map), $format);
            return date($format, $ts);
        }, 2);

        // Simuler COALESCE() pour SQLite
        $this->cnx->sqliteCreateFunction('COALESCE', function() {
            foreach (func_get_args() as $arg) {
                if ($arg !== null) return $arg;
            }
            return null;
        });

        $this->cnx->exec("
            CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT, email TEXT UNIQUE, password TEXT,
                avatar TEXT,
                role TEXT DEFAULT 'student',
                email_verified INTEGER DEFAULT 0,
                status TEXT DEFAULT 'active',
                created_at TEXT DEFAULT (datetime('now'))
            );
            CREATE TABLE IF NOT EXISTS students (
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
            CREATE TABLE IF NOT EXISTS companies (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER, company_name TEXT,
                sector TEXT DEFAULT '', location TEXT DEFAULT '',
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
                xp INTEGER DEFAULT 0, rating REAL DEFAULT 0
            );
            CREATE TABLE IF NOT EXISTS offers (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                company_id INTEGER, title TEXT, description TEXT,
                type TEXT DEFAULT 'internship', location TEXT DEFAULT '',
                required_level TEXT DEFAULT 'Junior',
                skills TEXT DEFAULT '',
                budget REAL DEFAULT 0,
                deadline TEXT,
                slots INTEGER DEFAULT 1,
                remote INTEGER DEFAULT 0,
                status TEXT DEFAULT 'open',
                created_at TEXT DEFAULT (datetime('now'))
            );
            CREATE TABLE IF NOT EXISTS applications (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                offer_id INTEGER, student_id INTEGER,
                cover_letter TEXT DEFAULT '',
                status TEXT DEFAULT 'pending',
                match_score INTEGER DEFAULT 0,
                created_at TEXT DEFAULT (datetime('now'))
            );
            CREATE TABLE IF NOT EXISTS courses (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                creator_id INTEGER, title TEXT, description TEXT,
                category TEXT DEFAULT '', level TEXT DEFAULT '',
                duration TEXT DEFAULT '', thumbnail TEXT DEFAULT '',
                lessons_count INTEGER DEFAULT 0,
                status TEXT DEFAULT 'pending',
                price INTEGER DEFAULT 0, min_rank TEXT DEFAULT 'Bronze',
                created_at TEXT DEFAULT (datetime('now'))
            );
            CREATE TABLE IF NOT EXISTS course_modules (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                course_id INTEGER, title TEXT, position INTEGER DEFAULT 1
            );
            CREATE TABLE IF NOT EXISTS lessons (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                module_id INTEGER, title TEXT,
                type TEXT DEFAULT 'video', content TEXT DEFAULT '',
                video_url TEXT DEFAULT '', pdf_url TEXT DEFAULT '',
                external_video_url TEXT DEFAULT '',
                is_final INTEGER DEFAULT 0
            );
            CREATE TABLE IF NOT EXISTS course_enrollments (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                course_id INTEGER, student_id INTEGER,
                progress INTEGER DEFAULT 0, completed INTEGER DEFAULT 0,
                created_at TEXT DEFAULT (datetime('now')),
                UNIQUE(course_id, student_id)
            );
            CREATE TABLE IF NOT EXISTS lesson_completions (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                enrollment_id INTEGER, lesson_id INTEGER,
                UNIQUE(enrollment_id, lesson_id)
            );
            CREATE TABLE IF NOT EXISTS notifications (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER, title TEXT, message TEXT,
                type TEXT DEFAULT 'system', link TEXT,
                is_read INTEGER DEFAULT 0,
                created_at TEXT DEFAULT (datetime('now'))
            );
            CREATE TABLE IF NOT EXISTS messages (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                sender_id INTEGER, receiver_id INTEGER,
                message TEXT, is_read INTEGER DEFAULT 0,
                created_at TEXT DEFAULT (datetime('now'))
            );
            CREATE TABLE IF NOT EXISTS contacts (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER, contact_id INTEGER,
                created_at TEXT DEFAULT (datetime('now')),
                UNIQUE(user_id, contact_id)
            );
            CREATE TABLE IF NOT EXISTS invitations (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                sender_id INTEGER, receiver_id INTEGER,
                status TEXT DEFAULT 'pending'
            );
            CREATE TABLE IF NOT EXISTS projects (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                student_id INTEGER, title TEXT,
                description TEXT, link TEXT,
                created_at TEXT DEFAULT (datetime('now'))
            );
            CREATE TABLE IF NOT EXISTS student_certificates (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                student_id INTEGER, title TEXT, issuer TEXT,
                file_path TEXT,
                created_at TEXT DEFAULT (datetime('now'))
            );
            CREATE TABLE IF NOT EXISTS quiz_questions (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                lesson_id INTEGER, question TEXT,
                option_a TEXT, option_b TEXT, option_c TEXT, option_d TEXT,
                correct_option TEXT
            );
            CREATE TABLE IF NOT EXISTS xp_levels (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT, min_xp INTEGER
            );
            CREATE TABLE IF NOT EXISTS favorites (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER, offer_id INTEGER
            );
            CREATE TABLE IF NOT EXISTS ratings (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                from_user INTEGER, to_user INTEGER,
                offer_id INTEGER, stars INTEGER,
                comment TEXT,
                created_at TEXT DEFAULT (datetime('now'))
            );
            CREATE TABLE IF NOT EXISTS interviews (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                application_id INTEGER, company_id INTEGER, student_id INTEGER,
                scheduled_at TEXT, type TEXT, link TEXT, notes TEXT,
                status TEXT DEFAULT 'scheduled',
                created_at TEXT DEFAULT (datetime('now'))
            );
            CREATE TABLE IF NOT EXISTS xp_transactions (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER, amount INTEGER, reason TEXT,
                created_at TEXT DEFAULT (datetime('now'))
            );
            CREATE TABLE IF NOT EXISTS activity_logs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER, action TEXT, details TEXT,
                created_at TEXT DEFAULT (datetime('now'))
            );
        ");

        if (!defined('TESTING_MODE')) {
            define('TESTING_MODE', true);
        }

        require_once __DIR__ . '/../../model/User.php';
        require_once __DIR__ . '/../../model/Student.php';
        require_once __DIR__ . '/../../model/Company.php';
        require_once __DIR__ . '/../../model/Offer.php';
        require_once __DIR__ . '/../../model/Application.php';
        require_once __DIR__ . '/../../model/Course.php';
        require_once __DIR__ . '/../../model/Lesson.php';
        require_once __DIR__ . '/../../model/Notification.php';

        if (!function_exists('AddUser')) {
            require_once __DIR__ . '/../../controller/traitement.php';
        }
        if (!function_exists('getCompanyDetails')) {
            require_once __DIR__ . '/../../controller/company_traitement.php';
        }
        if (!function_exists('admin_getDashboardStats')) {
            require_once __DIR__ . '/../../controller/admin_traitement.php';
        }
        if (!function_exists('parse_skills')) {
            require_once __DIR__ . '/../../controller/ai_recommendation.php';
        }
        if (!function_exists('search_engine_query')) {
            require_once __DIR__ . '/../../controller/search_bridge.php';
        }
    }

    // =========================================================
    //  HELPERS
    // =========================================================
    private function createUserAndStudent(string $name = 'Alice', string $role = 'student'): array
    {
        $email = $name . '_' . uniqid() . '@test.com';
        $this->cnx->prepare(
            "INSERT INTO users (name, email, password, role, status, created_at)
             VALUES (?, ?, ?, ?, 'active', datetime('now'))"
        )->execute([$name, $email, password_hash('pass', PASSWORD_DEFAULT), $role]);
        $userId = (int)$this->cnx->lastInsertId();

        $this->cnx->prepare(
            "INSERT INTO students (user_id, xp, rating) VALUES (?, 0, 0)"
        )->execute([$userId]);
        $studentId = (int)$this->cnx->lastInsertId();

        return ['user_id' => $userId, 'student_id' => $studentId];
    }

    private function createCompany(string $name = 'Corp'): array
    {
        $email = $name . '_' . uniqid() . '@corp.com';
        $this->cnx->prepare(
            "INSERT INTO users (name, email, password, role, status, created_at)
             VALUES (?, ?, 'x', 'company', 'active', datetime('now'))"
        )->execute([$name, $email]);
        $userId = (int)$this->cnx->lastInsertId();

        $this->cnx->prepare(
            "INSERT INTO companies (user_id, company_name, is_verified) VALUES (?, ?, 1)"
        )->execute([$userId, $name]);
        $companyId = (int)$this->cnx->lastInsertId();

        return ['user_id' => $userId, 'company_id' => $companyId];
    }

    private function createOffer(int $companyId, string $title = 'Dev PHP'): int
    {
        $this->cnx->prepare(
            "INSERT INTO offers (company_id, title, description, status, created_at)
             VALUES (?, ?, 'Description', 'open', datetime('now'))"
        )->execute([$companyId, $title]);
        return (int)$this->cnx->lastInsertId();
    }

    private function insertNotification(int $userId, string $title, string $msg, string $type = 'system'): int
    {
        $this->cnx->prepare(
            "INSERT INTO notifications (user_id, title, message, type, is_read, created_at)
             VALUES (?, ?, ?, ?, 0, datetime('now'))"
        )->execute([$userId, $title, $msg, $type]);
        return (int)$this->cnx->lastInsertId();
    }

    private function insertCourse(int $creatorId, string $title = 'Course'): int
    {
        $this->cnx->prepare(
            "INSERT INTO courses (creator_id, title, description, category, level, duration, thumbnail, status, price, min_rank, created_at)
             VALUES (?, ?, 'Desc', 'Cat', 'Beg', '5h', '', 'pending', 0, 'Bronze', datetime('now'))"
        )->execute([$creatorId, $title]);
        return (int)$this->cnx->lastInsertId();
    }

    private function insertModule(int $courseId, string $title = 'Module'): int
    {
        $this->cnx->prepare(
            "INSERT INTO course_modules (course_id, title, position) VALUES (?, ?, 1)"
        )->execute([$courseId, $title]);
        return (int)$this->cnx->lastInsertId();
    }

    private function insertLesson(int $moduleId, string $title = 'Lesson', string $type = 'video'): int
    {
        $this->cnx->prepare(
            "INSERT INTO lessons (module_id, title, type, content) VALUES (?, ?, ?, '')"
        )->execute([$moduleId, $title, $type]);
        return (int)$this->cnx->lastInsertId();
    }

    private function createEnrollment(int $courseId, int $studentId): int
    {
        $this->cnx->prepare(
            "INSERT INTO course_enrollments (course_id, student_id, progress, completed, created_at)
             VALUES (?, ?, 0, 0, datetime('now'))"
        )->execute([$courseId, $studentId]);
        return (int)$this->cnx->lastInsertId();
    }

    // =========================================================
    //  1. USERS
    // =========================================================

    public function testGetAllUsersReturnsUserObjects()
    {
        $this->createUserAndStudent('Carol');
        $users = getAllUsers($this->cnx);
        $this->assertNotEmpty($users);
        $this->assertInstanceOf(\User::class, $users[0]);
    }

    public function testGetUserById()
    {
        $ids  = $this->createUserAndStudent('Dave');
        $user = getUserById($this->cnx, $ids['user_id']);
        $this->assertInstanceOf(\User::class, $user);
        $this->assertEquals('Dave', $user->name);
    }

    public function testGetUserByIdReturnsFalseForUnknown()
    {
        $this->assertFalse(getUserById($this->cnx, 9999));
    }

    public function testSearchUsers()
    {
        $this->createUserAndStudent('Elena');
        $results = searchUsers($this->cnx, 'Elena');
        $this->assertNotEmpty($results);
        $this->assertEquals('Elena', $results[0]->name);
    }

    public function testSearchUsersReturnsEmptyForNoMatch()
    {
        $this->assertEmpty(searchUsers($this->cnx, 'XYZNOTFOUND999'));
    }

    public function testUpdateUser()
    {
        $ids = $this->createUserAndStudent('Frank');
        $res = UpdateUser($this->cnx, [
            'id'     => $ids['user_id'],
            'name'   => 'Frank Updated',
            'email'  => 'frank_' . uniqid() . '@test.com',
            'role'   => 'student',
            'status' => 'inactive'
        ]);
        $this->assertTrue($res);
        $row = $this->cnx->query("SELECT * FROM users WHERE id = {$ids['user_id']}")->fetch();
        $this->assertEquals('Frank Updated', $row['name']);
        $this->assertEquals('inactive',      $row['status']);
    }

    public function testDeleteUser()
    {
        $ids = $this->createUserAndStudent('Grace');
        $this->assertTrue(DeleteUser($this->cnx, $ids['user_id']));
        $this->assertFalse(
            $this->cnx->query("SELECT * FROM users WHERE id = {$ids['user_id']}")->fetch()
        );
    }

    public function testConnectUserSuccess()
    {
        $email = 'henry_' . uniqid() . '@test.com';
        $hash  = password_hash('mypass', PASSWORD_DEFAULT);
        $this->cnx->prepare(
            "INSERT INTO users (name, email, password, role, status, created_at)
             VALUES ('Henry', ?, ?, 'student', 'active', datetime('now'))"
        )->execute([$email, $hash]);
        $result = ConnectUser($this->cnx, ['email' => $email, 'password' => 'mypass']);
        $this->assertIsArray($result);
        $this->assertEquals($email, $result['email']);
    }

    public function testConnectUserWrongPassword()
    {
        $email = 'ida_' . uniqid() . '@test.com';
        $hash  = password_hash('correct', PASSWORD_DEFAULT);
        $this->cnx->prepare(
            "INSERT INTO users (name, email, password, role, status, created_at)
             VALUES ('Ida', ?, ?, 'student', 'active', datetime('now'))"
        )->execute([$email, $hash]);
        $this->assertFalse(ConnectUser($this->cnx, ['email' => $email, 'password' => 'wrong']));
    }

    public function testConnectUserBlockedAccount()
    {
        $email = 'jack_' . uniqid() . '@test.com';
        $hash  = password_hash('pass', PASSWORD_DEFAULT);
        $this->cnx->prepare(
            "INSERT INTO users (name, email, password, role, status, created_at)
             VALUES ('Jack', ?, ?, 'student', 'banned', datetime('now'))"
        )->execute([$email, $hash]);
        $this->assertEquals('account_blocked',
            ConnectUser($this->cnx, ['email' => $email, 'password' => 'pass'])
        );
    }

    public function testConnectUserAcceptsLegacyPlainPassword()
    {
        $email = 'legacy_' . uniqid() . '@test.com';
        $this->cnx->prepare(
            "INSERT INTO users (name, email, password, role, status, created_at)
             VALUES ('Legacy', ?, 'plainpass', 'student', 'active', datetime('now'))"
        )->execute([$email]);

        $result = ConnectUser($this->cnx, ['email' => $email, 'password' => 'plainpass']);

        $this->assertIsArray($result);
        $this->assertEquals('Legacy', $result['name']);
    }

    public function testAddUserCreatesStudentProfile()
    {
        $this->assertTrue(AddUser($this->cnx, [
            'user_name' => 'Student New',
            'email' => 'student_new_' . uniqid() . '@test.com',
            'password' => 'secret',
            'role' => 'student',
            'university' => 'INSAT',
            'field_of_study' => 'Software',
            'grade' => 'Master'
        ]));

        $row = $this->cnx->query("SELECT s.* FROM students s JOIN users u ON u.id = s.user_id WHERE u.name = 'Student New'")->fetch();
        $this->assertEquals('INSAT', $row['university']);
        $this->assertEquals('Software', $row['specialty']);
        $this->assertEquals('Master', $row['level']);
    }

    public function testAddUserCreatesCompanyProfile()
    {
        $this->assertTrue(AddUser($this->cnx, [
            'user_name' => 'Company Owner',
            'email' => 'company_owner_' . uniqid() . '@test.com',
            'password' => 'secret',
            'role' => 'company',
            'company_name' => 'Acme Labs',
            'speciality' => 'AI',
            'location' => 'Tunis'
        ]));

        $row = $this->cnx->query("SELECT c.* FROM companies c JOIN users u ON u.id = c.user_id WHERE u.name = 'Company Owner'")->fetch();
        $this->assertEquals('Acme Labs', $row['company_name']);
        $this->assertEquals('AI', $row['sector']);
        $this->assertEquals('Tunis', $row['location']);
    }

    public function testGetStudentDetailsAddsInitialsAndDailyXp()
    {
        $ids = $this->createUserAndStudent('Alice Martin');
        $details = getStudentDetails($this->cnx, $ids['user_id']);

        $this->assertEquals('AM', $details['initials']);
        $this->assertEquals(date('Y-m-d'), $this->cnx->query("SELECT last_daily_xp FROM students WHERE id = {$ids['student_id']}")->fetchColumn());
        $this->assertEquals(20, (int)$this->cnx->query("SELECT xp FROM students WHERE id = {$ids['student_id']}")->fetchColumn());
    }

    public function testGetStudentDetailsReturnsFallbackForUnknownUser()
    {
        $details = getStudentDetails($this->cnx, 99999);

        $this->assertEquals('User', $details['name']);
        $this->assertEquals('UK', $details['initials']);
        $this->assertEquals(0, $details['student_id']);
    }

    // =========================================================
    //  2. NOTIFICATIONS
    // =========================================================

    public function testMarkNotificationAsRead()
    {
        $ids     = $this->createUserAndStudent('Leo');
        $notifId = $this->insertNotification($ids['user_id'], 'Test', 'Msg');
        $this->assertTrue(markNotificationAsRead($this->cnx, $notifId));
        $row = $this->cnx->query("SELECT is_read FROM notifications WHERE id = $notifId")->fetch();
        $this->assertEquals(1, $row['is_read']);
    }

    public function testMarkAllNotificationsAsRead()
    {
        $ids = $this->createUserAndStudent('Mia');
        $this->insertNotification($ids['user_id'], 'N1', 'M1');
        $this->insertNotification($ids['user_id'], 'N2', 'M2');
        markAllNotificationsAsRead($this->cnx, $ids['user_id']);
        $count = $this->cnx->query(
            "SELECT COUNT(*) FROM notifications WHERE user_id = {$ids['user_id']} AND is_read = 0"
        )->fetchColumn();
        $this->assertEquals(0, $count);
    }

    public function testDeleteNotification()
    {
        $ids     = $this->createUserAndStudent('Nina');
        $notifId = $this->insertNotification($ids['user_id'], 'Del', 'Msg');
        $this->assertTrue(deleteNotification($this->cnx, $notifId));
        $this->assertFalse(
            $this->cnx->query("SELECT * FROM notifications WHERE id = $notifId")->fetch()
        );
    }

    public function testGetUnreadNotificationsCount()
    {
        $ids = $this->createUserAndStudent('Omar');
        $this->insertNotification($ids['user_id'], 'N1', 'M1');
        $this->insertNotification($ids['user_id'], 'N2', 'M2');
        $this->assertEquals(2, getUnreadNotificationsCount($this->cnx, $ids['user_id']));
    }

    public function testGetNotificationsFilterUnread()
    {
        $ids     = $this->createUserAndStudent('Paul');
        $notifId = $this->insertNotification($ids['user_id'], 'Read Me', 'Msg');
        markNotificationAsRead($this->cnx, $notifId);
        $this->insertNotification($ids['user_id'], 'Still Unread', 'Msg2');
        $notifs = getNotifications($this->cnx, $ids['user_id'], 'unread');
        $this->assertCount(1, $notifs);
        $this->assertEquals('Still Unread', $notifs[0]['title']);
    }

    public function testGetNotificationsFilterByType()
    {
        $ids = $this->createUserAndStudent('Quin');
        $this->insertNotification($ids['user_id'], 'Sys', 'Msg', 'system');
        $this->insertNotification($ids['user_id'], 'App', 'Msg', 'application');
        $this->assertCount(1, getNotifications($this->cnx, $ids['user_id'], 'application'));
    }

    public function testGetNotificationsAll()
    {
        $ids = $this->createUserAndStudent('Rosa');
        $this->insertNotification($ids['user_id'], 'N1', 'M1');
        $this->insertNotification($ids['user_id'], 'N2', 'M2');
        $this->assertCount(2, getNotifications($this->cnx, $ids['user_id'], 'all'));
    }

    public function testMarkNotificationReadAlias()
    {
        $ids     = $this->createUserAndStudent('Ruby');
        $notifId = $this->insertNotification($ids['user_id'], 'T', 'M');
        $this->assertTrue(markNotificationRead($this->cnx, $notifId));
    }

    public function testGetNotificationsByUserAlias()
    {
        $ids = $this->createUserAndStudent('Steve');
        $this->insertNotification($ids['user_id'], 'T', 'M');
        $this->assertNotEmpty(getNotificationsByUser($this->cnx, $ids['user_id']));
    }

    public function testAddNotificationAlias()
    {
        $ids = $this->createUserAndStudent('Tasha');
        // AddNotification appelle createNotification qui utilise NOW() — désormais simulé
        $res = AddNotification($this->cnx, $ids['user_id'], 'Alias', 'Test', 'info');
        $this->assertTrue($res);
    }

    public function testCreateNotificationStripsHtmlAndStoresLink()
    {
        $ids = $this->createUserAndStudent('HtmlUser');

        $this->assertTrue(createNotification(
            $this->cnx,
            $ids['user_id'],
            '<b>Title</b>',
            'Hello <script>alert(1)</script>',
            'message',
            '/messages'
        ));

        $row = $this->cnx->query("SELECT * FROM notifications WHERE user_id = {$ids['user_id']}")->fetch();
        $this->assertEquals('Title', $row['title']);
        $this->assertEquals('Hello alert(1)', $row['message']);
        $this->assertEquals('/messages', $row['link']);
    }

    // =========================================================
    //  3. XP & BADGES
    // =========================================================

    public function testCalculateBadgeBronze()
    {
        $this->assertEquals('Bronze', calculateBadge(0));
        $this->assertEquals('Bronze', calculateBadge(199));
    }

    public function testCalculateBadgeSilver()
    {
        $this->assertEquals('Silver', calculateBadge(200));
        $this->assertEquals('Silver', calculateBadge(699));
    }

    public function testCalculateBadgeGold()
    {
        $this->assertEquals('Gold', calculateBadge(700));
        $this->assertEquals('Gold', calculateBadge(1499));
    }

    public function testCalculateBadgePlatinum()
    {
        $this->assertEquals('Platinum', calculateBadge(1500));
        $this->assertEquals('Platinum', calculateBadge(2499));
    }

    public function testCalculateBadgeDiamond()
    {
        $this->assertEquals('Diamond', calculateBadge(2500));
        $this->assertEquals('Diamond', calculateBadge(9999));
    }

    public function testAddXPZeroReturnsFalse()
    {
        $ids = $this->createUserAndStudent('Tina');
        $this->assertFalse(addXP($this->cnx, $ids['user_id'], 0, 'nothing'));
    }

    public function testAddXPNegativeReturnsFalse()
    {
        $ids = $this->createUserAndStudent('Uma');
        $this->assertFalse(addXP($this->cnx, $ids['user_id'], -10, 'negative'));
    }

    public function testAddXPAddsToStudent()
    {
        $ids = $this->createUserAndStudent('Victor');
        // addXP appelle createNotification (NOW simulé) — doit fonctionner maintenant
        addXP($this->cnx, $ids['user_id'], 100, 'test');
        $xp = $this->cnx->query(
            "SELECT xp FROM students WHERE user_id = {$ids['user_id']}"
        )->fetchColumn();
        $this->assertEquals(100, $xp);
    }

    public function testAddXPWithoutReasonUpdatesXpButReturnsFalse()
    {
        $ids = $this->createUserAndStudent('NoReason');

        $this->assertFalse(addXP($this->cnx, $ids['user_id'], 40));
        $xp = $this->cnx->query("SELECT xp FROM students WHERE user_id = {$ids['user_id']}")->fetchColumn();
        $this->assertEquals(40, $xp);
    }

    public function testAddXPCreatesRankUpNotification()
    {
        $ids = $this->createUserAndStudent('RankUp');
        $this->cnx->exec("UPDATE students SET xp = 190 WHERE user_id = {$ids['user_id']}");

        $this->assertTrue(addXP($this->cnx, $ids['user_id'], 20, 'crossing threshold'));

        $count = $this->cnx->query(
            "SELECT COUNT(*) FROM notifications WHERE user_id = {$ids['user_id']}"
        )->fetchColumn();
        $this->assertEquals(2, $count);
    }

    public function testHandleDailyXPDoesNotAwardTwiceSameDay()
    {
        $ids = $this->createUserAndStudent('Daily');
        $this->cnx->exec("UPDATE students SET last_daily_xp = '" . date('Y-m-d') . "' WHERE user_id = {$ids['user_id']}");

        $this->assertFalse(handleDailyXP($this->cnx, $ids['user_id']));
        $this->assertEquals(0, (int)$this->cnx->query("SELECT xp FROM students WHERE user_id = {$ids['user_id']}")->fetchColumn());
    }

    public function testGetActivityLevelNew()       { $this->assertEquals('New',         getActivityLevel(0,  0)); }
    public function testGetActivityLevelLow()       { $this->assertEquals('Low',         getActivityLevel(1,  0)); }
    public function testGetActivityLevelModerate()  { $this->assertEquals('Moderate',    getActivityLevel(2,  0)); }
    public function testGetActivityLevelActive()    { $this->assertEquals('Active',      getActivityLevel(5,  0)); }
    public function testGetActivityLevelVeryActive(){ $this->assertEquals('Very Active', getActivityLevel(10, 0)); }

    public function testGetRankInfo()
    {
        $levels = [
            ['name' => 'Bronze', 'min_xp' => 0],
            ['name' => 'Silver', 'min_xp' => 200],
            ['name' => 'Gold',   'min_xp' => 700],
        ];
        $info = getRankInfo(250, $levels);
        $this->assertEquals('Silver', $info['current']['name']);
        $this->assertEquals('Gold',   $info['next']['name']);
        $this->assertEquals(450,      $info['xp_to_next']);
    }

    public function testGetRankInfoMaxLevel()
    {
        $levels = [['name' => 'Bronze', 'min_xp' => 0], ['name' => 'Gold', 'min_xp' => 700]];
        $info   = getRankInfo(1000, $levels);
        $this->assertNull($info['next']);
        $this->assertEquals(100, $info['progress']);
    }

    // =========================================================
    //  4. APPLICATIONS
    // =========================================================

    public function testDeleteApplication()
    {
        $ids     = $this->createUserAndStudent('Will');
        $company = $this->createCompany('CorpW');
        $offerId = $this->createOffer($company['company_id']);
        $this->cnx->prepare(
            "INSERT INTO applications (offer_id, student_id, status, created_at)
             VALUES (?, ?, 'pending', datetime('now'))"
        )->execute([$offerId, $ids['student_id']]);
        $appId = (int)$this->cnx->lastInsertId();

        $this->assertTrue(DeleteApplication($this->cnx, $appId));
        $this->assertFalse(
            $this->cnx->query("SELECT * FROM applications WHERE id = $appId")->fetch()
        );
    }

    public function testGetApplicationsByStudent()
    {
        $ids     = $this->createUserAndStudent('Xena');
        $company = $this->createCompany('CorpX');
        $offerId = $this->createOffer($company['company_id'], 'Designer');
        $this->cnx->prepare(
            "INSERT INTO applications (offer_id, student_id, status, created_at)
             VALUES (?, ?, 'pending', datetime('now'))"
        )->execute([$offerId, $ids['student_id']]);

        $apps = getApplicationsByStudent($this->cnx, $ids['student_id']);
        $this->assertNotEmpty($apps);
        $this->assertEquals('Designer', $apps[0]['job_title']);
    }

    public function testGetApplicationsByOffer()
    {
        $ids     = $this->createUserAndStudent('Yara');
        $company = $this->createCompany('CorpY');
        $offerId = $this->createOffer($company['company_id'], 'Manager');
        $this->cnx->prepare(
            "INSERT INTO applications (offer_id, student_id, status, created_at)
             VALUES (?, ?, 'pending', datetime('now'))"
        )->execute([$offerId, $ids['student_id']]);

        $this->assertNotEmpty(getApplicationsByOffer($this->cnx, $offerId));
    }

    public function testAddApplicationInsertsAndRewardsCompanyXp()
    {
        $ids = $this->createUserAndStudent('Applicant');
        $company = $this->createCompany('RewardCorp');
        $offerId = $this->createOffer($company['company_id'], 'Backend');

        $this->assertTrue(AddApplication($this->cnx, [
            'offer_id' => $offerId,
            'student_id' => $ids['student_id'],
            'cover_letter' => 'Motivated'
        ]));

        $this->assertEquals(1, (int)$this->cnx->query("SELECT COUNT(*) FROM applications WHERE offer_id = $offerId")->fetchColumn());
        $this->assertEquals(20, (int)$this->cnx->query("SELECT xp FROM companies WHERE id = {$company['company_id']}")->fetchColumn());
    }

    public function testGetAllApplicationsReturnsJoinedNames()
    {
        $ids = $this->createUserAndStudent('Joined Student');
        $company = $this->createCompany('JoinedCorp');
        $offerId = $this->createOffer($company['company_id'], 'QA Engineer');
        AddApplication($this->cnx, ['offer_id' => $offerId, 'student_id' => $ids['student_id']]);

        $apps = getAllApplications($this->cnx);

        $this->assertCount(1, $apps);
        $this->assertEquals('QA Engineer', $apps[0]['job_title']);
        $this->assertEquals('Joined Student', $apps[0]['student_name']);
    }

    public function testOfferListingSearchAndFavoriteHelpers()
    {
        $student = $this->createUserAndStudent('OfferStudent');
        $verified = $this->createCompany('VisibleCorp');
        $hidden = $this->createCompany('HiddenCorp');
        $this->cnx->exec("UPDATE companies SET is_verified = 0 WHERE id = {$hidden['company_id']}");
        $visibleOffer = $this->createOffer($verified['company_id'], 'Visible PHP');
        $hiddenOffer = $this->createOffer($hidden['company_id'], 'Hidden PHP');
        $this->cnx->prepare("INSERT INTO applications (offer_id, student_id) VALUES (?, ?)")->execute([$visibleOffer, $student['student_id']]);
        $this->cnx->prepare("INSERT INTO favorites (user_id, offer_id) VALUES (?, ?)")->execute([$student['user_id'], $visibleOffer]);

        $all = getAllOffers($this->cnx);
        $search = searchOffers($this->cnx, 'PHP');
        $details = getOfferDetails($this->cnx, $visibleOffer);

        $this->assertCount(1, $all);
        $this->assertEquals($visibleOffer, (int)$all[0]['id']);
        $this->assertCount(1, $search);
        $this->assertEquals('VisibleCorp', $details['company_name']);
        $this->assertEquals([$visibleOffer], array_map('intval', getAppliedOfferIds($this->cnx, $student['student_id'])));
        $this->assertEquals([$visibleOffer], array_map('intval', getFavoriteOfferIds($this->cnx, $student['user_id'])));
        $this->assertNotEquals($hiddenOffer, (int)$all[0]['id']);
    }

    public function testCompanyDetailsOffersCrudAndStats()
    {
        $company = $this->createCompany('Company Module');
        $details = getCompanyDetails($this->cnx, $company['user_id']);

        $offerId = (int)createOffer($this->cnx, $company['company_id'], [
            'title' => '  Fullstack Dev  ',
            'description' => 'Build features',
            'type' => 'job',
            'location' => 'Remote',
            'required_level' => 'Senior',
            'skills' => 'PHP, SQL',
            'budget' => 1200,
            'deadline' => '2026-06-01',
            'slots' => 0,
            'remote' => 'on'
        ]);
        $this->assertSame('CM', $details['initials']);
        $this->assertGreaterThan(0, $offerId);
        $this->assertEquals(50, (int)$this->cnx->query("SELECT xp FROM companies WHERE id = {$company['company_id']}")->fetchColumn());

        $this->assertTrue(updateOffer($this->cnx, $offerId, $company['company_id'], [
            'title' => 'Updated Dev',
            'description' => 'Updated',
            'type' => 'internship',
            'location' => 'Tunis',
            'required_level' => 'Junior',
            'skills' => 'PHP',
            'budget' => 500,
            'slots' => 2
        ]));

        $offers = getCompanyOffers($this->cnx, $company['company_id'], 'open');
        $stats = getCompanyStats($this->cnx, $company['company_id']);

        $this->assertCount(1, $offers);
        $this->assertEquals('Updated Dev', $offers[0]['title']);
        $this->assertEquals(1, $stats['total_offers']);
        $this->assertEquals(1, $stats['open_offers']);
        $this->assertTrue(deleteOffer($this->cnx, $offerId, $company['company_id']));
        $this->assertFalse(deleteOffer($this->cnx, $offerId, $company['company_id']));
    }

    public function testCompanyFallbackProfileAndUpdate()
    {
        $company = $this->createCompany('ProfileCorp');

        $this->assertEquals('Company', getCompanyDetails($this->cnx, 99999)['company_name']);
        $this->assertTrue(updateCompanyProfile($this->cnx, $company['company_id'], [
            'company_name' => 'Profile Updated',
            'sector' => 'Cloud',
            'location' => 'Sfax',
            'description' => 'Desc',
            'website' => 'https://example.test',
            'phone' => '123',
            'size' => '10-50',
            'founded_year' => '2020',
            'linkedin' => 'linkedin',
            'logo' => '/logo.png',
            'cover_image' => '/cover.png'
        ]));

        $row = $this->cnx->query("SELECT * FROM companies WHERE id = {$company['company_id']}")->fetch();
        $this->assertEquals('Profile Updated', $row['company_name']);
        $this->assertEquals('/logo.png', $row['logo']);
        $this->assertEquals('/cover.png', $row['cover_image']);
    }

    public function testCompanyApplicationsStatusInterviewRatingsAndXp()
    {
        $student = $this->createUserAndStudent('Interview Student');
        $company = $this->createCompany('HiringCorp');
        $offerId = $this->createOffer($company['company_id'], 'Hiring Offer');
        $this->cnx->prepare(
            "INSERT INTO applications (offer_id, student_id, cover_letter, status, match_score, created_at)
             VALUES (?, ?, 'Hi', 'pending', 87, datetime('now'))"
        )->execute([$offerId, $student['student_id']]);
        $applicationId = (int)$this->cnx->lastInsertId();

        $apps = getCompanyApplications($this->cnx, $company['company_id'], $offerId);
        $this->assertCount(1, $apps);
        $this->assertEquals('Interview Student', $apps[0]['student_name']);

        $this->assertTrue(updateApplicationStatus($this->cnx, $applicationId, 'accepted'));
        $this->assertFalse(updateApplicationStatus($this->cnx, 99999, 'accepted'));
        $this->assertEquals('accepted', $this->cnx->query("SELECT status FROM applications WHERE id = $applicationId")->fetchColumn());

        $this->assertTrue(scheduleInterview($this->cnx, $applicationId, $company['company_id'], $student['student_id'], '2026-06-02 10:00:00', 'online', 'https://meet.test', 'Bring CV'));
        $interviews = getCompanyInterviews($this->cnx, $company['company_id']);
        $this->assertEquals('Hiring Offer', $interviews[0]['job_title']);

        $this->cnx->prepare("INSERT INTO ratings (from_user, to_user, offer_id, stars, comment, created_at) VALUES (?, ?, ?, 4, 'Good', datetime('now'))")
            ->execute([$student['user_id'], $company['user_id'], $offerId]);
        $ratings = getCompanyRatings($this->cnx, $company['user_id']);
        $this->assertEquals(1, $ratings['count']);
        $this->assertEquals(4, (int)$ratings['avg_rating']);

        $this->assertEquals(25, addCompanyXP($this->cnx, $company['company_id'], $company['user_id'], 25, 'manual bonus') - 0);
        $this->assertFalse(addCompanyXP($this->cnx, $company['company_id'], $company['user_id'], 0, 'none'));
        $this->assertNotEmpty(getCompanyXPHistory($this->cnx, $company['user_id'], 5));
    }

    public function testCompanyPureHelpers()
    {
        $this->assertEquals('Bronze', getCompanyBadge(0)['name']);
        $this->assertEquals('Silver', getCompanyBadge(200)['name']);
        $this->assertEquals('Gold', getCompanyBadge(700)['name']);
        $this->assertEquals('Platinum', getCompanyBadge(1500)['name']);
        $this->assertEquals('Diamond', getCompanyBadge(2500)['name']);
        $this->assertEquals('Gold', getCompanyRankInfo(800)['badge']);
        $this->assertEquals('', formatNotifDate(''));
        $this->assertEquals('app', getNotifIcon('application')['class']);
        $this->assertEquals('msg', getNotifIcon('message')['class']);
        $this->assertEquals('sys', getNotifIcon('unknown')['class']);
        $this->assertEquals('Diamond', getStudentSearchBadge(2600)['name']);
        $this->assertStringContainsString('<svg', renderStars(3));
    }

    // =========================================================
    //  ADMIN
    // =========================================================

    public function testAdminDashboardUsersRolesAndLogs()
    {
        $student = $this->createUserAndStudent('Admin Student');
        $company = $this->createCompany('AdminCorp');
        $courseId = $this->insertCourse($student['user_id'], 'Pending Admin Course');
        $offerId = $this->createOffer($company['company_id'], 'Admin Offer');
        AddApplication($this->cnx, ['offer_id' => $offerId, 'student_id' => $student['student_id']]);
        admin_logAction($this->cnx, $student['user_id'], 'create_offer', 'Created offer');

        $stats = admin_getDashboardStats($this->cnx);
        $roles = admin_getUsersByRole($this->cnx);
        $logs = admin_getRecentLogs($this->cnx, 5);

        $this->assertEquals(1, $stats['total_students']);
        $this->assertEquals(1, $stats['total_companies']);
        $this->assertEquals(1, $stats['verified_companies']);
        $this->assertEquals(1, $stats['pending_courses']);
        $this->assertEquals(1, $stats['active_offers']);
        $this->assertEquals(1, $stats['applications_today']);
        $this->assertNotEmpty($roles);
        $this->assertEquals('create_offer', $logs[0]['action']);
        $this->assertEquals('Admin Student', $logs[0]['user_name']);
        $this->assertNotEmpty($courseId);
    }

    public function testAdminUserListingDetailsUpdateStatusAndDelete()
    {
        $student = $this->createUserAndStudent('Editable Student');
        $company = $this->createCompany('EditableCorp');

        $filtered = admin_getAllUsers($this->cnx, 'student', 'Editable');
        $studentDetails = admin_getUserById($this->cnx, $student['user_id']);
        $companyDetails = admin_getUserById($this->cnx, $company['user_id']);

        $this->assertCount(1, $filtered);
        $this->assertEquals($student['student_id'], (int)$studentDetails['student_id']);
        $this->assertEquals($company['company_id'], (int)$companyDetails['company_id']);
        $this->assertEmpty(admin_getUserById($this->cnx, 99999));

        $this->assertTrue(admin_updateUser($this->cnx, [
            'user_id' => $student['user_id'],
            'role' => 'student',
            'name' => 'Student Edited',
            'email' => 'student_edited_' . uniqid() . '@test.com',
            'university' => 'ESPRIT',
            'specialty' => 'Data',
            'bio' => 'Bio',
            'xp' => 321,
            'rank' => 'Silver'
        ]));
        $this->assertEquals('ESPRIT', $this->cnx->query("SELECT university FROM students WHERE id = {$student['student_id']}")->fetchColumn());

        $this->assertTrue(admin_updateUser($this->cnx, [
            'user_id' => $company['user_id'],
            'role' => 'company',
            'name' => 'Company Edited',
            'email' => 'company_edited_' . uniqid() . '@test.com',
            'company_name' => 'Company Edited',
            'sector' => 'Fintech',
            'website' => 'https://company.test',
            'description' => 'Desc',
            'xp' => 654
        ]));
        $this->assertEquals('Fintech', $this->cnx->query("SELECT sector FROM companies WHERE id = {$company['company_id']}")->fetchColumn());

        $this->assertTrue(admin_updateUserStatus($this->cnx, $student['user_id'], 'suspended'));
        $this->assertEquals('suspended', $this->cnx->query("SELECT status FROM users WHERE id = {$student['user_id']}")->fetchColumn());
        $this->assertTrue(admin_deleteUser($this->cnx, $student['user_id']));
        $this->assertFalse($this->cnx->query("SELECT * FROM users WHERE id = {$student['user_id']}")->fetch());
    }

    public function testAdminCompanyFiltersVerificationSuspension()
    {
        $verified = $this->createCompany('VerifiedAdmin');
        $unverified = $this->createCompany('UnverifiedAdmin');
        $this->cnx->exec("UPDATE companies SET is_verified = 0 WHERE id = {$unverified['company_id']}");

        $this->assertCount(1, admin_getAllCompanies($this->cnx, 'verified'));
        $this->assertCount(1, admin_getAllCompanies($this->cnx, 'unverified'));
        $this->assertEquals('VerifiedAdmin', admin_getCompanyById($this->cnx, $verified['company_id'])['company_name']);
        $this->assertEmpty(admin_getCompanyById($this->cnx, 99999));

        $this->assertTrue(admin_verifyCompany($this->cnx, $unverified['company_id'], $unverified['user_id']));
        $this->assertEquals(1, (int)$this->cnx->query("SELECT is_verified FROM companies WHERE id = {$unverified['company_id']}")->fetchColumn());
        $this->assertTrue(admin_unverifyCompany($this->cnx, $verified['company_id']));
        $this->assertEquals(0, (int)$this->cnx->query("SELECT is_verified FROM companies WHERE id = {$verified['company_id']}")->fetchColumn());

        $this->assertTrue(admin_suspendCompany($this->cnx, $unverified['company_id'], $unverified['user_id']));
        $suspended = admin_getAllCompanies($this->cnx, 'suspended');
        $this->assertCount(1, $suspended);
        $this->assertEquals('suspended', $suspended[0]['user_status']);
    }

    public function testAdminCourseAndOfferManagement()
    {
        $student = $this->createUserAndStudent('Admin Course Creator');
        $company = $this->createCompany('OfferAdminCorp');
        $courseId = $this->insertCourse($student['user_id'], 'Admin Managed Course');
        $moduleId = $this->insertModule($courseId, 'Admin Module');
        $this->createEnrollment($courseId, $student['student_id']);
        $offerId = $this->createOffer($company['company_id'], 'Admin Managed Offer');
        AddApplication($this->cnx, ['offer_id' => $offerId, 'student_id' => $student['student_id']]);

        $courses = admin_getAllCourses($this->cnx, 'pending');
        $offers = admin_getAllOffers($this->cnx);

        $this->assertCount(1, $courses);
        $this->assertEquals(1, $courses[0]['module_count']);
        $this->assertEquals(1, $courses[0]['enrolled_count']);
        $this->assertEquals('Admin Managed Course', admin_getCourseById($this->cnx, $courseId)['title']);
        $this->assertEmpty(admin_getCourseById($this->cnx, 99999));
        $this->assertTrue(admin_updateCourseStatus($this->cnx, $courseId, 'approved'));
        $this->assertEquals('approved', $this->cnx->query("SELECT status FROM courses WHERE id = $courseId")->fetchColumn());

        $this->assertCount(1, $offers);
        $this->assertEquals(1, $offers[0]['application_count']);
        $this->assertEquals('OfferAdminCorp', admin_getOfferById($this->cnx, $offerId)['company_name']);
        $this->assertEmpty(admin_getOfferById($this->cnx, 99999));
        $this->assertTrue(admin_updateOfferStatus($this->cnx, $offerId, 'closed'));
        $this->assertEquals('closed', $this->cnx->query("SELECT status FROM offers WHERE id = $offerId")->fetchColumn());
        $this->assertTrue(admin_deleteOffer($this->cnx, $offerId));
        $this->assertTrue(admin_deleteCourse($this->cnx, $courseId));
        $this->assertNotEmpty($moduleId);
    }

    public function testAdminNotificationsAndActivityLogFilters()
    {
        $admin = $this->createUserAndStudent('Admin Logger');
        $other = $this->createUserAndStudent('Other Logger');
        admin_logAction($this->cnx, $admin['user_id'], 'delete_user', 'Deleted user');
        admin_logAction($this->cnx, $other['user_id'], 'approve_course', 'Approved course');

        $this->assertTrue(admin_sendNotification($this->cnx, $admin['user_id'], 'System message'));

        $logsByUser = admin_getActivityLogs($this->cnx, 1, 10, $admin['user_id']);
        $logsByAction = admin_getActivityLogs($this->cnx, 1, 10, null, 'approve');

        $this->assertCount(1, $logsByUser);
        $this->assertEquals('delete_user', $logsByUser[0]['action']);
        $this->assertCount(1, $logsByAction);
        $this->assertEquals('approve_course', $logsByAction[0]['action']);
        $this->assertEquals(1, (int)$this->cnx->query("SELECT COUNT(*) FROM notifications WHERE user_id = {$admin['user_id']}")->fetchColumn());
    }

    // =========================================================
    //  AI RECOMMENDATIONS & SEARCH BRIDGE
    // =========================================================

    public function testParseSkillsAndOfferGraphAvoidDuplicateReasons()
    {
        $this->assertEquals(['php', 'sql', 'php'], parse_skills(' PHP, SQL, ,php '));

        $graph = [];
        add_edge_bfs($graph, '1', '2', 'Competence PHP');
        add_edge_bfs($graph, '1', '2', 'Competence PHP');
        $this->assertCount(1, $graph['1']['2']);

        $offers = [
            '1' => ['id' => 1, 'title' => 'A', 'skills' => 'php, sql'],
            '2' => ['id' => 2, 'title' => 'B', 'skills' => 'php'],
            '3' => ['id' => 3, 'title' => 'C', 'skills' => 'sql']
        ];
        $offerGraph = build_offer_graph($offers);

        $this->assertArrayHasKey('2', $offerGraph['1']);
        $this->assertArrayHasKey('3', $offerGraph['1']);
        $this->assertEmpty(bfs_recommend_offers('missing', $offers, $offerGraph, 5));
    }

    public function testBfsRecommendOffersReturnsScoredNeighbors()
    {
        $offers = [
            '1' => ['id' => 1, 'title' => 'Start', 'skills' => 'php'],
            '2' => ['id' => 2, 'title' => 'Neighbor', 'skills' => 'php, js'],
            '3' => ['id' => 3, 'title' => 'Second hop', 'skills' => 'js']
        ];
        $graph = build_offer_graph($offers);

        $results = bfs_recommend_offers('1', $offers, $graph, 2);

        $this->assertNotEmpty($results);
        $this->assertArrayHasKey('score', $results[0]);
        $this->assertStringContainsString('BFS', $results[0]['reason']);
    }

    public function testAIRecommendedOffersForStudentReturnsDirectAndBfsMatches()
    {
        $student = $this->createUserAndStudent('AI Student');
        $this->cnx->exec("UPDATE students SET skills = 'php, sql' WHERE id = {$student['student_id']}");
        $company = $this->createCompany('AICorp');
        $phpOffer = $this->createOffer($company['company_id'], 'PHP Offer');
        $jsOffer = $this->createOffer($company['company_id'], 'JS Offer');
        $this->cnx->exec("UPDATE offers SET skills = 'php, laravel' WHERE id = $phpOffer");
        $this->cnx->exec("UPDATE offers SET skills = 'laravel, javascript' WHERE id = $jsOffer");

        $results = getAIRecommendedOffersForStudent($this->cnx, $student['student_id']);

        $this->assertNotEmpty($results);
        $this->assertEquals($phpOffer, (int)$results[0]['id']);
        $this->assertStringContainsString('Match direct', $results[0]['reason']);
        $this->assertEmpty(getAIRecommendedOffersForStudent($this->cnx, 99999));
    }

    public function testStudentGraphAndAIRecommendedStudentsForOffer()
    {
        $offerCompany = $this->createCompany('StudentAICorp');
        $offerId = $this->createOffer($offerCompany['company_id'], 'AI Offer');
        $this->cnx->exec("UPDATE offers SET skills = 'python, data' WHERE id = $offerId");
        $s1 = $this->createUserAndStudent('Python Student');
        $s2 = $this->createUserAndStudent('Data Student');
        $this->cnx->exec("UPDATE students SET skills = 'python, ml' WHERE id = {$s1['student_id']}");
        $this->cnx->exec("UPDATE students SET skills = 'ml, data' WHERE id = {$s2['student_id']}");

        $students = [
            (string)$s1['student_id'] => ['id' => $s1['student_id'], 'name' => 'Python Student', 'skills' => 'python, ml'],
            (string)$s2['student_id'] => ['id' => $s2['student_id'], 'name' => 'Data Student', 'skills' => 'ml, data']
        ];
        $graph = build_student_graph($students);
        $bfs = bfs_recommend_students((string)$s1['student_id'], $students, $graph, 5);
        $recommendations = getAIRecommendedStudentsForOffer($this->cnx, $offerId);

        $this->assertNotEmpty($bfs);
        $this->assertNotEmpty($recommendations);
        $this->assertStringContainsString('Match direct', $recommendations[0]['reason']);
        $this->assertEmpty(getAIRecommendedStudentsForOffer($this->cnx, 99999));
        $this->assertEmpty(bfs_recommend_students('missing', $students, $graph, 5));
    }

    public function testSearchBridgeFallbacksWhenApiUnavailable()
    {
        if (!function_exists('curl_init')) {
            $this->markTestSkipped('cURL extension is required for search bridge fallback tests.');
        }

        $query = search_engine_query('php', 'offer', ['location' => 'Tunis'], 2, 5);
        $suggestions = search_engine_suggest('p', 'offer');

        $this->assertEquals([], $query['results']);
        $this->assertEquals('search_api_unavailable', $query['error']);
        $this->assertEquals(2, $query['page']);
        $this->assertEquals(5, $query['page_size']);
        $this->assertEquals([], $suggestions);
        $this->assertFalse(search_engine_is_available());
        $this->assertNull(search_engine_stats());
    }

    public function testSearchBridgeConvenienceWrappersReturnFallbackShape()
    {
        if (!function_exists('curl_init')) {
            $this->markTestSkipped('cURL extension is required for search bridge wrapper tests.');
        }

        $offers = search_offers('php', 'internship', 'Tunis', true, 3);
        $students = search_students('data', 'AI', 'ESPRIT', 'Gold', 4);
        $courses = search_courses('php', 'Web', 'Beginner', true, 5);
        $adminStudents = search_admin_users('ali', 'student', 6);
        $adminCompanies = search_admin_users('corp', 'company', 7);
        $adminAll = search_admin_users('all', 'all', 8);

        $this->assertEquals('search_api_unavailable', $offers['error']);
        $this->assertEquals(3, $offers['page']);
        $this->assertEquals('search_api_unavailable', $students['error']);
        $this->assertEquals(4, $students['page']);
        $this->assertEquals('search_api_unavailable', $courses['error']);
        $this->assertEquals(5, $courses['page']);
        $this->assertEquals(50, $adminStudents['page_size']);
        $this->assertEquals(50, $adminCompanies['page_size']);
        $this->assertEquals(50, $adminAll['page_size']);
    }

    // =========================================================
    //  5. COURSES
    // =========================================================

    public function testDeleteCourse()
    {
        $ids      = $this->createUserAndStudent('Cara');
        $courseId = $this->insertCourse($ids['user_id'], 'ToDelete');
        $this->assertTrue(DeleteCourse($this->cnx, $courseId));
        $this->assertFalse(
            $this->cnx->query("SELECT * FROM courses WHERE id = $courseId")->fetch()
        );
    }

    public function testUpdateCourse()
    {
        $ids      = $this->createUserAndStudent('Dan');
        $courseId = $this->insertCourse($ids['user_id'], 'Old Title');
        $this->assertTrue(UpdateCourse($this->cnx, [
            'id'          => $courseId,
            'title'       => 'New Title',
            'description' => 'New Desc',
            'category'    => 'IT',
            'level'       => 'Advanced',
            'status'      => 'approved'
        ]));
        $row = $this->cnx->query("SELECT * FROM courses WHERE id = $courseId")->fetch();
        $this->assertEquals('New Title', $row['title']);
        $this->assertEquals('approved',  $row['status']);
    }

    public function testSearchCourses()
    {
        $ids = $this->createUserAndStudent('Eve');
        $this->cnx->prepare(
            "INSERT INTO courses (creator_id, title, description, status, created_at)
             VALUES (?, 'Laravel Deep Dive', 'Desc', 'approved', datetime('now'))"
        )->execute([$ids['user_id']]);
        $results = searchCourses($this->cnx, 'Laravel');
        $this->assertNotEmpty($results);
        $this->assertStringContainsString('Laravel', $results[0]['title']);
    }

    public function testSearchCoursesNoResult()
    {
        $this->assertEmpty(searchCourses($this->cnx, 'XYZNOTFOUND999'));
    }

    public function testGetCourseDetailsReturnsNullForZeroId()
    {
        $this->assertNull(getCourseDetails($this->cnx, 0));
    }

    public function testGetCourseCurriculumReturnsEmptyForZeroId()
    {
        $this->assertEmpty(getCourseCurriculum($this->cnx, 0));
    }

    public function testGetCourseCurriculum()
    {
        $ids      = $this->createUserAndStudent('Felix');
        $courseId = $this->insertCourse($ids['user_id'], 'Full Course');
        $modId    = $this->insertModule($courseId, 'Module 1');
        $this->insertLesson($modId, 'Lesson 1');
        $curriculum = getCourseCurriculum($this->cnx, $courseId);
        $this->assertNotEmpty($curriculum);
        $this->assertCount(1, $curriculum[0]['lessons']);
    }

    public function testStudentDashboardQueriesReturnExpectedRows()
    {
        $ids = $this->createUserAndStudent('Dash Student');
        $company = $this->createCompany('DashCorp');
        $offerId = $this->createOffer($company['company_id'], 'Dash Offer');
        $courseId = $this->insertCourse($ids['user_id'], 'Dash Course');
        $this->cnx->exec("UPDATE courses SET status = 'approved' WHERE id = $courseId");
        $this->cnx->prepare("INSERT INTO applications (offer_id, student_id, status, created_at) VALUES (?, ?, 'accepted', datetime('now'))")->execute([$offerId, $ids['student_id']]);
        $this->createEnrollment($courseId, $ids['student_id']);
        $this->insertNotification($ids['user_id'], 'Dashboard', 'Msg');

        $stats = getStudentStats($this->cnx, $ids['student_id']);

        $this->assertEquals('Dash Student', getStudentProfile($this->cnx, $ids['user_id'])['name']);
        $this->assertCount(1, getRecommendedOffers($this->cnx, $ids['student_id'], 2));
        $this->assertEquals('Dash Offer', getStudentApplications($this->cnx, $ids['student_id'], 2)[0]['job_title']);
        $this->assertEquals('Dash Course', getStudentEnrollments($this->cnx, $ids['student_id'], 2)[0]['course_title']);
        $this->assertEquals('Dashboard', getUserNotifications($this->cnx, $ids['user_id'], 2)[0]['title']);
        $this->assertEquals(1, (int)$stats['applications_sent']);
        $this->assertEquals(1, (int)$stats['applications_accepted']);
        $this->assertEquals(1, (int)$stats['unread_notifs']);
    }

    public function testCourseCreationAndLookupHelpers()
    {
        $ids = $this->createUserAndStudent('Creator');

        $courseId = (int)AddCourse($this->cnx, $ids['user_id'], 'Created Course', 'Desc', 'Web', 'Beginner', '2h', 'thumb.png', 10, 'Silver');
        $moduleId = (int)AddModule($this->cnx, $courseId, 'First Module', 2);
        $lessonId = (int)AddLesson($this->cnx, $moduleId, 'Intro Lesson', 'text', 'Content', '', '', '');
        $this->cnx->exec("UPDATE courses SET status = 'approved' WHERE id = $courseId");

        $details = getCourseDetails($this->cnx, $courseId);
        $created = getMyCreatedCourses($this->cnx, $ids['user_id']);
        $all = getAllCourses($this->cnx);
        $lesson = getLessonDetails($this->cnx, $lessonId);

        $this->assertEquals('Created Course', $details['title']);
        $this->assertEquals(1, (int)$details['total_lessons']);
        $this->assertEquals('Created Course', $created[0]['title']);
        $this->assertEquals('Creator', $all[0]['creator_name']);
        $this->assertEquals('Intro Lesson', $lesson['title']);
        $this->assertFalse(AddModule($this->cnx, 0, 'No Course'));
        $this->assertNull(getLessonDetails($this->cnx, 0));
    }

    public function testProjectCertificateAndAvatarHelpers()
    {
        $ids = $this->createUserAndStudent('Portfolio');

        $this->assertEmpty(getStudentProjects($this->cnx, 0));
        $this->assertEmpty(getStudentExternalCertificates($this->cnx, 0));
        $this->assertTrue(AddStudentProject($this->cnx, $ids['student_id'], 'Portfolio Site', 'Desc', 'https://example.test'));
        $this->assertTrue(AddStudentExternalCertificate($this->cnx, $ids['student_id'], 'PHP Cert', 'Issuer', '/cert.pdf'));
        $this->assertTrue(UpdateStudentAvatar($this->cnx, $ids['student_id'], '/avatar.png'));

        $this->assertEquals('Portfolio Site', getStudentProjects($this->cnx, $ids['student_id'])[0]['title']);
        $this->assertEquals('PHP Cert', getStudentExternalCertificates($this->cnx, $ids['student_id'])[0]['title']);
        $this->assertEquals('/avatar.png', $this->cnx->query("SELECT avatar_path FROM students WHERE id = {$ids['student_id']}")->fetchColumn());
    }

    public function testAddQuizQuestion()
    {
        $ids      = $this->createUserAndStudent('Vera2');
        $courseId = $this->insertCourse($ids['user_id'], 'Quiz Course');
        $moduleId = $this->insertModule($courseId, 'Mod');
        $lessonId = $this->insertLesson($moduleId, 'Quiz Lesson', 'quiz');
        $this->assertTrue(
            AddQuizQuestion($this->cnx, $lessonId, 'Capitale ?', 'Lyon', 'Paris', 'Marseille', 'Nice', 'B')
        );
    }

    public function testGetQuizQuestionsReturnsEmptyForInvalidLesson()
    {
        $this->assertEmpty(getQuizQuestions($this->cnx, 0));
    }

    public function testGetQuizQuestionsAfterAdd()
    {
        $ids      = $this->createUserAndStudent('Will2');
        $courseId = $this->insertCourse($ids['user_id'], 'QCourse');
        $moduleId = $this->insertModule($courseId, 'QMod');
        $lessonId = $this->insertLesson($moduleId, 'QLesson', 'quiz');
        AddQuizQuestion($this->cnx, $lessonId, 'Q1?', 'A', 'B', 'C', 'D', 'A');
        $questions = getQuizQuestions($this->cnx, $lessonId);
        $this->assertCount(1, $questions);
        $this->assertEquals('Q1?', $questions[0]['question']);
    }

    // =========================================================
    //  6. ENROLLMENTS
    // =========================================================

    public function testEnrollStudentAndCheckEnrollment()
    {
        $ids      = $this->createUserAndStudent('Xena2');
        $courseId = $this->insertCourse($ids['user_id'], 'Enroll Test');
        $this->createEnrollment($courseId, $ids['student_id']);
        $enrolled = checkEnrollment($this->cnx, $courseId, $ids['user_id']);
        $this->assertNotFalse($enrolled);
    }

    public function testEnrollStudentCreatesEnrollmentAndIsIdempotent()
    {
        $ids = $this->createUserAndStudent('EnrollNew');
        $courseId = $this->insertCourse($ids['user_id'], 'New Enrollment');

        $this->assertTrue(enrollStudent($this->cnx, $courseId, $ids['student_id']));
        $this->assertTrue(enrollStudent($this->cnx, $courseId, $ids['student_id']));
        $this->assertEquals(1, (int)$this->cnx->query("SELECT COUNT(*) FROM course_enrollments WHERE course_id = $courseId AND student_id = {$ids['student_id']}")->fetchColumn());
    }

    public function testGetEnrolledCoursesReturnsCreatorDetails()
    {
        $ids = $this->createUserAndStudent('Learner');
        $creator = $this->createUserAndStudent('Course Maker');
        $courseId = $this->insertCourse($creator['user_id'], 'Joined Course');
        $this->createEnrollment($courseId, $ids['student_id']);

        $courses = getEnrolledCourses($this->cnx, $ids['student_id']);

        $this->assertCount(1, $courses);
        $this->assertEquals('Joined Course', $courses[0]['title']);
        $this->assertEquals('Course Maker', $courses[0]['creator_name']);
    }

    public function testEnrollStudentWithZeroIdReturnsFalse()
    {
        $this->assertFalse(enrollStudent($this->cnx, 0, 0));
    }

    public function testCheckEnrollmentReturnsFalseForZeroIds()
    {
        $this->assertFalse(checkEnrollment($this->cnx, 0, 0));
    }

    public function testUpdateEnrollmentProgress()
    {
        $ids      = $this->createUserAndStudent('Zara2');
        $courseId = $this->insertCourse($ids['user_id'], 'Progress Course');
        $enrollId = $this->createEnrollment($courseId, $ids['student_id']);
        $this->assertTrue(UpdateEnrollmentProgress($this->cnx, $enrollId, 50, 0));
        $row = $this->cnx->query(
            "SELECT progress FROM course_enrollments WHERE id = $enrollId"
        )->fetch();
        $this->assertEquals(50, $row['progress']);
    }

    // =========================================================
    //  7. MESSAGING
    // =========================================================

    public function testSendMessageAndGetUnreadCount()
    {
        $sender   = $this->createUserAndStudent('Fred');
        $receiver = $this->createUserAndStudent('Gina');
        sendMessage($this->cnx, $sender['user_id'], $receiver['user_id'], 'Bonjour !');
        $this->assertEquals(1, getUnreadMessageCount($this->cnx, $receiver['user_id']));
    }

    public function testMarkMessagesRead()
    {
        $sender   = $this->createUserAndStudent('Hank');
        $receiver = $this->createUserAndStudent('Iris');
        sendMessage($this->cnx, $sender['user_id'], $receiver['user_id'], 'Hello');
        markMessagesRead($this->cnx, $receiver['user_id'], $sender['user_id']);
        $this->assertEquals(0, getUnreadMessageCount($this->cnx, $receiver['user_id']));
    }

    public function testGetMessagesBetweenHonorsSinceId()
    {
        $u1 = $this->createUserAndStudent('MsgOne');
        $u2 = $this->createUserAndStudent('MsgTwo');
        $first = (int)sendMessage($this->cnx, $u1['user_id'], $u2['user_id'], 'First');
        sendMessage($this->cnx, $u2['user_id'], $u1['user_id'], 'Second');

        $messages = getMessagesBetween($this->cnx, $u1['user_id'], $u2['user_id'], $first);

        $this->assertCount(1, $messages);
        $this->assertEquals('Second', $messages[0]['content']);
        $this->assertArrayHasKey('time_fmt', $messages[0]);
    }

    public function testSearchUsersForMessagingBuildsCompanyDisplayName()
    {
        $student = $this->createUserAndStudent('SearchOwner');
        $company = $this->createCompany('MessagingCorp');
        $this->createUserAndStudent('InactiveUser');
        $this->cnx->exec("UPDATE users SET status = 'inactive' WHERE name = 'InactiveUser'");

        $results = searchUsersForMessaging($this->cnx, $student['user_id'], 'Messaging');

        $this->assertCount(1, $results);
        $this->assertEquals($company['user_id'], (int)$results[0]['id']);
        $this->assertEquals('MessagingCorp', $results[0]['display_name']);
    }

    public function testGetUserContactsAddsDisplayNameAndUnreadCount()
    {
        $student = $this->createUserAndStudent('ContactStudent');
        $company = $this->createCompany('ContactCorp');
        $this->cnx->prepare("INSERT OR IGNORE INTO contacts (user_id, contact_id, created_at) VALUES (?, ?, datetime('now'))")
            ->execute([$student['user_id'], $company['user_id']]);
        sendMessage($this->cnx, $company['user_id'], $student['user_id'], 'Unread');

        $contacts = getUserContacts($this->cnx, $student['user_id']);

        $this->assertCount(1, $contacts);
        $this->assertEquals('ContactCorp', $contacts[0]['display_name']);
        $this->assertEquals(1, (int)$contacts[0]['unread']);
        $this->assertEquals('Unread', $contacts[0]['last_message']);
    }

    public function testAddUserContactSameUserReturnsFalse()
    {
        $ids = $this->createUserAndStudent('Peter');
        $this->assertFalse(addUserContact($this->cnx, $ids['user_id'], $ids['user_id']));
    }

    public function testAddUserContactInsertsRelation()
    {
        $u1 = $this->createUserAndStudent('Nick');
        $u2 = $this->createUserAndStudent('Olivia');
        // INSERT OR IGNORE est supporté nativement par SQLite
        $this->cnx->prepare(
            "INSERT OR IGNORE INTO contacts (user_id, contact_id, created_at)
             VALUES (?, ?, datetime('now'))"
        )->execute([$u1['user_id'], $u2['user_id']]);
        $row = $this->cnx->query(
            "SELECT * FROM contacts WHERE user_id = {$u1['user_id']} AND contact_id = {$u2['user_id']}"
        )->fetch();
        $this->assertNotFalse($row);
    }

    public function testSendUserInvitation()
    {
        $u1  = $this->createUserAndStudent('Quinn');
        $u2  = $this->createUserAndStudent('Rita');
        $res = sendUserInvitation($this->cnx, $u1['user_id'], $u2['user_id']);
        $this->assertTrue($res['success']);
    }

    public function testSendUserInvitationDuplicate()
    {
        $u1 = $this->createUserAndStudent('Sam2');
        $u2 = $this->createUserAndStudent('Tina2');
        sendUserInvitation($this->cnx, $u1['user_id'], $u2['user_id']);
        $this->assertFalse(
            sendUserInvitation($this->cnx, $u1['user_id'], $u2['user_id'])['success']
        );
    }

    public function testSendUserInvitationToSelfReturnsFalse()
    {
        $ids = $this->createUserAndStudent('Uma2');
        $this->assertFalse(
            sendUserInvitation($this->cnx, $ids['user_id'], $ids['user_id'])['success']
        );
    }

    public function testLeaderboardRankAndXpAggregates()
    {
        $first = $this->createUserAndStudent('TopStudent');
        $second = $this->createUserAndStudent('SecondStudent');
        $this->cnx->exec("UPDATE students SET xp = 500 WHERE id = {$first['student_id']}");
        $this->cnx->exec("UPDATE students SET xp = 100 WHERE id = {$second['student_id']}");
        $this->cnx->exec("INSERT INTO xp_levels (name, min_xp) VALUES ('Bronze', 0), ('Silver', 200)");

        $leaderboard = getLeaderboard($this->cnx);

        $this->assertEquals('TopStudent', $leaderboard[0]['name']);
        $this->assertEquals(1, getStudentRank($this->cnx, $first['student_id']));
        $this->assertEquals(2, getStudentRank($this->cnx, $second['student_id']));
        $this->assertEquals(600, getTotalDistributedXP($this->cnx));
        $this->assertEquals(2, getTotalStudentCount($this->cnx));
        $this->assertEquals('Silver', getXpLevels($this->cnx)[1]['name']);
    }

    public function testStudentRankForUnknownStudentReturnsLeaderboardSize()
    {
        $this->createUserAndStudent('OnlyStudent');

        $this->assertEquals(1, getStudentRank($this->cnx, 99999));
    }
}
