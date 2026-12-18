-- Run once against an existing Property Library database.
-- Existing accounts keep all credentials, IDs, roles, status, and timestamps;
-- their names remain NULL until an administrator has them available.
ALTER TABLE users
    ADD COLUMN first_name VARCHAR(100) NULL AFTER id,
    ADD COLUMN last_name VARCHAR(100) NULL AFTER first_name;
