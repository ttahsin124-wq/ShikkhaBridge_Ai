-- Feedback drafts written by a teacher's AI assistant (MCP draft_feedback). Students never see this column;
-- it fills the teacher's feedback box until the teacher saves the grade.
-- Run once: mysql -u root shikkhabridge < sql/migrate_feedback_draft.sql   (Railway: added automatically on start)
USE shikkhabridge;

ALTER TABLE assignment_submissions ADD COLUMN IF NOT EXISTS feedback_draft TEXT NULL AFTER feedback;
