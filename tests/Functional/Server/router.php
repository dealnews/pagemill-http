<?php

/**
 * Test router for functional tests
 *
 * Routes requests to test endpoints in the endpoints/ directory.
 */

require_once __DIR__ . '/../../../vendor/autoload.php';

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Map paths to endpoint files
$routes = [
    '/status'       => 'status.php',
    '/redirect'     => 'redirect.php',
    '/headers'      => 'headers.php',
    '/cors'         => 'cors.php',
    '/cache'        => 'cache.php',
    '/error'        => 'error.php',
    '/content-type' => 'content-type.php',
];

// Find matching route
$endpoint_file = null;
foreach ($routes as $route_path => $file) {
    if ($path === $route_path) {
        $endpoint_file = __DIR__ . '/endpoints/' . $file;
        break;
    }
}

// Load endpoint or return 404
if ($endpoint_file && file_exists($endpoint_file)) {
    require $endpoint_file;
} else {
    http_response_code(404);
    header('Content-Type: application/json');
    echo json_encode([
        'error' => 'Not Found',
        'path'  => $path,
    ]);
}
