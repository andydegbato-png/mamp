<?php
// login.php
require_once 'includes/config.php';
if(isLoggedIn()) redirect('index.php');

$error = '';
if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitizeInput($_POST['username']);
    $password = $_POST['password'];
    $stmt = $pdo->prepare("SELECT * FROM admin_users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    if($user && password_verify($password, $user['password_hash'])) {
        $_SESSION['admin_id'] = $user['id'];
        $_SESSION['admin_name'] = !empty($user['full_name']) ? $user['full_name'] : $user['username'];
        $_SESSION['admin_role'] = $user['role'];
        
        // Always redirect to home page (index.php)
        redirect('index.php');
    } else {
        $error = 'Invalid username or password';
    }
}
include 'includes/header.php';
?>
<section class="section">
    <div class="container">
        <div class="form-container">
            <h2 class="section-title" style="font-size:2rem;">Admin Login</h2>
            <?php if($error): ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>
            <form method="POST">
                <div class="form-group"><label>Username</label><input type="text" name="username" required></div>
                <div class="form-group"><label>Password</label><input type="password" name="password" required></div>
                <button type="submit" class="btn">Login</button>
            </form>
        </div>
    </div>
</section>
<?php include 'includes/footer.php'; ?>