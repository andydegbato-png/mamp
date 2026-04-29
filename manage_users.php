<?php
// manage_users.php
require_once 'includes/config.php';
if(!isLoggedIn()) redirect('login.php');

// Only users with 'admin' role can manage other users
if($_SESSION['admin_role'] !== 'admin') {
    die("Access denied. Only system administrators can manage users.");
}

$message = '';
$error = '';

// Handle Add User
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $username = trim($_POST['username']);
    $full_name = trim($_POST['full_name']);
    $role = $_POST['role'];
    $password = $_POST['password'];
    $confirm = $_POST['confirm_password'];
    
    if(empty($username) || empty($full_name) || empty($password)) {
        $error = "All fields are required.";
    } elseif($password !== $confirm) {
        $error = "Passwords do not match.";
    } else {
        // Check if username already exists
        $stmt = $pdo->prepare("SELECT id FROM admin_users WHERE username = ?");
        $stmt->execute([$username]);
        if($stmt->fetch()) {
            $error = "Username already exists.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO admin_users (username, password_hash, full_name, role) VALUES (?, ?, ?, ?)");
            if($stmt->execute([$username, $hash, $full_name, $role])) {
                $message = "User <strong>$username</strong> added successfully.";
            } else {
                $error = "Database error.";
            }
        }
    }
}

// Handle Change Password
if(isset($_GET['change_pw'])) {
    $user_id = intval($_GET['change_pw']);
    // Show form (handled later)
}

if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_pw') {
    $user_id = intval($_POST['user_id']);
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_new_password'];
    if($new_password !== $confirm_password) {
        $error = "New passwords do not match.";
    } elseif(strlen($new_password) < 6) {
        $error = "Password must be at least 6 characters.";
    } else {
        $hash = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE admin_users SET password_hash = ? WHERE id = ?");
        if($stmt->execute([$hash, $user_id])) {
            $message = "Password updated successfully.";
        } else {
            $error = "Failed to update password.";
        }
    }
}

// Handle Delete User
if(isset($_GET['delete'])) {
    $delete_id = intval($_GET['delete']);
    // Prevent deleting own account
    if($delete_id == $_SESSION['admin_id']) {
        $error = "You cannot delete your own account.";
    } else {
        $stmt = $pdo->prepare("DELETE FROM admin_users WHERE id = ?");
        if($stmt->execute([$delete_id])) {
            $message = "User deleted permanently.";
        } else {
            $error = "Delete failed.";
        }
    }
}

// Fetch all users
$users = $pdo->query("SELECT id, username, full_name, role, created_at FROM admin_users ORDER BY id")->fetchAll();

include 'includes/header.php';
?>
<style>
/* Text button style (same as other admin pages) */
.btn-text {
    background: none !important;
    border: none !important;
    padding: 0 !important;
    margin: 0 8px 0 0 !important;
    font-family: inherit !important;
    font-size: 0.9rem !important;
    font-weight: 500 !important;
    color: var(--gold, #C7A04B) !important;
    cursor: pointer !important;
    transition: color 0.2s, text-decoration 0.2s !important;
    text-decoration: none !important;
    display: inline-block !important;
}
.btn-text:hover {
    color: var(--gold-light, #DDB76C) !important;
    text-decoration: underline !important;
}
/* For submit buttons */
button.btn-text {
    background: none !important;
    border: none !important;
    padding: 0 !important;
    margin: 0 !important;
    font-weight: 500 !important;
}
.table-container .btn-text {
    margin-right: 12px;
}
</style>

<section class="section">
    <div class="container">
        <div class="form-container" style="max-width:1000px;">
            <h2 class="section-title">User Management</h2>
            <?php if($message): ?><div class="alert alert-success"><?php echo $message; ?></div><?php endif; ?>
            <?php if($error): ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>
            
            <!-- Add New User Form -->
            <div style="background:#f9f9f9; padding:20px; border-radius:12px; margin-bottom:40px;">
                <h3 style="color: var(--gold); margin-bottom:20px;">Add New User</h3>
                <form method="POST">
                    <input type="hidden" name="action" value="add">
                    <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(200px,1fr)); gap:15px;">
                        <div class="form-group"><label>Username</label><input type="text" name="username" required></div>
                        <div class="form-group"><label>Full Name</label><input type="text" name="full_name" required></div>
                        <div class="form-group"><label>Role</label>
                            <select name="role" required>
                                <option value="staff">Staff</option>
                                <option value="finance">Finance</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <div class="form-group"><label>Password</label><input type="password" name="password" required></div>
                        <div class="form-group"><label>Confirm Password</label><input type="password" name="confirm_password" required></div>
                    </div>
                    <button type="submit" class="btn-text" style="margin-top:15px;">Add User</button>
                </form>
            </div>
            
            <!-- Existing Users Table -->
            <h3 style="color: var(--gold); margin-bottom:20px;">Existing Users</h3>
            <div class="table-container">
                <table class="members-table">
                    <thead>
                        <tr>
                            <th>ID</th><th>Username</th><th>Full Name</th><th>Role</th><th>Created</th><th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($users as $u): ?>
                        <tr>
                            <td><?php echo $u['id']; ?></td>
                            <td><?php echo htmlspecialchars($u['username']); ?></td>
                            <td><?php echo htmlspecialchars($u['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($u['role']); ?></td>
                            <td><?php echo date('Y-m-d', strtotime($u['created_at'])); ?></td>
                            <td style="display:flex; gap:8px; flex-wrap:wrap;">
                                <a href="?change_pw=<?php echo $u['id']; ?>" class="btn-text">Change Password</a>
                                <?php if($u['id'] != $_SESSION['admin_id']): ?>
                                    <a href="?delete=<?php echo $u['id']; ?>" class="btn-text" style="color:#c00;" onclick="return confirm('Delete this user?');">Delete</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Change Password Modal (inline form) -->
            <?php if(isset($_GET['change_pw'])): 
                $user_id = intval($_GET['change_pw']);
                $stmt = $pdo->prepare("SELECT full_name, username FROM admin_users WHERE id = ?");
                $stmt->execute([$user_id]);
                $user = $stmt->fetch();
                if($user):
            ?>
            <hr style="margin: 30px 0;">
            <div style="background:#f0f0f0; padding:20px; border-radius:12px;">
                <h3>Change Password for: <?php echo htmlspecialchars($user['full_name']); ?> (<?php echo htmlspecialchars($user['username']); ?>)</h3>
                <form method="POST">
                    <input type="hidden" name="action" value="change_pw">
                    <input type="hidden" name="user_id" value="<?php echo $user_id; ?>">
                    <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(250px,1fr)); gap:15px;">
                        <div class="form-group"><label>New Password</label><input type="password" name="new_password" required></div>
                        <div class="form-group"><label>Confirm New Password</label><input type="password" name="confirm_new_password" required></div>
                    </div>
                    <button type="submit" class="btn-text">Update Password</button>
                    <a href="manage_users.php" class="btn-text" style="margin-left:10px;">Cancel</a>
                </form>
            </div>
            <?php endif; endif; ?>
        </div>
    </div>
</section>
<?php include 'includes/footer.php'; ?>