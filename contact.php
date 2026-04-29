<?php
// contact.php
require_once 'includes/config.php';
include 'includes/header.php';

$success = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitizeInput($_POST['name']);
    $email = sanitizeInput($_POST['email']);
    $message = sanitizeInput($_POST['message']);

    if (empty($name) || empty($email) || empty($message)) {
        $error = 'Please fill in all fields.';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO contact_messages (name, email, message) VALUES (?, ?, ?)");
            $stmt->execute([$name, $email, $message]);
            $success = 'Your message has been sent. We will get back to you soon.';
        } catch (PDOException $e) {
            $error = 'Could not save your message. Please try again later.';
        }
    }
}

// Count unread messages for privileged users
$unreadCount = 0;
if (isLoggedIn() && isset($_SESSION['admin_role']) && ($_SESSION['admin_role'] == 'admin' || $_SESSION['admin_role'] == 'finance')) {
    $stmt = $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE is_read = 0");
    $unreadCount = $stmt->fetchColumn();
}
?>

<section class="section">
    <div class="container">
        <h2 class="section-title">Contact Us</h2>
        
        <!-- View Messages text link – only for admin/finance users, no oval background -->
        <?php if (isLoggedIn() && isset($_SESSION['admin_role']) && ($_SESSION['admin_role'] == 'admin' || $_SESSION['admin_role'] == 'finance')): ?>
            <div style="text-align: right; margin-bottom: 20px;">
                <a href="view_messages.php" class="btn-text" style="display: inline-flex; align-items: center; gap: 8px; font-size: 1rem;">
                    📬 View Messages
                    <?php if ($unreadCount > 0): ?>
                        <span style="background: #c00; color: white; border-radius: 20px; padding: 2px 8px; font-size: 0.75rem; line-height: 1.4;">
                            <?php echo $unreadCount; ?> unread
                        </span>
                    <?php endif; ?>
                </a>
            </div>
        <?php endif; ?>

        <div class="footer-grid" style="max-width:800px;margin:0 auto;">
            <div class="footer-col"><h3>Visit Us</h3><p>Mamprobi, Accra - Ghana<br>Opposite Mamprobi Police Station</p></div>
            <div class="footer-col"><h3>Call Us</h3><p>+233 30 123 4567<br>+233 24 123 4567</p></div>
            <div class="footer-col"><h3>Email Us</h3><p>info@epcmamprobi.org<br>pastor@epcmamprobi.org</p></div>
        </div>

        <div class="form-container" style="margin-top:40px;">
            <h3>Send us a message</h3>
            <?php if($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php elseif($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            <form method="POST">
                <div class="form-group"><input type="text" name="name" placeholder="Your Name" required></div>
                <div class="form-group"><input type="email" name="email" placeholder="Your Email" required></div>
                <div class="form-group"><textarea name="message" rows="5" placeholder="Your Message" required></textarea></div>
                <button type="submit" class="btn">Send Message</button>
            </form>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>