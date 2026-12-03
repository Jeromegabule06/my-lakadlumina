<?php
/**
 * AUTHENTICATION / AUTHORIZATION
 * Every protected API endpoint loads _db.php first, then this file.
 * session_start() reads the session cookie that the browser sends with fetch().
 * login.php writes user_id and role into that session after password_verify().
 * require_login() proves a session exists; require_role() also checks the role.
 * Never trust a role or user ID sent by React: a user can edit browser requests.
 */
// Identity comes ONLY from the server session, never from the request body or URL.
if (session_status() === PHP_SESSION_NONE) {
  session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off'), // HTTPS only
    'path' => '/',
  ]);
  session_start();
}

function json_error(int $code, string $msg): void {
  http_response_code($code);
  echo json_encode(['ok' => false, 'error' => $msg]);
  exit;
}

function current_user_id(): int {
  return (int)($_SESSION['user_id'] ?? 0);
}

function current_role(): string {
  return strtolower($_SESSION['role'] ?? '');
}

function require_login(): int {
  $id = current_user_id();
  if (!$id) json_error(401, 'Login required');
  return $id;
}

// require_role('organizer') or require_role('participant', 'organizer')
function require_role(string ...$roles): int {
  $id = require_login();
  if (!in_array(current_role(), $roles, true)) json_error(403, 'Forbidden');
  return $id;
}
?>