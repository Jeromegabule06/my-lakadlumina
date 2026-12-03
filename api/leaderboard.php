<?php
/**
 * LEADERBOARD API — React asks for one challenge_id.
 * SQL joins challenge_participants to participants and daily_logs, sums each
 * participant's steps, and sorts the largest total first.
 * PHP adds the display rank and returns JSON; React only renders the ranking.
 */
require_once __DIR__ . '/_db.php';
require_once __DIR__ . '/_auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') json_error(405, 'Method not allowed');

$cid = intval($_GET['challenge_id'] ?? 0);
if ($cid <= 0) json_error(422, 'challenge_id is required');

// Only people who joined THIS challenge appear, ranked by total steps (highest first).
$st = $conn->prepare("
  SELECT p.id, p.user_id, p.name, p.email,
         COALESCE(SUM(dl.steps), 0)       AS total_steps,
         COALESCE(SUM(dl.distance_km), 0) AS total_km,
         COUNT(dl.id)                     AS total_logs,
         COALESCE(SUM(dl.status = 'PASS'), 0) AS pass_days
  FROM challenge_participants cp
  JOIN participants p ON p.id = cp.participant_id
  LEFT JOIN daily_logs dl ON dl.participant_id = p.id AND dl.challenge_id = cp.challenge_id
  WHERE cp.challenge_id = ?
  GROUP BY p.id, p.user_id, p.name, p.email
  ORDER BY total_steps DESC, p.name ASC");
$st->bind_param("i", $cid);
$st->execute();
$rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);

foreach ($rows as $i => &$r) {
  $r['rank'] = $i + 1;
  $r['total_steps'] = (int)$r['total_steps'];
  $r['pass_days'] = (int)$r['pass_days'];
}
echo json_encode(["ok" => true, "data" => $rows]);
?>