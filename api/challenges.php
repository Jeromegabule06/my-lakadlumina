<?php
/**
 * CHALLENGES API — used by the challenge list, create/edit forms, and Join button.
 * GET returns challenge data plus a joined flag for the current session user.
 * POST creates a challenge and is organizer-only.
 * PUT supports joining as a participant or editing as an organizer.
 * DELETE is handled by the organizer-only branch later in this file.
 * The role checks here are the real security boundary; hiding a React button
 * is only a user-interface convenience and is not security.
 */
require_once __DIR__ . '/_db.php';
require_once __DIR__ . '/_auth.php';

$d = getInput();
$method = $_SERVER['REQUEST_METHOD'];
$uid = require_login();
$role = current_role();

function clean_challenge(array $d): array {
  $title = trim($d['title'] ?? '');
  if ($title === '') json_error(422, 'Title is required');
  $start = $d['start_date'] ?? '';
  $end = $d['end_date'] ?? '';
  foreach ([$start, $end] as $x) {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $x)) json_error(422, 'Dates must look like 2026-12-01');
  }
  if ($end < $start) json_error(422, 'End date cannot be before start date');
  $status = ucfirst(strtolower($d['status'] ?? 'Active'));
  if (!in_array($status, ['Active', 'Completed', 'Cancelled'], true)) json_error(422, 'Invalid status');
  return [
    'title' => $title,
    'description' => trim($d['description'] ?? ''),
    'location' => trim($d['location'] ?? ''),
    'distance_km' => max(0, floatval($d['distance_km'] ?? 0)),
    'points' => max(0, intval($d['points'] ?? 500)),
    'start' => $start, 'end' => $end, 'status' => $status,
  ];
}

/* ---------- READ: any logged-in user ---------- */
if ($method === 'GET') {
  $search = '%' . ($_GET['search'] ?? '') . '%';
  $status = ucfirst(strtolower($_GET['status'] ?? ''));
  $page = max(1, intval($_GET['page'] ?? 1));
  $limit = 20;
  $offset = ($page - 1) * $limit;

  $where = "(c.title LIKE ? OR c.location LIKE ?) AND (? = '' OR c.status = ?)";

  $c = $conn->prepare("SELECT COUNT(*) AS n FROM challenges c WHERE $where");
  $c->bind_param("ssss", $search, $search, $status, $status);
  $c->execute();
  $total = (int)$c->get_result()->fetch_assoc()['n'];

  $st = $conn->prepare("SELECT c.*,
      (SELECT COUNT(*) FROM challenge_participants cp WHERE cp.challenge_id = c.id) AS participant_count,
      EXISTS(SELECT 1 FROM challenge_participants cp JOIN participants p ON p.id = cp.participant_id
             WHERE cp.challenge_id = c.id AND p.user_id = ?) AS joined
    FROM challenges c WHERE $where ORDER BY c.start_date DESC LIMIT ? OFFSET ?");
  $st->bind_param("issssii", $uid, $search, $search, $status, $status, $limit, $offset);
  $st->execute();
  $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
  foreach ($rows as &$r) $r['joined'] = (bool)$r['joined'];
  echo json_encode(["ok" => true, "data" => $rows, "page" => $page, "limit" => $limit, "total" => $total]);
  exit;
}

/* ---------- CREATE: organizer only ---------- */
if ($method === 'POST') {
  require_role('organizer');
  $c = clean_challenge($d);
  $st = $conn->prepare("INSERT INTO challenges (title, description, location, distance_km, points, start_date, end_date, status, created_by)
                        VALUES (?,?,?,?,?,?,?,?,?)");
  $st->bind_param("sssdisssi", $c['title'], $c['description'], $c['location'], $c['distance_km'],
                  $c['points'], $c['start'], $c['end'], $c['status'], $uid);
  $st->execute();
  echo json_encode(["ok" => true, "id" => $conn->insert_id]);
  exit;
}

/* ---------- PUT: join (participant) or edit (organizer) ---------- */
if ($method === 'PUT') {
  $id = intval($d['id'] ?? 0);

  if (($d['action'] ?? '') === 'join') {
    require_role('participant');
    $st = $conn->prepare("SELECT status FROM challenges WHERE id = ?");
    $st->bind_param("i", $id);
    $st->execute();
    $ch = $st->get_result()->fetch_assoc();
    if (!$ch) json_error(404, 'Challenge not found');
    if (strtolower($ch['status']) !== 'active') json_error(409, 'You can only join an active challenge');
    $st = $conn->prepare("SELECT id FROM participants WHERE user_id = ?");
    $st->bind_param("i", $uid);
    $st->execute();
    $p = $st->get_result()->fetch_assoc();
    if (!$p) json_error(403, 'No participant profile for this account');
    $pid = (int)$p['id'];
    try {
      $st = $conn->prepare("INSERT INTO challenge_participants (challenge_id, participant_id) VALUES (?, ?)");
      $st->bind_param("ii", $id, $pid);
      $st->execute();
    } catch (mysqli_sql_exception $e) {
      if ((int)$e->getCode() === 1062) json_error(409, 'You already joined this challenge');
      throw $e;
    }
    echo json_encode(["ok" => true]);
    exit;
  }

  require_role('organizer');
  $c = clean_challenge($d);
  $st = $conn->prepare("UPDATE challenges SET title=?, description=?, location=?, distance_km=?, points=?,
                        start_date=?, end_date=?, status=? WHERE id=?");
  $st->bind_param("sssdisssi", $c['title'], $c['description'], $c['location'], $c['distance_km'],
                  $c['points'], $c['start'], $c['end'], $c['status'], $id);
  $st->execute();
  echo json_encode(["ok" => true]);
  exit;
}

/* ---------- DELETE: organizer only ---------- */
if ($method === 'DELETE') {
  require_role('organizer');
  $id = intval($d['id'] ?? $_GET['id'] ?? 0);
  try {
    $st = $conn->prepare("DELETE FROM challenges WHERE id = ?");
    $st->bind_param("i", $id);
    $st->execute();
  } catch (mysqli_sql_exception $e) {
    json_error(409, 'This challenge still has participants or logs. Set it to Cancelled instead.');
  }
  echo json_encode(["ok" => true]);
  exit;
}

json_error(405, 'Method not allowed');
?>