<?php
header('Content-Type: application/json');
$get = function($key, $def) {
  $v = getenv($key);
  if ($v !== false && $v !== '') return $v;
  if (!empty($_SERVER[$key])) return $_SERVER[$key];
  if (!empty($_ENV[$key])) return $_ENV[$key];
  return $def;
};
$host = $get('DB_HOST', 'localhost');
$user = $get('DB_USER', 'root');
$pass = $get('DB_PASS', '');
$name = $get('DB_NAME', 'gabule_system');
mysqli_report(MYSQLI_REPORT_OFF);
$conn = @new mysqli($host, $user, $pass, $name, 3306);
if ($conn->connect_error) {
  echo json_encode([
    "ok" => false,
    "error" => "Server error",
    "debug" => $conn->connect_error,
    "debug_host" => $host,
    "debug_user" => $user,
    "debug_db" => $name,
    "env_DB_HOST" => getenv('DB_HOST') ?: "(wala sa getenv)",
    "has_config_local" => file_exists(__DIR__ . '/config.local.php') ? "YES" : "NO"
  ]);
  exit;
}
echo json_encode(["ok" => true, "db" => "ok"]);