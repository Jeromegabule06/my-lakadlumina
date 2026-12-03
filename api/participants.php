<?php
/**
 * PARTICIPANTS API — organizer-only participant directory.
 * The organizer's React page requests the list and sends create/update/delete
 * actions here. When a participant is created, this endpoint also creates or
 * links the matching users account so that the person can sign in.
 * MySQL transactions keep the related user and participant rows consistent.
 */
require_once __DIR__ . '/_db.php';
require_once __DIR__ . '/_auth.php';

$d = getInput();
$method = $_SERVER['REQUEST_METHOD'];
require_role('organizer');   // README: organizers manage participants

function clean_person(array $d): array {
  $name = trim($d['name'] ?? '');
  $email = trim($d['email'] ?? '');
  if ($name === '') json_error(422, 'Name is required');
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) json_error(422, 'A valid email is required');
  return [$name, $email, trim($d['student_id'] ?? '')];
}

/* ---------- READ (search + pagination) ---------- */
if ($method === 'GET') {
  $search = '%' . ($_GET['search'] ?? '') . '%';
  $page = max(1, intval($_GET['page'] ?? 1));
  $limit = 20;
  $offset = ($page - 1) * $limit;
  $from = "FROM participants p LEFT JOIN users u ON u.id = p.user_id
           WHERE (p.name LIKE ? OR p.email LIKE ?) AND (u.role IS NULL OR u.role = 'Participant')";

  $c = $conn->prepare("SELECT COUNT(*) AS n $from");
  $c->bind_param("ss", $search, $search);
  $c->execute();
  $total = (int)$c->get_result()->fetch_assoc()['n'];

  $st = $conn->prepare("SELECT p.* $from ORDER BY p.name LIMIT ? OFFSET ?");
  $st->bind_param("ssii", $search, $search, $limit, $offset);
  $st->execute();
  echo json_encode(["ok" => true, "data" => $st->get_result()->fetch_all(MYSQLI_ASSOC),
                    "page" => $page, "limit" => $limit, "total" => $total]);
  exit;
}

/* ---------- CREATE: makes the login account too, with a one-time random password ---------- */
if ($method === 'POST') {
  [$name, $email, $sid] = clean_person($d);

  $st = $conn->prepare("SELECT id, role FROM users WHERE email = ?");
  $st->bind_param("s", $email);
  $st->execute();
  $u = $st->get_result()->fetch_assoc();
  if ($u && strtolower($u['role']) === 'organizer') json_error(422, 'An organizer cannot be added as a participant');

  $temp = null;
  $conn->begin_transaction();
  try {
    if ($u) {
      $userId = (int)$u['id'];
      $st = $conn->prepare("SELECT id FROM participants WHERE user_id = ?");
      $st->bind_param("i", $userId);
      $st->execute();
      if ($st->get_result()->num_rows > 0) { $conn->rollback(); json_error(409, 'This person is already a participant'); }
    } else {
      $temp = bin2hex(random_bytes(4));                       // e.g. "9f3a1c7e"
      $hash = password_hash($temp, PASSWORD_DEFAULT);
      $st = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?,?,?,'Participant')");
      $st->bind_param("sss", $name, $email, $hash);
      $st->execute();
      $userId = (int)$conn->insert_id;
    }
    $st = $conn->prepare("INSERT INTO participants (user_id, name, email, student_id) VALUES (?,?,?,?)");
    $st->bind_param("isss", $userId, $name, $email, $sid);
    $st->execute();
    $newId = (int)$conn->insert_id;
    $conn->commit();
  } catch (mysqli_sql_exception $e) {
    $conn->rollback();
    if ((int)$e->getCode() === 1062) json_error(409, 'Email already exists');
    throw $e;
  }
  echo json_encode(["ok" => true, "id" => $newId, "temp_password" => $temp]); // shown once; null if the user already existed
  exit;
}

/* ---------- UPDATE: keeps the login account in sync ---------- */
if ($method === 'PUT') {
  $id = intval($d['id'] ?? 0);
  [$name, $email, $sid] = clean_person($d);
  $conn->begin_transaction();
  try {
    $st = $conn->prepare("UPDATE participants SET name=?, email=?, student_id=? WHERE id=?");
    $st->bind_param("sssi", $name, $email, $sid, $id);
    $st->execute();
    $st = $conn->prepare("UPDATE users u JOIN participants p ON p.user_id = u.id
                          SET u.name = ?, u.email = ? WHERE p.id = ? AND u.role = 'Participant'");
    $st->bind_param("ssi", $name, $email, $id);
    $st->execute();
    $conn->commit();
  } catch (mysqli_sql_exception $e) {
    $conn->rollback();
    if ((int)$e->getCode() === 1062) json_error(409, 'Email already exists');
    throw $e;
  }
  echo json_encode(["ok" => true]);
  exit;
}

/* ---------- DELETE: removes the participant (logs and joins cascade) and their login ---------- */
if ($method === 'DELETE') {
  $id = intval($d['id'] ?? $_GET['id'] ?? 0);
  $st = $conn->prepare("SELECT user_id FROM participants WHERE id = ?");
  $st->bind_param("i", $id);
  $st->execute();
  $row = $st->get_result()->fetch_assoc();
  if (!$row) json_error(404, 'Participant not found');

  $conn->begin_transaction();
  try {
    $st = $conn->prepare("DELETE FROM participants WHERE id = ?");
    $st->bind_param("i", $id);
    $st->execute();
    if ($row['user_id']) {
      $st = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'Participant'");
      $st->bind_param("i", $row['user_id']);
      $st->execute();
    }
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