-- Spaced review: checkpoint questions a student got wrong come back after 1, 3, 7 and 21 days.
-- Safe to run more than once. Run once: mysql -u root shikkhabridge < sql/migrate_review_queue.sql
USE shikkhabridge;

CREATE TABLE IF NOT EXISTS review_items (
  user_id INT UNSIGNED NOT NULL,
  question_id INT UNSIGNED NOT NULL,
  box TINYINT UNSIGNED NOT NULL DEFAULT 0,   -- 0..3 = next gap of 1, 3, 7, 21 days
  due_on DATE NOT NULL,
  PRIMARY KEY (user_id, question_id),
  INDEX idx_review_due (user_id, due_on),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (question_id) REFERENCES topic_questions(id) ON DELETE CASCADE
) ENGINE=InnoDB;
