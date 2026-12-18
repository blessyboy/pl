-- Run once against an existing Property Library database.
-- Captures page views and successful application actions without request bodies or IP addresses.
CREATE TABLE activity_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    visitor_session_id CHAR(32) NULL,
    actor_user_id BIGINT UNSIGNED NULL,
    actor_name VARCHAR(201) NULL,
    area ENUM('frontend','backend') NOT NULL,
    event_type VARCHAR(64) NOT NULL,
    request_method VARCHAR(10) NOT NULL,
    page_path VARCHAR(500) NOT NULL,
    entity_type VARCHAR(40) NULL,
    entity_id VARCHAR(80) NULL,
    summary VARCHAR(255) NOT NULL,
    details JSON NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_activity_created (created_at, id),
    KEY idx_activity_actor_created (actor_user_id, created_at),
    KEY idx_activity_visitor_created (visitor_session_id, created_at),
    KEY idx_activity_type_created (event_type, created_at),
    CONSTRAINT fk_activity_actor FOREIGN KEY (actor_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
