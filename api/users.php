<?php
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');
require '_db.php';
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        $stmt = $pdo->query("SELECT id, name, email FROM users");
        json($stmt->fetchAll(PDO::FETCH_ASSOC));
        break;
    default:
        json(['error' => 'Method not allowed'], 405);
}
?>