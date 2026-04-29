<?php
// index.php
require_once 'includes/config.php';
include 'includes/header.php';
?>

<section class="hero-slider">
    <div class="slider-container">
        <div class="slide active" style="background-image: linear-gradient(rgba(0,0,0,0.5), rgba(0,0,0,0.5)), url('assets/images/cros.png');">
            <div class="slide-content">
                <h2>Welcome to EPCG Mamprobi</h2>
                <p>Bringing Light To Where There's Darkness</p>
            </div>
        </div>
        <div class="slide" style="background-image: linear-gradient(rgba(0,0,0,0.5), rgba(0,0,0,0.5)), url('assets/images/slide2.jpg');">
            <div class="slide-content">
                <h2>Faith Meets Service</h2>
                <p>Join us in worship and community service</p>
            </div>
        </div>
        <div class="slide" style="background-image: linear-gradient(rgba(0,0,0,0.5), rgba(0,0,0,0.5)), url('assets/images/slide3.jpg');">
            <div class="slide-content">
                <h2>Together in Christ</h2>
                <p>A warm and welcoming church family</p>
            </div>
        </div>
        <button class="slider-btn prev"><i class="fas fa-chevron-left"></i></button>
        <button class="slider-btn next"><i class="fas fa-chevron-right"></i></button>
        <div class="slider-dots"></div>
    </div>
</section>

<section class="section welcome">
    <div class="container">
        <h2 class="section-title">Welcome to Our Church</h2>
        <div class="welcome-text">
            <p>Evangelical Presbyterian Church, Ghana - Mamprobi is a vibrant community of believers dedicated to spreading the gospel and serving our neighbors. We invite you to worship with us, grow in faith, and experience the love of Christ.</p>
        </div>
    </div>
</section>

<section class="parallax-section" style="background-image: url('assets/images/epback.jpg');">
    <div class="container">
        <div class="parallax-content">
            <h3>Join Our Services</h3>
            <p>Sundays at 8:00 AM & 9:00 AM | Wednesdays at 6:00 PM (Bible Study) | Fridays at 7:00 PM (Prayer Meeting)</p>
            <a href="contact.php" class="btn">Get Directions</a>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <h2 class="section-title">Our Ministries</h2>
        <div class="masonry-grid">
            <!-- Children's Ministry -->
            <div class="masonry-item">
                <img src="https://images.unsplash.com/photo-1504052434569-70ad5836ab65?w=600" alt="Children">
                <div class="masonry-content">
                    <h3>Children's Ministry</h3>
                    <p>Nurturing young hearts with the love of Christ through fun and engaging lessons.</p>
                </div>
            </div>
            <!-- Youth Ministry -->
            <div class="masonry-item">
                <img src="https://images.unsplash.com/photo-1481833761820-0509d3217039?w=600" alt="Youth">
                <div class="masonry-content">
                    <h3>Youth Ministry</h3>
                    <p>Empowering the next generation to live boldly for Christ in today's world.</p>
                </div>
            </div>
            <!-- Men's & Women's Ministry -->
            <div class="masonry-item">
                <img src="https://images.unsplash.com/photo-1438032005730-c779502df39b?w=600" alt="Men and Women">
                <div class="masonry-content">
                    <h3>Men's & Women's Ministry</h3>
                    <p>Building strong families through discipleship, fellowship, and mutual support.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Social Media Section – Only Instagram -->
<section class="section social-section">
    <div class="container">
        <h2 class="section-title">Connect With Us</h2>
        <div class="social-grid" style="grid-template-columns: 1fr; max-width: 600px; margin: 0 auto;">
            <!-- Instagram Column -->
            <div class="social-card">
                <h3 class="social-card-title"><i class="fab fa-instagram"></i> Instagram Feed</h3>
                <!-- Elfsight Instagram Widget -->
                <script src="https://elfsightcdn.com/platform.js" async></script>
                <div class="elfsight-app-ceafbdab-821f-4ebb-8b84-daae21860095" data-elfsight-app-lazy></div>
                <p class="social-note">Follow us for daily inspiration and announcements.</p>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>