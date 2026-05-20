<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

// Chargement des modèles
require_once __DIR__ . '/../../model/User.php';
require_once __DIR__ . '/../../model/Course.php';
require_once __DIR__ . '/../../model/Student.php';
require_once __DIR__ . '/../../model/Application.php';
require_once __DIR__ . '/../../model/Company.php';
require_once __DIR__ . '/../../model/Lesson.php';
require_once __DIR__ . '/../../model/Notification.php';
require_once __DIR__ . '/../../model/Offer.php';

class ModelsTest extends TestCase
{
    // =========================================================
    //  USER
    // =========================================================

    public function testUserConstructorWithRequiredParams()
    {
        $user = new \User('Alice', 'alice@mail.com', 'secret123');

        $this->assertEquals('Alice',   $user->name);
        $this->assertEquals('alice@mail.com', $user->email);
        $this->assertEquals('secret123', $user->password);
        $this->assertEquals('student', $user->role);
        $this->assertEquals(0,         $user->email_verified);
        $this->assertEquals('active',  $user->status);
        $this->assertNull($user->created_at);
    }

    public function testUserConstructorWithAllParams()
    {
        $user = new \User('Bob', 'bob@mail.com', 'pass', 'admin', 1, 'inactive', '2024-01-01');

        $this->assertEquals('admin',    $user->role);
        $this->assertEquals(1,          $user->email_verified);
        $this->assertEquals('inactive', $user->status);
        $this->assertEquals('2024-01-01', $user->created_at);
    }

    public function testUserIdIsNullByDefault()
    {
        $user = new \User('Carol', 'carol@mail.com', 'pwd');
        $this->assertNull($user->id);
    }

    // =========================================================
    //  COURSE
    // =========================================================

    public function testCourseConstructorWithRequiredParams()
    {
        $course = new \Course(1, 'PHP Basics', 'Learn PHP from scratch');

        $this->assertEquals(1,            $course->creator_id);
        $this->assertEquals('PHP Basics', $course->title);
        $this->assertEquals('Learn PHP from scratch', $course->description);
        $this->assertEquals('',       $course->category);
        $this->assertEquals('',       $course->level);
        $this->assertEquals('',       $course->thumbnail);
        $this->assertEquals('pending', $course->status);
    }

    public function testCourseConstructorWithAllParams()
    {
        $course = new \Course(2, 'JS Advanced', 'Deep dive', 'Web', 'expert', 'thumb.jpg', 'published');

        $this->assertEquals('Web',       $course->category);
        $this->assertEquals('expert',    $course->level);
        $this->assertEquals('thumb.jpg', $course->thumbnail);
        $this->assertEquals('published', $course->status);
    }

    public function testCourseIdIsNullByDefault()
    {
        $course = new \Course(1, 'Title', 'Desc');
        $this->assertNull($course->id);
    }

    // =========================================================
    //  STUDENT
    // =========================================================

    public function testStudentConstructorWithRequiredParams()
    {
        $student = new \Student(5);

        $this->assertEquals(5,  $student->user_id);
        $this->assertEquals('', $student->university);
        $this->assertEquals('', $student->specialty);
        $this->assertEquals('', $student->level);
        $this->assertEquals(0,  $student->xp);
        $this->assertEquals(0,  $student->rating);
    }

    public function testStudentConstructorWithAllParams()
    {
        $student = new \Student(3, 'MIT', 'CS', 'master', 150, 4);

        $this->assertEquals('MIT',    $student->university);
        $this->assertEquals('CS',     $student->specialty);
        $this->assertEquals('master', $student->level);
        $this->assertEquals(150,      $student->xp);
        $this->assertEquals(4,        $student->rating);
    }

    public function testStudentIdIsNullByDefault()
    {
        $student = new \Student(1);
        $this->assertNull($student->id);
    }

    // =========================================================
    //  APPLICATION
    // =========================================================

    public function testApplicationConstructorWithRequiredParams()
    {
        $app = new \Application(10, 20);

        $this->assertEquals(10,        $app->offer_id);
        $this->assertEquals(20,        $app->student_id);
        $this->assertEquals('',        $app->cover_letter);
        $this->assertEquals('pending', $app->status);
        $this->assertEquals(0,         $app->match_score);
    }

    public function testApplicationConstructorWithAllParams()
    {
        $app = new \Application(1, 2, 'Je suis motivé', 'accepted', 95);

        $this->assertEquals('Je suis motivé', $app->cover_letter);
        $this->assertEquals('accepted',       $app->status);
        $this->assertEquals(95,               $app->match_score);
    }

    public function testApplicationIdIsNullByDefault()
    {
        $app = new \Application(1, 2);
        $this->assertNull($app->id);
    }

    // =========================================================
    //  COMPANY
    // =========================================================

    public function testCompanyConstructorWithRequiredParams()
    {
        $company = new \Company(7, 'TechCorp');

        $this->assertEquals(7,          $company->user_id);
        $this->assertEquals('TechCorp', $company->company_name);
        $this->assertEquals('',         $company->sector);
        $this->assertEquals('',         $company->location);
        $this->assertEquals(0,          $company->is_verified);
        $this->assertEquals(0,          $company->xp);
        $this->assertEquals(0,          $company->rating);
    }

    public function testCompanyConstructorWithAllParams()
    {
        $company = new \Company(1, 'StartupX', 'IT', 'Paris', 1, 500, 4);

        $this->assertEquals('IT',    $company->sector);
        $this->assertEquals('Paris', $company->location);
        $this->assertEquals(1,       $company->is_verified);
        $this->assertEquals(500,     $company->xp);
        $this->assertEquals(4,       $company->rating);
    }

    public function testCompanyIdIsNullByDefault()
    {
        $company = new \Company(1, 'Corp');
        $this->assertNull($company->id);
    }

    // =========================================================
    //  LESSON
    // =========================================================

    public function testLessonConstructorWithRequiredParams()
    {
        $lesson = new \Lesson(3, 'Introduction');

        $this->assertEquals(3,             $lesson->module_id);
        $this->assertEquals('Introduction', $lesson->title);
        $this->assertEquals('video',        $lesson->type);
        $this->assertEquals('',             $lesson->content);
        $this->assertEquals(0,              $lesson->is_final);
    }

    public function testLessonConstructorWithAllParams()
    {
        $lesson = new \Lesson(1, 'Exam', 'quiz', 'Final quiz content', 1);

        $this->assertEquals('quiz',               $lesson->type);
        $this->assertEquals('Final quiz content', $lesson->content);
        $this->assertEquals(1,                    $lesson->is_final);
    }

    public function testLessonIdIsNullByDefault()
    {
        $lesson = new \Lesson(1, 'Title');
        $this->assertNull($lesson->id);
    }

    // =========================================================
    //  NOTIFICATION
    // =========================================================

    public function testNotificationConstructorWithRequiredParams()
    {
        $notif = new \Notification(4, 'Bienvenue', 'Votre compte est actif');

        $this->assertEquals(4,                      $notif->user_id);
        $this->assertEquals('Bienvenue',            $notif->title);
        $this->assertEquals('Votre compte est actif', $notif->message);
        $this->assertEquals('system',               $notif->type);
        $this->assertEquals(0,                      $notif->is_read);
    }

    public function testNotificationConstructorWithAllParams()
    {
        $notif = new \Notification(1, 'Alerte', 'Message urgent', 'alert', 1);

        $this->assertEquals('alert', $notif->type);
        $this->assertEquals(1,       $notif->is_read);
    }

    public function testNotificationIdIsNullByDefault()
    {
        $notif = new \Notification(1, 'T', 'M');
        $this->assertNull($notif->id);
    }

    // =========================================================
    //  OFFER
    // =========================================================

    public function testOfferConstructorWithRequiredParams()
    {
        $offer = new \Offer(5, 'Dev PHP', 'Mission PHP');

        $this->assertEquals(5,            $offer->company_id);
        $this->assertEquals('Dev PHP',    $offer->title);
        $this->assertEquals('Mission PHP', $offer->description);
        $this->assertEquals('internship', $offer->type);
        $this->assertEquals('',           $offer->location);
        $this->assertEquals('open',       $offer->status);
    }

    public function testOfferConstructorWithAllParams()
    {
        $offer = new \Offer(1, 'Dev JS', 'Desc', 'freelance', 'Lyon', 'closed');

        $this->assertEquals('freelance', $offer->type);
        $this->assertEquals('Lyon',      $offer->location);
        $this->assertEquals('closed',    $offer->status);
    }

    public function testOfferIdIsNullByDefault()
    {
        $offer = new \Offer(1, 'Title', 'Desc');
        $this->assertNull($offer->id);
    }
}