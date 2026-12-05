<?php
require_once 'config/db.php';
$courses = $pdo->query("SELECT * FROM courses ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Department of Computer Science and Engineering | EduFlow University</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include 'includes/header.php'; ?>

<!-- Hero Banner with Breadcrumb -->
<div class="eu-dept-hero">
    <h1>Department of Computer Science and Engineering</h1>
    <div class="eu-breadcrumb"><a href="index.php">Home</a> / Department / Department of Computer Science and Engineering</div>
</div>

<!-- Horizontal Sub-Navigation Bar -->
<div class="eu-subnav">
    <a href="#chairman" class="active">About</a>
    <a href="#programs">Academic</a>
    <a href="register.php">Admission</a>
    <a href="#courses">Courses</a>
    <a href="login.php?role=teacher">Teachers</a>
    <a href="dashboard.php">Research & Labs</a>
    <a href="login.php?role=student">MyEU ERP Portal</a>
</div>

<div class="eu-page-wrap">

    <!-- Chairman's Message + Portrait Card -->
    <section id="chairman" class="eu-chairman-grid">
        <div class="eu-prose">
            <h2 class="eu-section-heading">Chairman's Message</h2>
            <p>Welcome to the Department of Computer Science and Engineering (CSE) at EduFlow University. Since its inception, the department has been dedicated to producing skilled software engineers, researchers, and technology innovators equipped to lead in the rapidly evolving global computing industry.</p>
            <p>The department offers a four-year BSc (Engg.) in Computer Science and Engineering following an Outcome-Based Education (OBE) framework aligned with international standards, alongside flexible evening pathways for diploma holders and an MSc in CSE for advanced specialization.</p>
            <p>Our students gain hands-on experience across specialized laboratories—including web engineering, database systems, artificial intelligence, computer networking, and digital logic labs—supported by dedicated faculty mentors.</p>
        </div>

        <div class="eu-chairman-card">
            <img src="assets/images/news1.jpg" alt="Chairman Department of CSE">
            <h4 style="color:#031d44; font-size:16px;">Chairman</h4>
            <p style="color:#00469b; font-weight:700; font-size:13.5px;">Department of Computer Science & Engineering</p>
            <p style="color:#64748b; font-size:12.5px; margin-top:4px;">EduFlow University</p>
        </div>
    </section>

    <!-- Why EduFlow University & BSc / MSc Overview -->
    <section id="programs" class="eu-prose" style="margin-bottom:36px;">
        <h2 class="eu-section-heading">Why EduFlow University for Computer Science & Engineering?</h2>
        <p>The Department of Computer Science and Engineering at EduFlow University combines theoretical foundations with practical full-stack software development. Students master algorithms, database management, compiler design, web programming, and artificial intelligence through project-driven coursework and continuous lab evaluation.</p>

        <h2 class="eu-section-heading" style="margin-top:26px;">BSc & MSc in CSE</h2>
        <p>EduFlow University provides a complete academic pathway from undergraduate to postgraduate studies. The Bachelor of Science in Computer Science and Engineering builds core competencies in programming, software architecture, and system security, while the Master of Science in CSE empowers graduates to pursue advanced research, data science, and leadership roles in the ICT sector.</p>
    </section>

    <!-- Live SQL Course Table -->
    <section id="courses">
        <h2 class="eu-section-heading">CSE Department Subject & Course List (Live Database)</h2>
        <table>
            <thead>
                <tr>
                    <th>Course Code</th>
                    <th>Course Title</th>
                    <th>Department</th>
                    <th>Credits</th>
                    <th>Instructor</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($courses as $c): ?>
                    <tr>
                        <td><b><?php echo htmlspecialchars($c['course_code']); ?></b></td>
                        <td><?php echo htmlspecialchars($c['course_title']); ?></td>
                        <td><?php echo htmlspecialchars($c['department']); ?></td>
                        <td><?php echo $c['credits']; ?></td>
                        <td><?php echo htmlspecialchars($c['instructor_name']); ?></td>
                        <td><a href="login.php?role=student" class="btn btn-sm">Enroll in MyEU ERP</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>

</div>

<?php include 'includes/footer.php'; ?>

</body>
</html>