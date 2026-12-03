<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$host  = $_SERVER['HTTP_HOST'] ?? '';
$isDev = str_contains($host, '-dev.') || str_starts_with($host, 'localhost') || str_starts_with($host, '127.0.0.1');
set_exception_handler(function ($e) use ($isDev) {
  error_log((string)$e);
  http_response_code(500);
  $out = ["ok" => false, "error" => "Server error"];
  if ($isDev && ($_GET['debug'] ?? '') === '1') $out["debug"] = $e->getMessage();
  echo json_encode($out);
});
header("Content-Type: application/json");
$allowed = [
  'http://localhost:5173',
  'http://127.0.0.1:5173',
  'https://3a-gabule-dev.aws-deployhost.online',
  'https://3a-gabule.aws-deployhost.online',
];
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origin, $allowed, true)) {
  header("Access-Control-Allow-Origin: $origin");
  header("Access-Control-Allow-Credentials: true");
  header("Vary: Origin");
}
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;
$cfg = [];
foreach ([__DIR__ . '/config.php', __DIR__ . '/config.local.php', __DIR__ . '/../config.php', __DIR__ . '/../config.local.php', __DIR__ . '/../../config.php', __DIR__ . '/../../config.local.php'] as $f) {
  if (is_file($f)) {
    $loaded = require $f;
    if (is_array($loaded)) { $cfg = $loaded; break; }
  }
}
$isLocal = str_starts_with($host, 'localhost') || str_starts_with($host, '127.0.0.1');
if (!$cfg && $isLocal) {
  $cfg = ['DB_HOST' => 'localhost', 'DB_USER' => 'root', 'DB_PASS' => '', 'DB_NAME' => 'gabule_system'];
}
if (!$cfg) throw new RuntimeException('No database config found on this server.');
$pick = function (array $keys, $default = null) use ($cfg) {
  foreach ($keys as $k) if (isset($cfg[$k]) && $cfg[$k] !== '') return $cfg[$k];
  return $default;
};
$conn = new mysqli(
  $pick(['DB_HOST', 'db_host', 'host'], 'localhost'),
  $pick(['DB_USER', 'db_user', 'user', 'username']),
  $pick(['DB_PASS', 'db_pass', 'pass', 'password'], ''),
  $pick(['DB_NAME', 'db_name', 'name', 'database', 'dbname']),
  (int)$pick(['DB_PORT', 'db_port', 'port'], 3306)
);
$conn->set_charset("utf8mb4");
function getInput() { return json_decode(file_get_contents("php://input"), true) ?? []; }