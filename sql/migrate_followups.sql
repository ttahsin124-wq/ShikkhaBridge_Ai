-- "Needs attention" becomes action: the teacher logs what they did for a flagged student,
-- and 14 days later checks whether the student is still flagged.
-- Safe to run more than once. Run once: mysql -u root shikkhabridge < sql/migrate_followups.sql
USE shikkhabridge;

CREATE TABLE IF NOT EXISTS student_followups (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  course_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,                 -- the student
  teacher_id INT UNSIGNED NULL,
  action ENUM('called','messaged','met','parent','other') NOT NULL,
  note VARCHAR(500) NULL,
  reasons VARCHAR(500) NULL,                     -- why the student was flagged at the time
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  check_on DATE NOT NULL,                        -- look again on this day
  closed_at DATETIME NULL,
  outcome ENUM('improved','still') NULL,
  INDEX idx_followup_course (course_id, closed_at),
  FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
