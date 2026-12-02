-- AI question generator: multiple-choice questions that belong to a course topic.
-- Additive (new table only), safe to run more than once.
-- Run once on an existing database (phpMyAdmin > Import, or: mysql -u root shikkhabridge < sql/migrate_ai_questions.sql).
USE shikkhabridge;

CREATE TABLE IF NOT EXISTS topic_questions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  topic_id INT UNSIGNED NOT NULL,
  created_by INT UNSIGNED NULL,
  question_text VARCHAR(500) NOT NULL,
  option_a VARCHAR(255) NOT NULL,
  option_b VARCHAR(255) NOT NULL,
  option_c VARCHAR(255) NOT NULL,
  option_d VARCHAR(255) NOT NULL,
  correct_option CHAR(1) NOT NULL,
  explanation VARCHAR(500) NULL,
  source ENUM('ai','manual') NOT NULL DEFAULT 'manual',
  is_published TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (topic_id) REFERENCES course_topics(id) ON DELETE CASCADE,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_tq_topic (topic_id)
) ENGINE=InnoDB;
