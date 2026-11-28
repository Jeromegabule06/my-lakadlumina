<?php
require "_db.php";
$d = getInput(); $method = $_SERVER['REQUEST_METHOD'];
$role = $d['role'] ?? $_GET['role'] ?? '';
if ($method === 'GET') {
  $search = "%" . ($_GET['search'] ?? '') . "%";
  $page = max(1, intval($_GET['page'] ?? 1)); $limit = 20; $offset = ($page-1)*$limit;
  $stmt = $conn->prepare("SELECT * FROM participants WHERE name LIKE ? OR email LIKE ? ORDER BY name LIMIT ? OFFSET ?");
  $stmt->bind_param("ssii", $search, $search, $limit, $offset); $stmt->execute();
  echo json_encode(["ok"=>true,"data"=>$stmt->get_result()->fetch_all(MYSQLI_ASSOC)]); exit;
}
if ($role !== 'Organizer') { http_response_code(403); echo json_encode(["ok"=>false,"error"=>"Organizer only"]); exit; }
if ($method === 'POST') {
  $name = $d['name'] ?? ''; $email = $d['email'] ?? ''; $sid = $d['student_id'] ?? '';
  // FIXED: Auto-create user account para maka-login ang bag-o nga participant
  $stmt = $conn->prepare("SELECT id FROM users WHERE email=?"); $stmt->bind_param("s", $email); $stmt->execute(); $u = $stmt->get_result()->fetch_assoc();
  if (!$u) {
    $hash = password_hash('student@123', PASSWORD_DEFAULT);
    $stmt2 = $conn->prepare("INSERT INTO users (name,email,password,role) VALUES (?,?,?,'Participant')");
    $stmt2->bind_param("sss", $name, $email, $hash); $stmt2->execute();
    $newUserId = $conn->insert_id;
  } else { $newUserId = intval($u['id']); }
  $stmt = $conn->prepare("INSERT INTO participants (user_id,name,email,student_id) VALUES (?,?,?,?)"); $stmt->bind_param("isss", $newUserId, $name, $email, $sid);
  echo json_encode(["ok"=>$stmt->execute(), "default_password"=>"student@123"]); exit;
}
if ($method === 'PUT') {
  $name = $d['name'] ?? ''; $email = $d['email'] ?? ''; $sid = $d['student_id'] ?? ''; $id = intval($d['id'] ?? 0);
  $stmt = $conn->prepare("UPDATE participants SET name=?,email=?,student_id=? WHERE id=?"); $stmt->bind_param("sssi", $name, $email, $sid, $id); echo json_encode(["ok"=>$stmt->execute()]); exit;
}
if ($method === 'DELETE') {
  $id = intval($d['id'] ?? 0);
  // FIXED: delete user account pud para walay orphan
  $stmt = $conn->prepare("SELECT user_id FROM participants WHERE id=?"); $stmt->bind_param("i", $id); $stmt->execute(); $prow = $stmt->get_result()->fetch_assoc();
  $stmt = $conn->prepare("DELETE FROM participants WHERE id=?"); $stmt->bind_param("i", $id); $stmt->execute();
  if ($prow && intval($prow['user_id']) > 0) {
    $uid = intval($prow['user_id']);
    $stmt2 = $conn->prepare("DELETE FROM users WHERE id=?"); $stmt2->bind_param("i", $uid); $stmt2->execute();
  }
  echo json_encode(["ok"=>true]); exit;
}
?>