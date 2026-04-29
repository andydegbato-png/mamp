<?php
// view_messages.php
require_once 'includes/config.php';
if(!isLoggedIn()) redirect('login.php');

// Only admin and finance can view messages
if(!isset($_SESSION['admin_role']) || ($_SESSION['admin_role'] !== 'admin' && $_SESSION['admin_role'] !== 'finance')) {
    die("Access denied.");
}

// Delete a message
if(isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $pdo->prepare("DELETE FROM contact_messages WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: view_messages.php");
    exit();
}

// Fetch all messages, newest first
$stmt = $pdo->query("SELECT * FROM contact_messages ORDER BY submitted_at DESC");
$messages = $stmt->fetchAll();

include 'includes/header.php';
?>
<section class="section">
    <div class="container">
        <div class="form-container" style="max-width:1000px;">
            <h2 class="section-title">Contact Messages</h2>
            <?php if(empty($messages)): ?>
                <div class="alert alert-info">No messages yet.</div>
            <?php else: ?>
                <div class="table-container">
                    <table class="members-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Message (click to read)</th>
                                <th>Submitted</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($messages as $msg): ?>
                            <tr>
                                <td><?php echo $msg['id']; ?></td>
                                <td><?php echo htmlspecialchars($msg['name']); ?></td>
                                <td><?php echo htmlspecialchars($msg['email']); ?></td>
                                <td>
                                    <a href="#" class="view-message-link" 
                                       data-id="<?php echo $msg['id']; ?>"
                                       data-name="<?php echo htmlspecialchars($msg['name']); ?>"
                                       data-email="<?php echo htmlspecialchars($msg['email']); ?>"
                                       data-message="<?php echo htmlspecialchars($msg['message']); ?>"
                                       data-date="<?php echo date('Y-m-d H:i', strtotime($msg['submitted_at'])); ?>"
                                       data-read="<?php echo $msg['is_read']; ?>">
                                        <?php echo htmlspecialchars(substr($msg['message'], 0, 60)); ?>...
                                    </a>
                                 </td>
                                <td><?php echo date('Y-m-d H:i', strtotime($msg['submitted_at'])); ?></td>
                                <td class="status-cell" data-id="<?php echo $msg['id']; ?>">
                                    <?php echo $msg['is_read'] ? '<span style="color:green;">Read</span>' : '<span style="color:red;">Unread</span>'; ?>
                                </td>
                                <td>
                                    <a href="?delete=<?php echo $msg['id']; ?>" class="btn-text" style="color: #c00;" onclick="return confirm('Delete this message?');">Delete</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Modal to view full message -->
<div id="messageModal" class="modal">
    <div class="modal-content" style="max-width: 600px;">
        <span class="close-modal">&times;</span>
        <h3>Message Details</h3>
        <p><strong>Name:</strong> <span id="modalName"></span></p>
        <p><strong>Email:</strong> <span id="modalEmail"></span></p>
        <p><strong>Submitted:</strong> <span id="modalDate"></span></p>
        <p><strong>Message:</strong></p>
        <div id="modalMessage" style="background: #f9f9f9; padding: 15px; border-radius: 8px; margin-top: 5px;"></div>
        <div style="margin-top: 20px; text-align: right;">
            <button class="btn-text" id="closeModalBtn">Close</button>
        </div>
    </div>
</div>

<style>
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
    margin: 0;
    font-family: inherit;
    font-size: 0.9rem;
    font-weight: 500;
    color: var(--gold, #C7A04B);
    cursor: pointer;
    transition: color 0.2s, text-decoration 0.2s;
    text-decoration: none;
    display: inline-block;
}
.btn-text:hover {
    color: var(--gold-light, #DDB76C);
    text-decoration: underline;
}
</style>

<script>
// Get modal elements
const modal = document.getElementById('messageModal');
const closeSpan = document.querySelector('.close-modal');
const closeBtn = document.getElementById('closeModalBtn');

function openModal(name, email, message, date) {
    document.getElementById('modalName').innerText = name;
    document.getElementById('modalEmail').innerText = email;
    document.getElementById('modalDate').innerText = date;
    document.getElementById('modalMessage').innerHTML = message.replace(/\n/g, '<br>');
    modal.style.display = 'flex';
}

function closeModal() {
    modal.style.display = 'none';
}

// Mark message as read via AJAX
async function markAsRead(messageId, rowStatusCell) {
    try {
        const response = await fetch('mark_message_read.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'id=' + encodeURIComponent(messageId)
        });
        const data = await response.json();
        if (data.success) {
            // Update status cell to "Read" (green)
            if (rowStatusCell) {
                rowStatusCell.innerHTML = '<span style="color:green;">Read</span>';
            }
        }
    } catch (err) {
        console.error('Error marking as read:', err);
    }
}

// Handle click on message preview link
document.querySelectorAll('.view-message-link').forEach(link => {
    link.addEventListener('click', async function(e) {
        e.preventDefault();
        const messageId = this.getAttribute('data-id');
        const name = this.getAttribute('data-name');
        const email = this.getAttribute('data-email');
        const message = this.getAttribute('data-message');
        const date = this.getAttribute('data-date');
        const isRead = this.getAttribute('data-read') === '1';

        // Find the status cell in the same row
        const row = this.closest('tr');
        const statusCell = row.querySelector('.status-cell');

        // If not already read, mark as read
        if (!isRead) {
            await markAsRead(messageId, statusCell);
            // Update data-read attribute on link to avoid marking again
            this.setAttribute('data-read', '1');
        }

        // Open modal with message details
        openModal(name, email, message, date);
    });
});

// Close modal events
closeSpan.addEventListener('click', closeModal);
closeBtn.addEventListener('click', closeModal);
window.addEventListener('click', (e) => {
    if (e.target === modal) closeModal();
});
</script>

<?php include 'includes/footer.php'; ?>