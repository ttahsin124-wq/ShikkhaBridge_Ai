-- Consent records: privacy notice (everyone), parent/guardian agreement (students under 18),
-- and the student's own choice to use AI features (18+, can be withdrawn any time).
-- Safe to run more than once. Run once: mysql -u root shikkhabridge < sql/migrate_consent.sql
USE shikkhabridge;

CREATE TABLE IF NOT EXISTS consents (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  kind ENUM('privacy','guardian','ai') NOT NULL,
  version VARCHAR(20) NOT NULL,             -- which privacy notice the user agreed to
  given_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  withdrawn_at DATETIME NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_user_kind (user_id, kind)
) ENGINE=InnoDB;
