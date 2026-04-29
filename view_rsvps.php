<?php
// view_rsvps.php
require_once 'includes/config.php';
if(!isLoggedIn()) redirect('login.php');

$event_id = $_GET['id'] ?? 0;
if(!$event_id) { header("Location: events.php"); exit(); }

$stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
$stmt->execute([$event_id]);
$event = $stmt->fetch();
if(!$event) { header("Location: events.php"); exit(); }

$stmt = $pdo->prepare("SELECT * FROM event_rsvps WHERE event_id = ? ORDER BY rsvp_date DESC");
$stmt->execute([$event_id]);
$rsvps = $stmt->fetchAll();

include 'includes/header.php';
?>
<section class="section">
    <div class="container">
        <div class="form-container" style="max-width:900px;">
            <h2 class="section-title">RSVPs for: <?php echo htmlspecialchars($event['title']); ?></h2>
            <p><strong>Date:</strong> <?php echo date('F j, Y', strtotime($event['event_date'])); ?>
            <?php if($event['event_time']): ?> at <?php echo date('g:i A', strtotime($event['event_time'])); endif; ?></p>
            <p><strong>Total RSVPs:</strong> <?php echo count($rsvps); ?></p>
            <?php if(empty($rsvps)): ?>
                <div class="alert alert-info">No RSVPs yet.</div>
            <?php else: ?>
                <div class="table-container">
                    <table class="members-table">
                        <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>RSVP Date</th></tr></thead>
                        <tbody>
                            <?php foreach($rsvps as $r): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($r['name']); ?></td>
                                <td><?php echo htmlspecialchars($r['email']); ?></td>
                                <td><?php echo htmlspecialchars($r['phone'] ?: '-'); ?></td>
                                <td><?php echo date('F j, Y g:i A', strtotime($r['rsvp_date'])); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
            <div style="margin-top:20px;"><a href="events.php" class="btn-text">← Back to Events</a></div>
        </div>
    </div>
</section>
<?php include 'includes/footer.php'; ?>