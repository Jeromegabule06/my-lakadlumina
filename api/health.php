<?php
// TEMPORARY DEBUG ONLY - ayaw ibilin nga naka-deploy human ma-ayo
header('Content-Type: application/json');
$host = getenv('DB_HOST') ?: 'localhost';
$user = getenv('DB_USER') ?: 'root';
$name = getenv('DB_NAME') ?: 'gabule_system';

$mysqli = @new mysqli($host, $user, getenv('DB_PASS') ?: '', $name);
if ($mysqli->connect_error) {
  echo json_encode([
    "ok" => false,
    "error" => "Server error",
    "debug" => "connect failed: " . $mysqli->connect_error,
    "host_used" => $host,
    "db_used" => $name,
    "env_DB_HOST" => getenv('DB_HOST') ?: "(wala)",
    "env_DB_NAME" => getenv('DB_NAME') ?: "(wala)"
  ]);
  exit;
}
echo json_encode(["ok" => true, "db" => "ok"]);