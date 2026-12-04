<?php
require_once 'includes/db.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false]);
    exit;
}

$allowedTypes = ['call_click', 'whatsapp_click', 'search_query', 'button_spam'];
$type = trim($_POST['event_type'] ?? '');
$detail = substr(trim($_POST['event_detail'] ?? ''), 0, 400);

if (!in_array($type, $allowedTypes, true)) {
    echo json_encode(['success' => false]);
    exit;
}

if (!checkRateLimit($pdo, $type, 30)) {
    echo json_encode(['success' => false, 'rate_limited' => true]);
    exit;
}

logEvent($pdo, $type, $detail);
echo json_encode(['success' => true]);
