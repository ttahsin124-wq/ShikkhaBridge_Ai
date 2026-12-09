-- Subject group (Science / Business Studies / Humanities) for Class 9-12 courses, and saved AI lesson-plan drafts
-- (the same request is answered from here instead of calling Gemini again; kept 30 days, see scripts/retention_cleanup.php).
-- Safe to run more than once. Run once: mysql -u root shikkhabridge < sql/migrate_lesson_cache.sql
USE shikkhabridge;

ALTER TABLE courses ADD COLUMN IF NOT EXISTS stream VARCHAR(12) NULL AFTER level;

CREATE TABLE IF NOT EXISTS ai_drafts (
  hash CHAR(64) PRIMARY KEY,
  body MEDIUMTEXT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
