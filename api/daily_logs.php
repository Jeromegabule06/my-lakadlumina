<?php
require "_db.php";
$d = getInput(); $method = $_SERVER['REQUEST_METHOD'];
$role = $d['role'] ?? $_GET['role'] ?? '';
$user_id = intval($d['user_id'] ?? 0);
if ($method === 'GET') {
  $cid = intval($_GET['challenge_id'] ?? 0);
  $search = "%" . ($_GET['search'] ?? '') . "%";
  $page = max(1, intval($_GET['page'] ?? 1)); $limit = 20; $offset = ($page-1)*$limit;
  if ($cid) { $stmt = $conn->prepare("SELECT dl.*, p.name as participant_name FROM daily_logs dl JOIN participants p ON p.id=dl.participant_id WHERE dl.challenge_id=? AND p.name LIKE ? ORDER BY dl.log_date DESC LIMIT ? OFFSET ?"); $stmt->bind_param("isii", $cid, $search, $limit, $offset); }
  else { $stmt = $conn->prepare("SELECT dl.*, p.name as participant_name FROM daily_logs dl JOIN participants p ON p.id=dl.participant_id WHERE p.name LIKE ? ORDER BY dl.log_date DESC LIMIT ? OFFSET ?"); $stmt->bind_param("sii", $search, $limit, $offset); }
  $stmt->execute(); echo json_encode(["ok"=>true,"data"=>$stmt->get_result()->fetch_all(MYSQLI_ASSOC)]); exit;
}
if ($method === 'POST') {
  if ($role !== 'Participant' && $role !== 'Organizer') { http_response_code(403); echo json_encode(["ok"=>false,"error"=>"Login required"]); exit; }
  $challenge_id = intval($d['challenge_id'] ?? 1);
  $log_date = $d['log_date'] ?? date('Y-m-d'); $steps = intval($d['steps'] ?? 0); $dist = floatval($d['distance_km'] ?? $d['distance'] ?? 0);
  $notes = $d['notes'] ?? 'Walk in CDO';
  // FIXED: Auto-resolve participant_id from user_id - dili na pirmi 1
  $participant_id = intval($d['participant_id'] ?? 0);
  if ($user_id > 0) {
    $stmt = $conn->prepare("SELECT id FROM participants WHERE user_id=?");
    $stmt->bind_param("i", $user_id); $stmt->execute(); $prow = $stmt->get_result()->fetch_assoc();
    if ($prow) $participant_id = intval($prow['id']);
  }
  if ($participant_id <= 0) $participant_id = 1;
  $stmt = $conn->prepare("SELECT start_date, end_date FROM challenges WHERE id=?"); $stmt->bind_param("i", $challenge_id); $stmt->execute(); $ch = $stmt->get_result()->fetch_assoc();
  if (!$ch) { http_response_code(404); echo json_encode(["ok"=>false,"error"=>"Challenge not found"]); exit; }
  if ($log_date < $ch['start_date'] || $log_date > $ch['end_date']) { http_response_code(409); echo json_encode(["ok"=>false,"error"=>"Log date must be within challenge dates: ".$ch['start_date']." to ".$ch['end_date']]); exit; }
  $stmt = $conn->prepare("SELECT id FROM daily_logs WHERE challenge_id=? AND participant_id=? AND log_date=?"); $stmt->bind_param("iis", $challenge_id, $participant_id, $log_date); $stmt->execute();
  if ($stmt->get_result()->num_rows > 0) { http_response_code(409); echo json_encode(["ok"=>false,"error"=>"Already logged for this day. Edit existing log instead."]); exit; }
  $status = $steps >= 10000 ? 'PASS' : 'FAIL';
  $stmt = $conn->prepare("INSERT INTO daily_logs (challenge_id, participant_id, user_id, log_date, steps, distance_km, notes, status) VALUES (?,?,?,?,?,?,?,?)");
  $stmt->bind_param("iiisidss", $challenge_id, $participant_id, $user_id, $log_date, $steps, $dist, $notes, $status);
  if ($stmt->execute()) echo json_encode(["ok"=>true,"status"=>$status,"participant_id"=>$participant_id]);
  else { http_response_code(500); echo json_encode(["ok"=>false,"error"=>"Insert failed"]); }
  exit;
}
if ($method === 'PUT') {
  $stmt = $conn->prepare("SELECT user_id FROM daily_logs WHERE id=?"); $stmt->bind_param("i", $d['id']); $stmt->execute(); $row = $stmt->get_result()->fetch_assoc();
  if (!$row) { http_response_code(404); echo json_encode(["ok"=>false,"error"=>"Log not found"]); exit; }
  if ($role === 'Participant' && intval($row['user_id']) !== $user_id) { http_response_code(403); echo json_encode(["ok"=>false,"error"=>"You can only edit your own logs"]); exit; }
  $status = intval($d['steps'] ?? 0) >= 10000 ? 'PASS' : 'FAIL';
  $steps = intval($d['steps'] ?? 0); $dist = floatval($d['distance_km'] ?? $d['distance'] ?? 0); $notes = $d['notes'] ?? '';
  $stmt = $conn->prepare("UPDATE daily_logs SET steps=?, distance_km=?, notes=?, status=? WHERE id=?"); $stmt->bind_param("idssi", $steps, $dist, $notes, $status, $d['id']);
  echo json_encode(["ok"=>$stmt->execute()]); exit;
}
if ($method === 'DELETE') {
  $stmt = $conn->prepare("SELECT user_id FROM daily_logs WHERE id=?"); $stmt->bind_param("i", $d['id']); $stmt->execute(); $row = $stmt->get_result()->fetch_assoc();
  if (!$row) { http_response_code(404); echo json_encode(["ok"=>false,"error"=>"Log not found"]); exit; }
  if ($role === 'Participant' && intval($row['user_id']) !== $user_id) { http_response_code(403); echo json_encode(["ok"=>false,"error"=>"You can only delete your own logs"]); exit; }
  if ($role !== 'Organizer' && $role !== 'Participant') { http_response_code(403); echo json_encode(["ok"=>false,"error"=>"Forbidden"]); exit; }
  $stmt = $conn->prepare("DELETE FROM daily_logs WHERE id=?"); $stmt->bind_param("i", $d['id']); echo json_encode(["ok"=>$stmt->execute()]); exit;
}
?>