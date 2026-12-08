-- Parent contact: a student can add a parent/guardian phone number, with the guardian's agreement to be
-- contacted (consents.kind = 'contact'). Teachers then get a ready Bangla message to send from their own phone.
-- Safe to run more than once. Run once: mysql -u root shikkhabridge < sql/migrate_guardian_contact.sql
USE shikkhabridge;

ALTER TABLE users ADD COLUMN IF NOT EXISTS guardian_phone VARCHAR(11) NULL AFTER date_of_birth;
ALTER TABLE consents MODIFY kind ENUM('privacy','guardian','ai','contact') NOT NULL;
