<?php
// Make every DB error throw, so one handler returns clean JSON (no stack traces to the browser).
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
set_exception_handler(function ($e) {
  error_log($e);
  http_response_code(500);
  echo json_encode(["ok" => false, "error" => "Server error"]);
});

header("Content-Type: application/json");

// Cookies (login session) need a specific origin, not "*".
$allowed = ['http://localhost:5173', 'http://127.0.0.1:5173'];
if (getenv('ALLOWED_ORIGIN')) $allowed[] = getenv('ALLOWED_ORIGIN'); // your live site URL
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origin, $allowed, true)) {
  header("Access-Control-Allow-Origin: $origin");
  header("Access-Control-Allow-Credentials: true");
  header("Vary: Origin");
}
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

// Credentials come from the server environment on the live site; XAMPP defaults locally.
$conn = new mysqli(
  getenv('DB_HOST') ?: 'localhost',
  getenv('DB_USER') ?: 'root',
  getenv('DB_PASS') ?: '',
  getenv('DB_NAME') ?: 'gabule_system'
);
$conn->set_charset("utf8mb4");

function getInput() { return json_decode(file_get_contents("php://input"), true) ?? []; }
?>