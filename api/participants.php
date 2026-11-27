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
if ($method === 'POST') { $stmt = $conn->prepare("INSERT INTO participants (name,email,student_id) VALUES (?,?,?)"); $stmt->bind_param("sss", $d['name'], $d['email'], $d['student_id']); echo json_encode(["ok"=>$stmt->execute()]); exit; }
if ($method === 'PUT') { $stmt = $conn->prepare("UPDATE participants SET name=?,email=?,student_id=? WHERE id=?"); $stmt->bind_param("sssi", $d['name'], $d['email'], $d['student_id'], $d['id']); echo json_encode(["ok"=>$stmt->execute()]); exit; }
if ($method === 'DELETE') { $stmt = $conn->prepare("DELETE FROM participants WHERE id=?"); $stmt->bind_param("i", $d['id']); echo json_encode(["ok"=>$stmt->execute()]); exit; }
?>