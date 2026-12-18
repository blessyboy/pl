-- Run once against an existing Property Library database.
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
SET @handymen_id = (SELECT id FROM navigation_menu_items WHERE slug = 'handymen');
INSERT INTO navigation_menu_items (title, slug, menu_type, destination_url, parent_id, display_order, link_target, publish_status)
VALUES ('Browse handyman profiles', 'browse-handyman-profiles', 'page', 'https://propertylibrarygh.com/handyman/', @handymen_id, 0, '_blank', 'published');
