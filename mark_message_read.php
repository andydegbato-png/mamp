<?php
// mark_message_read.php
require_once 'includes/config.php';
if(!isLoggedIn()) redirect('login.php');

// Only admin and finance
if(!isset($_SESSION['admin_role']) || ($_SESSION['admin_role'] !== 'admin' && $_SESSION['admin_role'] !== 'finance')) {
    echo json_encode(['success' => false, 'error' => 'Access denied']);
    exit();
}

$id = $_POST['id'] ?? $_GET['id'] ?? 0;
if(!$id) {
    echo json_encode(['success' => false, 'error' => 'No ID']);
    exit();
}

$stmt = $pdo->prepare("UPDATE contact_messages SET is_read = 1 WHERE id = ?");
$stmt->execute([$id]);
echo json_encode(['success' => true]);