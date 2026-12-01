<?php
header('Content-Type: application/json');

// VERSION 2 - pangitaa kung unsa nga variable names ang gihatag sa server
// Ipakita lang ang KEYS (ngalan), DILI ang VALUES sa password

$allKeys = [];
foreach ($_SERVER as $k => $v) { $allKeys[] = $k; }
foreach ($_ENV as $k => $v) { if (!in_array($k, $allKeys)) $allKeys[] = $k; }
sort($allKeys);

// Pangitaa ang mga keys nga naay DB / MYSQL / DATABASE / HOST / USER / PASS
$interesting = [];
foreach ($allKeys as $k) {
  $lk = strtolower($k);
  if (str_contains($lk, 'db') || str_contains($lk, 'mysql') || str_contains($lk, 'maria') || str_contains($lk, 'database') || str_contains($lk, 'host') || str_contains($lk, 'user') || str_contains($lk, 'pass')) {
    $interesting[] = $k;
  }
}

// Check sa mga posible nga config files
$files = [
  'api/config.local.php' => file_exists(__DIR__ . '/config.local.php'),
  'root/config.local.php' => file_exists(__DIR__ . '/../config.local.php'),
  'api/config.php' => file_exists(__DIR__ . '/config.php'),
  'root/config.php' => file_exists(__DIR__ . '/../config.php'),
  'api/.env' => file_exists(__DIR__ . '/.env'),
  'root/.env' => file_exists(__DIR__ . '/../.env'),
];

echo json_encode([
  "ok" => false,
  "note" => "Keys only, no passwords shown",
  "interesting_keys" => $interesting,
  "all_server_keys_count" => count($allKeys),
  "all_server_keys" => $allKeys,
  "config_files" => $files,
  "getenv_DB_HOST" => getenv('DB_HOST') ?: "(wala)",
  "getenv_MYSQL_HOST" => getenv('MYSQL_HOST') ?: "(wala)",
  "getenv_DATABASE_URL" => getenv('DATABASE_URL') ? "(naa, gitago)" : "(wala)",
], JSON_PRETTY_PRINT);