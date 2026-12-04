<?php

require_once __DIR__ . '/_db.php';

try {
    $conn->query('SELECT 1');
    echo json_encode([
        'ok' => true,
        'api' => 'ok',
        'db' => 'ok',
        'message' => 'PHP connected to the configured MySQL database.'
    ]);
} catch (Throwable $e) {
    error_log('[LakadLumina health] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'api' => 'ok',
        'db' => 'error',
        'message' => 'Database query failed. Check the private PHP error log.'
    ]);
}
?>
