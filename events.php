<?php
// events.php
require_once 'includes/config.php';
session_start();
include 'includes/header.php';

// Display success/error messages (unchanged)
if(isset($_GET['created'])): ?>
    <div class="alert alert-success">Event created successfully.</div>
<?php elseif(isset($_GET['updated'])): ?>
    <div class="alert alert-success">Event updated successfully.</div>
<?php elseif(isset($_GET['deleted'])): ?>
    <div class="alert alert-success">Event deleted successfully.</div>
<?php elseif(isset($_GET['rsvp_success'])): ?>
    <div class="alert alert-success">Thank you! Your RSVP has been recorded.</div>
<?php elseif(isset($_GET['rsvp_exists'])): ?>
    <div class="alert alert-error">You have already RSVPed for this event.</div>
<?php elseif(isset($_GET['rsvp_error'])): ?>
    <div class="alert alert-error">Please fill in all required fields.</div>
<?php endif; ?>

<?php
// Fetch all events
$stmt = $pdo->query("SELECT * FROM events ORDER BY event_date ASC, event_time ASC");
$events = $stmt->fetchAll();

// Get RSVP counts and like counts
$rsvpCounts = [];
$likeCounts = [];
$userLikes = []; // events liked by current session

if (!isset($_SESSION['visitor_id'])) {
    $_SESSION['visitor_id'] = session_id();
}
$session_id = $_SESSION['visitor_id'];

foreach ($events as $event) {
    // RSVP count
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM event_rsvps WHERE event_id = ?");
    $stmt->execute([$event['id']]);
    $rsvpCounts[$event['id']] = $stmt->fetchColumn();

    // Like count
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM event_likes WHERE event_id = ?");
    $stmt->execute([$event['id']]);
    $likeCounts[$event['id']] = $stmt->fetchColumn();

    // Check if current user liked this event
    $stmt = $pdo->prepare("SELECT 1 FROM event_likes WHERE event_id = ? AND session_id = ?");
    $stmt->execute([$event['id'], $session_id]);
    $userLikes[$event['id']] = $stmt->fetchColumn() ? true : false;
}
?>

<section class="section">
    <div class="container">
        <div class="events-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px;">
            <h2 class="section-title" style="margin-bottom: 0;">Events & Gallery</h2>
            <?php if(isLoggedIn() && isset($_SESSION['admin_role']) && ($_SESSION['admin_role'] == 'admin' || $_SESSION['admin_role'] == 'finance')): ?>
                <button class="btn-text" id="showCreateEventBtn">+ Create New Event</button>
            <?php endif; ?>
        </div>

        <?php if(empty($events)): ?>
            <div class="alert alert-info">No events scheduled yet. Check back soon!</div>
        <?php else: ?>
            <div class="masonry-grid">
                <?php foreach($events as $event): ?>
                    <div class="masonry-item event-card" data-event-id="<?php echo $event['id']; ?>">
                        <?php if(!empty($event['flyer']) && file_exists($event['flyer'])): ?>
                            <img src="<?php echo htmlspecialchars($event['flyer']); ?>" alt="<?php echo htmlspecialchars($event['title']); ?>">
                        <?php else: ?>
                            <img src="assets/images/default-event.jpg" alt="Event">
                        <?php endif; ?>
                        <div class="masonry-content">
                            <h3><?php echo htmlspecialchars($event['title']); ?></h3>
                            <p class="event-date"><i class="fas fa-calendar-alt"></i> <?php echo date('F j, Y', strtotime($event['event_date'])); ?>
                            <?php if($event['event_time']): ?> at <?php echo date('g:i A', strtotime($event['event_time'])); endif; ?></p>
                            <div class="event-description"><?php echo nl2br(htmlspecialchars(substr($event['description'], 0, 100))); ?>...</div>
                            <div class="event-actions">
                                <!-- Like button -->
                                <button class="btn-text like-btn" data-id="<?php echo $event['id']; ?>" data-liked="<?php echo $userLikes[$event['id']] ? '1' : '0'; ?>">
                                    <i class="fas fa-heart" style="<?php echo $userLikes[$event['id']] ? 'color: #e74c3c;' : 'color: #ccc;'; ?>"></i>
                                    <span class="like-count"><?php echo $likeCounts[$event['id']]; ?></span>
                                </button>
                                <!-- RSVP button -->
                                <button class="btn-text btn-rsvp" data-id="<?php echo $event['id']; ?>">RSVP (<?php echo $rsvpCounts[$event['id']]; ?>)</button>
                                <?php if(isLoggedIn() && isset($_SESSION['admin_role']) && ($_SESSION['admin_role'] == 'admin' || $_SESSION['admin_role'] == 'finance')): ?>
                                    <a href="view_rsvps.php?id=<?php echo $event['id']; ?>" class="btn-text">View RSVPs</a>
                                    <a href="edit_event.php?id=<?php echo $event['id']; ?>" class="btn-text">Edit</a>
                                    <a href="delete_event.php?id=<?php echo $event['id']; ?>" class="btn-text" onclick="return confirm('Delete this event permanently?');">Delete</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Create Event Modal (unchanged) -->
<div id="createEventModal" class="modal">
    <div class="modal-content">
        <span class="close-modal" id="closeCreateModal">&times;</span>
        <h3>Create New Event</h3>
        <form method="POST" action="create_event.php" enctype="multipart/form-data">
            <div class="form-group"><label>Event Title</label><input type="text" name="title" required></div>
            <div class="form-group"><label>Description</label><textarea name="description" rows="4" required></textarea></div>
            <div class="form-group"><label>Event Date</label><input type="date" name="event_date" required></div>
            <div class="form-group"><label>Event Time</label><input type="time" name="event_time"></div>
            <div class="form-group"><label>Flyer Image (JPG/PNG, max 2MB)</label><input type="file" name="flyer" accept="image/jpeg,image/png"></div>
            <button type="submit" class="btn-text">Create Event</button>
        </form>
    </div>
</div>

<!-- RSVP Modal (unchanged) -->
<div id="rsvpModal" class="modal">
    <div class="modal-content">
        <span class="close-modal" id="closeRsvpModalBtn">&times;</span>
        <h3>RSVP for <span id="rsvpEventTitle"></span></h3>
        <form method="POST" action="rsvp.php">
            <input type="hidden" name="event_id" id="rsvpEventId">
            <div class="form-group"><label>Your Name</label><input type="text" name="name" required></div>
            <div class="form-group"><label>Email</label><input type="email" name="email" required></div>
            <div class="form-group"><label>Phone (optional)</label><input type="text" name="phone"></div>
            <button type="submit" class="btn-text">Submit RSVP</button>
        </form>
    </div>
</div>

<style>
/* Modal styles (unchanged) */
.modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.7);
    z-index: 10000;
    justify-content: center;
    align-items: center;
}
.modal-content {
    background-color: #fff;
    padding: 30px;
    border-radius: 12px;
    max-width: 600px;
    width: 90%;
    position: relative;
    box-shadow: 0 10px 30px rgba(0,0,0,0.2);
}
.close-modal {
    position: absolute;
    top: 15px;
    right: 20px;
    font-size: 28px;
    font-weight: bold;
    cursor: pointer;
    color: #aaa;
}
.close-modal:hover {
    color: #c00;
}
.btn-text {
    background: none;
    border: none;
    padding: 0;
    margin: 0 8px 0 0;
    font-family: inherit;
    font-size: 0.9rem;
    font-weight: 500;
    color: var(--gold);
    cursor: pointer;
    transition: color 0.2s, text-decoration 0.2s;
    text-decoration: none;
    display: inline-block;
}
.btn-text:hover {
    color: var(--gold-light);
    text-decoration: underline;
}
.event-actions {
    margin-top: 15px;
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
    align-items: center;
}
.modal .btn-text {
    margin-top: 10px;
    background: var(--gold);
    color: #141414;
    padding: 8px 16px;
    border-radius: 40px;
}
.modal .btn-text:hover {
    background: var(--gold-light);
    text-decoration: none;
}
.events-header {
    flex-wrap: wrap;
}
/* Like button heart */
.like-btn i {
    transition: color 0.2s;
    margin-right: 5px;
}
.like-btn:hover i {
    transform: scale(1.1);
}
.like-count {
    font-size: 0.85rem;
}
</style>

<script>
// Get modal elements
const createModal = document.getElementById('createEventModal');
const rsvpModal = document.getElementById('rsvpModal');

// Show create event modal
document.getElementById('showCreateEventBtn')?.addEventListener('click', () => {
    createModal.style.display = 'flex';
});

// Close create modal
document.getElementById('closeCreateModal')?.addEventListener('click', () => {
    createModal.style.display = 'none';
});

// Close RSVP modal
document.getElementById('closeRsvpModalBtn')?.addEventListener('click', () => {
    rsvpModal.style.display = 'none';
});

// Close modals when clicking outside
window.addEventListener('click', (e) => {
    if (e.target === createModal) createModal.style.display = 'none';
    if (e.target === rsvpModal) rsvpModal.style.display = 'none';
});

// RSVP modal opening
document.querySelectorAll('.btn-rsvp').forEach(btn => {
    btn.addEventListener('click', function() {
        const eventId = this.getAttribute('data-id');
        const eventTitle = this.closest('.event-card')?.querySelector('h3')?.innerText || 'Event';
        document.getElementById('rsvpEventId').value = eventId;
        document.getElementById('rsvpEventTitle').innerText = eventTitle;
        rsvpModal.style.display = 'flex';
    });
});

// Like button AJAX
document.querySelectorAll('.like-btn').forEach(btn => {
    btn.addEventListener('click', function(e) {
        e.preventDefault();
        const eventId = this.getAttribute('data-id');
        const likeSpan = this.querySelector('.like-count');
        const heartIcon = this.querySelector('i');
        const currentLiked = this.getAttribute('data-liked') === '1';

        fetch('like_event.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'event_id=' + encodeURIComponent(eventId)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update like count display
                likeSpan.innerText = data.count;
                // Update heart color and data-liked attribute
                if (data.liked) {
                    heartIcon.style.color = '#e74c3c';
                    this.setAttribute('data-liked', '1');
                } else {
                    heartIcon.style.color = '#ccc';
                    this.setAttribute('data-liked', '0');
                }
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Could not process like. Please try again.');
        });
    });
});
</script>

<?php include 'includes/footer.php'; ?>