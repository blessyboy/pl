CREATE DATABASE IF NOT EXISTS property_library CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
USE property_library;

CREATE TABLE users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    first_name VARCHAR(100) NULL,
    last_name VARCHAR(100) NULL,
    email VARCHAR(254) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin','editor') NOT NULL DEFAULT 'editor',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL DEFAULT NULL,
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

CREATE TABLE property_media (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    property_id BIGINT UNSIGNED NULL,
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
    CONSTRAINT fk_property_media_property FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE navigation_menu_items (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    title VARCHAR(100) NOT NULL,
    slug VARCHAR(120) NOT NULL,
    menu_type ENUM('page','custom','dropdown') NOT NULL DEFAULT 'page',
    destination_url VARCHAR(2048) NULL,
    parent_id BIGINT UNSIGNED NULL,
    display_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    menu_icon VARCHAR(40) NULL,
    link_target ENUM('_self','_blank') NOT NULL DEFAULT '_self',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    required_auth ENUM('any','guest','authenticated') NOT NULL DEFAULT 'any',
    required_role ENUM('admin','editor') NULL,
    menu_location VARCHAR(40) NOT NULL DEFAULT 'header',
    publish_status ENUM('draft','published') NOT NULL DEFAULT 'draft',
    created_by BIGINT UNSIGNED NULL,
    updated_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_navigation_menu_slug (slug),
    KEY idx_navigation_menu_visible (menu_location, publish_status, is_active, parent_id, display_order),
    CONSTRAINT fk_navigation_menu_parent FOREIGN KEY (parent_id) REFERENCES navigation_menu_items(id) ON DELETE CASCADE,
    CONSTRAINT fk_navigation_menu_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_navigation_menu_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT INTO navigation_menu_items (title, slug, menu_type, destination_url, display_order, link_target, publish_status) VALUES
    ('HOME', 'home', 'page', '/', 0, '_self', 'published'),
    ('OUR SERVICES', 'our-services', 'page', 'https://propertylibrarygh.com/our-services/', 1, '_blank', 'published'),
    ('PROPERTY FOR RENT', 'property-for-rent', 'page', '/?transaction_type=rent', 2, '_self', 'published'),
    ('PROPERTY FOR SALE', 'property-for-sale', 'page', '/?transaction_type=sale', 3, '_self', 'published'),
    ('MARKETPLACE', 'marketplace', 'custom', 'https://marketplace.propertylibrarygh.com/', 4, '_blank', 'published'),
    ('AGENTS', 'agents', 'page', 'https://propertylibrarygh.com/agent/', 5, '_blank', 'published'),
    ('HANDYMEN', 'handymen', 'dropdown', 'https://propertylibrarygh.com/handyman/', 6, '_blank', 'published'),
    ('MY ACCOUNT', 'my-account', 'dropdown', NULL, 7, '_self', 'draft');
INSERT INTO navigation_menu_items (title, slug, menu_type, destination_url, parent_id, display_order, link_target, publish_status)
SELECT 'Browse handyman profiles', 'browse-handyman-profiles', 'page', 'https://propertylibrarygh.com/handyman/', id, 0, '_blank', 'published'
FROM navigation_menu_items WHERE slug = 'handymen';
INSERT INTO navigation_menu_items (title, slug, menu_type, destination_url, display_order, link_target, menu_location, publish_status) VALUES
    ('HOME', 'footer-home', 'page', '/', 0, '_self', 'footer', 'published'),
    ('ABOUT US', 'footer-about-us', 'page', NULL, 1, '_self', 'footer', 'draft'),
    ('CONTACT', 'footer-contact', 'page', 'https://propertylibrarygh.com/contact/', 2, '_self', 'footer', 'published'),
    ('PROPERTIES', 'footer-properties', 'page', '/', 3, '_self', 'footer', 'published'),
    ('AGENTS', 'footer-agents', 'page', 'https://propertylibrarygh.com/agent/', 4, '_self', 'footer', 'published'),
    ('TERMS OF USE', 'footer-terms-of-use', 'page', NULL, 5, '_self', 'footer', 'draft');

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
