<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));
require APP_ROOT . '/app/helpers.php';
ini_set('session.save_path', APP_ROOT . '/var/sessions');
session_name('pl_theme_smoke');
session_start();

function renderSmokeView(string $relativePath, array $data = []): string
{
    extract($data, EXTR_SKIP);
    ob_start();
    require APP_ROOT . '/views/' . $relativePath;
    return (string)ob_get_clean();
}

$staff = ['id' => 1, 'email' => 'theme-smoke@example.test', 'role' => 'admin'];
$property = [
    'id' => 1, 'title' => 'Theme smoke property', 'slug' => 'theme-smoke-property',
    'description' => 'Test listing preview.', 'transaction_type' => 'sale', 'property_type' => 'House',
    'listing_source' => 'property_library', 'publication_status' => 'draft', 'rejection_reason' => '',
    'price' => null, 'currency' => 'GHS', 'price_unit' => 'none', 'price_period' => '',
    'before_price_label' => '', 'after_price_label' => '', 'price_on_call' => 0,
    'province' => '', 'city' => '', 'neighborhood' => '', 'country' => 'Ghana',
    'size_sqft' => null, 'land_area_sqft' => null, 'rooms' => null, 'bedrooms' => null,
    'bathrooms' => null, 'garages' => null, 'garage_size_sqft' => null, 'year_built' => null,
    'property_id' => '', 'additional_details' => [], 'features' => [], 'featured' => 0,
];
$filters = ['q' => '', 'location' => '', 'transaction_type' => '', 'property_type' => '', 'min_price' => '', 'max_price' => ''];
$views = [
    'catalog.php' => ['items' => [], 'filters' => $filters, 'page' => 1, 'totalPages' => 1, 'totalCount' => 0, 'queryParams' => [], 'catalogTitle' => 'Find a property', 'catalogHeadline' => 'Find a place to call home', 'catalogIntro' => 'Browse properties.', 'publicMenu' => [], 'footerMenu' => []],
    'property.php' => ['property' => $property, 'images' => [], 'floorPlans' => [], 'publicMenu' => [], 'footerMenu' => []],
    'not-found.php' => [],
    'admin/login.php' => [],
    'admin/properties.php' => ['items' => [], 'statusFilter' => '', 'searchQuery' => '', 'totalCount' => 0, 'page' => 1, 'totalPages' => 1, 'staff' => $staff],
    'admin/property-form.php' => ['property' => $property, 'media' => [], 'documents' => [], 'auditLog' => [], 'errors' => [], 'staff' => $staff],
    'admin/property-preview.php' => ['property' => $property, 'images' => [], 'floorPlans' => [], 'errors' => [], 'staff' => $staff],
    'admin/enquiries.php' => ['items' => [], 'statusFilter' => '', 'staff' => $staff],
    'admin/media.php' => ['items' => [], 'totalCount' => 0, 'page' => 1, 'totalPages' => 1, 'filters' => ['type' => '', 'date' => '', 'q' => ''], 'months' => [], 'staff' => $staff],
    'admin/media-upload.php' => ['altText' => '', 'errors' => [], 'staff' => $staff],
    'admin/menus.php' => ['items' => [], 'editingMenu' => null, 'errors' => [], 'staff' => $staff],
];

foreach ($views as $view => $data) {
    $html = renderSmokeView($view, $data);
    if (substr_count($html, 'data-theme-choice') !== 3) {
        throw new RuntimeException($view . ' did not render all three theme choices.');
    }
    $scriptPosition = strpos($html, '/assets/theme.js');
    $stylesheetPosition = strpos($html, '/assets/app.css');
    if ($scriptPosition === false || $stylesheetPosition === false || $scriptPosition > $stylesheetPosition) {
        throw new RuntimeException($view . ' does not load the theme before its stylesheet.');
    }
    echo 'Rendered ' . $view . " with theme controls\n";
}

session_destroy();
