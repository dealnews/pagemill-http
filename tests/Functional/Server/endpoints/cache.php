<?php

/**
 * Test endpoint for cache headers
 *
 * Query params:
 * - ttl: Cache TTL in seconds (default: 3600)
 * - last_modified: Last modified timestamp (optional)
 */

use PageMill\HTTP\Response;

$response = Response::init();

$ttl = (int)($_GET['ttl'] ?? 3600);
$last_modified = $_GET['last_modified'] ?? null;

// Set cache headers
$response->cache($ttl, $last_modified);

// Return JSON
header('Content-Type: application/json');
echo json_encode([
    'ttl' => $ttl,
    'last_modified' => $last_modified,
    'time' => time(),
]);
