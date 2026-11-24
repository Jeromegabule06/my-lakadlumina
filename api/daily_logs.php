<?php
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');
require '_db.php';
require '_rules.php';
$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true) ?? [];

switch ($method) {
    case 'GET':
        $stmt = $pdo->query("SELECT * FROM daily_logs");
        json($stmt->fetchAll(PDO::FETCH_ASSOC));
        break;
    case 'POST':
        check_steps_rule($input['steps'] ?? 0);
        $stmt = $pdo->prepare("INSERT INTO daily_logs (challenge_id, user_id, log_date, steps, distance_km) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$input['challenge_id'], $input['user_id'], $input['log_date'], $input['steps'], $input['distance_km'] ?? 0]);
        json(['message' => 'PASS: Log saved!'], 201);
        break;
    default:
        json(['error' => 'Method not allowed'], 405);
}
?>