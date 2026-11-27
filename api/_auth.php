<?php
if (session_status() === PHP_SESSION_NONE) session_start();
function current_user_id($b=[]) {
  if (!empty($b['user_id'])) return (int)$b['user_id'];
  if (!empty($_GET['user_id'])) return (int)$_GET['user_id'];
  if (!empty($_SESSION['user_id'])) return (int)$_SESSION['user_id'];
  return 0;
}
?>