<?php
require_once '_db.php';
require_once '_auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  json_error(405, 'Method not allowed');
}

$data = getInput();
$email = trim($data['email'] ?? '');
$password = $data['password'] ?? '';

if (!$email || !$password) {
  json_error(400, 'Email and password required');
}

$stmt = $conn->prepare("SELECT id, name, email, password, role FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
  json_error(401, 'Invalid email or password');
}

// Hashed passwords only. No plain-text fallback.
if (!password_verify($password, $user['password'])) {
  json_error(401, 'Invalid email or password');
}

unset($user['password']);
$user['role'] = strtolower($user['role']);

session_regenerate_id(true);
$_SESSION['user_id'] = (int)$user['id'];
$_SESSION['role'] = $user['role'];

echo json_encode(['ok' => true, 'message' => 'Login success', 'user' => $user]);
?>