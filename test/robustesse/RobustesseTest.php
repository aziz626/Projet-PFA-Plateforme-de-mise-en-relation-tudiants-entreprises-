<?php

namespace Tests\Robustesse;

use PDO;
use PDOException;
use PHPUnit\Framework\TestCase;

if (!defined('TESTING_MODE')) {
    define('TESTING_MODE', true);
}

require_once __DIR__ . '/../../controller/traitement.php';
require_once __DIR__ . '/../../controller/company_traitement.php';
require_once __DIR__ . '/../../controller/admin_traitement.php';

class RobustesseTest extends TestCase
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

    public function testDuplicateEmailDoesNotCreateSecondStudentProfile(): void
    {
        $email = 'duplicate.' . uniqid() . '@test.com';

        $this->assertTrue(AddUser($this->cnx, [
            'user_name' => 'First Student',
            'email' => $email,
            'password' => 'secret',
            'role' => 'student',
        ]));

        try {
            AddUser($this->cnx, [
                'user_name' => 'Second Student',
                'email' => $email,
                'password' => 'secret',
                'role' => 'student',
            ]);
            $this->fail('Duplicate email should be rejected by the database.');
        } catch (PDOException $exception) {
            $this->assertStringContainsString('UNIQUE', strtoupper($exception->getMessage()));
        }

        $this->assertSame(1, (int)$this->cnx->query('SELECT COUNT(*) FROM users')->fetchColumn());
        $this->assertSame(1, (int)$this->cnx->query('SELECT COUNT(*) FROM students')->fetchColumn());
    }

    public function testLoginRejectsUnknownWrongAndBlockedAccounts(): void
    {
        $email = 'blocked.' . uniqid() . '@test.com';
        $activeEmail = 'active.' . uniqid() . '@test.com';
        $this->cnx->prepare(
            "INSERT INTO users (name, email, password, role, status, created_at)
             VALUES ('Blocked User', ?, ?, 'student', 'banned', datetime('now'))"
        )->execute([$email, password_hash('valid-pass', PASSWORD_DEFAULT)]);
        $this->cnx->prepare(
            "INSERT INTO users (name, email, password, role, status, created_at)
             VALUES ('Active User', ?, ?, 'student', 'active', datetime('now'))"
        )->execute([$activeEmail, password_hash('valid-pass', PASSWORD_DEFAULT)]);

        $this->assertFalse(ConnectUser($this->cnx, [
            'email' => 'missing.' . uniqid() . '@test.com',
            'password' => 'valid-pass',
        ]));

        $this->assertFalse(ConnectUser($this->cnx, [
            'email' => $activeEmail,
            'password' => 'wrong-pass',
        ]));

        $this->assertSame('account_blocked', ConnectUser($this->cnx, [
            'email' => $email,
            'password' => 'valid-pass',
        ]));
    }

    public function testMissingIdsReturnSafeEmptyResults(): void
    {
        $this->assertFalse(getUserById($this->cnx, 999999));
        $this->assertNull(getCourseDetails($this->cnx, 0));
        $this->assertSame([], getCourseCurriculum($this->cnx, 0));
        $this->assertFalse(checkEnrollment($this->cnx, 0, 0));
        $this->assertFalse(enrollStudent($this->cnx, 0, 0));
        $this->assertFalse(updateApplicationStatus($this->cnx, 999999, 'accepted'));
        $this->assertFalse(deleteOffer($this->cnx, 999999, 999999));
        $this->assertSame([], admin_getUserById($this->cnx, 999999));
        $this->assertSame([], admin_getCompanyById($this->cnx, 999999));

        $fallbackCompany = getCompanyDetails($this->cnx, 999999);

        $this->assertSame('Company', $fallbackCompany['company_name']);
        $this->assertSame(0, $fallbackCompany['company_id']);
        $this->assertSame('CO', $fallbackCompany['initials']);
    }

    public function testFiltersHandleNoMatchesAndSuspendedCompanies(): void
    {
        $company = $this->createCompany('Suspended Robust Company');
        $this->cnx->exec("UPDATE companies SET status = 'suspended' WHERE id = {$company['company_id']}");

        $this->assertSame([], searchUsers($this->cnx, 'NoUserShouldMatchThisValue'));
        $this->assertSame([], admin_getAllUsers($this->cnx, 'student', 'NoUserShouldMatchThisValue'));

        $suspended = admin_getAllCompanies($this->cnx, 'suspended');
        $unverified = admin_getAllCompanies($this->cnx, 'unverified');
        $verified = admin_getAllCompanies($this->cnx, 'verified');

        $this->assertCount(1, $suspended);
        $this->assertCount(1, $unverified);
        $this->assertSame([], $verified);
        $this->assertSame('Suspended Robust Company', $suspended[0]['company_name']);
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
            CREATE TABLE lessons (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                module_id INTEGER,
                title TEXT,
                type TEXT DEFAULT 'video',
                content TEXT DEFAULT ''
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

    private function createCompany(string $name): array
    {
        $email = strtolower(str_replace(' ', '.', $name)) . '.' . uniqid() . '@test.com';
        $this->cnx->prepare(
            "INSERT INTO users (name, email, password, role, status, created_at)
             VALUES (?, ?, 'secret', 'company', 'active', datetime('now'))"
        )->execute([$name, $email]);
        $userId = (int)$this->cnx->lastInsertId();

        $this->cnx->prepare(
            "INSERT INTO companies (user_id, company_name, sector, location, is_verified, xp, rating)
             VALUES (?, ?, 'IT', 'Tunis', 0, 0, 0)"
        )->execute([$userId, $name]);

        return [
            'user_id' => $userId,
            'company_id' => (int)$this->cnx->lastInsertId(),
        ];
    }
}
