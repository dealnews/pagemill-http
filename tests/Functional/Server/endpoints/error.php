<?php

/**
 * Test endpoint for error documents
 *
 * Query params:
 * - code: Error code to trigger (default: 404)
 */

use PageMill\HTTP\Response;

// Set error document root to templates directory
$error_doc_root = __DIR__ . '/../templates';

$response = new Response($error_doc_root);

$code = (int)($_GET['code'] ?? 404);

// Trigger error with document
$response->error($code);
