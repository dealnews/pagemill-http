<?php

/**
 * Test endpoint for redirects
 *
 * Query params:
 * - to: URL to redirect to (required)
 * - status: Redirect status code (default: 302)
 */

use PageMill\HTTP\Response;

$response = Response::init();

$to = $_GET['to'] ?? null;
$status = (int)($_GET['status'] ?? 302);

if ($to === null) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Missing "to" parameter']);
    exit;
}

// Perform redirect (will terminate)
$response->redirect($to, $status);
