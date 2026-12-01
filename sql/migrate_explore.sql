-- Subject-based learning & exploration (courses, disciplines, topic-wise materials).
-- Additive: creates new tables only, existing data is not touched. Safe to run more than once.
-- Run once on an existing database (phpMyAdmin > Import, or: mysql -u root shikkhabridge < sql/migrate_explore.sql).
-- Fresh installs: schema.sql already contains these tables, only the disciplines INSERT is needed (it is in seed.sql too).
USE shikkhabridge;

-- Academic categories. `template` picks the exploration interface (see app/Services/ExploreTemplates.php).
CREATE TABLE IF NOT EXISTS disciplines (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL UNIQUE,
  short_name VARCHAR(20) NULL,
  template VARCHAR(40) NOT NULL DEFAULT 'general',
  accent VARCHAR(7) NOT NULL DEFAULT '#4a6fb5',
  description VARCHAR(300) NULL,
  sort_order SMALLINT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS courses (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  teacher_id INT UNSIGNED NOT NULL,
  discipline_id INT UNSIGNED NOT NULL,
  title VARCHAR(150) NOT NULL,
  code VARCHAR(30) NULL,
  description VARCHAR(1000) NULL,
  join_code CHAR(8) NOT NULL UNIQUE,
  is_published TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (discipline_id) REFERENCES disciplines(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS course_enrollments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  course_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_course_user (course_id, user_id),
  FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- "Subject" inside a course (e.g. Data Structures & Algorithms). Separate from the quiz catalog's `subjects`.
CREATE TABLE IF NOT EXISTS course_subjects (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  course_id INT UNSIGNED NOT NULL,
  title VARCHAR(150) NOT NULL,
  summary VARCHAR(500) NULL,
  sort_order SMALLINT NOT NULL DEFAULT 0,
  is_published TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- `meta` holds template-specific fields as JSON (complexities for algorithms, key points for medicine, ...).
CREATE TABLE IF NOT EXISTS course_topics (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  subject_id INT UNSIGNED NOT NULL,
  title VARCHAR(150) NOT NULL,
  summary VARCHAR(500) NULL,
  difficulty ENUM('beginner','intermediate','advanced') NOT NULL DEFAULT 'beginner',
  meta TEXT NULL,
  sort_order SMALLINT NOT NULL DEFAULT 0,
  is_published TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (subject_id) REFERENCES course_subjects(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS course_materials (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  topic_id INT UNSIGNED NOT NULL,
  created_by INT UNSIGNED NULL,
  type VARCHAR(30) NOT NULL,
  title VARCHAR(200) NOT NULL,
  body TEXT NULL,
  url VARCHAR(255) NULL,
  language VARCHAR(30) NULL,
  difficulty ENUM('easy','medium','hard') NULL,
  sort_order SMALLINT NOT NULL DEFAULT 0,
  is_published TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (topic_id) REFERENCES course_topics(id) ON DELETE CASCADE,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_materials_topic (topic_id, type)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS topic_progress (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  topic_id INT UNSIGNED NOT NULL,
  completed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_progress (user_id, topic_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (topic_id) REFERENCES course_topics(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS topic_comments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  topic_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  body VARCHAR(1000) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (topic_id) REFERENCES course_topics(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT IGNORE INTO disciplines (name, short_name, template, accent, description, sort_order) VALUES
 ('Computer Science & Engineering', 'CSE', 'algorithm', '#22c55e', 'Algorithms, data structures, systems and programming.', 1),
 ('Software Engineering', 'SWE', 'algorithm', '#38bdf8', 'Building reliable software: design, code, testing and process.', 2),
 ('Medical & Healthcare', 'MED', 'medical', '#0ea5a4', 'Clinical knowledge, specialties, cases and healthcare research.', 3),
 ('Business Administration', 'BBA', 'business', '#f59e0b', 'Management, marketing, finance and strategy through cases.', 4),
 ('Electrical & Electronic Engineering', 'EEE', 'general', '#a78bfa', 'Circuits, signals, power and electronics.', 5);
