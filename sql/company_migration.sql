-- ============================================================
-- NextGen — Company Module Migration
-- Run: mysql -u root nextgen < company_migration.sql
-- ============================================================

-- ─────────────────────────────────────────────
-- 1. Extend companies table
-- ─────────────────────────────────────────────
ALTER TABLE companies
    ADD COLUMN IF NOT EXISTS logo          VARCHAR(255)                                       DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS cover_image   VARCHAR(255)                                       DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS phone         VARCHAR(30)                                        DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS size          ENUM('1-10','11-50','51-200','201-500','500+')      DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS founded_year  YEAR                                               DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS linkedin      VARCHAR(255)                                       DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS status        ENUM('active','suspended')                         DEFAULT 'active',
    ADD COLUMN IF NOT EXISTS updated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP()              ON UPDATE CURRENT_TIMESTAMP();

-- ─────────────────────────────────────────────
-- 2. Extend offers table
-- ─────────────────────────────────────────────
ALTER TABLE offers
    ADD COLUMN IF NOT EXISTS slots      INT(11)    DEFAULT 1,
    ADD COLUMN IF NOT EXISTS remote     TINYINT(1) DEFAULT 0,
    ADD COLUMN IF NOT EXISTS views      INT(11)    DEFAULT 0,
    ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP() ON UPDATE CURRENT_TIMESTAMP();

-- ─────────────────────────────────────────────
-- 3. Create interviews table
-- ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS interviews (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    application_id INT NOT NULL,
    company_id     INT NOT NULL,
    student_id     INT NOT NULL,
    scheduled_at   DATETIME NOT NULL,
    type           ENUM('online','onsite','phone') DEFAULT 'online',
    link           VARCHAR(255)                   DEFAULT NULL,
    notes          TEXT                           DEFAULT NULL,
    status         ENUM('scheduled','done','cancelled') DEFAULT 'scheduled',
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ─────────────────────────────────────────────
-- 4. Create company_notes table
-- ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS company_notes (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    company_id   INT NOT NULL,
    applicant_id INT NOT NULL,
    note         TEXT DEFAULT NULL,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ─────────────────────────────────────────────
-- 5. Confirmation
-- ─────────────────────────────────────────────
SELECT 'Migration OK' AS result;
