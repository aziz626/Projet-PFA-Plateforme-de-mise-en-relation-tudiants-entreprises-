<?php

namespace Tests\Performance;

use PDO;
use PHPUnit\Framework\TestCase;

if (!defined('TESTING_MODE')) {
    define('TESTING_MODE', true);
}

if (!function_exists('build_offer_graph')) {
    require_once __DIR__ . '/../../controller/ai_recommendation.php';
}
if (!function_exists('getLeaderboard')) {
    require_once __DIR__ . '/../../controller/traitement.php';
}
if (!function_exists('getCompanyDetails')) {
    require_once __DIR__ . '/../../controller/company_traitement.php';
}
if (!function_exists('admin_getDashboardStats')) {
    require_once __DIR__ . '/../../controller/admin_traitement.php';
}
require_once __DIR__ . '/../../model/User.php';
require_once __DIR__ . '/../../model/Student.php';
require_once __DIR__ . '/../../model/Company.php';
require_once __DIR__ . '/../../model/Offer.php';
require_once __DIR__ . '/../../model/Application.php';
require_once __DIR__ . '/../../model/Course.php';
require_once __DIR__ . '/../../model/Lesson.php';
require_once __DIR__ . '/../../model/Notification.php';

class PerformanceTest extends TestCase
{
    private PDO $cnx;

    protected function setUp(): void
    {
        $this->cnx = new PDO('sqlite::memory:');
        $this->cnx->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->cnx->sqliteCreateFunction('NOW', static fn() => date('Y-m-d H:i:s'), 0);
        $this->cnx->sqliteCreateFunction('CURDATE', static fn() => date('Y-m-d'), 0);

        $this->cnx->exec("
            CREATE TABLE users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT,
                email TEXT,
                password TEXT,
                avatar TEXT,
                role TEXT DEFAULT 'student',
                status TEXT DEFAULT 'active',
                created_at TEXT DEFAULT (datetime('now'))
            );
            CREATE TABLE students (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER,
                university TEXT DEFAULT '',
                specialty TEXT DEFAULT '',
                skills TEXT DEFAULT '',
                xp INTEGER DEFAULT 0,
                rating REAL DEFAULT 0,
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
                is_verified INTEGER DEFAULT 1,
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
                status TEXT DEFAULT 'approved',
                created_at TEXT DEFAULT (datetime('now'))
            );
            CREATE TABLE course_enrollments (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                course_id INTEGER,
                student_id INTEGER,
                progress INTEGER DEFAULT 0,
                completed INTEGER DEFAULT 0,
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
            CREATE TABLE course_modules (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                course_id INTEGER,
                title TEXT,
                position INTEGER DEFAULT 1
            );
        ");
    }

    /**
     * @group performance
     */
    public function testBfsOfferRecommendationStaysUnderPerformanceBudget(): void
    {
        $offers = $this->generateOffersDataset(300);

        $startedAt = hrtime(true);
        $graph = build_offer_graph($offers);
        $recommendations = bfs_recommend_offers('1', $offers, $graph, 20);
        $elapsedMs = (hrtime(true) - $startedAt) / 1_000_000;

        $this->assertNotEmpty($graph);
        $this->assertNotEmpty($recommendations);
        $this->assertLessThan(
            3000,
            $elapsedMs,
            sprintf('BFS recommendation should stay under 3000ms, got %.2fms.', $elapsedMs)
        );
    }

    /**
     * @group performance
     */
    public function testAIRecommendedOffersForStudentStaysUnderPerformanceBudget(): void
    {
        $studentId = $this->seedStudent('Performance Student', 'php, sql, testing');
        $companyId = $this->seedCompany('Performance Company');
        $this->seedOffers($companyId, 250);

        $startedAt = hrtime(true);
        $recommendations = getAIRecommendedOffersForStudent($this->cnx, $studentId);
        $elapsedMs = (hrtime(true) - $startedAt) / 1_000_000;

        $this->assertNotEmpty($recommendations);
        $this->assertArrayHasKey('score', $recommendations[0]);
        $this->assertArrayHasKey('reason', $recommendations[0]);
        $this->assertLessThan(
            3000,
            $elapsedMs,
            sprintf('Student offer recommendation should stay under 3000ms, got %.2fms.', $elapsedMs)
        );
    }

    /**
     * @group performance
     */
    public function testAIRecommendedStudentsForOfferStaysUnderPerformanceBudget(): void
    {
        $companyId = $this->seedCompany('Recruiting Company');
        $offerId = $this->seedOffer($companyId, 'Performance Recruiting Offer', 'python, data, testing');
        $this->seedStudents(250);

        $startedAt = hrtime(true);
        $recommendations = getAIRecommendedStudentsForOffer($this->cnx, $offerId);
        $elapsedMs = (hrtime(true) - $startedAt) / 1_000_000;

        $this->assertNotEmpty($recommendations);
        $this->assertArrayHasKey('score', $recommendations[0]);
        $this->assertArrayHasKey('reason', $recommendations[0]);
        $this->assertLessThan(
            3000,
            $elapsedMs,
            sprintf('Offer student recommendation should stay under 3000ms, got %.2fms.', $elapsedMs)
        );
    }

    /**
     * @group performance
     */
    public function testRecommendationFallbackBranchesStayFast(): void
    {
        $companyId = $this->seedCompany('Fallback Company');
        $studentId = $this->seedStudent('No Match Student', 'cobol');
        $this->seedOffer($companyId, 'No Direct Match Offer', 'rust, go');

        $startedAt = hrtime(true);
        $offerRecommendations = getAIRecommendedOffersForStudent($this->cnx, $studentId);
        $studentRecommendations = getAIRecommendedStudentsForOffer($this->cnx, 999999);
        $elapsedMs = (hrtime(true) - $startedAt) / 1_000_000;

        $this->assertIsArray($offerRecommendations);
        $this->assertSame([], $studentRecommendations);
        $this->assertLessThan(
            1000,
            $elapsedMs,
            sprintf('Recommendation fallback branches should stay under 1000ms, got %.2fms.', $elapsedMs)
        );
    }

    /**
     * @group performance
     */
    public function testBulkModelConstructionStaysUnderPerformanceBudget(): void
    {
        $startedAt = hrtime(true);
        $created = 0;

        for ($i = 0; $i < 1000; $i++) {
            new \User('User ' . $i, "user$i@test.com", 'secret');
            new \Student($i, 'ESPRIT', 'Software', 'Master', $i, 4.5);
            new \Company($i, 'Company ' . $i, 'IT', 'Tunis', 1, $i, 4.2);
            new \Offer($i, 'Offer ' . $i, 'Description', 'internship', 'Remote', 'open');
            new \Application($i, $i, 'Cover letter', 'pending', 80);
            new \Course($i, 'Course ' . $i, 'Description', 'Web', 'Beginner', 'thumb.png', 'approved');
            new \Lesson($i, 'Lesson ' . $i, 'video', 'Content', 0);
            new \Notification($i, 'Title', 'Message', 'system', 0);
            $created += 8;
        }

        $elapsedMs = (hrtime(true) - $startedAt) / 1_000_000;

        $this->assertSame(8000, $created);
        $this->assertLessThan(
            1000,
            $elapsedMs,
            sprintf('Bulk model construction should stay under 1000ms, got %.2fms.', $elapsedMs)
        );
    }

    /**
     * @group performance
     */
    public function testLeaderboardAndNotificationQueriesStayUnderPerformanceBudget(): void
    {
        $companyId = $this->seedCompany('Metrics Company');
        $offerId = $this->seedOffer($companyId, 'Metrics Offer', 'php, sql');

        for ($i = 1; $i <= 120; $i++) {
            $studentId = $this->seedStudent('Metrics Student ' . $i, 'php, sql');
            $this->cnx->exec("UPDATE students SET xp = " . ($i * 10) . " WHERE id = $studentId");
            $this->cnx->prepare("INSERT INTO applications (offer_id, student_id, status, match_score) VALUES (?, ?, 'pending', ?)")
                ->execute([$offerId, $studentId, $i % 100]);
            $this->cnx->prepare("INSERT INTO courses (creator_id, title, description) VALUES (?, ?, 'Course description')")
                ->execute([$studentId, 'Metrics Course ' . $i]);
            $courseId = (int)$this->cnx->lastInsertId();
            $this->cnx->prepare("INSERT INTO course_enrollments (course_id, student_id, completed) VALUES (?, ?, ?)")
                ->execute([$courseId, $studentId, $i % 2]);
        }

        $startedAt = hrtime(true);
        $leaderboard = getLeaderboard($this->cnx);
        $totalXp = getTotalDistributedXP($this->cnx);
        $studentCount = getTotalStudentCount($this->cnx);
        $notificationCreated = createNotification($this->cnx, 1, 'Bulk', 'Message', 'system');
        $unreadCount = getUnreadNotificationsCount($this->cnx, 1);
        $activityLevel = getActivityLevel(6, 2);
        $elapsedMs = (hrtime(true) - $startedAt) / 1_000_000;

        $this->assertCount(120, $leaderboard);
        $this->assertGreaterThan(0, $totalXp);
        $this->assertSame(120, $studentCount);
        $this->assertTrue($notificationCreated);
        $this->assertSame(1, (int)$unreadCount);
        $this->assertSame('Very Active', $activityLevel);
        $this->assertLessThan(
            1000,
            $elapsedMs,
            sprintf('Leaderboard and notification queries should stay under 1000ms, got %.2fms.', $elapsedMs)
        );
    }

    /**
     * @group performance
     */
    public function testCompanyDashboardQueriesStayUnderPerformanceBudget(): void
    {
        $companyId = $this->seedCompany('Dashboard Company');
        $companyUserId = (int)$this->cnx->query("SELECT user_id FROM companies WHERE id = $companyId")->fetchColumn();
        $offerIds = [];

        for ($i = 1; $i <= 80; $i++) {
            $offerIds[] = $this->seedOffer($companyId, 'Company Offer ' . $i, 'php, sql, testing');
        }

        for ($i = 1; $i <= 120; $i++) {
            $studentId = $this->seedStudent('Company Applicant ' . $i, 'php, sql');
            $offerId = $offerIds[$i % count($offerIds)];
            $status = ['pending', 'shortlisted', 'accepted', 'rejected'][$i % 4];
            $this->cnx->prepare(
                "INSERT INTO applications (offer_id, student_id, cover_letter, status, match_score) VALUES (?, ?, 'Hello', ?, ?)"
            )->execute([$offerId, $studentId, $status, $i % 100]);
        }

        $startedAt = hrtime(true);
        $details = getCompanyDetails($this->cnx, $companyUserId);
        $offers = getCompanyOffers($this->cnx, $companyId, 'open');
        $applications = getCompanyApplications($this->cnx, $companyId, $offerIds[0]);
        $stats = getCompanyStats($this->cnx, $companyId);
        $rank = getCompanyRankInfo(850);
        $badge = getCompanyBadge(850);
        $icon = getNotifIcon('application');
        $stars = renderStars(4);
        $elapsedMs = (hrtime(true) - $startedAt) / 1_000_000;

        $this->assertSame('Dashboard Company', $details['company_name']);
        $this->assertCount(80, $offers);
        $this->assertNotEmpty($applications);
        $this->assertSame(80, $stats['total_offers']);
        $this->assertSame(120, $stats['total_applications']);
        $this->assertSame('Gold', $rank['badge']);
        $this->assertSame('Gold', $badge['name']);
        $this->assertSame('app', $icon['class']);
        $this->assertStringContainsString('<svg', $stars);
        $this->assertLessThan(
            1000,
            $elapsedMs,
            sprintf('Company dashboard queries should stay under 1000ms, got %.2fms.', $elapsedMs)
        );
    }

    /**
     * @group performance
     */
    public function testAdminDashboardQueriesStayUnderPerformanceBudget(): void
    {
        $companyId = $this->seedCompany('Admin Perf Company');
        $companyUserId = (int)$this->cnx->query("SELECT user_id FROM companies WHERE id = $companyId")->fetchColumn();

        for ($i = 1; $i <= 60; $i++) {
            $studentId = $this->seedStudent('Admin Perf Student ' . $i, 'php, data');
            $offerId = $this->seedOffer($companyId, 'Admin Perf Offer ' . $i, 'php, data');
            $this->cnx->prepare("INSERT INTO applications (offer_id, student_id, status, match_score) VALUES (?, ?, 'pending', ?)")
                ->execute([$offerId, $studentId, $i % 100]);
            $this->cnx->prepare("INSERT INTO courses (creator_id, title, description, status) VALUES (?, ?, 'Course description', ?)")
                ->execute([$studentId, 'Admin Perf Course ' . $i, $i % 2 ? 'pending' : 'approved']);
            $courseId = (int)$this->cnx->lastInsertId();
            $this->cnx->prepare("INSERT INTO course_modules (course_id, title, position) VALUES (?, ?, 1)")
                ->execute([$courseId, 'Module ' . $i]);
            $this->cnx->prepare("INSERT INTO course_enrollments (course_id, student_id, completed) VALUES (?, ?, ?)")
                ->execute([$courseId, $studentId, $i % 2]);
        }

        admin_logAction($this->cnx, $companyUserId, 'bulk_seed', 'Seeded admin performance data');

        $startedAt = hrtime(true);
        $stats = admin_getDashboardStats($this->cnx);
        $roles = admin_getUsersByRole($this->cnx);
        $users = admin_getAllUsers($this->cnx, 'student', 'Admin Perf');
        $companies = admin_getAllCompanies($this->cnx, 'verified');
        $courses = admin_getAllCourses($this->cnx, 'pending');
        $offers = admin_getAllOffers($this->cnx);
        $logs = admin_getActivityLogs($this->cnx, 1, 10, $companyUserId, 'bulk');
        $recentLogs = admin_getRecentLogs($this->cnx, 5);
        $notificationSent = admin_sendNotification($this->cnx, $companyUserId, 'Performance admin notification');
        $elapsedMs = (hrtime(true) - $startedAt) / 1_000_000;

        $this->assertSame(60, $stats['total_students']);
        $this->assertSame(1, $stats['total_companies']);
        $this->assertNotEmpty($roles);
        $this->assertCount(60, $users);
        $this->assertCount(1, $companies);
        $this->assertNotEmpty($courses);
        $this->assertCount(60, $offers);
        $this->assertCount(1, $logs);
        $this->assertNotEmpty($recentLogs);
        $this->assertTrue($notificationSent);
        $this->assertLessThan(
            1000,
            $elapsedMs,
            sprintf('Admin dashboard queries should stay under 1000ms, got %.2fms.', $elapsedMs)
        );
    }

    private function generateOffersDataset(int $count): array
    {
        $skillPool = [
            'php',
            'sql',
            'javascript',
            'laravel',
            'symfony',
            'react',
            'python',
            'data',
            'docker',
            'testing',
        ];

        $offers = [];
        for ($i = 1; $i <= $count; $i++) {
            $skills = [
                $skillPool[$i % count($skillPool)],
                $skillPool[($i + 1) % count($skillPool)],
                $skillPool[($i + 3) % count($skillPool)],
            ];

            $offers[(string)$i] = [
                'id' => $i,
                'title' => 'Performance Offer ' . $i,
                'skills' => implode(', ', $skills),
            ];
        }

        return $offers;
    }

    private function seedCompany(string $name): int
    {
        $this->cnx->prepare(
            "INSERT INTO users (name, email, password, role, status) VALUES (?, ?, 'x', 'company', 'active')"
        )->execute([$name, strtolower(str_replace(' ', '_', $name)) . '_' . uniqid() . '@test.com']);
        $userId = (int)$this->cnx->lastInsertId();

        $this->cnx->prepare(
            "INSERT INTO companies (user_id, company_name, sector, is_verified) VALUES (?, ?, 'IT', 1)"
        )->execute([$userId, $name]);

        return (int)$this->cnx->lastInsertId();
    }

    private function seedStudent(string $name, string $skills): int
    {
        $this->cnx->prepare(
            "INSERT INTO users (name, email, password, role, status) VALUES (?, ?, 'x', 'student', 'active')"
        )->execute([$name, strtolower(str_replace(' ', '_', $name)) . '_' . uniqid() . '@test.com']);
        $userId = (int)$this->cnx->lastInsertId();

        $this->cnx->prepare(
            "INSERT INTO students (user_id, university, specialty, skills, xp) VALUES (?, 'ESPRIT', 'Software', ?, 100)"
        )->execute([$userId, $skills]);

        return (int)$this->cnx->lastInsertId();
    }

    private function seedOffer(int $companyId, string $title, string $skills): int
    {
        $this->cnx->prepare(
            "INSERT INTO offers (company_id, title, description, skills, status) VALUES (?, ?, 'Performance test offer', ?, 'open')"
        )->execute([$companyId, $title, $skills]);

        return (int)$this->cnx->lastInsertId();
    }

    private function seedOffers(int $companyId, int $count): void
    {
        foreach ($this->generateOffersDataset($count) as $offer) {
            $this->seedOffer($companyId, $offer['title'], $offer['skills']);
        }
    }

    private function seedStudents(int $count): void
    {
        $skillPool = [
            'php',
            'sql',
            'javascript',
            'laravel',
            'python',
            'data',
            'docker',
            'testing',
        ];

        for ($i = 1; $i <= $count; $i++) {
            $skills = [
                $skillPool[$i % count($skillPool)],
                $skillPool[($i + 2) % count($skillPool)],
                $skillPool[($i + 4) % count($skillPool)],
            ];

            $this->seedStudent('Performance Student ' . $i, implode(', ', $skills));
        }
    }
}
