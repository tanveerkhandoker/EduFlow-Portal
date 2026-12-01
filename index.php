<?php
require_once 'config/db.php';
$courses = $pdo->query("SELECT * FROM courses ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>EduFlow University Portal | Academic & Course System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="top-strip">
    <div>Welcome to EduFlow Academic Portal — Department of Computer Science & Engineering</div>
    <div>
        <a href="login.php?role=student">Student Portal</a>
        <a href="login.php?role=teacher">Teacher Portal</a>
        <a href="login.php?role=admin">Admin Panel</a>
    </div>
</div>

<header class="uni-header">
    <div class="uni-brand">
        <h1>EDUFLOW UNIVERSITY</h1>
        <p>Excellence in Higher Education & Web Engineering</p>
    </div>
    <nav class="uni-nav">
        <a href="index.php">Home</a>
        <a href="#programs">Academic Courses</a>
        <a href="dashboard.php">OOP & AJAX Lab</a>
        <a href="security_lab.php">Security Lab</a>
        <a href="register.php">Register (SMTP OTP)</a>
        <a href="login.php?role=student" class="portal-pill">Portal Login</a>
    </nav>
</header>

<section class="hero">
    <h2>Empowering Students, Faculty & Administration</h2>
    <p>Access live academic courses, download faculty lecture materials, and manage university curricula through dedicated Student, Teacher, and Admin portals.</p>
    <div class="portal-buttons">
        <a href="login.php?role=student" class="btn btn-gold">Student Login & Course Registration</a>
        <a href="login.php?role=teacher" class="btn">Teacher Login (Upload Materials)</a>
        <a href="login.php?role=admin" class="btn">Admin Panel Login</a>
    </div>
</section>

<div class="container" id="programs">
    <h2 class="section-title">Offered Academic Courses (Live from SQL Database)</h2>
    <div class="grid-3">
        <?php foreach ($courses as $course): ?>
            <div class="card">
                <span style="background:#e0f2fe; color:#0369a1; padding:3px 8px; border-radius:4px; font-size:12px; font-weight:bold;">
                    <?php echo htmlspecialchars($course['course_code']); ?> • <?php echo $course['credits']; ?> Credits
                </span>
                <h3 style="margin-top:10px;"><?php echo htmlspecialchars($course['course_title']); ?></h3>
                <p style="font-size:14px; color:#475569; margin-bottom:12px;">
                    Department: <b><?php echo htmlspecialchars($course['department']); ?></b><br>
                    Instructor: <?php echo htmlspecialchars($course['instructor_name']); ?>
                </p>
                <a href="login.php?role=student" class="btn btn-sm">Enroll via Student Portal</a>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<footer>
    © <?php echo date("Y"); ?> EduFlow University Portal — Web Programming Course Project (CSEC-422)
</footer>

</body>
</html>