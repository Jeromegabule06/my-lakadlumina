<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
mysqli_report(MYSQLI_REPORT_OFF);
$out = ["ok" => false, "tries" => []];
$candidates = [
  ["host" => "localhost", "user" => "root", "pass" => "", "db" => "gabule_system"],
  ["host" => "127.0.0.1", "user" => "root", "pass" => "", "db" => "gabule_system"],
  ["host" => "localhost", "user" => "root", "pass" => "", "db" => "3a_gabule"],
  ["host" => "localhost", "user" => "root", "pass" => "", "db" => "it304_3a_gabule"],
  ["host" => "localhost", "user" => "root", "pass" => "root", "db" => "gabule_system"],
];
foreach ($candidates as $c) {
  try {
    $conn = @new mysqli($c["host"], $c["user"], $c["pass"], $c["db"]);
    if ($conn->connect_error) {
      $out["tries"][] = $c["host"] . " / " . $c["user"] . " / " . $c["db"] . " => FAIL: " . $conn->connect_error;
      continue;
    }
    $out["tries"][] = $c["host"] . " / " . $c["user"] . " / " . $c["db"] . " => OK!";
    $r = $conn->query("SELECT COUNT(*) as cnt FROM users");
    if ($r) { $row = $r->fetch_assoc(); $out["users_count"] = (int)$row["cnt"]; }
    else { $out["users_count"] = "walay users table: " . $conn->error; }
    $r2 = $conn->query("SELECT email FROM users WHERE email='admin@admin.com' LIMIT 1");
    $out["admin_exists"] = $r2 && $r2->num_rows > 0 ? true : false;
    $out["ok"] = true; $out["working"] = $c; $conn->close(); break;
  } catch (Throwable $e) {
    $out["tries"][] = $c["host"] . " / " . $c["user"] . " / " . $c["db"] . " => FAIL EXCEPTION: " . $e->getMessage();
  }
}
echo json_encode($out, JSON_PRETTY_PRINT);