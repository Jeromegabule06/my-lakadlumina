<?php
require "_db.php";
$d = getInput(); $action = $d['action'] ?? '';
if ($action === 'login') {
  $email = $d['email'] ?? ''; $pass = $d['password'] ?? '';
  $stmt = $conn->prepare("SELECT id, name, email, password, role FROM users WHERE email=?");
  $stmt->bind_param("s", $email); $stmt->execute();
  $u = $stmt->get_result()->fetch_assoc();
  if (!$u) { http_response_code(401); echo json_encode(["ok"=>false,"error"=>"User not found"]); exit; }
  $ok = password_verify($pass, $u['password']) || $pass === $u['password'];
  if (!$ok) { http_response_code(401); echo json_encode(["ok"=>false,"error"=>"Wrong password"]); exit; }
  // FIXED: kuhaon pud ang participant_id para sa logging
  $pid = null;
  if ($u['role'] === 'Participant') {
    $stmt2 = $conn->prepare("SELECT id FROM participants WHERE user_id=?");
    $stmt2->bind_param("i", $u['id']); $stmt2->execute(); $prow = $stmt2->get_result()->fetch_assoc();
    if ($prow) $pid = intval($prow['id']);
  }
  echo json_encode(["ok"=>true,"user"=>["id"=>$u['id'],"name"=>$u['name'],"email"=>$u['email'],"role"=>$u['role'],"participant_id"=>$pid]]); exit;
}
if ($action === 'register') {
  $name = $d['name'] ?? ''; $email = $d['email'] ?? ''; $pass = $d['password'] ?? '';
  if (!$name || !$email || !$pass) { http_response_code(400); echo json_encode(["ok"=>false,"error"=>"Fill all fields"]); exit; }
  $hash = password_hash($pass, PASSWORD_DEFAULT);
  $stmt = $conn->prepare("INSERT INTO users (name,email,password,role) VALUES (?,?,?,'Participant')");
  $stmt->bind_param("sss", $name, $email, $hash);
  if ($stmt->execute()) {
    $newUserId = $conn->insert_id;
    // FIXED: auto-create participant row para makita sa Participants list ug maka-log
    $studentId = '2026-' . str_pad($newUserId, 4, '0', STR_PAD_LEFT);
    $stmt2 = $conn->prepare("INSERT INTO participants (user_id, name, email, student_id) VALUES (?,?,?,?)");
    $stmt2->bind_param("isss", $newUserId, $name, $email, $studentId);
    $stmt2->execute();
    echo json_encode(["ok"=>true,"user_id"=>$newUserId]);
  }
  else { http_response_code(409); echo json_encode(["ok"=>false,"error"=>"Email already exists"]); }
  exit;
}
echo json_encode(["ok"=>false,"error"=>"Invalid action"]);
?>