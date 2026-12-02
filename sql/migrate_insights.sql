-- Class progress / "students who need help": what students do inside a course.
-- Additive (new tables only), safe to run more than once.
-- Run once on an existing database (phpMyAdmin > Import, or: mysql -u root shikkhabridge < sql/migrate_insights.sql).
USE shikkhabridge;

-- last time a student opened a course (course page, a subject or a topic)
CREATE TABLE IF NOT EXISTS course_activity (
  user_id INT UNSIGNED NOT NULL,
  course_id INT UNSIGNED NOT NULL,
  first_seen_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_seen_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  visits INT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (user_id, course_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- one finished "Check yourself" run on a topic (graded on the server)
CREATE TABLE IF NOT EXISTS checkpoint_attempts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  topic_id INT UNSIGNED NOT NULL,
  score SMALLINT UNSIGNED NOT NULL,
  total SMALLINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (topic_id) REFERENCES course_topics(id) ON DELETE CASCADE,
  INDEX idx_cpa_topic_user (topic_id, user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS checkpoint_answers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  attempt_id INT UNSIGNED NOT NULL,
  question_id INT UNSIGNED NOT NULL,
  selected_option CHAR(1) NOT NULL,
  is_correct TINYINT(1) NOT NULL,
  FOREIGN KEY (attempt_id) REFERENCES checkpoint_attempts(id) ON DELETE CASCADE,
  FOREIGN KEY (question_id) REFERENCES topic_questions(id) ON DELETE CASCADE,
  INDEX idx_cpans_question (question_id)
) ENGINE=InnoDB;
