<?php
function check_steps_rule($steps) {
    if ($steps < 10000) {
        json(['error' => 'FAIL: Need 10000 steps, you have ' . $steps], 409);
    }
}
function check_challenge_active($pdo, $challenge_id) {
    $stmt = $pdo->prepare("SELECT status FROM challenges WHERE id = ?");
    $stmt->execute([$challenge_id]);
    $ch = $stmt->fetch();
    if (!$ch || $ch['status'] !== 'active') {
        json(['error' => 'Cannot join: Challenge is ' . ($ch['status'] ?? 'not found')], 409);
    }
}
function check_already_joined($pdo, $challenge_id, $user_id) {
    $stmt = $pdo->prepare("SELECT * FROM challenge_participants WHERE challenge_id = ? AND user_id = ?");
    $stmt->execute([$challenge_id, $user_id]);
    if ($stmt->fetch()) {
        json(['error' => 'FAIL: Already joined this challenge'], 409);
    }
}
?>