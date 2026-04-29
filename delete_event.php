<?php
// delete_event.php
require_once 'includes/config.php';
if(!isLoggedIn()) redirect('login.php');
$id = $_GET['id'] ?? 0;
$stmt = $pdo->prepare("SELECT flyer FROM events WHERE id = ?");
$stmt->execute([$id]);
$event = $stmt->fetch();
if($event && $event['flyer'] && file_exists($event['flyer'])) unlink($event['flyer']);
$stmt = $pdo->prepare("DELETE FROM events WHERE id = ?");
$stmt->execute([$id]);
header("Location: events.php?deleted=1");
exit();
?>