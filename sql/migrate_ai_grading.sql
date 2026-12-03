-- AI auto-grading of assignment submissions (score shown to the student right away; the teacher can override).
-- Safe to run more than once (MariaDB IF NOT EXISTS). Run once: mysql -u root shikkhabridge < sql/migrate_ai_grading.sql
USE shikkhabridge;

ALTER TABLE assignment_submissions
  ADD COLUMN IF NOT EXISTS ai_status ENUM('none','graded','failed','skipped') NOT NULL DEFAULT 'none' AFTER graded_at,
  ADD COLUMN IF NOT EXISTS ai_grade SMALLINT UNSIGNED NULL AFTER ai_status,
  ADD COLUMN IF NOT EXISTS ai_scores TEXT NULL AFTER ai_grade,
  ADD COLUMN IF NOT EXISTS ai_report TEXT NULL AFTER ai_scores,
  ADD COLUMN IF NOT EXISTS ai_graded_at DATETIME NULL AFTER ai_report,
  ADD COLUMN IF NOT EXISTS graded_source ENUM('ai','teacher') NULL AFTER ai_graded_at;
