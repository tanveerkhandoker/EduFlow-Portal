<?php
require_once 'config/db.php';

// Fetch live courses & materials from SQLite database
$courses = $pdo->query("SELECT * FROM courses ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
$materials = $pdo->query("SELECT m.*, c.course_code FROM materials m JOIN courses c ON m.course_id = c.id ORDER BY m.id DESC LIMIT 4")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduFlow University | Academic & MyEU ERP Portal</title>
    <link rel="stylesheet" href="style.css?v=11">
    <link rel="stylesheet" href="assets/css/mobile.css?v=11">
</head>
<body>

<!-- 1 & 2. SHARED ROYAL BLUE HEADER & WHITE NAVIGATION MEGA-MENU -->
<?php include 'includes/header.php'; ?>

<!-- 3. FULL-WIDTH HERO BANNER SLIDER -->
<section class="uu-slider">
    <div class="uu-slide active">
        <img src="assets/images/banner1.jpg" alt="EduFlow University Campus Banner">
        <div class="uu-slide-overlay">
            <span style="color:#fbbf24; font-weight:700; letter-spacing:1px; margin-bottom:8px;">ADMISSIONS OPEN SPRING 2027</span>
            <h2>Shaping Future Leaders at EduFlow University</h2>
            <p>Access live academic courses, enroll online with instant invoice receipts, and collaborate through our unified Student, Teacher, and Admin portals.</p>
            <div>
                <a href="register.php" class="btn btn-gold">Apply & Verify via SMTP</a>
                <a href="login.php?role=student" class="btn" style="margin-left:10px; border:1px solid #fff;">Sign in to MyEU ERP</a>
            </div>
        </div>
    </div>

    <div class="uu-slide">
        <img src="assets/images/banner2.jpg" alt="EduFlow University Engineering Banner">
        <div class="uu-slide-overlay">
            <span style="color:#fbbf24; font-weight:700; letter-spacing:1px; margin-bottom:8px;">DEPARTMENT OF COMPUTER SCIENCE & ENGINEERING</span>
            <h2>Full-Stack Academic & Course Management Portal</h2>
            <p>Built with PHP OOP, SQLite Database, jQuery AJAX Live Search, SMTP Two-Factor Verification, and Tuition Fee Invoicing.</p>
            <div>
                <a href="login.php?role=student" class="btn btn-gold">Student Portal</a>
                <a href="login.php?role=teacher" class="btn" style="margin-left:10px; border:1px solid #fff;">Teacher Portal</a>
                <a href="login.php?role=admin" class="btn" style="margin-left:10px; border:1px solid #fff;">Admin Panel</a>
            </div>
        </div>
    </div>

    <button class="uu-slide-arrow uu-prev" onclick="changeSlide(-1)">❮</button>
    <button class="uu-slide-arrow uu-next" onclick="changeSlide(1)">❯</button>

    <div class="uu-dots">
        <span class="uu-dot active" onclick="goToSlide(0)"></span>
        <span class="uu-dot" onclick="goToSlide(1)"></span>
    </div>
</section>

<!-- 4. RUNNING NOTICE BAR -->
<div class="eu-notice-strip">
    <span class="eu-notice-badge">🔔 NOTICE:</span>
    <div class="eu-notice-track">
        <div class="eu-notice-scroll">
            📢 EduFlow University Admissions Open Spring 2027 | Up to 100% Scholarship Available | Programs: CSE, EEE, Civil, BBA, English, Law & Architecture | Online Course Registration & Tuition Fee Invoice Portal (MyEU ERP) is now LIVE!
        </div>
    </div>
</div>

<!-- 5. ABOUT EDUFLOW UNIVERSITY + STATS + CAMPUS PHOTO -->
<section class="uu-section" id="about">
    <div class="uu-about-grid">
        <div class="uu-about-text">
            <div class="uu-subtitle">ABOUT EDUFLOW UNIVERSITY</div>
            <h2 class="uu-heading">Shaping Leaders Since 2003</h2>
            <p>Established in 2003, EduFlow University has been at the forefront of higher education in Bangladesh. Located in the heart of Dhaka, our institution is committed to providing world-class education, fostering innovation, and preparing students for global challenges.</p>
            <p>With modern facilities, distinguished faculty members, and a vibrant campus life, we offer an unparalleled learning experience across engineering, business, arts, and sciences. <a href="about.php" style="color:#0284c7; font-weight:700;">Read More</a></p>

            <div class="uu-stats-grid">
                <div class="uu-stat-box">
                    <h3>35</h3>
                    <span>PROGRAMS</span>
                </div>
                <div class="uu-stat-box">
                    <h3>14</h3>
                    <span>DEPARTMENTS</span>
                </div>
                <div class="uu-stat-box">
                    <h3>32,000+</h3>
                    <span>ALUMNI</span>
                </div>
                <div class="uu-stat-box">
                    <h3>ICONIC</h3>
                    <span>CAMPUS</span>
                </div>
            </div>
        </div>

        <div>
            <img class="uu-campus-img" src="assets/images/campus.jpg" alt="EduFlow University Campus Building">
        </div>
    </div>
</section>

<!-- 6. LATEST NEWS & ACADEMIC HIGHLIGHTS -->
<section class="uu-section uu-bg-light" id="news">
    <h2 class="uu-heading">Latest News</h2>
    <div class="uu-news-grid">
        <div class="uu-news-card">
            <img src="assets/images/news1.jpg" alt="EduFlow News 1">
            <div class="uu-news-body">
                <h4>Department of CSE Hosts Distinguished Lecture on Modern Web Engineering</h4>
                <span class="uu-date">5 DECEMBER, 2026</span>
            </div>
        </div>

        <div class="uu-news-card">
            <img src="assets/images/news2.jpg" alt="EduFlow News 2">
            <div class="uu-news-body">
                <h4>Masterclass on Full-Stack Software Architecture & Cloud Databases</h4>
                <span class="uu-date">3 DECEMBER, 2026</span>
            </div>
        </div>

        <div class="uu-news-card">
            <img src="assets/images/news3.jpg" alt="EduFlow News 3">
            <div class="uu-news-body">
                <h4>EduFlow University Hosts CirKle Gaming Arena & Innovation Fair for Students</h4>
                <span class="uu-date">1 DECEMBER, 2026</span>
            </div>
        </div>
    </div>
</section>

<!-- 7. LIVE SQL COURSES & RECENT LECTURE MATERIALS -->
<section class="eu-section" id="departments">
    <div class="eu-two-col">
        <div class="eu-box-panel">
            <h3>Offered Academic Courses (CSE)</h3>
            <?php foreach ($courses as $c): ?>
                <div class="eu-list-item">
                    <a href="login.php?role=student">
                        <?php echo htmlspecialchars($c['course_code'] . " — " . $c['course_title']); ?> (<?php echo $c['credits']; ?> Credits)
                    </a>
                    <span class="eu-date">INSTRUCTOR: <?php echo strtoupper(htmlspecialchars($c['instructor_name'])); ?></span>
                </div>
            <?php endforeach; ?>
            <div style="margin-top:16px;">
                <a href="login.php?role=student" class="btn btn-sm">Enroll & Pay Online</a>
            </div>
        </div>

        <div class="eu-box-panel">
            <h3>Notice & Faculty Study Materials</h3>
            <?php foreach ($materials as $m): ?>
                <div class="eu-list-item">
                    <a href="login.php?role=student">
                        [<?php echo htmlspecialchars($m['course_code']); ?>] <?php echo htmlspecialchars($m['title']); ?>
                    </a>
                    <span class="eu-date">UPLOADED BY <?php echo strtoupper(htmlspecialchars($m['uploaded_by'])); ?></span>
                </div>
            <?php endforeach; ?>
            <div style="margin-top:16px;">
                <a href="login.php?role=teacher" class="btn btn-gold btn-sm">Teacher Upload Portal</a>
            </div>
        </div>
    </div>
</section>

<!-- 8. SHARED DARK NAVY FOOTER -->
<?php include 'includes/footer.php'; ?>

<script>
let currentSlide = 0;
const slides = document.querySelectorAll('.uu-slide');
const dots = document.querySelectorAll('.uu-dot');

function showSlide(n) {
    slides.forEach(s => s.classList.remove('active'));
    dots.forEach(d => d.classList.remove('active'));
    currentSlide = (n + slides.length) % slides.length;
    slides[currentSlide].classList.add('active');
    dots[currentSlide].classList.add('active');
}

function changeSlide(step) { showSlide(currentSlide + step); }
function goToSlide(index) { showSlide(index); }
setInterval(() => changeSlide(1), 6000);
</script>

</body>
</html>