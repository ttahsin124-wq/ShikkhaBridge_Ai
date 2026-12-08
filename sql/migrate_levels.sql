-- Teaching at the right level: a course can lock later topics until earlier ones are mastered (80%+ on "Check yourself").
-- Safe to run more than once. Run once: mysql -u root shikkhabridge < sql/migrate_levels.sql
USE shikkhabridge;

ALTER TABLE courses ADD COLUMN IF NOT EXISTS mastery_gate TINYINT(1) NOT NULL DEFAULT 0 AFTER is_published;
