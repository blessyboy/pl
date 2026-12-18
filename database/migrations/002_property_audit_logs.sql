-- Run once against an existing Property Library database.
CREATE TABLE property_audit_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    property_id BIGINT UNSIGNED NULL,
    property_title VARCHAR(180) NOT NULL,
    actor_user_id BIGINT UNSIGNED NULL,
    actor_email VARCHAR(254) NOT NULL,
    action VARCHAR(40) NOT NULL,
    summary VARCHAR(255) NOT NULL,
    from_status VARCHAR(32) NULL,
    to_status VARCHAR(32) NULL,
    changed_fields JSON NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_property_audit_timeline (property_id, created_at),
    KEY idx_property_audit_actor (actor_user_id, created_at),
    CONSTRAINT fk_property_audit_property FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE SET NULL,
    CONSTRAINT fk_property_audit_actor FOREIGN KEY (actor_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
