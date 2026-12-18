-- Run once against an existing Property Library database.
-- Existing users are retained and show no recorded login until their next sign-in.
ALTER TABLE users
    ADD COLUMN last_login TIMESTAMP NULL DEFAULT NULL AFTER updated_at;
