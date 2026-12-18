-- Run once against an existing Property Library database.
INSERT INTO navigation_menu_items (title, slug, menu_type, destination_url, display_order, link_target, menu_location, publish_status) VALUES
('HOME', 'footer-home', 'page', '/', 0, '_self', 'footer', 'published'),
('ABOUT US', 'footer-about-us', 'page', NULL, 1, '_self', 'footer', 'draft'),
('CONTACT', 'footer-contact', 'page', 'https://propertylibrarygh.com/contact/', 2, '_self', 'footer', 'published'),
('PROPERTIES', 'footer-properties', 'page', '/', 3, '_self', 'footer', 'published'),
('AGENTS', 'footer-agents', 'page', 'https://propertylibrarygh.com/agent/', 4, '_self', 'footer', 'published'),
('TERMS OF USE', 'footer-terms-of-use', 'page', NULL, 5, '_self', 'footer', 'draft');
