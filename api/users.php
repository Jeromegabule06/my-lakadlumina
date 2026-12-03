<?php
/**
 * USERS API — registration, current-session lookup, and organizer user tools.
 * Public registration always creates a Participant; the browser cannot choose
 * to register itself as an Organizer. GET ?me=1 reads the current PHP session.
 * Organizer-only user management begins after that public/session section.
 * Passwords are stored as hashes using password_hash(), never as plain text.
 */
require_once __DIR__ . '/_db.php';
require_once __DIR__ . '/_auth.php';

$d = getInput();
$method = $_SERVER['REQUEST_METHOD'];
$action = $d['action'] ?? '';

function make_participant(mysqli $conn, int $uid, string $name, string $email): void {
  $sid = '2026-' . str_pad((string)$uid, 4, '0', STR_PAD_LEFT);
  $st = $conn->prepare("INSERT INTO participants (user_id, name, email, student_id) VALUES (?,?,?,?)");
  $st->bind_param("isss", $uid, $name, $email, $sid);
  $st->execute();
}

function create_user(mysqli $conn, array $d, string $role): int {
  $name = trim($d['name'] ?? '');
  $email = trim($d['email'] ?? '');
  $pass = $d['password'] ?? '';
  if ($name === '' || $email === '' || $pass === '') json_error(400, 'Fill all fields');
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) json_error(422, 'Invalid email');
  if (strlen($pass) < 6) json_error(422, 'Password must be at least 6 characters');
  $hash = password_hash($pass, PASSWORD_DEFAULT);
  try {
    $conn->begin_transaction();
    $st = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?,?,?,?)");
    $st->bind_param("ssss", $name, $email, $hash, $role);
    $st->execute();
    $id = (int)$conn->insert_id;
    if ($role === 'Participant') make_participant($conn, $id, $name, $email);
    $conn->commit();
    return $id;
  } catch (mysqli_sql_exception $e) {
    $conn->rollback();
    if ((int)$e->getCode() === 1062) json_error(409, 'Email already exists');
    throw $e;
  }
}

function clean_role($r): string {
  $r = ucfirst(strtolower($r ?? 'participant'));
  if (!in_array($r, ['Organizer', 'Participant'], true)) json_error(422, 'Invalid role');
  return $r;
}

/* ----- Public actions ----- */
if ($method === 'POST' && $action === 'register') {
  // The role is NEVER read from the request here: public sign-ups are always participants.
  $id = create_user($conn, $d, 'Participant');
  echo json_encode(["ok" => true, "user_id" => $id]);
  exit;
}

if ($method === 'POST' && $action === 'logout') {
  $_SESSION = [];
  session_destroy();
  echo json_encode(["ok" => true]);
  exit;
}

// Who am I? Lets the app check that the session is still valid after a page refresh.
if ($method === 'GET' && isset($_GET['me'])) {
  $uid = require_login();
  $st = $conn->prepare("SELECT id, name, email, role FROM users WHERE id = ?");
  $st->bind_param("i", $uid);
  $st->execute();
  $u = $st->get_result()->fetch_assoc();
  if (!$u) json_error(401, 'Login required');
  $u['role'] = strtolower($u['role']);
  echo json_encode(["ok" => true, "user" => $u]);
  exit;
}

/* ----- Everything below is organizer only ----- */
$me = require_role('organizer');

if ($method === 'GET') {
  $search = '%' . ($_GET['search'] ?? '') . '%';
  $page = max(1, intval($_GET['page'] ?? 1));
  $limit = 20;
  $offset = ($page - 1) * $limit;

  $c = $conn->prepare("SELECT COUNT(*) AS n FROM users WHERE name LIKE ? OR email LIKE ?");
  $c->bind_param("ss", $search, $search);
  $c->execute();
  $total = (int)$c->get_result()->fetch_assoc()['n'];

  $st = $conn->prepare("SELECT id, name, email, role FROM users WHERE name LIKE ? OR email LIKE ?
                        ORDER BY name LIMIT ? OFFSET ?");
  $st->bind_param("ssii", $search, $search, $limit, $offset);
  $st->execute();
  echo json_encode(["ok" => true, "data" => $st->get_result()->fetch_all(MYSQLI_ASSOC),
                    "page" => $page, "limit" => $limit, "total" => $total]);
  exit;
}

if ($method === 'POST') {
  $id = create_user($conn, $d, clean_role($d['role'] ?? 'participant'));
  echo json_encode(["ok" => true, "user_id" => $id]);
  exit;
}

if ($method === 'PUT') {
  $id = intval($d['id'] ?? 0);
  $name = trim($d['name'] ?? '');
  $email = trim($d['email'] ?? '');
  $role = clean_role($d['role'] ?? 'participant');
  if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) json_error(422, 'Name and a valid email are required');
  if ($id === $me && $role !== 'Organizer') json_error(409, 'You cannot remove your own organizer role');
  try {
    if (!empty($d['password'])) {
      if (strlen($d['password']) < 6) json_error(422, 'Password must be at least 6 characters');
      $hash = password_hash($d['password'], PASSWORD_DEFAULT);
      $st = $conn->prepare("UPDATE users SET name=?, email=?, role=?, password=? WHERE id=?");
      $st->bind_param("ssssi", $name, $email, $role, $hash, $id);
    } else {
      $st = $conn->prepare("UPDATE users SET name=?, email=?, role=? WHERE id=?");
      $st->bind_param("sssi", $name, $email, $role, $id);
    }
    $st->execute();
  } catch (mysqli_sql_exception $e) {
    if ((int)$e->getCode() === 1062) json_error(409, 'Email already exists');
    throw $e;
  }
  echo json_encode(["ok" => true]);
  exit;
}

if ($method === 'DELETE') {
  $id = intval($d['id'] ?? $_GET['id'] ?? 0);
  if ($id === $me) json_error(409, 'You cannot delete your own account');
  $conn->begin_transaction();
  try {
    // participants -> daily_logs / challenge_participants are ON DELETE CASCADE
    $st = $conn->prepare("DELETE FROM participants WHERE user_id = ?");
    $st->bind_param("i", $id);
    $st->execute();
    $st = $conn->prepare("DELETE FROM users WHERE id = ?");
    $st->bind_param("i", $id);
    $st->execute();
    $conn->commit();
  } catch (mysqli_sql_exception $e) {
    $conn->rollback();
    throw $e;
  }
  echo json_encode(["ok" => true]);
  exit;
}

json_error(405, 'Method not allowed');
?>