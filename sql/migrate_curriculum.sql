-- Curriculum level on courses (so AI writes for Class 6-12 / SSC / HSC or university) and teacher-only lesson plans per topic.
-- Safe to run more than once. Run once: mysql -u root shikkhabridge < sql/migrate_curriculum.sql
USE shikkhabridge;

ALTER TABLE courses ADD COLUMN IF NOT EXISTS level VARCHAR(12) NULL AFTER description;

CREATE TABLE IF NOT EXISTS lesson_plans (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  topic_id INT UNSIGNED NOT NULL UNIQUE,
  teacher_id INT UNSIGNED NOT NULL,
  minutes SMALLINT UNSIGNED NOT NULL DEFAULT 40,
  lang CHAR(2) NOT NULL DEFAULT 'en',
  body TEXT NOT NULL,
  source ENUM('ai','manual') NOT NULL DEFAULT 'manual',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (topic_id) REFERENCES course_topics(id) ON DELETE CASCADE,
  FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
