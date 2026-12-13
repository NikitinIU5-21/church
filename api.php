<?php
// Точка входа JSON API: api.php?action=state|person|attend
require __DIR__ . '/lib/bootstrap.php';

$method = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET';
$action = isset($_GET['action']) ? (string) $_GET['action'] : '';

try {
    $body = [];
    if ($method === 'POST') {
        $type = isset($_SERVER['CONTENT_TYPE']) ? $_SERVER['CONTENT_TYPE'] : '';
        if (stripos($type, 'application/json') !== 0) {
            json_response(415, ['error' => 'unsupported_media_type', 'message' => 'Неверный формат запроса']);
            exit;
        }
        $body = json_decode((string) file_get_contents('php://input'), true);
        if (!is_array($body)) {
            list($status, $payload) = api_error(api_bad_request());
            json_response($status, $payload);
            exit;
        }
    }
    list($status, $payload) = api_handle(app_db(), $method, $action, $body, app_now());
    json_response($status, $payload);
} catch (AppError $e) {
    list($status, $payload) = api_error($e);
    json_response($status, $payload);
} catch (Throwable $e) {
    error_log('raspisanie api: ' . $e);
    json_response(500, ['error' => 'server_error', 'message' => 'Ошибка сервера, попробуйте ещё раз']);
}
