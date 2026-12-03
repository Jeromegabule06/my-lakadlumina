<?php
function checkLogRules($steps) {
  if ($steps < 10000) return "FAIL - Need 10000 steps to PASS. You only have $steps steps.";
  return null;
}
function checkChallengeIsActive($ch) {
  if (!$ch) return "Challenge not found.";
  if ($ch['status'] !== 'Active') return "Cannot join ".$ch['status']." challenge.";
  if ($ch['end_date'] < date('Y-m-d')) return "Challenge has ended.";
  return null;
}
function checkNotAlreadyJoined($pdo, $user_id, $challenge_id) {
  $s=$pdo->prepare("SELECT id FROM challenge_participants WHERE user_id=? AND challenge_id=?");
  $s->execute([$user_id,$challenge_id]);
  if ($s->fetch()) return "You already joined this challenge.";
  return null;
}
function checkOneLogPerDay($pdo, $user_id, $challenge_id, $log_date) {
  $s=$pdo->prepare("SELECT id FROM daily_logs WHERE user_id=? AND challenge_id=? AND log_date=?");
  $s->execute([$user_id,$challenge_id,$log_date]);
  if ($s->fetch()) return "You already logged today for this challenge.";
  return null;
}
?>