-- MCP connector: teachers connect their own AI assistant (Claude, etc.) to their class data with a personal token.
-- Only a SHA-256 hash of each token is stored. Every tool call is logged (audit trail + hourly rate limit).
-- Safe to run more than once. Run once: mysql -u root shikkhabridge < sql/migrate_mcp.sql
USE shikkhabridge;

CREATE TABLE IF NOT EXISTS mcp_tokens (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  name VARCHAR(60) NOT NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_used_at DATETIME NULL,
  revoked_at DATETIME NULL,
  share_names TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Added later: students appear as "Student 61" unless the teacher opts in to real names for that token.
ALTER TABLE mcp_tokens ADD COLUMN IF NOT EXISTS share_names TINYINT(1) NOT NULL DEFAULT 0 AFTER revoked_at;

CREATE TABLE IF NOT EXISTS mcp_calls (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  token_id INT UNSIGNED NOT NULL,
  tool VARCHAR(60) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_token_time (token_id, created_at),
  FOREIGN KEY (token_id) REFERENCES mcp_tokens(id) ON DELETE CASCADE
) ENGINE=InnoDB;
