<?php
// Make every DB error throw, so one handler returns clean JSON (no stack traces to the browser).
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
set_exception_handler(function ($e) {
  error_log($e);
  http_response_code(500);
  // DEBUG ONLY: kung ?debug=1, ipakita ang tinuod nga error, walay password.
  // Kung walay ?debug=1, "Server error" lang gihapon para limpyo.
  $debug = ($_GET['debug'] ?? '') === '1' ? $e->getMessage() : null;
  $out = ["ok" => false, "error" => "Server error"];
  if ($debug) $out["debug"] = $debug;
  echo json_encode($out);
});

header("Content-Type: application/json");

// Cookies (login session) need a specific origin, not "*".
// FIXED: gidugang ang staging URL, kay kung wala ni, i-block ang login sa live site.
$allowed = [
  'http://localhost:5173',
  'http://127.0.0.1:5173',
  'https://3a-gabule-dev.aws-deployhost.online',
  'http://3a-gabule-dev.aws-deployhost.online',
];
if (getenv('ALLOWED_ORIGIN')) $allowed[] = getenv('ALLOWED_ORIGIN'); // your live site URL
if (!empty($_SERVER['ALLOWED_ORIGIN'])) $allowed[] = $_SERVER['ALLOWED_ORIGIN'];
if (!empty($_ENV['ALLOWED_ORIGIN'])) $allowed[] = $_ENV['ALLOWED_ORIGIN'];
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origin, $allowed, true)) {
  header("Access-Control-Allow-Origin: $origin");
  header("Access-Control-Allow-Credentials: true");
  header("Vary: Origin");
}
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

// FIXED: Credentials - pangitaa sa tanan posible nga lugar, dili lang getenv()
// 1. config.local.php (localhost o server-provided) - AYAW i-push kung naay password!
$configFile = null;
foreach ([__DIR__ . '/config.php', __DIR__ . '/config.local.php', __DIR__ . '/../config.php', __DIR__ . '/../config.local.php', __DIR__ . '/../../config.php', __DIR__ . '/../../config.local.php'] as $f) {
  if (file_exists($f)) { $configFile = $f; break; }
}
$fileCfg = [];
if ($configFile) {
  $loaded = include $configFile;
  if (is_array($loaded)) $fileCfg = $loaded;
}

// 2. Helper: getenv -> $_SERVER -> $_ENV -> config.local.php -> default
$getDb = function($key, $def) use ($fileCfg) {
  $v = getenv($key);
  if ($v !== false && $v !== '') return $v;
  if (!empty($_SERVER[$key])) return $_SERVER[$key];
  if (!empty($_ENV[$key])) return $_ENV[$key];
  if (!empty($fileCfg[$key])) return $fileCfg[$key];
  return $def;
};

// Credentials come from the server environment on the live site; XAMPP defaults locally.
$conn = new mysqli(
  $getDb('DB_HOST', 'localhost'),
  $getDb('DB_USER', 'root'),
  $getDb('DB_PASS', ''),
  $getDb('DB_NAME', 'gabule_system'),
  (int)$getDb('DB_PORT', '3306')
);
$conn->set_charset("utf8mb4");

function getInput() { return json_decode(file_get_contents("php://input"), true) ?? []; }
?>
