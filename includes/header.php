<?php
// includes/header.php
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title><?php echo SITE_NAME; ?> | <?php echo SITE_TAGLINE; ?></title>
    <meta name="description" content="<?php echo SITE_DESCRIPTION; ?>">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@300;400;500;600;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div id="preloader">
    <div class="preloader-gold"></div>
    <div class="preloader-text">EPCG Mamprobi</div>
</div>

<!-- Fullscreen Menu -->
<div class="menu-overlay" id="menuOverlay">
    <div class="menu-header">
        <?php if(isLoggedIn()): ?>
            <a href="logout.php" class="logout-menu-btn" title="Logout">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        <?php else: ?>
            <div></div> <!-- spacer -->
        <?php endif; ?>
        <button class="close-menu" id="closeMenu"><i class="fas fa-times"></i></button>
    </div>
    <nav class="fullscreen-nav">
        <ul class="nav-links">
            <li><a href="index.php">Home</a></li>
            <li><a href="about.php">About Us</a></li>
            <li><a href="ministries.php">Ministries</a></li>
            <li><a href="events.php">Events & Gallery</a></li>
            <li><a href="contact.php">Contact</a></li>
            <?php if(isLoggedIn()): ?>
                <?php if(isset($_SESSION['admin_role']) && ($_SESSION['admin_role'] == 'finance' || $_SESSION['admin_role'] == 'admin')): ?>
                    <li><a href="assessment.php">Pledges </a></li>
                <?php else: ?>
                    <li><a href="dues.php">Pledges</a></li>
                <?php endif; ?>
                <?php if(isset($_SESSION['admin_role']) && $_SESSION['admin_role'] == 'admin'): ?>
                    <li><a href="manage_users.php">Manage Users</a></li>
                <?php endif; ?>
                <li><a href="add_member.php">Add Member</a></li>
                <li><a href="search_member.php">Search Member</a></li>
                <!-- Logout link removed from here – now in top-left -->
            <?php else: ?>
                <li><a href="login.php">Admin Login</a></li>
            <?php endif; ?>
        </ul>
        <div class="menu-footer">
            <div class="social-links-menu">
                <a href="#"><i class="fab fa-facebook-f"></i></a>
                <a href="#"><i class="fab fa-twitter"></i></a>
                <a href="#"><i class="fab fa-instagram"></i></a>
                <a href="#"><i class="fab fa-youtube"></i></a>
            </div>
            <p>© 2024 Evangelical Presbyterian Church, Ghana - Mamprobi</p>
        </div>
    </nav>
</div>

<!-- Main Header -->
<header class="main-header">
    <div class="container">
        <div class="header-inner">
            <div class="logo-area">
                <div class="logo-wrapper">
                    <img src="/mamp/assets/images/eplogo.png" alt="" class="logo-img">
                    <div class="logo-text-wrapper">
                        <h1 class="logo-text">EPCG <span>Mamprobi</span></h1>
                        <p class="logo-tagline">Bringing Light To Where There is Darkness</p>
                    </div>
                </div>
            </div>
            <button class="hamburger" id="hamburgerBtn">
                <span></span><span></span><span></span>
            </button>
        </div>
    </div>
</header>

<main>