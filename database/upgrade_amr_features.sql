-- Add fields needed to persist inter-library partner and request-date details
-- when upgrading the older library_db schema. Existing request rows are retained.
USE library_db;

ALTER TABLE interlibrary_requests
  ADD COLUMN partner_library VARCHAR(200) NOT NULL DEFAULT '' AFTER title,
  ADD COLUMN requested_on DATE NULL AFTER partner_library;

UPDATE interlibrary_requests SET requested_on = CURRENT_DATE WHERE requested_on IS NULL;

ALTER TABLE interlibrary_requests
  MODIFY requested_on DATE NOT NULL;
