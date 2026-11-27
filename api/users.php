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
  echo json_encode(["ok"=>true,"user"=>["id"=>$u['id'],"name"=>$u['name'],"email"=>$u['email'],"role"=>$u['role']]]); exit;
}
if ($action === 'register') {
  $name = $d['name'] ?? ''; $email = $d['email'] ?? ''; $pass = $d['password'] ?? '';
  if (!$name || !$email || !$pass) { http_response_code(400); echo json_encode(["ok"=>false,"error"=>"Fill all fields"]); exit; }
  $hash = password_hash($pass, PASSWORD_DEFAULT);
  $stmt = $conn->prepare("INSERT INTO users (name,email,password,role) VALUES (?,?,?,'Participant')");
  $stmt->bind_param("sss", $name, $email, $hash);
  if ($stmt->execute()) echo json_encode(["ok"=>true]);
  else { http_response_code(409); echo json_encode(["ok"=>false,"error"=>"Email already exists"]); }
  exit;
}
echo json_encode(["ok"=>false,"error"=>"Invalid action"]);
?>