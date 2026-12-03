<?php
/**
 * LAKAD LUMINA — DATABASE BOOTSTRAP
 * -------------------------------------------------------------------------
 * This file is loaded by every PHP API endpoint before it runs a query.
 *
 * REQUEST FLOW:
 * React (frontend/src/api.js)
 *   -> /api/daily_logs.php (or another endpoint)
 *   -> that endpoint requires this file
 *   -> this file finds the HOST database credentials and opens MySQL
 *   -> the endpoint uses $conn to run prepared SQL statements
 *   -> the endpoint returns JSON to React
 *
 * WHY THIS FILE MATTERS FOR DEPLOYMENT:
 * Local XAMPP commonly uses localhost/root/empty-password. A hosted database
 * normally uses a different host, username, password, and database name.
 * NEVER assume the hosted database is named gabule_system or uses root.
 *
 * CONFIGURATION PRIORITY:
 * 1) Hosting environment variables (DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT)
 * 2) Host-provided config.php outside/above this project (the instructor's
 *    deployhost convention is ../../config.php)
 * 3) A config.php at the project root or in this api folder
 * 4) api/config.local.php ONLY on localhost
 *
 * The local file is deliberately NOT included in the deployment ZIP.
 * Copy config.local.example.php to config.local.php on your own computer.
 */

// This project uses MySQLi (the instructor's sample uses PDO instead).
// The hosting PHP runtime must therefore have the mysqli extension enabled.
if (!extension_loaded('mysqli')) {
    error_log('[LakadLumina DB] PHP mysqli extension is not enabled.');
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'ok' => false,
        'error' => 'The hosting PHP runtime must enable the mysqli extension.'
    ]);
    exit;
}
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

/** Return a setting from the process environment or PHP server environment. */
function env_setting(string $key): ?string {
    $value = getenv($key);
    if ($value !== false && $value !== '') return (string)$value;

    if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
        return (string)$_SERVER[$key];
    }

    if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
        return (string)$_ENV[$key];
    }

    return null;
}

/** Is this request running on the developer's own machine? */
function is_local_request(): bool {
    $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
    $host = preg_replace('/:\d+$/', '', $host);
    return in_array($host, ['localhost', '127.0.0.1', '::1'], true);
}

/** Load the first host config file that actually exists. */
function load_host_config(): array {
    // These are server-side paths, not URLs. The first is the deployhost
    // convention used by the instructor's template.
    $candidates = [
        __DIR__ . '/../../config.php',
        __DIR__ . '/../config.php',
        __DIR__ . '/config.php',
    ];

    foreach ($candidates as $file) {
        if (is_file($file)) {
            $config = require $file;
            if (is_array($config)) return $config;
            throw new RuntimeException('The server config.php must return an array.');
        }
    }

    // Local credentials are considered only for localhost requests.
    // This prevents a bundled XAMPP config from overriding hosting settings.
    if (is_local_request()) {
        $local = __DIR__ . '/config.local.php';
        if (is_file($local)) {
            $config = require $local;
            if (is_array($config)) return $config;
            throw new RuntimeException('api/config.local.php must return an array.');
        }

        // Convenient XAMPP defaults. These defaults are NEVER used online.
        return [
            'DB_HOST' => '127.0.0.1',
            'DB_USER' => 'root',
            'DB_PASS' => '',
            'DB_NAME' => 'gabule_system',
            'DB_PORT' => 3306,
        ];
    }

    return [];
}

/** Accept both the instructor's lowercase keys and common uppercase keys. */
function config_value(array $config, array $keys, ?string $default = null): ?string {
    foreach ($keys as $key) {
        if (array_key_exists($key, $config) && $config[$key] !== null && $config[$key] !== '') {
            return (string)$config[$key];
        }
    }
    return $default;
}

/*
 * CORS is only needed when the frontend and API are on different origins.
 * The normal deployhost setup serves both from the same domain, so relative
 * /api/... requests do not need CORS. These headers allow local Vite testing.
 */
$allowedOrigins = [
    'http://localhost:5173',
    'http://127.0.0.1:5173',
];
$configuredOrigin = env_setting('ALLOWED_ORIGIN');
if ($configuredOrigin) $allowedOrigins[] = $configuredOrigin;

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin !== '' && in_array($origin, $allowedOrigins, true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Access-Control-Allow-Credentials: true');
    header('Vary: Origin');
}
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

header('Content-Type: application/json; charset=utf-8');

try {
    $fileConfig = load_host_config();

    // Environment variables take precedence over config files. This allows
    // the hosting dashboard to change credentials without editing PHP files.
    $dbHost = env_setting('DB_HOST')
        ?? config_value($fileConfig, ['DB_HOST', 'db_host', 'host'], is_local_request() ? '127.0.0.1' : null);
    $dbUser = env_setting('DB_USER')
        ?? config_value($fileConfig, ['DB_USER', 'db_user', 'user', 'username']);
    $dbPass = env_setting('DB_PASS')
        ?? config_value($fileConfig, ['DB_PASS', 'db_pass', 'pass', 'password'], '');
    $dbName = env_setting('DB_NAME')
        ?? config_value($fileConfig, ['DB_NAME', 'db_name', 'name', 'database', 'dbname']);
    $dbPort = (int)(env_setting('DB_PORT')
        ?? config_value($fileConfig, ['DB_PORT', 'db_port', 'port'], '3306'));

    // Stop early with a clear private log message if hosting has not supplied
    // the credentials. Do not silently fall back to root on a live server.
    if (!$dbHost || !$dbUser || !$dbName) {
        throw new RuntimeException(
            'Database configuration missing. Set DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT or provide the host config.php.'
        );
    }

    // $conn is the shared MySQLi connection used by every endpoint.
    $conn = new mysqli($dbHost, $dbUser, $dbPass ?? '', $dbName, $dbPort);
    $conn->set_charset('utf8mb4');

} catch (Throwable $e) {
    // Keep technical details in the hosting PHP error log, not in public JSON.
    error_log('[LakadLumina DB] ' . $e->getMessage());
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'ok' => false,
        'error' => 'Database connection failed. Check the server database configuration and PHP error log.'
    ]);
    exit;
}

/** Read a JSON request body sent by React's fetch(). */
function getInput(): array {
    $raw = file_get_contents('php://input');
    $decoded = json_decode($raw ?: '', true);
    return is_array($decoded) ? $decoded : [];
}

?>
