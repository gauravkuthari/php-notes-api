<?php
declare(strict_types=1);

require __DIR__ . '/../src/Database.php';
require __DIR__ . '/../src/Router.php';
require __DIR__ . '/../src/NotesController.php';

header('Content-Type: application/json; charset=utf-8');

/**
 * Send a JSON response and stop.
 */
function respond(int $status, array $body): never
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

// Simple API key check. Set API_KEY in your environment (see README).
$apiKey = getenv('API_KEY');
if ($apiKey === false || $apiKey === '') {
    respond(500, ['error' => 'API_KEY is not configured on the server.']);
}
$sent = $_SERVER['HTTP_X_API_KEY'] ?? '';
if (!hash_equals($apiKey, $sent)) {
    respond(401, ['error' => 'Missing or invalid X-API-Key header.']);
}

try {
    $db         = Database::connect(__DIR__ . '/../data/notes.sqlite');
    $controller = new NotesController($db);
    $router     = new Router();

    $router->add('GET',    '/notes',      [$controller, 'index']);
    $router->add('POST',   '/notes',      [$controller, 'create']);
    $router->add('GET',    '/notes/{id}', [$controller, 'show']);
    $router->add('PUT',    '/notes/{id}', [$controller, 'update']);
    $router->add('DELETE', '/notes/{id}', [$controller, 'delete']);

    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $router->dispatch($_SERVER['REQUEST_METHOD'], rtrim($path, '/') ?: '/');
} catch (Throwable $e) {
    // Never leak internals to the client. Log them instead.
    error_log($e->getMessage());
    respond(500, ['error' => 'Server error.']);
}
