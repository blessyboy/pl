<?php
declare(strict_types=1);

$staticPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && str_starts_with($staticPath, '/assets/')) {
    $assetsRoot = realpath(__DIR__ . DIRECTORY_SEPARATOR . 'assets');
    $relativeAsset = rawurldecode(substr($staticPath, strlen('/assets/')));
    $assetPath = $assetsRoot !== false && !str_contains($relativeAsset, "\0")
        ? realpath($assetsRoot . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relativeAsset))
        : false;
    $allowedAssetTypes = [
        'css' => 'text/css; charset=utf-8',
        'js' => 'text/javascript; charset=utf-8',
        'svg' => 'image/svg+xml',
        'webp' => 'image/webp',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'ico' => 'image/x-icon',
        'woff2' => 'font/woff2',
    ];
    $extension = strtolower(pathinfo($relativeAsset, PATHINFO_EXTENSION));
    if ($assetsRoot === false || $assetPath === false || !is_file($assetPath)
        || !str_starts_with($assetPath, $assetsRoot . DIRECTORY_SEPARATOR)
        || !isset($allowedAssetTypes[$extension])) {
        http_response_code(404);
        exit;
    }
    header('Content-Type: ' . $allowedAssetTypes[$extension]);
    header('Content-Length: ' . (string)filesize($assetPath));
    header('Cache-Control: no-cache, must-revalidate');
    header('X-Content-Type-Options: nosniff');
    readfile($assetPath);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';

$db = Database::connection();
$properties = new PropertyRepository($db);
$media = new MediaRepository($db);
$navigation = new NavigationRepository($db);
$propertyAudit = new PropertyAuditRepository($db);
$activityLogs = new ActivityLogRepository($db);
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = rtrim($path, '/') ?: '/';

function render(string $template, array $data = []): void
{
    global $navigation, $activityLogs, $method;
    if (($method ?? 'GET') === 'GET') $activityLogs->recordPageView($template);
    if (!str_starts_with($template, 'admin/')) {
        $data['publicMenu'] ??= $navigation->publicMenu(Auth::user(), 'header');
        $data['footerMenu'] ??= $navigation->publicMenu(Auth::user(), 'footer');
    }
    extract($data, EXTR_SKIP);
    require APP_ROOT . '/views/' . $template . '.php';
}

function formString(array $input, string $key, int $limit = 5000, string $default = ''): string
{
    $value = $input[$key] ?? $default;
    return is_string($value) ? mb_substr(trim($value), 0, $limit) : $default;
}

function propertyFormData(array $input): array
{
    $allowedTypes = ['Apartment','Bar','Cafe','Car Wash','Casino','Container','Farm','Guest House','House','Land','Office','Shop','Villa','Other'];
    $allowedTransactions = ['sale','rent','lease','short_term_rental'];
    $allowedSources = ['agent','landlord','property_library'];
    $allowedStatus = ['draft','pending_review','rejected','published','archived'];
    $priceUnit = $input['price_unit'] ?? 'none';
    if (!in_array($priceUnit, ['none','thousand','million','billion'], true)) $priceUnit = 'none';
    $title = formString($input, 'title', 180);
    $description = formString($input, 'description', 50000);
    $type = formString($input, 'property_type', 80);
    $transaction = formString($input, 'transaction_type', 30);
    $source = formString($input, 'listing_source', 30, 'property_library');
    $status = formString($input, 'publication_status', 20, 'draft');
    $rejectionReason = formString($input, 'rejection_reason', 5000);
    $price = formString($input, 'price', 32);
    $errors = [];
    if ($title === '' || mb_strlen($title) > 180) $errors[] = 'Enter a title of 1 to 180 characters.';
    if ($description === '') $errors[] = 'Enter a description.';
    if (!in_array($type, $allowedTypes, true)) $errors[] = 'Select a valid property type.';
    if (!in_array($transaction, $allowedTransactions, true)) $errors[] = 'Select a valid listing purpose.';
    if (!in_array($source, $allowedSources, true)) $errors[] = 'Select a valid listing source.';
    if (!in_array($status, $allowedStatus, true)) $errors[] = 'Select a valid publication status.';
    if ($status === 'rejected' && $rejectionReason === '') $errors[] = 'Add a reason when rejecting a property.';
    if ($price !== '' && (!is_numeric($price) || (float)$price < 0)) $errors[] = 'Price must be a positive number.';
    $numericFields = ['size_sqft','land_area_sqft','rooms','bedrooms','bathrooms','garages','garage_size_sqft','year_built'];
    foreach ($numericFields as $key) {
        $v = formString($input, $key, 20);
        if ($v !== '' && (!is_numeric($v) || (float)$v < 0)) $errors[] = 'Area, room and year values must be positive numbers.';
        if (in_array($key, ['rooms','bedrooms','bathrooms','garages','year_built'], true) && $v !== '' && filter_var($v, FILTER_VALIDATE_INT) === false) $errors[] = 'Room counts and year built must be whole numbers.';
        $input[$key] = $v;
    }
    if (($input['year_built'] ?? '') !== '' && ((int)$input['year_built'] < 1800 || (int)$input['year_built'] > (int)date('Y') + 5)) $errors[] = 'Enter a valid year built.';
    $details = [];
    $labels = is_array($input['detail_title'] ?? null) ? $input['detail_title'] : [];
    $values = is_array($input['detail_value'] ?? null) ? $input['detail_value'] : [];
    if (count($labels) > 50) $errors[] = 'Add no more than 50 additional detail rows.';
    foreach (array_slice($labels, 0, 50, true) as $i => $label) {
        $value = is_string($values[$i] ?? null) ? trim($values[$i]) : '';
        $label = is_string($label) ? trim($label) : '';
        if ($label !== '' && $value !== '') $details[] = ['title' => mb_substr($label, 0, 100), 'value' => mb_substr($value, 0, 250)];
    }
    $featureInput = formString($input, 'features', 5000);
    $features = array_values(array_unique(array_filter(array_map(static fn($v) => mb_substr(trim($v), 0, 100), explode(',', $featureInput)), static fn($v) => $v !== '')));
    $pricePeriod = formString($input, 'price_period', 30);
    if (!in_array($pricePeriod, ['', 'month', 'week', 'day', 'year'], true)) $pricePeriod = '';
    return [[
        'title' => $title, 'description' => $description, 'transaction_type' => $transaction,
        'property_type' => $type, 'listing_source' => $source, 'publication_status' => $status,
        'rejection_reason' => $status === 'rejected' ? $rejectionReason : '',
        'price' => $price, 'currency' => 'GHS',
        'price_unit' => $priceUnit,
        'price_period' => $pricePeriod,
        'before_price_label' => formString($input, 'before_price_label', 80),
        'after_price_label' => formString($input, 'after_price_label', 80),
        'price_on_call' => isset($input['price_on_call']) ? 1 : 0,
        'province' => formString($input, 'province', 100), 'city' => formString($input, 'city', 100),
        'neighborhood' => formString($input, 'neighborhood', 120), 'country' => formString($input, 'country', 100, 'Ghana'),
        'size_sqft' => $input['size_sqft'], 'land_area_sqft' => $input['land_area_sqft'], 'garage_size_sqft' => $input['garage_size_sqft'],
        'rooms' => $input['rooms'], 'bedrooms' => $input['bedrooms'], 'bathrooms' => $input['bathrooms'],
        'garages' => $input['garages'], 'year_built' => $input['year_built'], 'property_id' => formString($input, 'property_id', 80),
        'additional_details' => $details, 'features' => array_slice($features, 0, 50),
        'featured' => isset($input['featured']) ? 1 : 0,
    ], $errors];
}

if ($path === '/activity/interaction' && $method === 'POST') {
    header('Cache-Control: no-store');
    $providedToken = is_string($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null) ? $_SERVER['HTTP_X_CSRF_TOKEN'] : '';
    if ($providedToken === '' || !hash_equals(csrf_token(), $providedToken)) { http_response_code(419); exit; }
    $rawEvent = file_get_contents('php://input', false, null, 0, 2049);
    if (!is_string($rawEvent) || strlen($rawEvent) > 2048) { http_response_code(413); exit; }
    $payload = json_decode($rawEvent, true);
    $allowedEvents = ['ui.click', 'form.focus', 'form.change', 'form.submit', 'form.reset'];
    if (!is_array($payload) || !in_array($payload['event'] ?? '', $allowedEvents, true)) { http_response_code(400); exit; }
    $minute = intdiv(time(), 60);
    if (($_SESSION['activity_rate_minute'] ?? null) !== $minute) { $_SESSION['activity_rate_minute'] = $minute; $_SESSION['activity_rate_count'] = 0; }
    $_SESSION['activity_rate_count'] = (int)($_SESSION['activity_rate_count'] ?? 0) + 1;
    if ($_SESSION['activity_rate_count'] > 300) { http_response_code(202); exit; }
    $details = [];
    foreach (['target', 'form', 'field', 'field_type', 'destination'] as $key) {
        $value = $payload[$key] ?? null;
        if (is_string($value)) $details[$key] = mb_substr($value, 0, 255);
    }
    $sourcePath = is_string($payload['source_path'] ?? null) ? $payload['source_path'] : '/';
    $event = (string)$payload['event'];
    $activityLogs->record('frontend', $event, match ($event) {
        'ui.click' => 'Clicked an interface control',
        'form.focus' => 'Focused a form control',
        'form.change' => 'Changed a form control',
        'form.submit' => 'Submitted a form',
        'form.reset' => 'Reset a form',
        default => 'Interacted with the website',
    }, null, null, $details, $sourcePath);
    http_response_code(204); exit;
}

if ($path === '/' && $method === 'GET') {
    $transactionType = formString($_GET, 'transaction_type', 30);
    if (!in_array($transactionType, ['', 'sale', 'rent', 'lease', 'short_term_rental'], true)) $transactionType = '';
    $propertyType = formString($_GET, 'property_type', 80);
    if (!in_array($propertyType, ['', 'Apartment', 'Bar', 'Cafe', 'Car Wash', 'Casino', 'Container', 'Farm', 'Guest House', 'House', 'Land', 'Office', 'Shop', 'Villa', 'Other'], true)) $propertyType = '';
    $minPrice = formString($_GET, 'min_price', 32);
    $maxPrice = formString($_GET, 'max_price', 32);
    if ($minPrice !== '' && !preg_match('/^\d{1,13}(?:\.\d{1,2})?$/', $minPrice)) $minPrice = '';
    if ($maxPrice !== '' && !preg_match('/^\d{1,13}(?:\.\d{1,2})?$/', $maxPrice)) $maxPrice = '';
    $filters = [
        'q' => formString($_GET, 'q', 120), 'location' => formString($_GET, 'location', 100),
        'transaction_type' => $transactionType, 'property_type' => $propertyType,
        'min_price' => $minPrice, 'max_price' => $maxPrice,
    ];
    $totalCount = $properties->countMatching($filters, true);
    $totalPages = max(1, (int)ceil($totalCount / 12));
    $requestedPage = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
    $page = min($totalPages, max(1, $requestedPage === false ? 1 : $requestedPage));
    $items = $properties->search($filters, true, 12, ($page - 1) * 12);
    $queryParams = array_filter($filters, static fn($value) => $value !== '');
    [$catalogTitle, $catalogHeadline, $catalogIntro] = match ($transactionType) {
        'sale' => ['Properties for sale in Ghana', 'Find property for sale', 'Browse homes, land, and commercial property for sale across Ghana.'],
        'rent' => ['Properties for rent in Ghana', 'Find a property to rent', 'Browse homes and commercial property available to rent across Ghana.'],
        'lease' => ['Properties to lease in Ghana', 'Find a property to lease', 'Browse property available for lease across Ghana.'],
        'short_term_rental' => ['Short stays in Ghana', 'Find a short stay', 'Browse property available for short-term stays across Ghana.'],
        default => ['Find a property in Ghana', 'Find a place to call home', 'Browse properties for sale and rent across Ghana.'],
    };
    render('catalog', ['items' => $items, 'filters' => $filters, 'page' => $page, 'totalPages' => $totalPages, 'totalCount' => $totalCount, 'queryParams' => $queryParams, 'catalogTitle' => $catalogTitle, 'catalogHeadline' => $catalogHeadline, 'catalogIntro' => $catalogIntro]);
    exit;
}

if (preg_match('#^/media/(\d+)$#', $path, $match) && $method === 'GET') {
    $mediaItem = $media->findForDelivery((int)$match[1]);
    if (!$mediaItem) { http_response_code(404); exit; }
    if ($mediaItem['publication_status'] !== 'published' || $mediaItem['media_type'] === 'attachment') Auth::requireStaff();
    $media->deliver($mediaItem);
}

if (preg_match('#^/property/([a-z0-9-]+)$#', $path, $match) && $method === 'GET') {
    $property = $properties->findBySlug($match[1]);
    if (!$property) { http_response_code(404); render('not-found'); exit; }
    $documents = $media->documentsForProperty((int)$property['id']);
    $floorPlans = array_values(array_filter($documents, static fn($item) => $item['media_type'] === 'floor_plan'));
    render('property', ['property' => $property, 'images' => $media->forProperty((int)$property['id']), 'floorPlans' => $floorPlans]);
    exit;
}

if ($path === '/enquiry' && $method === 'POST') {
    verify_csrf();
    $propertyId = filter_input(INPUT_POST, 'property_id', FILTER_VALIDATE_INT) ?: null;
    if ($propertyId !== null) {
        $relatedProperty = $properties->findById($propertyId);
        if (!$relatedProperty || $relatedProperty['publication_status'] !== 'published') {
            http_response_code(404);
            render('not-found');
            exit;
        }
    }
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
    if ($path === '/admin/menus' && $method === 'GET') {
        $menuItems = $navigation->all();
        $editingMenu = isset($_GET['edit']) ? $navigation->find((int)$_GET['edit']) : null;
        $menuErrors = [];
        render('admin/menus', ['items'=>$menuItems, 'editingMenu'=>$editingMenu, 'errors'=>$menuErrors, 'staff'=>$staff]); exit;
    }
    if ($path === '/admin/menus/save' && $method === 'POST') {
        verify_csrf();
        $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
        try {
            $savedId = $navigation->save($_POST, $id === false || $id < 1 ? null : $id, $staff['id']);
            flash('success', 'Menu item saved. Published changes are live on the website.'); redirect('/admin/menus?edit=' . $savedId);
        } catch (Throwable $error) {
            $errors = $error instanceof InvalidArgumentException ? [$error->getMessage()] : ['The menu item could not be saved. Check that its slug is unique.'];
            if (!$error instanceof InvalidArgumentException) error_log('Menu save failed: ' . $error->getMessage());
            render('admin/menus', ['items'=>$navigation->all(), 'editingMenu'=>array_merge($_POST, ['id'=>$id ?: null]), 'errors'=>$errors, 'staff'=>$staff]); exit;
        }
    }
    if ($path === '/admin/menus/reorder' && $method === 'POST') {
        verify_csrf();
        try { $navigation->reorder(is_array($_POST['item_ids'] ?? null) ? $_POST['item_ids'] : []); flash('success', 'Menu order saved.'); }
        catch (Throwable $error) { flash('error', $error instanceof InvalidArgumentException ? $error->getMessage() : 'Menu order could not be saved.'); }
        redirect('/admin/menus');
    }
    if ($path === '/admin/menus/delete' && $method === 'POST') {
        verify_csrf();
        if ($staff['role'] !== 'admin') { http_response_code(403); exit('Administrator permission required.'); }
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if ($id !== false && $id !== null) $navigation->delete((int)$id);
        flash('success', 'Menu item and its nested items deleted.'); redirect('/admin/menus');
    }
    if ($path === '/admin/activity-logs' && $method === 'GET') {
        if ($staff['role'] !== 'admin') { http_response_code(403); exit('Administrator permission required.'); }
        $perPage = 25;
        $totalCount = $activityLogs->countAll();
        $totalPages = max(1, (int)ceil($totalCount / $perPage));
        $requestedPage = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
        $page = min($totalPages, max(1, $requestedPage === false ? 1 : $requestedPage));
        render('admin/activity-logs', ['items' => $activityLogs->recent($perPage, ($page - 1) * $perPage), 'totalCount' => $totalCount, 'page' => $page, 'totalPages' => $totalPages, 'logsAvailable' => $activityLogs->isAvailable(), 'staff' => $staff]); exit;
    }
    if ($path === '/admin/users' && $method === 'GET') {
        if ($staff['role'] !== 'admin') { http_response_code(403); exit('Administrator permission required.'); }
        $staffUsers = new StaffUserRepository($db);
        $editingUser = null;
        if (isset($_GET['edit'])) {
            $editId = filter_var($_GET['edit'], FILTER_VALIDATE_INT);
            if ($editId !== false && $editId !== null && $editId > 0) $editingUser = $staffUsers->find((int)$editId);
            if (!$editingUser) flash('error', 'That staff account could not be found.');
        }
        render('admin/users', ['users' => $staffUsers->all(), 'staff' => $staff, 'assignableRoles' => StaffUserRepository::assignableRoles($staff), 'createValues' => [], 'namesSchemaReady' => $staffUsers->hasNameFields(), 'lastLoginSchemaReady' => $staffUsers->hasLastLoginField(), 'editingUser' => $editingUser]); exit;
    }
    if ($path === '/admin/users/create' && $method === 'POST') {
        verify_csrf();
        if ($staff['role'] !== 'admin') { http_response_code(403); exit('Administrator permission required.'); }
        try {
            (new StaffUserRepository($db))->create(formString($_POST, 'first_name', 200), formString($_POST, 'last_name', 200), formString($_POST, 'email', 254), is_string($_POST['password'] ?? null) ? $_POST['password'] : '', formString($_POST, 'role', 20), $staff);
            flash('success', 'Staff account created. Share the initial password with the user securely.');
            redirect('/admin/users');
        } catch (Throwable $error) {
            $errors = [$error instanceof InvalidArgumentException ? $error->getMessage() : 'The account could not be created.'];
            if (!$error instanceof InvalidArgumentException) error_log('Staff account creation failed due to an internal error.');
            render('admin/users', [
                'users' => (new StaffUserRepository($db))->all(),
                'staff' => $staff,
                'assignableRoles' => StaffUserRepository::assignableRoles($staff),
                'namesSchemaReady' => (new StaffUserRepository($db))->hasNameFields(),
                'lastLoginSchemaReady' => (new StaffUserRepository($db))->hasLastLoginField(),
                'createValues' => ['first_name' => formString($_POST, 'first_name', 200), 'last_name' => formString($_POST, 'last_name', 200), 'email' => formString($_POST, 'email', 254), 'role' => formString($_POST, 'role', 20)],
                'createErrors' => $errors,
            ]); exit;
        }
    }
    if ($path === '/admin/users/profile' && $method === 'POST') {
        verify_csrf();
        if ($staff['role'] !== 'admin') { http_response_code(403); exit('Administrator permission required.'); }
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $repository = new StaffUserRepository($db);
        try {
            if ($id === false || $id === null) throw new InvalidArgumentException('Choose a valid account.');
            $repository->updateProfile((int)$id, formString($_POST, 'first_name', 200), formString($_POST, 'last_name', 200), formString($_POST, 'email', 254));
            flash('success', 'Staff account details updated.');
            redirect('/admin/users');
        } catch (Throwable $error) {
            $errors = [$error instanceof InvalidArgumentException ? $error->getMessage() : 'The staff account details could not be updated.'];
            if (!$error instanceof InvalidArgumentException) error_log('Staff profile update failed due to an internal error.');
            render('admin/users', [
                'users' => $repository->all(),
                'staff' => $staff,
                'assignableRoles' => StaffUserRepository::assignableRoles($staff),
                'namesSchemaReady' => $repository->hasNameFields(),
                'lastLoginSchemaReady' => $repository->hasLastLoginField(),
                'editingUser' => ['id' => $id ?: null],
                'createValues' => ['first_name' => formString($_POST, 'first_name', 200), 'last_name' => formString($_POST, 'last_name', 200), 'email' => formString($_POST, 'email', 254)],
                'createErrors' => $errors,
            ]); exit;
        }
    }
    if ($path === '/admin/users/access' && $method === 'POST') {
        verify_csrf();
        if ($staff['role'] !== 'admin') { http_response_code(403); exit('Administrator permission required.'); }
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $active = ($_POST['is_active'] ?? '') === '1';
        try {
            if ($id === false || $id === null) throw new InvalidArgumentException('Choose a valid account.');
            (new StaffUserRepository($db))->updateAccess((int)$id, formString($_POST, 'role', 20), $active, (int)$staff['id']);
            flash('success', 'Account access updated.');
        } catch (Throwable $error) {
            flash('error', $error instanceof InvalidArgumentException ? $error->getMessage() : 'Account access could not be updated.');
            if (!$error instanceof InvalidArgumentException) error_log('Staff account access update failed: ' . $error->getMessage());
        }
        redirect('/admin/users');
    }
    if ($path === '/admin/properties/preview' && $method === 'POST') {
        verify_csrf();
        [$previewProperty, $errors] = propertyFormData($_POST);
        if ($errors) {
            render('admin/property-preview', ['property' => $previewProperty, 'images' => [], 'floorPlans' => [], 'errors' => $errors, 'staff' => $staff]); exit;
        }
        $propertyId = filter_var($_POST['property_id'] ?? null, FILTER_VALIDATE_INT);
        $images = [];
        $floorPlans = [];
        if ($propertyId !== false && $propertyId !== null && $propertyId > 0) {
            $existing = $properties->findById($propertyId);
            if ($existing) {
                $previewProperty['id'] = $propertyId;
                $images = $media->forProperty($propertyId);
                $floorPlans = array_values(array_filter($media->documentsForProperty($propertyId), static fn($item) => $item['media_type'] === 'floor_plan'));
            }
        }
        render('admin/property-preview', ['property' => $previewProperty, 'images' => $images, 'floorPlans' => $floorPlans, 'errors' => [], 'staff' => $staff]); exit;
    }
    if ($method === 'GET' && ($path === '/admin' || $path === '/admin/properties')) {
        $statusFilter = formString($_GET, 'status', 30);
        if (!in_array($statusFilter, ['', 'draft', 'pending_review', 'rejected', 'published', 'archived'], true)) $statusFilter = '';
        $searchQuery = formString($_GET, 'q', 120);
        $filters = ['status' => $statusFilter, 'q' => $searchQuery];
        $totalCount = $properties->countMatching($filters, false);
        $perPage = 25;
        $totalPages = max(1, (int)ceil($totalCount / $perPage));
        $requestedPage = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
        $page = min($totalPages, max(1, $requestedPage === false ? 1 : $requestedPage));
        $items = $properties->search($filters, false, $perPage, ($page - 1) * $perPage);
        render('admin/properties', ['items' => $items, 'statusFilter' => $statusFilter, 'searchQuery' => $searchQuery, 'totalCount' => $totalCount, 'page' => $page, 'totalPages' => $totalPages, 'staff' => $staff]); exit;
    }
    if ($path === '/admin/media' && $method === 'GET') {
        $filters = ['type' => formString($_GET, 'type', 20), 'date' => formString($_GET, 'date', 7), 'q' => formString($_GET, 'q', 120)];
        if (!in_array($filters['type'], ['', 'images', 'documents', 'pdfs'], true)) $filters['type'] = '';
        $perPage = 30;
        $totalCount = $media->countLibraryImages($filters);
        $totalPages = max(1, (int)ceil($totalCount / $perPage));
        $requestedPage = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
        $page = min($totalPages, max(1, $requestedPage === false ? 1 : $requestedPage));
        render('admin/media', ['items' => $media->library($perPage, ($page - 1) * $perPage, $filters), 'totalCount' => $totalCount, 'page' => $page, 'totalPages' => $totalPages, 'filters' => $filters, 'months' => $media->libraryDates(), 'staff' => $staff]); exit;
    }
    if (preg_match('#^/admin/media/(\\d+)$#', $path, $match) && $method === 'GET') {
        header('Content-Type: application/json; charset=utf-8');
        $item = $media->findLibraryItem((int)$match[1]);
        if (!$item) { http_response_code(404); echo json_encode(['error' => 'Media not found.']); exit; }
        echo json_encode(['item' => $item, 'url' => '/media/' . (int)$item['id']], JSON_THROW_ON_ERROR); exit;
    }
    if (preg_match('#^/admin/media/(\\d+)/details$#', $path, $match) && $method === 'POST') {
        verify_csrf();
        $id = (int)$match[1]; $alt = formString($_POST, 'alt_text', 255);
        if (!$media->updateLibraryAltText($id, $alt)) { http_response_code(422); echo 'Unable to update this media description.'; exit; }
        flash('success', 'Media details updated.'); redirect('/admin/media');
    }
    if (preg_match('#^/admin/media/(\\d+)/delete$#', $path, $match) && $method === 'POST') {
        verify_csrf();
        $item = $media->findLibraryItem((int)$match[1]);
        if (!$item || !$media->remove((int)$match[1], $item['property_id'] === null ? null : (int)$item['property_id'])) { http_response_code(404); render('not-found'); exit; }
        $property = $item['property_id'] === null ? null : $properties->findById((int)$item['property_id']);
        if ($property) $propertyAudit->record((int)$property['id'], $property['title'], $staff['id'], $staff['email'], 'updated', 'Removed a media file from the library', ['media']);
        flash('success', 'Media file deleted.'); redirect('/admin/media');
    }
    if ($path === '/admin/media/bulk-delete' && $method === 'POST') {
        verify_csrf();
        $ids = is_array($_POST['media_ids'] ?? null) ? array_slice(array_unique(array_map('intval', $_POST['media_ids'])), 0, 100) : [];
        $deleted = 0;
        foreach ($ids as $id) { $item = $media->findLibraryItem($id); if ($item && $media->remove($id, $item['property_id'] === null ? null : (int)$item['property_id'])) $deleted++; }
        flash('success', $deleted . ' media file' . ($deleted === 1 ? '' : 's') . ' deleted.'); redirect('/admin/media');
    }
    if ($path === '/admin/media/upload' && $method === 'GET') {
        render('admin/media-upload', ['altText' => '', 'errors' => [], 'staff' => $staff]); exit;
    }
    if ($path === '/admin/media/upload' && $method === 'POST') {
        verify_csrf();
        $propertyValue = formString($_POST, 'property_id', 20);
        $selectedPropertyId = $propertyValue === '' ? null : filter_var($propertyValue, FILTER_VALIDATE_INT);
        if ($selectedPropertyId === false || $selectedPropertyId === 0) $selectedPropertyId = -1;
        $property = $selectedPropertyId ? $properties->findById($selectedPropertyId) : null;
        $errors = [];
        if ($selectedPropertyId !== null && !$property) $errors[] = 'The selected property could not be found.';
        [$uploads, $uploadErrors] = $media->prepareUploads($_FILES);
        $errors = array_merge($errors, $uploadErrors);
        if (!$uploads && !$uploadErrors) $errors[] = 'Choose at least one image to upload.';
        $altText = formString($_POST, 'alt_text', 255);
        $viewData = ['altText' => $altText, 'errors' => $errors, 'staff' => $staff];
        if ($errors) { render('admin/media-upload', $viewData); exit; }

        $storedKeys = [];
        try {
            $db->beginTransaction();
            $storedKeys = $media->saveUploads($property ? (int)$property['id'] : null, $uploads, $altText, null);
            $statusChanged = $property !== null && $staff['role'] !== 'admin' && $property['publication_status'] === 'published';
            if ($statusChanged) {
                $statusUpdate = $db->prepare("UPDATE properties SET publication_status = 'pending_review', published_at = NULL WHERE id = :id AND publication_status = 'published'");
                $statusUpdate->execute(['id' => (int)$property['id']]);
                if ($statusUpdate->rowCount() !== 1) throw new RuntimeException('The listing status changed while images were uploading.');
            }
            $count = count($storedKeys);
            $summary = $statusChanged
                ? 'Uploaded ' . $count . ' image' . ($count === 1 ? '' : 's') . ' and sent listing for review'
                : 'Uploaded ' . $count . ' image' . ($count === 1 ? '' : 's');
            if ($property) $propertyAudit->record((int)$property['id'], $property['title'], $staff['id'], $staff['email'], $statusChanged ? 'status_changed' : 'updated', $summary, $statusChanged ? ['media', 'publication_status'] : ['media'], $statusChanged ? 'published' : null, $statusChanged ? 'pending_review' : null);
            $db->commit();
        } catch (Throwable $error) {
            if ($db->inTransaction()) $db->rollBack();
            $media->deleteStoredFiles($storedKeys);
            error_log('Media upload failed: ' . $error->getMessage());
            $viewData['errors'][] = 'The images could not be saved. Please try again.';
            render('admin/media-upload', $viewData); exit;
        }
        flash('success', count($storedKeys) . ' image' . (count($storedKeys) === 1 ? '' : 's') . ($property ? ' uploaded to ' . $property['title'] . '.' : ' added to the media library.'));
        redirect('/admin/media');
    }
    if ($path === '/admin/enquiries' && $method === 'GET') {
        $allowedStatuses = ['new', 'in_progress', 'resolved', 'spam'];
        $statusFilter = (string)($_GET['status'] ?? '');
        if (!in_array($statusFilter, $allowedStatuses, true)) $statusFilter = '';
        $sql = 'SELECT e.*, p.title AS property_title FROM enquiries e LEFT JOIN properties p ON p.id = e.property_id';
        if ($statusFilter !== '') $sql .= ' WHERE e.status = :status';
        $sql .= ' ORDER BY e.created_at DESC LIMIT 100';
        $query = $db->prepare($sql);
        if ($statusFilter !== '') $query->bindValue(':status', $statusFilter);
        $query->execute();
        $items = $query->fetchAll();
        render('admin/enquiries', ['items' => $items, 'statusFilter' => $statusFilter, 'staff' => $staff]); exit;
    }
    if (preg_match('#^/admin/enquiries/(\d+)/status$#', $path, $match) && $method === 'POST') {
        verify_csrf();
        $status = formString($_POST, 'status', 30);
        if (!in_array($status, ['new', 'in_progress', 'resolved', 'spam'], true)) {
            flash('error', 'Choose a valid enquiry status.');
        } else {
            $exists = $db->prepare('SELECT 1 FROM enquiries WHERE id = :id LIMIT 1');
            $exists->execute(['id' => (int)$match[1]]);
            if (!$exists->fetchColumn()) {
                flash('error', 'Enquiry was not found.');
            } else {
                $update = $db->prepare('UPDATE enquiries SET status = :status WHERE id = :id');
                $update->execute(['status' => $status, 'id' => (int)$match[1]]);
                flash('success', 'Enquiry status updated.');
            }
        }
        $returnStatus = formString($_POST, 'return_status', 30);
        $suffix = in_array($returnStatus, ['new', 'in_progress', 'resolved', 'spam'], true) ? '?status=' . rawurlencode($returnStatus) : '';
        redirect('/admin/enquiries' . $suffix);
    }
    if ($path === '/admin/properties/new' && $method === 'GET') {
        render('admin/property-form', ['property' => [], 'media' => [], 'documents' => [], 'errors' => [], 'staff' => $staff]); exit;
    }
    if ($path === '/admin/properties' && $method === 'POST') {
        verify_csrf();
        [$data, $errors] = propertyFormData($_POST);
        if ($staff['role'] !== 'admin' && !in_array($data['publication_status'], ['draft', 'pending_review'], true)) {
            $errors[] = 'Editors can save drafts or submit properties for review. An administrator must publish, reject, or archive listings.';
        }
        [$uploads, $uploadErrors] = $media->prepareUploads($_FILES);
        $errors = array_merge($errors, $uploadErrors);
        $primaryValue = formString($_POST, 'primary_media_id', 20);
        $selectedPrimary = $primaryValue === '' ? null : filter_var($primaryValue, FILTER_VALIDATE_INT);
        if ($primaryValue !== '' && $selectedPrimary === false) $errors[] = 'Choose a valid featured image.';
        if ($errors) { render('admin/property-form', ['property' => $_POST, 'media' => [], 'documents' => [], 'errors' => $errors, 'staff' => $staff]); exit; }
        $storedKeys = [];
        try {
            $db->beginTransaction();
            $propertyId = $properties->save($data, $staff['id']);
            $storedKeys = $media->saveUploads($propertyId, $uploads, $data['title'], $selectedPrimary ?: null);
            $propertyAudit->record($propertyId, $data['title'], $staff['id'], $staff['email'], 'created', 'Created property listing', array_keys($data), null, $data['publication_status']);
            $db->commit();
        } catch (Throwable $error) {
            if ($db->inTransaction()) $db->rollBack();
            $media->deleteStoredFiles($storedKeys);
            error_log('Property create failed: ' . $error->getMessage());
            $errors[] = 'The property could not be saved. Please review the details and try again.';
            render('admin/property-form', ['property' => $_POST, 'media' => [], 'documents' => [], 'errors' => $errors, 'staff' => $staff]); exit;
        }
        flash('success', 'Property created.'); redirect('/admin/properties');
    }
    if (preg_match('#^/admin/properties/(\d+)/edit$#', $path, $match) && $method === 'GET') {
        $property = $properties->findById((int)$match[1]);
        if (!$property) { http_response_code(404); render('not-found'); exit; }
        render('admin/property-form', ['property' => $property, 'media' => $media->forProperty((int)$property['id']), 'documents' => $media->documentsForProperty((int)$property['id']), 'auditLog' => $propertyAudit->forProperty((int)$property['id']), 'errors' => [], 'staff' => $staff]); exit;
    }
    if (preg_match('#^/admin/properties/(\d+)/media/(\d+)/delete$#', $path, $match) && $method === 'POST') {
        verify_csrf();
        $propertyId = (int)$match[1];
        $property = $properties->findById($propertyId);
        if (!$property || !$media->remove((int)$match[2], $propertyId)) { http_response_code(404); render('not-found'); exit; }
        $propertyAudit->record($propertyId, $property['title'], $staff['id'], $staff['email'], 'updated', 'Removed a property media file', ['media']);
        flash('success', 'Image removed.');
        redirect('/admin/properties/' . $propertyId . '/edit');
    }
    if (preg_match('#^/admin/properties/(\d+)/edit$#', $path, $match) && $method === 'POST') {
        verify_csrf();
        $propertyId = (int)$match[1];
        $existing = $properties->findById($propertyId);
        if (!$existing) { http_response_code(404); render('not-found'); exit; }
        [$data, $errors] = propertyFormData($_POST);
        if ($staff['role'] !== 'admin') {
            if ($existing['publication_status'] === 'published') {
                $data['publication_status'] = 'pending_review';
                $data['rejection_reason'] = '';
            } elseif (!in_array($data['publication_status'], ['draft', 'pending_review'], true)) {
                $errors[] = 'Editors can save drafts or submit properties for review. An administrator must publish, reject, or archive listings.';
            }
        }
        [$uploads, $uploadErrors] = $media->prepareUploads($_FILES);
        $errors = array_merge($errors, $uploadErrors);
        $primaryValue = formString($_POST, 'primary_media_id', 20);
        $selectedPrimary = $primaryValue === '' ? null : filter_var($primaryValue, FILTER_VALIDATE_INT);
        if ($primaryValue !== '' && $selectedPrimary === false) $errors[] = 'Choose a valid featured image.';
        $formProperty = array_merge($_POST, ['id' => $propertyId]);
        $deleteMediaId = filter_var($_POST['delete_media_id'] ?? null, FILTER_VALIDATE_INT);
        if ($deleteMediaId !== false && $deleteMediaId !== null) {
            if (!$media->remove($deleteMediaId, $propertyId)) { http_response_code(404); render('not-found'); exit; }
            $propertyAudit->record($propertyId, $existing['title'], $staff['id'], $staff['email'], 'updated', 'Removed a property media file', ['media']);
            flash('success', 'Image removed.');
            redirect('/admin/properties/' . $propertyId . '/edit');
        }
        if ($errors) { render('admin/property-form', ['property' => $formProperty, 'media' => $media->forProperty($propertyId), 'documents' => $media->documentsForProperty($propertyId), 'auditLog' => $propertyAudit->forProperty($propertyId), 'errors' => $errors, 'staff' => $staff]); exit; }
        $storedKeys = [];
        try {
            $db->beginTransaction();
            $mediaChanged = $media->updateImageAltText($propertyId, $_POST['media_alt_text'] ?? []);
            $mediaChanged = $media->reorderGallery($propertyId, $_POST['media_order'] ?? []) || $mediaChanged;
            $mediaChanged = count($uploads) > 0 || $mediaChanged;
            $oldFeatured = null;
            foreach ($media->forProperty($propertyId) as $image) {
                if ($image['media_type'] === 'featured') { $oldFeatured = (int)$image['id']; break; }
            }
            if ($selectedPrimary && $selectedPrimary !== $oldFeatured) $mediaChanged = true;
            $changedFields = $propertyAudit->changedFields($existing, $data);
            if ($mediaChanged) $changedFields[] = 'media';
            $properties->save($data, $staff['id'], $propertyId);
            $storedKeys = $media->saveUploads($propertyId, $uploads, $data['title'], $selectedPrimary ?: null);
            if ($changedFields) {
                $statusChanged = $existing['publication_status'] !== $data['publication_status'];
                $action = $statusChanged ? 'status_changed' : 'updated';
                $summary = $statusChanged
                    ? 'Changed status from ' . str_replace('_', ' ', $existing['publication_status']) . ' to ' . str_replace('_', ' ', $data['publication_status'])
                    : ($mediaChanged && count($changedFields) === 1 ? 'Updated property media' : 'Updated property details');
                $propertyAudit->record($propertyId, $data['title'], $staff['id'], $staff['email'], $action, $summary, $changedFields, $statusChanged ? $existing['publication_status'] : null, $statusChanged ? $data['publication_status'] : null);
            }
            $db->commit();
        } catch (Throwable $error) {
            if ($db->inTransaction()) $db->rollBack();
            $media->deleteStoredFiles($storedKeys);
            error_log('Property update failed: ' . $error->getMessage());
            $errors[] = 'The property could not be saved. Please review the details and try again.';
            render('admin/property-form', ['property' => $formProperty, 'media' => $media->forProperty($propertyId), 'documents' => $media->documentsForProperty($propertyId), 'auditLog' => $propertyAudit->forProperty($propertyId), 'errors' => $errors, 'staff' => $staff]); exit;
        }
        flash('success', 'Property updated.'); redirect('/admin/properties');
    }
}

http_response_code(404);
render('not-found');
