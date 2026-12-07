-- Revise and resubmit: a teacher can let students improve graded work once. The first version is kept for the teacher.
-- Safe to run more than once. Run once: mysql -u root shikkhabridge < sql/migrate_resubmit.sql
USE shikkhabridge;

ALTER TABLE assignments ADD COLUMN IF NOT EXISTS allow_resubmit TINYINT(1) NOT NULL DEFAULT 0 AFTER allow_file;

ALTER TABLE assignment_submissions
  ADD COLUMN IF NOT EXISTS attempt TINYINT UNSIGNED NOT NULL DEFAULT 1,
  ADD COLUMN IF NOT EXISTS previous_body TEXT NULL,
  ADD COLUMN IF NOT EXISTS previous_file_stored VARCHAR(64) NULL,
  ADD COLUMN IF NOT EXISTS previous_file_name VARCHAR(255) NULL,
  ADD COLUMN IF NOT EXISTS previous_file_mime VARCHAR(100) NULL,
  ADD COLUMN IF NOT EXISTS previous_grade INT NULL,
  ADD COLUMN IF NOT EXISTS previous_feedback TEXT NULL,
  ADD COLUMN IF NOT EXISTS previous_submitted_at DATETIME NULL;
