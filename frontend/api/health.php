<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$out = [
  "ok" => false,
  "tries" => [],
];

// Mga posible nga combination nga i-try sa staging + localhost
$candidates = [
  ["host" => "localhost", "user" => "root", "pass" => "", "db" => "gabule_system"],
  ["host" => "127.0.0.1", "user" => "root", "pass" => "", "db" => "gabule_system"],
  ["host" => "localhost", "user" => "root", "pass" => "", "db" => "3a_gabule"],
  ["host" => "localhost", "user" => "root", "pass" => "", "db" => "it304_3a_gabule"],
  ["host" => "localhost", "user" => "root", "pass" => "", "db" => "3a-gabule"],
  ["host" => "localhost", "user" => "root", "pass" => "root", "db" => "gabule_system"],
  ["host" => "localhost", "user" => "root", "pass" => "password", "db" => "gabule_system"],
];

foreach ($candidates as $c) {
  $conn = @new mysqli($c["host"], $c["user"], $c["pass"], $c["db"]);
  if ($conn->connect_error) {
    $out["tries"][] = $c["host"] . " / " . $c["user"] . " / " . $c["db"] . " => FAIL: " . $conn->connect_error;
  } else {
    $out["tries"][] = $c["host"] . " / " . $c["user"] . " / " . $c["db"] . " => OK!";
    // Check kung naa ba ang users table ug admin
    $r = $conn->query("SELECT COUNT(*) as cnt FROM users");
    if ($r) {
      $row = $r->fetch_assoc();
      $out["users_count"] = (int)$row["cnt"];
    } else {
      $out["users_count"] = "walay users table: " . $conn->error;
    }
    $r2 = $conn->query("SELECT email FROM users WHERE email='admin@admin.com' LIMIT 1");
    $out["admin_exists"] = $r2 && $r2->num_rows > 0 ? true : false;
    $out["ok"] = true;
    $out["working"] = $c;
    $conn->close();
    break;
  }
}

echo json_encode($out, JSON_PRETTY_PRINT);