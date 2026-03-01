<?php

/**
 * Test endpoint for content-type
 *
 * Query params:
 * - type: Content type to set (default: application/json)
 * - charset: Character set (optional)
 */

use PageMill\HTTP\Response;

$response = Response::init();

$type = $_GET['type'] ?? \PageMill\HTTP\HTTP::CONTENT_TYPE_JSON;
$charset = $_GET['charset'] ?? null;

// Set content type
$response->contentType($type, $charset);

// Return content in requested format
switch ($type) {
    case \PageMill\HTTP\HTTP::CONTENT_TYPE_JSON:
    case 'application/json':
        echo json_encode(['message' => 'JSON response', 'type' => $type]);
        break;
    case \PageMill\HTTP\HTTP::CONTENT_TYPE_HTML:
    case 'text/html':
        echo '<html><body><h1>HTML response</h1></body></html>';
        break;
    case \PageMill\HTTP\HTTP::CONTENT_TYPE_XML:
    case 'text/xml':
    case 'application/xml':
        echo '<?xml version="1.0"?><response><message>XML response</message></response>';
        break;
    default:
        echo 'Response content';
}
