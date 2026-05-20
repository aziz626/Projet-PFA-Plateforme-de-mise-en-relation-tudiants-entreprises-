<?php

namespace Tests\Integration;

use PDO;
use PHPUnit\Framework\TestCase;

if (!defined('TESTING_MODE')) {
    define('TESTING_MODE', true);
}

require_once __DIR__ . '/../../controller/traitement.php';
require_once __DIR__ . '/../../controller/company_traitement.php';
require_once __DIR__ . '/../../controller/admin_traitement.php';

class IntegrationWorkflowTest extends TestCase
{
    private PDO $cnx;

    protected function setUp(): void
    {
        $this->cnx = new PDO('sqlite::memory:');
        $this->cnx->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->cnx->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        $this->cnx->sqliteCreateFunction('NOW', static fn() => date('Y-m-d H:i:s'), 0);
        $this->cnx->sqliteCreateFunction('CURDATE', static fn() => date('Y-m-d'), 0);

        $this->createSchema();
    }

    public function testStudentRegistrationCreatesProfileAndDashboardData(): void
    {
        $this->assertTrue(AddUser($this->cnx, [
            'user_name' => 'Integration Student',
            'email' => 'integration.student.' . uniqid() . '@test.com',
            'password' => 'secret',
            'role' => 'student',
            'university' => 'ESPRIT',
            'field_of_study' => 'Software Engineering',
            'grade' => 'Master',
        ]));

        $profile = $this->cnx
            ->query("SELECT u.id AS user_id, s.id AS student_id, u.name, s.university, s.specialty, s.level FROM users u JOIN students s ON s.user_id = u.id WHERE u.name = 'Integration Student'")
            ->fetch();

        $this->assertSame('ESPRIT', $profile['university']);
        $this->assertSame('Software Engineering', $profile['specialty']);
        $this->assertSame('Master', $profile['level']);

        createNotification($this->cnx, (int)$profile['user_id'], 'Bienvenue', 'Votre compte est pret.');

        $stats = getStudentStats($this->cnx, (int)$profile['student_id']);

        $this->assertSame(1, (int)getUnreadNotificationsCount($this->cnx, (int)$profile['user_id']));
        $this->assertSame(1, (int)$stats['unread_notifs']);
        $this->assertSame(0, (int)$stats['applications_sent']);
    }

    public function testCompanyOfferApplicationStatusUpdateNotifiesStudent(): void
    {
        $company = $this->createCompany('Integration Labs');
        $student = $this->createStudent('Candidate One');

        $offerId = createOffer($this->cnx, $company['company_id'], [
            'title' => 'Backend PHP Internship',
            'description' => 'Build and test platform features',
            'type' => 'internship',
            'location' => 'Tunis',
            'required_level' => 'Junior',
            'skills' => 'php, sql, testing',
            'budget' => 800,
            'slots' => 2,
            'remote' => 'on',
        ]);

        $this->cnx->prepare(
            "INSERT INTO applications (offer_id, student_id, cover_letter, status, match_score, created_at)
             VALUES (?, ?, 'Motivated candidate', 'pending', 88, datetime('now'))"
        )->execute([$offerId, $student['student_id']]);
        $applicationId = (int)$this->cnx->lastInsertId();

        $this->assertTrue(updateApplicationStatus($this->cnx, $applicationId, 'shortlisted'));

        $applications = getCompanyApplications($this->cnx, $company['company_id'], $offerId);
        $offers = getCompanyOffers($this->cnx, $company['company_id'], 'open');
        $notification = $this->cnx
            ->query("SELECT message FROM notifications WHERE user_id = {$student['user_id']} ORDER BY id DESC LIMIT 1")
            ->fetchColumn();

        $this->assertCount(1, $applications);
        $this->assertSame('shortlisted', $applications[0]['status']);
        $this->assertSame('Candidate One', $applications[0]['student_name']);
        $this->assertSame(1, (int)$offers[0]['application_count']);
        $this->assertStringContainsString('Backend PHP Internship', $notification);
    }

    public function testAdminDashboardReflectsIntegratedPlatformActivity(): void
    {
        $company = $this->createCompany('Admin Seen Company', true);
        $student = $this->createStudent('Admin Seen Student');

        $this->cnx->prepare(
            "INSERT INTO offers (company_id, title, description, status, created_at)
             VALUES (?, 'Admin Visible Offer', 'Description', 'open', datetime('now'))"
        )->execute([$company['company_id']]);
        $offerId = (int)$this->cnx->lastInsertId();

        $courseId = AddCourse($this->cnx, $student['user_id'], 'Pending Integration Course', 'Description', 'Web', 'Beginner', '2h', '');

        $this->cnx->prepare(
            "INSERT INTO applications (offer_id, student_id, status, created_at)
             VALUES (?, ?, 'pending', datetime('now'))"
        )->execute([$offerId, $student['student_id']]);

        admin_sendNotification($this->cnx, $student['user_id'], 'Controle admin');
        admin_logAction($this->cnx, $company['user_id'], 'integration_seed', 'Seed integration test data');

        $stats = admin_getDashboardStats($this->cnx);
        $users = admin_getAllUsers($this->cnx, 'student', 'Admin Seen');
        $companies = admin_getAllCompanies($this->cnx, 'verified');
        $courses = admin_getAllCourses($this->cnx, 'pending');
        $offers = admin_getAllOffers($this->cnx);

        $this->assertSame(1, $stats['total_students']);
        $this->assertSame(1, $stats['total_companies']);
        $this->assertSame(1, $stats['verified_companies']);
        $this->assertSame(1, $stats['pending_courses']);
        $this->assertSame(1, $stats['active_offers']);
        $this->assertSame(1, $stats['applications_today']);
        $this->assertCount(1, $users);
        $this->assertCount(1, $companies);
        $this->assertSame((int)$courseId, (int)$courses[0]['id']);
        $this->assertSame(1, (int)$offers[0]['application_count']);
    }

    private function createSchema(): void
    {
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
            CREATE TABLE courses (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                creator_id INTEGER,
                title TEXT,
                description TEXT,
                category TEXT DEFAULT '',
                level TEXT DEFAULT '',
                duration TEXT DEFAULT '',
                thumbnail TEXT DEFAULT '',
                lessons_count INTEGER DEFAULT 0,
                status TEXT DEFAULT 'pending',
                price INTEGER DEFAULT 0,
                min_rank TEXT DEFAULT 'Bronze',
                created_at TEXT DEFAULT (datetime('now'))
            );
            CREATE TABLE course_modules (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                course_id INTEGER,
                title TEXT,
                position INTEGER DEFAULT 1
            );
            CREATE TABLE course_enrollments (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                course_id INTEGER,
                student_id INTEGER,
                progress INTEGER DEFAULT 0,
                completed INTEGER DEFAULT 0,
                created_at TEXT DEFAULT (datetime('now')),
                UNIQUE(course_id, student_id)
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
            CREATE TABLE ratings (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                from_user INTEGER,
                to_user INTEGER,
                offer_id INTEGER,
                stars INTEGER,
                comment TEXT,
                created_at TEXT DEFAULT (datetime('now'))
            );
            CREATE TABLE xp_transactions (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER,
                amount INTEGER,
                reason TEXT,
                created_at TEXT DEFAULT (datetime('now'))
            );
            CREATE TABLE activity_logs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER,
                action TEXT,
                details TEXT,
                created_at TEXT DEFAULT (datetime('now'))
            );
        ");
    }

    private function createStudent(string $name): array
    {
        $email = strtolower(str_replace(' ', '.', $name)) . '.' . uniqid() . '@test.com';
        $this->cnx->prepare(
            "INSERT INTO users (name, email, password, role, status, created_at)
             VALUES (?, ?, 'secret', 'student', 'active', datetime('now'))"
        )->execute([$name, $email]);
        $userId = (int)$this->cnx->lastInsertId();

        $this->cnx->prepare(
            "INSERT INTO students (user_id, university, specialty, level, xp, rating)
             VALUES (?, 'ESPRIT', 'Software', 'Master', 0, 0)"
        )->execute([$userId]);

        return [
            'user_id' => $userId,
            'student_id' => (int)$this->cnx->lastInsertId(),
        ];
    }

    private function createCompany(string $name, bool $verified = false): array
    {
        $email = strtolower(str_replace(' ', '.', $name)) . '.' . uniqid() . '@test.com';
        $this->cnx->prepare(
            "INSERT INTO users (name, email, password, role, status, created_at)
             VALUES (?, ?, 'secret', 'company', 'active', datetime('now'))"
        )->execute([$name, $email]);
        $userId = (int)$this->cnx->lastInsertId();

        $this->cnx->prepare(
            "INSERT INTO companies (user_id, company_name, sector, location, is_verified, xp, rating)
             VALUES (?, ?, 'IT', 'Tunis', ?, 0, 0)"
        )->execute([$userId, $name, $verified ? 1 : 0]);

        return [
            'user_id' => $userId,
            'company_id' => (int)$this->cnx->lastInsertId(),
        ];
    }
}
