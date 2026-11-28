<?php
require "_db.php";
$d = getInput(); $method = $_SERVER['REQUEST_METHOD'];
$role = $d['role'] ?? $_GET['role'] ?? '';
if ($method === 'GET') {
  $search = "%" . ($_GET['search'] ?? '') . "%";
  $page = max(1, intval($_GET['page'] ?? 1)); $limit = 20; $offset = ($page-1)*$limit;
  $stmt = $conn->prepare("SELECT * FROM challenges WHERE title LIKE ? OR location LIKE ? ORDER BY start_date DESC LIMIT ? OFFSET ?");
  $stmt->bind_param("ssii", $search, $search, $limit, $offset); $stmt->execute();
  echo json_encode(["ok"=>true,"data"=>$stmt->get_result()->fetch_all(MYSQLI_ASSOC)]); exit;
}
if ($role !== 'Organizer') { http_response_code(403); echo json_encode(["ok"=>false,"error"=>"Organizer only"]); exit; }
if ($method === 'POST') {
  $title = $d['title'] ?? ''; $desc = $d['description'] ?? ''; $loc = $d['location'] ?? '';
  $dist = floatval($d['distance_km'] ?? 0); $pts = intval($d['points'] ?? 500);
  $start = $d['start_date'] ?? date('Y-m-d'); $end = $d['end_date'] ?? date('Y-m-d');
  $created = intval($d['created_by'] ?? 1);
  $stmt = $conn->prepare("INSERT INTO challenges (title,description,location,distance_km,points,start_date,end_date,status,created_by) VALUES (?,?,?,?,?,?,?, 'Active', ?)");
  // FIXED: sssdissi = title(s) desc(s) loc(s) dist(d) pts(i) start(s) end(s) created(i)
  $stmt->bind_param("sssdissi", $title, $desc, $loc, $dist, $pts, $start, $end, $created);
  echo json_encode(["ok"=>$stmt->execute()]); exit;
}
if ($method === 'PUT') {
  $title = $d['title'] ?? ''; $desc = $d['description'] ?? ''; $loc = $d['location'] ?? '';
  $dist = floatval($d['distance_km'] ?? 0); $pts = intval($d['points'] ?? 500);
  $start = $d['start_date'] ?? date('Y-m-d'); $end = $d['end_date'] ?? date('Y-m-d');
  $id = intval($d['id'] ?? 0);
  $stmt = $conn->prepare("UPDATE challenges SET title=?,description=?,location=?,distance_km=?,points=?,start_date=?,end_date=? WHERE id=?");
  // FIXED: sssdissi
  $stmt->bind_param("sssdissi", $title, $desc, $loc, $dist, $pts, $start, $end, $id);
  echo json_encode(["ok"=>$stmt->execute()]); exit;
}
if ($method === 'DELETE') {
  $stmt = $conn->prepare("DELETE FROM challenges WHERE id=?"); $stmt->bind_param("i", $d['id']);
  echo json_encode(["ok"=>$stmt->execute()]); exit;
}
?>