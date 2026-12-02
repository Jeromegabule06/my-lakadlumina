<?php
mysqli_report(MYSQLI_REPORT_OFF);
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit(0); }

function get_db() {
  // 1. Kung naa config.local.php (localhost ra ni)
  $local = __DIR__ . '/config.local.php';
  if (file_exists($local)) {
    $cfg = include $local;
    if (is_array($cfg) && !empty($cfg['db'])) {
      $c = $cfg['db'];
      try {
        $conn = @new mysqli($c['host'] ?? 'localhost', $c['user'] ?? 'root', $c['pass'] ?? '', $c['name'] ?? 'gabule_system');
        if (!$conn->connect_error) return $conn;
      } catch (Throwable $e) {}
    }
  }

  // 2. Kung naa Env Vars (hosting)
  $env_host = getenv('DB_HOST');
  $env_user = getenv('DB_USER');
  $env_pass = getenv('DB_PASS');
  $env_name = getenv('DB_NAME');
  if ($env_host && $env_user && $env_name) {
    try {
      $conn = @new mysqli($env_host, $env_user, $env_pass, $env_name);
      if (!$conn->connect_error) return $conn;
    } catch (Throwable $e) {}
  }

  // 3. Fallback - try tanan nga posible sa staging + localhost
  $candidates = [
    ['localhost', 'root', '', 'gabule_system'],
    ['127.0.0.1', 'root', '', 'gabule_system'],
    ['localhost', 'root', '', '3a_gabule'],
    ['localhost', 'root', '', 'it304_3a_gabule'],
    ['localhost', 'root', 'root', 'gabule_system'],
    ['localhost', 'root', 'password', 'gabule_system'],
  ];

  $last_error = 'No DB connection';
  foreach ($candidates as $c) {
    try {
      $conn = @new mysqli($c[0], $c[1], $c[2], $c[3]);
      if (!$conn->connect_error) return $conn;
      $last_error = $conn->connect_error;
    } catch (Throwable $e) {
      $last_error = $e->getMessage();
    }
  }

  // Kung tanan napakyas, ayaw pag-500 - i-return ang error nga JSON
  http_response_code(200);
  echo json_encode(["ok" => false, "error" => "DB connect failed: " . $last_error]);
  exit;
}