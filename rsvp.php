<?php
// rsvp.php
require_once 'includes/config.php';
$event_id = $_POST['event_id'] ?? 0;
$name = sanitizeInput($_POST['name']);
$email = sanitizeInput($_POST['email']);
$phone = sanitizeInput($_POST['phone'] ?? '');
if(empty($event_id) || empty($name) || empty($email)) {
    header("Location: events.php?rsvp_error=1");
    exit();
}
// Check if already RSVPed
$stmt = $pdo->prepare("SELECT id FROM event_rsvps WHERE event_id = ? AND email = ?");
$stmt->execute([$event_id, $email]);
if($stmt->fetch()) {
    header("Location: events.php?rsvp_exists=1");
    exit();
}
$stmt = $pdo->prepare("INSERT INTO event_rsvps (event_id, name, email, phone) VALUES (?, ?, ?, ?)");
$stmt->execute([$event_id, $name, $email, $phone]);
header("Location: events.php?rsvp_success=1");
exit();
?>