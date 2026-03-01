<?php

/**
 * Test endpoint for status codes
 *
 * Query params:
 * - code: Status code to send (default: 200)
 */

use PageMill\HTTP\Response;

$response = Response::init();

// Get status from query param
$status = (int)($_GET['code'] ?? 200);

// Set status
$response->status($status);

// Return JSON with status info
header('Content-Type: application/json');
echo json_encode([
    'status' => $status,
    'message' => \PageMill\HTTP\HTTP::$status_codes[$status] ?? 'Unknown',
]);
