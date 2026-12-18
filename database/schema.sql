CREATE DATABASE IF NOT EXISTS property_library CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
USE property_library;

CREATE TABLE users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    email VARCHAR(254) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin','editor') NOT NULL DEFAULT 'editor',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

CREATE TABLE admin_login_attempts (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ip_hash CHAR(64) NOT NULL,
    email_hash CHAR(64) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_login_ip_date (ip_hash, created_at),
    KEY idx_login_email_date (email_hash, created_at)
) ENGINE=InnoDB;

CREATE TABLE properties (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    title VARCHAR(180) NOT NULL,
    slug VARCHAR(200) NOT NULL,
    description MEDIUMTEXT NOT NULL,
    transaction_type ENUM('sale','rent','lease','short_term_rental') NOT NULL,
    property_type VARCHAR(80) NOT NULL,
    listing_source ENUM('agent','landlord','property_library') NOT NULL DEFAULT 'property_library',
    publication_status ENUM('draft','pending_review','rejected','published','archived') NOT NULL DEFAULT 'draft',
    rejection_reason TEXT NULL,
    price DECIMAL(15,2) NULL,
    currency CHAR(3) NOT NULL DEFAULT 'GHS',
    price_unit ENUM('none','thousand','million','billion') NOT NULL DEFAULT 'none',
    price_period VARCHAR(30) NULL,
    before_price_label VARCHAR(80) NULL,
    after_price_label VARCHAR(80) NULL,
    price_on_call TINYINT(1) NOT NULL DEFAULT 0,
    province VARCHAR(100) NULL,
    city VARCHAR(100) NULL,
    neighborhood VARCHAR(120) NULL,
    country VARCHAR(100) NOT NULL DEFAULT 'Ghana',
    size_sqft DECIMAL(12,2) NULL,
    land_area_sqft DECIMAL(12,2) NULL,
    rooms SMALLINT UNSIGNED NULL,
    bedrooms SMALLINT UNSIGNED NULL,
    bathrooms SMALLINT UNSIGNED NULL,
    garages SMALLINT UNSIGNED NULL,
    garage_size_sqft DECIMAL(12,2) NULL,
    year_built SMALLINT UNSIGNED NULL,
    property_id VARCHAR(80) NULL,
    additional_details JSON NULL,
    features JSON NULL,
    agent_user_id BIGINT UNSIGNED NULL,
    private_note TEXT NULL,
    featured TINYINT(1) NOT NULL DEFAULT 0,
    author_id BIGINT UNSIGNED NOT NULL,
    published_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_properties_slug (slug),
    UNIQUE KEY uq_properties_property_id (property_id),
    KEY idx_property_catalog (publication_status, transaction_type, featured, published_at),
    KEY idx_property_location (country, province, city, neighborhood),
    KEY idx_property_type (property_type),
    KEY idx_property_price (price),
    CONSTRAINT fk_properties_author FOREIGN KEY (author_id) REFERENCES users(id),
    CONSTRAINT fk_properties_agent FOREIGN KEY (agent_user_id) REFERENCES users(id),
    CONSTRAINT chk_property_price CHECK (price IS NULL OR price >= 0),
    CONSTRAINT chk_property_year CHECK (year_built IS NULL OR year_built BETWEEN 1800 AND 2200)
) ENGINE=InnoDB;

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

CREATE TABLE property_media (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    property_id BIGINT UNSIGNED NOT NULL,
    media_type ENUM('featured','gallery','floor_plan','attachment') NOT NULL DEFAULT 'gallery',
    storage_key VARCHAR(500) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    file_size BIGINT UNSIGNED NOT NULL,
    alt_text VARCHAR(255) NULL,
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_property_media_order (property_id, media_type, sort_order),
    CONSTRAINT fk_property_media_property FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE enquiries (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    property_id BIGINT UNSIGNED NULL,
    name VARCHAR(160) NOT NULL,
    email VARCHAR(254) NOT NULL,
    phone VARCHAR(40) NULL,
    message TEXT NOT NULL,
    status ENUM('new','in_progress','resolved','spam') NOT NULL DEFAULT 'new',
    ip_hash CHAR(64) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_enquiry_status_date (status, created_at),
    CONSTRAINT fk_enquiries_property FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE SET NULL
) ENGINE=InnoDB;
