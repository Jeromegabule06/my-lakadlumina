<?php
require "_db.php";
$cid = intval($_GET['challenge_id'] ?? 1);
$stmt = $conn->prepare("SELECT p.id, p.name, COALESCE(SUM(dl.steps),0) as total_steps, COALESCE(SUM(dl.distance_km),0) as total_km, COUNT(dl.id) as total_logs FROM participants p LEFT JOIN daily_logs dl ON dl.participant_id=p.id AND dl.challenge_id=? GROUP BY p.id, p.name ORDER BY total_steps DESC");
$stmt->bind_param("i", $cid); $stmt->execute();
echo json_encode(["ok"=>true,"data"=>$stmt->get_result()->fetch_all(MYSQLI_ASSOC)]);
?>