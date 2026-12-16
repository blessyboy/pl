-- Run once against an existing Property Library database.
ALTER TABLE properties
    MODIFY COLUMN publication_status ENUM('draft','pending_review','rejected','published','archived') NOT NULL DEFAULT 'draft',
    ADD COLUMN rejection_reason TEXT NULL AFTER publication_status;
