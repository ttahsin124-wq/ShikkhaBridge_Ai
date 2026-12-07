-- Date of birth: AI features (Google Gemini, whose terms require users to be 18+) are only for students aged 18 or over.
-- Safe to run more than once. Run once: mysql -u root shikkhabridge < sql/migrate_age.sql
USE shikkhabridge;

ALTER TABLE users ADD COLUMN IF NOT EXISTS date_of_birth DATE NULL AFTER language_pref;
