<?php
/**
 * HEALTH CHECK
 * Open /api/health.php in a browser after deployment.
 *
 * This file loads the exact same database bootstrap as the real API routes.
 * "db": "ok" proves PHP can load the configured database and execute a query.
 * It does NOT prove that every table exists; import database.sql as well.
 */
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
