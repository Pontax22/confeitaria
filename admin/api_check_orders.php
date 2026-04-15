<?php
session_start();
require '../db.php';

if (!isset($_SESSION['admin_logged_in'])) {
    http_response_code(403);
    exit;
}

$stmt = $pdo->query("SELECT MAX(id) as max_id FROM orders");
$result = $stmt->fetch();
$max_id = $result['max_id'] ?? 0;

header('Content-Type: application/json');
echo json_encode(['max_id' => $max_id]);
