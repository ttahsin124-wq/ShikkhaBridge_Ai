-- Course assignments: teachers post tasks with deadlines, students submit, teachers grade.
-- Additive (new tables only), safe to run more than once.
-- Run once on an existing database (phpMyAdmin > Import, or: mysql -u root shikkhabridge < sql/migrate_assignments.sql).
USE shikkhabridge;

CREATE TABLE IF NOT EXISTS assignments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  course_id INT UNSIGNED NOT NULL,
  created_by INT UNSIGNED NULL,
  title VARCHAR(200) NOT NULL,
  instructions TEXT NOT NULL,
  due_at DATETIME NULL,
  max_points SMALLINT UNSIGNED NOT NULL DEFAULT 100,
  rubric TEXT NULL,
  allow_late TINYINT(1) NOT NULL DEFAULT 1,
  allow_file TINYINT(1) NOT NULL DEFAULT 1,
  is_published TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_asg_course_due (course_id, due_at)
) ENGINE=InnoDB;

-- one row per student per assignment; a resubmission replaces the previous answer
CREATE TABLE IF NOT EXISTS assignment_submissions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  assignment_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  body TEXT NULL,
  file_stored VARCHAR(64) NULL,
  file_name VARCHAR(255) NULL,
  file_size INT UNSIGNED NULL,
  file_mime VARCHAR(100) NULL,
  submitted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  is_late TINYINT(1) NOT NULL DEFAULT 0,
  grade SMALLINT UNSIGNED NULL,
  rubric_scores TEXT NULL,
  feedback TEXT NULL,
  graded_by INT UNSIGNED NULL,
  graded_at DATETIME NULL,
  UNIQUE KEY uq_submission (assignment_id, user_id),
  FOREIGN KEY (assignment_id) REFERENCES assignments(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (graded_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
