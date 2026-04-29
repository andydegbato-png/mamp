<?php
// like_event.php
session_start();
require_once 'includes/config.php';

header('Content-Type: application/json');

$event_id = $_POST['event_id'] ?? 0;
if (!$event_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid event']);
    exit();
}

// Get or create session identifier
if (!isset($_SESSION['visitor_id'])) {
    $_SESSION['visitor_id'] = session_id();
}
$session_id = $_SESSION['visitor_id'];

// Check if already liked
$stmt = $pdo->prepare("SELECT id FROM event_likes WHERE event_id = ? AND session_id = ?");
$stmt->execute([$event_id, $session_id]);
$liked = $stmt->fetch();

if ($liked) {
    // Unlike: remove like
    $stmt = $pdo->prepare("DELETE FROM event_likes WHERE event_id = ? AND session_id = ?");
    $stmt->execute([$event_id, $session_id]);
    $liked = false;
} else {
    // Like: insert
    $stmt = $pdo->prepare("INSERT INTO event_likes (event_id, session_id) VALUES (?, ?)");
    $stmt->execute([$event_id, $session_id]);
    $liked = true;
}

// Get new like count
$stmt = $pdo->prepare("SELECT COUNT(*) FROM event_likes WHERE event_id = ?");
$stmt->execute([$event_id]);
$likeCount = $stmt->fetchColumn();

echo json_encode(['success' => true, 'liked' => $liked, 'count' => $likeCount]);