<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

$db = Database::connection();
$properties = new PropertyRepository($db);
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = rtrim($path, '/') ?: '/';

function render(string $template, array $data = []): void
{
    extract($data, EXTR_SKIP);
    require APP_ROOT . '/views/' . $template . '.php';
}

function propertyFormData(array $input): array
{
    $allowedTypes = ['Apartment','Bar','Cafe','Car Wash','Casino','Container','Farm','Guest House','House','Land','Office','Shop','Villa','Other'];
    $allowedTransactions = ['sale','rent','lease','short_term_rental'];
    $allowedSources = ['agent','landlord','property_library'];
    $allowedStatus = ['draft','published','archived'];
    $priceUnit = $input['price_unit'] ?? 'none';
    if (!in_array($priceUnit, ['none','thousand','million','billion'], true)) $priceUnit = 'none';
    $title = trim((string)($input['title'] ?? ''));
    $description = trim((string)($input['description'] ?? ''));
    $type = (string)($input['property_type'] ?? '');
    $transaction = (string)($input['transaction_type'] ?? '');
    $source = (string)($input['listing_source'] ?? 'property_library');
    $status = (string)($input['publication_status'] ?? 'draft');
    $price = trim((string)($input['price'] ?? ''));
    $errors = [];
    if ($title === '' || mb_strlen($title) > 180) $errors[] = 'Enter a title of 1 to 180 characters.';
    if ($description === '') $errors[] = 'Enter a description.';
    if (!in_array($type, $allowedTypes, true)) $errors[] = 'Select a valid property type.';
    if (!in_array($transaction, $allowedTransactions, true)) $errors[] = 'Select a valid listing purpose.';
    if (!in_array($source, $allowedSources, true)) $errors[] = 'Select a valid listing source.';
    if (!in_array($status, $allowedStatus, true)) $errors[] = 'Select a valid publication status.';
    if ($price !== '' && (!is_numeric($price) || (float)$price < 0)) $errors[] = 'Price must be a positive number.';
    $numericFields = ['size_sqft','land_area_sqft','rooms','bedrooms','bathrooms','garages','year_built'];
    foreach ($numericFields as $key) {
        $v = trim((string)($input[$key] ?? ''));
        if ($v !== '' && (!is_numeric($v) || (float)$v < 0)) $errors[] = 'Area, room and year values must be positive numbers.';
        if (in_array($key, ['rooms','bedrooms','bathrooms','garages','year_built'], true) && $v !== '' && filter_var($v, FILTER_VALIDATE_INT) === false) $errors[] = 'Room counts and year built must be whole numbers.';
        $input[$key] = $v;
    }
    if (($input['year_built'] ?? '') !== '' && ((int)$input['year_built'] < 1800 || (int)$input['year_built'] > (int)date('Y') + 5)) $errors[] = 'Enter a valid year built.';
    $details = [];
    $labels = is_array($input['detail_title'] ?? null) ? $input['detail_title'] : [];
    $values = is_array($input['detail_value'] ?? null) ? $input['detail_value'] : [];
    foreach ($labels as $i => $label) {
        $value = trim((string)($values[$i] ?? ''));
        $label = trim((string)$label);
        if ($label !== '' && $value !== '') $details[] = ['title' => mb_substr($label, 0, 100), 'value' => mb_substr($value, 0, 250)];
    }
    $featureInput = trim((string)($input['features'] ?? ''));
    $features = array_values(array_unique(array_filter(array_map('trim', explode(',', $featureInput)), static fn($v) => $v !== '')));
    return [[
        'title' => $title, 'description' => $description, 'transaction_type' => $transaction,
        'property_type' => $type, 'listing_source' => $source, 'publication_status' => $status,
        'price' => $price, 'currency' => 'GHS',
        'price_unit' => $priceUnit,
        'price_period' => trim((string)($input['price_period'] ?? '')),
        'before_price_label' => trim((string)($input['before_price_label'] ?? '')),
        'after_price_label' => trim((string)($input['after_price_label'] ?? '')),
        'price_on_call' => isset($input['price_on_call']) ? 1 : 0,
        'province' => trim((string)($input['province'] ?? '')), 'city' => trim((string)($input['city'] ?? '')),
        'neighborhood' => trim((string)($input['neighborhood'] ?? '')), 'country' => trim((string)($input['country'] ?? 'Ghana')),
        'size_sqft' => $input['size_sqft'], 'land_area_sqft' => $input['land_area_sqft'],
        'rooms' => $input['rooms'], 'bedrooms' => $input['bedrooms'], 'bathrooms' => $input['bathrooms'],
        'garages' => $input['garages'], 'year_built' => $input['year_built'], 'property_id' => trim((string)($input['property_id'] ?? '')),
        'additional_details' => $details, 'features' => array_slice($features, 0, 50),
        'featured' => isset($input['featured']) ? 1 : 0,
    ], $errors];
}

if ($path === '/' && $method === 'GET') {
    $filters = [
        'q' => mb_substr(trim((string)($_GET['q'] ?? '')), 0, 120), 'location' => mb_substr(trim((string)($_GET['location'] ?? '')), 0, 100),
        'transaction_type' => (string)($_GET['transaction_type'] ?? ''), 'property_type' => (string)($_GET['property_type'] ?? ''),
        'min_price' => trim((string)($_GET['min_price'] ?? '')), 'max_price' => trim((string)($_GET['max_price'] ?? '')),
    ];
    $page = min(10000, max(1, (int)($_GET['page'] ?? 1)));
    $items = $properties->search($filters, true, 13, ($page - 1) * 12);
    $hasNext = count($items) > 12;
    $items = array_slice($items, 0, 12);
    render('catalog', ['items' => $items, 'filters' => $filters, 'page' => $page, 'hasNext' => $hasNext]);
    exit;
}

if (preg_match('#^/property/([a-z0-9-]+)$#', $path, $match) && $method === 'GET') {
    $property = $properties->findBySlug($match[1]);
    if (!$property) { http_response_code(404); render('not-found'); exit; }
    render('property', ['property' => $property]);
    exit;
}

if ($path === '/enquiry' && $method === 'POST') {
    verify_csrf();
    $propertyId = filter_input(INPUT_POST, 'property_id', FILTER_VALIDATE_INT) ?: null;
    $name = trim((string)($_POST['name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $message = trim((string)($_POST['message'] ?? ''));
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $message === '' || mb_strlen($message) > 5000) {
        flash('error', 'Please enter your name, a valid email address, and a message.');
        redirect(isset($_POST['slug']) ? '/property/' . rawurlencode((string)$_POST['slug']) . '#enquiry' : '/');
    }
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    $ipHash = $ip !== '' ? hash_hmac('sha256', $ip, (string)(getenv('APP_SECRET') ?: 'development-only-change-me')) : null;
    if ($ipHash !== null) {
        $recent = $db->prepare('SELECT COUNT(*) FROM enquiries WHERE ip_hash = :ip_hash AND created_at >= (NOW() - INTERVAL 10 MINUTE)');
        $recent->execute(['ip_hash' => $ipHash]);
        if ((int)$recent->fetchColumn() >= 5) {
            flash('error', 'Please wait before sending another enquiry.');
            redirect(isset($_POST['slug']) ? '/property/' . rawurlencode((string)$_POST['slug']) . '#enquiry' : '/');
        }
    }
    $query = $db->prepare('INSERT INTO enquiries (property_id, name, email, phone, message, ip_hash) VALUES (:property_id, :name, :email, :phone, :message, :ip_hash)');
    $query->execute(['property_id' => $propertyId, 'name' => mb_substr($name,0,160), 'email' => mb_substr($email,0,254), 'phone' => mb_substr($phone,0,40), 'message' => $message, 'ip_hash' => $ipHash]);
    flash('success', 'Thanks. Your enquiry has been received.');
    redirect(isset($_POST['slug']) ? '/property/' . rawurlencode((string)$_POST['slug']) . '#enquiry' : '/');
}

if ($path === '/admin/login' && $method === 'GET') {
    if (Auth::user()) redirect('/admin/properties');
    render('admin/login'); exit;
}
if ($path === '/admin/login' && $method === 'POST') {
    verify_csrf();
    $email = (string)($_POST['email'] ?? '');
    $password = (string)($_POST['password'] ?? '');
    $remoteIp = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    if (Auth::loginRateLimited($remoteIp, $email)) {
        flash('error', 'Too many sign-in attempts. Wait 15 minutes, then try again.');
        redirect('/admin/login');
    }
    if (!Auth::attempt($email, $password)) {
        Auth::recordLoginFailure($remoteIp, $email);
        usleep(350000);
        flash('error', 'Sign-in failed. Check your details or contact an administrator.');
        redirect('/admin/login');
    }
    Auth::clearLoginFailures($remoteIp, $email);
    redirect('/admin/properties');
}
if ($path === '/admin/logout' && $method === 'POST') {
    verify_csrf(); Auth::logout(); redirect('/admin/login');
}

if (str_starts_with($path, '/admin/')) {
    $staff = Auth::requireStaff();
    if ($method === 'GET' && ($path === '/admin' || $path === '/admin/properties')) {
        $items = $properties->search(['status' => (string)($_GET['status'] ?? '')], false, 100, 0);
        render('admin/properties', ['items' => $items, 'staff' => $staff]); exit;
    }
    if ($path === '/admin/enquiries' && $method === 'GET') {
        $items = $db->query('SELECT e.*, p.title AS property_title FROM enquiries e LEFT JOIN properties p ON p.id = e.property_id ORDER BY e.created_at DESC LIMIT 100')->fetchAll();
        render('admin/enquiries', ['items' => $items, 'staff' => $staff]); exit;
    }
    if ($path === '/admin/properties/new' && $method === 'GET') {
        render('admin/property-form', ['property' => [], 'errors' => [], 'staff' => $staff]); exit;
    }
    if ($path === '/admin/properties' && $method === 'POST') {
        verify_csrf(); [$data, $errors] = propertyFormData($_POST);
        if ($errors) { render('admin/property-form', ['property' => $_POST, 'errors' => $errors, 'staff' => $staff]); exit; }
        $properties->save($data, $staff['id']); flash('success', 'Property created.'); redirect('/admin/properties');
    }
    if (preg_match('#^/admin/properties/(\d+)/edit$#', $path, $match) && $method === 'GET') {
        $property = $properties->findById((int)$match[1]);
        if (!$property) { http_response_code(404); render('not-found'); exit; }
        render('admin/property-form', ['property' => $property, 'errors' => [], 'staff' => $staff]); exit;
    }
    if (preg_match('#^/admin/properties/(\d+)/edit$#', $path, $match) && $method === 'POST') {
        verify_csrf(); [$data, $errors] = propertyFormData($_POST);
        if ($errors) { render('admin/property-form', ['property' => array_merge($_POST,['id'=>(int)$match[1]]), 'errors' => $errors, 'staff' => $staff]); exit; }
        $properties->save($data, $staff['id'], (int)$match[1]); flash('success', 'Property updated.'); redirect('/admin/properties');
    }
}

http_response_code(404);
render('not-found');
