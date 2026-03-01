<?php

/**
 * Test endpoint for custom headers
 *
 * Query params:
 * - action: set, add, remove, replace (default: set)
 * - name: Header name
 * - value: Header value
 * - search: Search string (for replace action)
 */

use PageMill\HTTP\Response\Headers;

$headers = Headers::init();

$action = $_GET['action'] ?? 'set';
$name = $_GET['name'] ?? 'X-Test-Header';
$value = $_GET['value'] ?? 'test-value';
$search = $_GET['search'] ?? null;

// Perform action
switch ($action) {
    case 'set':
        $headers->set($name, $value);
        break;
    case 'add':
        $headers->add($name, $value);
        break;
    case 'remove':
        $headers->remove($name);
        break;
    case 'replace':
        if ($search !== null) {
            $headers->replace($name, $search, $value);
        }
        break;
    case 'remove-all':
        $headers->removeAll();
        break;
}

// Return JSON with headers
header('Content-Type: application/json');
echo json_encode([
    'action' => $action,
    'headers' => $headers->getHeaders(true),
]);
