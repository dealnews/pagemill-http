<?php

/**
 * Test endpoint for CORS
 *
 * Query params:
 * - allowed: Comma-separated list of allowed origins (default: "example.com")
 */

use PageMill\HTTP\Response;
use PageMill\HTTP\Request;

$response = Response::init();
$request = Request::init();

$allowed = $_GET['allowed'] ?? 'example.com';
$allowed_hosts = array_map('trim', explode(',', $allowed));

// Apply CORS
$cors_allowed = $response->accessControl($allowed_hosts);

// Return JSON
header('Content-Type: application/json');
echo json_encode([
    'cors_allowed' => $cors_allowed,
    'origin' => $request->header('Origin'),
    'allowed_hosts' => $allowed_hosts,
]);
