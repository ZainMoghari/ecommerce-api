
<?php

// ======================================
// CORS SETTINGS - Flutter Web
// ======================================

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, Accept, X-Requested-With");
header("Access-Control-Max-Age: 86400");
header("Content-Type: application/json; charset=UTF-8");

// Handle browser preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// ======================================
// GET REQUEST PATH
// ======================================

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/';

$basePath = rtrim(
    str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])),
    '/'
);

if ($basePath !== '' && str_starts_with($path, $basePath)) {
    $path = substr($path, strlen($basePath));
}

$path = '/' . trim($path, '/');
$method = $_SERVER['REQUEST_METHOD'];

// ======================================
// API ROUTES
// ======================================

$routes = [

    // Authentication
    'POST /auth/register' => 'auth/register.php',
    'POST /auth/login' => 'auth/login.php',
    'POST /auth/logout' => 'auth/logout.php',

    // Products
    'GET /products' => 'products/index.php',

    // Customer Cart
    'GET /cart' => 'cart/index.php',
    'POST /cart/items' => 'cart/add.php',
    'DELETE /cart' => 'cart/clear.php',

    // Customer Profile
    'GET /me' => 'user/profile.php',
    'PUT /me/address' => 'user/address.php',

    // Customer Orders
    'GET /orders' => 'orders/index.php',
    'POST /orders' => 'orders/create.php',

    // Admin Products
    'GET /admin/products' => 'admin/products.php',
    'POST /admin/products' => 'admin/products.php',
    'PUT /admin/products' => 'admin/products.php',
    'PATCH /admin/products' => 'admin/products.php',
    'DELETE /admin/products' => 'admin/products.php',

    // Admin Orders
    'GET /admin/orders' => 'admin/orders.php',
    'PUT /admin/orders' => 'admin/orders.php',
    'PATCH /admin/orders' => 'admin/orders.php',

    // Admin Dashboard
    'GET /admin/dashboard' => 'admin/dashboard.php',
];

// ======================================
// MATCH NORMAL ROUTES
// ======================================

$route = $method . ' ' . $path;

if (isset($routes[$route])) {
    require __DIR__ . '/' . $routes[$route];
    exit;
}

// ======================================
// CART ITEM ROUTES
// ======================================

if (
    preg_match('#^/cart/items/([0-9]+)$#', $path, $m)
    && in_array($method, ['PUT', 'DELETE'], true)
) {
    $_GET['id'] = $m[1];

    if ($method === 'PUT') {
        require __DIR__ . '/cart/update.php';
    } else {
        require __DIR__ . '/cart/remove.php';
    }

    exit;
}

// ======================================
// CUSTOMER ORDER CANCEL
// ======================================

if (
    preg_match('#^/orders/([0-9]+)/cancel$#', $path, $m)
    && $method === 'POST'
) {
    $_GET['id'] = $m[1];
    require __DIR__ . '/orders/cancel.php';
    exit;
}

// ======================================
// ADMIN PRODUCT ID ROUTES
// ======================================

if (
    preg_match('#^/admin/products/([0-9]+)$#', $path, $m)
    && in_array($method, ['PUT', 'PATCH', 'DELETE'], true)
) {
    $_GET['id'] = $m[1];
    require __DIR__ . '/admin/products.php';
    exit;
}

// ======================================
// ADMIN ORDER STATUS ROUTE
// ======================================

if (
    preg_match('#^/admin/orders/([0-9]+)/status$#', $path, $m)
    && in_array($method, ['PUT', 'PATCH'], true)
) {
    $_GET['id'] = $m[1];
    require __DIR__ . '/admin/orders.php';
    exit;
}

// ======================================
// API CONNECTION TEST
// ======================================

if ($path === '/' && $method === 'GET') {

    require_once __DIR__ . '/config/database.php';

    echo json_encode([
        'success' => true,
        'message' => 'Database connected successfully!'
    ]);

    exit;
}

// ======================================
// NOT FOUND
// ======================================

http_response_code(404);

echo json_encode([
    'success' => false,
    'message' => 'API endpoint not found',
    'path' => $path,
    'method' => $method
]);

