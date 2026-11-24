<?php
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');
require '_db.php';
require '_rules.php';
$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true) ?? [];

switch ($method) {
    case 'GET':
        $stmt = $pdo->query("SELECT * FROM challenges");
        json($stmt->fetchAll(PDO::FETCH_ASSOC));
        break;
    case 'PUT': // Join challenge
        check_challenge_active($pdo, $input['challenge_id']);
        check_already_joined($pdo, $input['challenge_id'], $input['user_id']);
        $stmt = $pdo->prepare("INSERT INTO challenge_participants (challenge_id, user_id, status) VALUES (?, ?, 'joined')");
        $stmt->execute([$input['challenge_id'], $input['user_id']]);
        json(['message' => 'Joined successfully']);
        break;
    default:
        json(['error' => 'Method not allowed'], 405);
}
?>