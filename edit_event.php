<?php
// edit_event.php
require_once 'includes/config.php';
if(!isLoggedIn()) redirect('login.php');
$id = $_GET['id'] ?? 0;
$stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
$stmt->execute([$id]);
$event = $stmt->fetch();
if(!$event) { header("Location: events.php"); exit(); }

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitizeInput($_POST['title']);
    $description = sanitizeInput($_POST['description']);
    $event_date = $_POST['event_date'];
    $event_time = $_POST['event_time'] ?: null;
    $flyer_path = $event['flyer'];
    // Handle new flyer
    if(isset($_FILES['flyer']) && $_FILES['flyer']['error'] === UPLOAD_ERR_OK) {
        $allowed = ['image/jpeg', 'image/png'];
        if(in_array($_FILES['flyer']['type'], $allowed) && $_FILES['flyer']['size'] <= 2*1024*1024) {
            $ext = pathinfo($_FILES['flyer']['name'], PATHINFO_EXTENSION);
            $new_name = 'event_' . time() . '_' . rand(1000,9999) . '.' . $ext;
            $dest = 'assets/uploads/events/' . $new_name;
            if(move_uploaded_file($_FILES['flyer']['tmp_name'], $dest)) {
                if($flyer_path && file_exists($flyer_path)) unlink($flyer_path);
                $flyer_path = $dest;
            }
        }
    }
    $stmt = $pdo->prepare("UPDATE events SET title=?, description=?, event_date=?, event_time=?, flyer=? WHERE id=?");
    $stmt->execute([$title, $description, $event_date, $event_time, $flyer_path, $id]);
    header("Location: events.php?updated=1");
    exit();
}
include 'includes/header.php';
?>
<section class="section">
    <div class="container">
        <div class="form-container">
            <h2>Edit Event</h2>
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group"><label>Title</label><input type="text" name="title" value="<?php echo htmlspecialchars($event['title']); ?>" required></div>
                <div class="form-group"><label>Description</label><textarea name="description" rows="4" required><?php echo htmlspecialchars($event['description']); ?></textarea></div>
                <div class="form-group"><label>Event Date</label><input type="date" name="event_date" value="<?php echo $event['event_date']; ?>" required></div>
                <div class="form-group"><label>Event Time</label><input type="time" name="event_time" value="<?php echo $event['event_time']; ?>"></div>
                <div class="form-group"><label>Flyer Image</label>
                    <?php if($event['flyer']): ?><div><img src="<?php echo htmlspecialchars($event['flyer']); ?>" style="max-width:150px;"></div><?php endif; ?>
                    <input type="file" name="flyer" accept="image/jpeg,image/png">
                </div>
                <button type="submit" class="btn">Update Event</button>
                <a href="events.php" class="btn" style="background:#666;">Cancel</a>
            </form>
        </div>
    </div>
</section>
<?php include 'includes/footer.php'; ?>