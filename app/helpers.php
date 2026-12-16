<?php
declare(strict_types=1);

function app_env(string $name, ?string $default = null): ?string
{
    $value = getenv($name);
    if ($value === false || $value === '') {
        $value = $_SERVER[$name] ?? $_ENV[$name] ?? $default;
    }
    return is_string($value) ? $value : $default;
}

function load_local_environment(string $path): void
{
    if (!is_file($path)) return;
    $values = parse_ini_file($path, false, INI_SCANNER_RAW);
    if (!is_array($values)) return;
    $allowed = ['APP_ENV', 'APP_SECRET', 'DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USER', 'DB_PASSWORD'];
    foreach ($allowed as $name) {
        if (getenv($name) !== false || !isset($values[$name]) || !is_string($values[$name])) continue;
        putenv($name . '=' . $values[$name]);
        $_ENV[$name] = $values[$name];
        $_SERVER[$name] = $values[$name];
    }
}

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . $path, true, 303);
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $provided = $_POST['_csrf'] ?? '';
    if (!is_string($provided) || !hash_equals(csrf_token(), $provided)) {
        http_response_code(419);
        exit('Your session expired. Reload the page and try again.');
    }
}

function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['_flash'][$key] = $message;
        return null;
    }
    $value = $_SESSION['_flash'][$key] ?? null;
    unset($_SESSION['_flash'][$key]);
    return is_string($value) ? $value : null;
}

function slugify(string $value): string
{
    $value = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value) ?: $value;
    $value = strtolower(trim($value));
    $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?? '';
    return trim($value, '-') ?: 'property';
}

function property_price(array $property): string
{
    if (!empty($property['price_on_call'])) return 'Price on request';
    if ($property['price'] === null || $property['price'] === '') return 'Contact for price';
    $multipliers = ['none' => 1, 'thousand' => 1000, 'million' => 1000000, 'billion' => 1000000000];
    $amount = (float)$property['price'] * ($multipliers[$property['price_unit'] ?? 'none'] ?? 1);
    $before = trim((string)($property['before_price_label'] ?? ''));
    $after = trim((string)($property['after_price_label'] ?? ''));
    $period = trim((string)($property['price_period'] ?? ''));
    $periodLabels = ['month'=>'per month','week'=>'per week','day'=>'per day','year'=>'per year'];
    $after = $after ?: ($periodLabels[$period] ?? '');
    return trim($before . ' ' . ($property['currency'] ?? 'GHS') . ' ' . number_format($amount, 0) . ' ' . $after);
}

function property_transaction_label(string $type): string
{
    return match ($type) {
        'sale' => 'Sale',
        'rent' => 'Rent',
        'lease' => 'Leasing',
        'short_term_rental' => 'Short Term Rental',
        default => ucwords(str_replace('_', ' ', $type)),
    };
}
