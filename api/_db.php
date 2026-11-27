<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;
$conn = new mysqli("localhost", "root", "", "gabule_system");
if ($conn->connect_error) { http_response_code(500); echo json_encode(["ok"=>false,"error"=>"DB connection failed"]); exit; }
$conn->set_charset("utf8mb4");
function getInput(){ return json_decode(file_get_contents("php://input"), true) ?? []; }
?>