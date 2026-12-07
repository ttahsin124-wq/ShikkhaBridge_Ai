-- AI scores are provisional until the teacher confirms them; students can ask for a review of an AI score.
-- Safe to run more than once (MariaDB IF NOT EXISTS). Run once: mysql -u root shikkhabridge < sql/migrate_review_requests.sql
USE shikkhabridge;

ALTER TABLE assignment_submissions
  ADD COLUMN IF NOT EXISTS review_requested_at DATETIME NULL AFTER graded_source,
  ADD COLUMN IF NOT EXISTS review_note VARCHAR(500) NULL AFTER review_requested_at;
