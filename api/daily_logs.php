<?php
/**
 * DAILY LOG API — the main participant activity workflow.
 * React sends requests here to list, create, edit, and delete walking logs.
 *
 * SECURITY ORDER:
 * 1. _db.php connects to MySQL and provides getInput().
 * 2. _auth.php reads the PHP session and provides role checks.
 * 3. GET reads records with the current user's scope.
 * 4. POST validates the challenge, date, membership, and daily uniqueness.
 * 5. PUT/DELETE check ownership before changing a record.
 *
 * The PASS/FAIL rule is enforced here, not trusted from React.
 */
require_once __DIR__ . '/_db.php';
require_once __DIR__ . '/_auth.php';

$d = getInput();
$method = $_SERVER['REQUEST_METHOD'];
$uid = require_login();          // who is calling: from the session only
$role = current_role();          // 'organizer' or 'participant': from the session only

function valid_steps($v): int {
  if (!is_numeric($v) || $v < 0 || $v > 100000) json_error(422, 'Steps must be a number from 0 to 100000');
  return (int)$v;
}

/* ---------- READ (list, search, pagination) ---------- */
if ($method === 'GET') {
  $cid = intval($_GET['challenge_id'] ?? 0);
  $search = '%' . ($_GET['search'] ?? '') . '%';
  $page = max(1, intval($_GET['page'] ?? 1));
  $limit = 20;
  $offset = ($page - 1) * $limit;
  // Participants only ever see their own logs. Organizers see all (optionally one user).
  $scope = $role === 'organizer' ? intval($_GET['user_id'] ?? 0) : $uid;

  $from = "FROM daily_logs dl JOIN users u ON u.id = dl.user_id
           WHERE (? = 0 OR dl.challenge_id = ?) AND (? = 0 OR dl.user_id = ?) AND u.name LIKE ?";

  $c = $conn->prepare("SELECT COUNT(*) AS n, COALESCE(SUM(dl.steps),0) AS total_steps $from");
  $c->bind_param("iiiis", $cid, $cid, $scope, $scope, $search);
  $c->execute();
  $sum = $c->get_result()->fetch_assoc();

  $s = $conn->prepare("SELECT dl.*, u.name AS name, u.name AS participant_name $from
                       ORDER BY dl.log_date DESC, dl.id DESC LIMIT ? OFFSET ?");
  $s->bind_param("iiiisii", $cid, $cid, $scope, $scope, $search, $limit, $offset);
  $s->execute();

  echo json_encode([
    "ok" => true,
    "data" => $s->get_result()->fetch_all(MYSQLI_ASSOC),
    "page" => $page, "limit" => $limit,
    "total" => (int)$sum['n'], "total_steps" => (int)$sum['total_steps'],
  ]);
  exit;
}

/* ---------- CREATE (participants only, own logs only) ---------- */
if ($method === 'POST') {
  require_role('participant');

  $cid = intval($d['challenge_id'] ?? 0);
  $log_date = $d['log_date'] ?? '';
  $steps = valid_steps($d['steps'] ?? null);
  $dist = max(0, floatval($d['distance_km'] ?? 0));
  $notes = substr(trim($d['notes'] ?? ''), 0, 255);

  if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $log_date)) json_error(422, 'Invalid date');
  if ($log_date > date('Y-m-d')) json_error(422, 'You cannot log future days');

  $st = $conn->prepare("SELECT start_date, end_date, status FROM challenges WHERE id = ?");
  $st->bind_param("i", $cid);
  $st->execute();
  $ch = $st->get_result()->fetch_assoc();
  if (!$ch) json_error(404, 'Challenge not found');
  if (strtolower($ch['status']) !== 'active') json_error(409, 'This challenge is not active');
  if ($log_date < $ch['start_date'] || $log_date > $ch['end_date'])
    json_error(422, "Log date must be within {$ch['start_date']} and {$ch['end_date']}");

  // The caller must have joined THIS challenge. No fallback to participant 1.
  $st = $conn->prepare("SELECT id FROM participants WHERE user_id = ?");
  $st->bind_param("i", $uid);
  $st->execute();
  $p = $st->get_result()->fetch_assoc();
  if (!$p) json_error(403, 'No participant profile for this account');
  $pid = (int)$p['id'];

  $st = $conn->prepare("SELECT 1 FROM challenge_participants WHERE participant_id = ? AND challenge_id = ?");
  $st->bind_param("ii", $pid, $cid);
  $st->execute();
  if ($st->get_result()->num_rows === 0) json_error(403, 'Join this challenge before logging steps');

  $st = $conn->prepare("SELECT id FROM daily_logs WHERE challenge_id = ? AND participant_id = ? AND log_date = ?");
  $st->bind_param("iis", $cid, $pid, $log_date);
  $st->execute();
  if ($st->get_result()->num_rows > 0) json_error(409, 'Already logged for this day');

  $status = $steps >= 10000 ? 'PASS' : 'FAIL';
  try {
    $st = $conn->prepare("INSERT INTO daily_logs (challenge_id, participant_id, user_id, log_date, steps, distance_km, notes, status)
                          VALUES (?,?,?,?,?,?,?,?)");
    $st->bind_param("iiisidss", $cid, $pid, $uid, $log_date, $steps, $dist, $notes, $status);
    $st->execute();
  } catch (mysqli_sql_exception $e) {
    // UNIQUE(challenge_id, user_id, log_date) catches a double-click race
    if ((int)$e->getCode() === 1062) json_error(409, 'Already logged for this day');
    json_error(500, 'Insert failed');
  }
  echo json_encode(["ok" => true, "status" => $status, "participant_id" => $pid]);
  exit;
}

/* ---------- UPDATE (participants, own logs only) ---------- */
if ($method === 'PUT') {
  require_role('participant');
  $id = intval($d['id'] ?? 0);
  $steps = valid_steps($d['steps'] ?? null);
  $dist = max(0, floatval($d['distance_km'] ?? 0));
  $notes = substr(trim($d['notes'] ?? ''), 0, 255);
  $status = $steps >= 10000 ? 'PASS' : 'FAIL';

  $st = $conn->prepare("SELECT user_id FROM daily_logs WHERE id = ?");
  $st->bind_param("i", $id);
  $st->execute();
  $row = $st->get_result()->fetch_assoc();
  if (!$row) json_error(404, 'Log not found');
  if ((int)$row['user_id'] !== $uid) json_error(403, 'You can only edit your own logs');

  $st = $conn->prepare("UPDATE daily_logs SET steps=?, distance_km=?, notes=?, status=? WHERE id=? AND user_id=?");
  $st->bind_param("idssii", $steps, $dist, $notes, $status, $id, $uid);
  $st->execute();
  echo json_encode(["ok" => true, "status" => $status]);
  exit;
}

/* ---------- DELETE (organizer: any log; participant: own log) ---------- */
if ($method === 'DELETE') {
  $id = intval($d['id'] ?? $_GET['id'] ?? 0);
  $st = $conn->prepare("SELECT user_id FROM daily_logs WHERE id = ?");
  $st->bind_param("i", $id);
  $st->execute();
  $row = $st->get_result()->fetch_assoc();
  if (!$row) json_error(404, 'Log not found');
  if ($role !== 'organizer' && (int)$row['user_id'] !== $uid) json_error(403, 'You can only delete your own logs');

  $st = $conn->prepare("DELETE FROM daily_logs WHERE id = ?");
  $st->bind_param("i", $id);
  $st->execute();
  echo json_encode(["ok" => true]);
  exit;
}

json_error(405, 'Method not allowed');
?>