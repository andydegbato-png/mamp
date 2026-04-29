<?php
// create_event.php
require_once 'includes/config.php';
if(!isLoggedIn()) redirect('login.php');
if($_SERVER['REQUEST_METHOD'] !== 'POST') { header("Location: events.php"); exit(); }

$title = sanitizeInput($_POST['title']);
$description = sanitizeInput($_POST['description']);
$event_date = $_POST['event_date'];
$event_time = $_POST['event_time'] ?: null;
$flyer_path = null;

// Handle flyer upload
if(isset($_FILES['flyer']) && $_FILES['flyer']['error'] === UPLOAD_ERR_OK) {
    $allowed = ['image/jpeg', 'image/png', 'image/gif'];
    $file_type = $_FILES['flyer']['type'];
    if(in_array($file_type, $allowed)) {
        $max_size = 2 * 1024 * 1024; // 2MB
        if($_FILES['flyer']['size'] <= $max_size) {
            $upload_dir = 'assets/uploads/events/';
            // Create directory if it doesn't exist
            if(!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            // Check if writable
            if(is_writable($upload_dir)) {
                $ext = pathinfo($_FILES['flyer']['name'], PATHINFO_EXTENSION);
                $safe_title = preg_replace('/[^a-z0-9_-]/i', '_', $title);
                $new_name = 'event_' . time() . '_' . $safe_title . '.' . $ext;
                $dest = $upload_dir . $new_name;
                if(move_uploaded_file($_FILES['flyer']['tmp_name'], $dest)) {
                    $flyer_path = $dest;
                } else {
                    // Log the error (optional)
                    error_log("Failed to move uploaded file from {$tmp_name} to {$dest}");
                }
            } else {
                error_log("Upload directory not writable: " . $upload_dir);
            }
        }
    }
}

$stmt = $pdo->prepare("INSERT INTO events (title, description, event_date, event_time, flyer, created_by) VALUES (?, ?, ?, ?, ?, ?)");
$stmt->execute([$title, $description, $event_date, $event_time, $flyer_path, $_SESSION['admin_name']]);
header("Location: events.php?created=1");
exit();
?>