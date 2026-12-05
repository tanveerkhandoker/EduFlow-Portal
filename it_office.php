<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Office of IT | EduFlow University (EU)</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include 'includes/header.php'; ?>

<div class="eu-dept-hero">
    <h1>Office of IT</h1>
    <div class="eu-breadcrumb"><a href="index.php">Home</a> / Administration / Office of IT</div>
</div>

<!-- Angled Sub-Navigation Tabs -->
<div class="eu-subnav">
    <a href="#about-it" class="active">About</a>
    <a href="#software-unit">Software Unit</a>
    <a href="#network-unit">Networking & Hardware Unit</a>
    <a href="#staff-directory">Staff Directory</a>
</div>

<div class="eu-page-wrap">

    <!-- About Office of IT -->
    <section id="about-it" class="eu-prose" style="margin-bottom:36px;">
        <h2 class="eu-section-heading">Office of IT</h2>
        <p>The Office of IT at EduFlow University (EU) leads digital transformation, enterprise software engineering, and campus-wide network infrastructure. Dedicated to reliability, cybersecurity, and accessibility, our division delivers integrated technology solutions supporting teaching, academic research, and university administration.</p>
        <p>From managing the <strong>MyEU ERP</strong> academic portal and automated tuition invoicing to maintaining high-speed campus fiber connectivity and smart laboratories, the Office of IT empowers students, faculty members, and administrative offices with responsive technical support.</p>
        <p style="margin-top:12px;">
            <strong>To reach the Office of IT, kindly email us at:</strong>
            <a href="mailto:it@eduflow.edu.bd" style="color:#00469b; font-weight:700;">✉ it@eduflow.edu.bd</a>
        </p>
        <p style="text-align:right; color:#00469b; font-size:12.5px; font-weight:700;">
            🕑 Last updated: December 5, 2026
        </p>
    </section>

    <!-- Software Unit & Networking Unit -->
    <div class="grid-2" style="margin-bottom:36px;">
        <div class="card" id="software-unit">
            <h3>Software Development & ERP Unit</h3>
            <p style="font-size:14px; color:#334155; margin-bottom:10px;">
                Designs, maintains, and secures EduFlow University's web applications and academic databases:
            </p>
            <ul style="padding-left:18px; font-size:13.5px; color:#475569; line-height:1.8;">
                <li><strong>MyEU ERP Portal:</strong> Role-based Student, Faculty, and Admin dashboards.</li>
                <li><strong>Online Admission & SMTP 2FA:</strong> Automated applicant verification and student ID generation.</li>
                <li><strong>Digital Tuition & Invoicing:</strong> Real-time fee calculation and verifiable PDF receipts.</li>
                <li><strong>API & Data Feeds:</strong> Structured JSON/XML institutional reporting services.</li>
            </ul>
        </div>

        <div class="card" id="network-unit">
            <h3>Networking & Hardware Infrastructure Unit</h3>
            <p style="font-size:14px; color:#334155; margin-bottom:10px;">
                Manages physical servers, campus-wide Wi-Fi, and laboratory computing hardware:
            </p>
            <ul style="padding-left:18px; font-size:13.5px; color:#475569; line-height:1.8;">
                <li><strong>Campus Backbone:</strong> Gigabit fiber-optic network with redundant ISP failover.</li>
                <li><strong>Smart Labs & Classrooms:</strong> Maintenance of 56 computing, Apple, and AI research labs.</li>
                <li><strong>Information Security:</strong> Firewall enforcement, encrypted TLS sockets, and daily backups.</li>
                <li><strong>Helpdesk Support:</strong> On-campus technical assistance for students and faculty.</li>
            </ul>
        </div>
    </div>

    <!-- Staff Directory -->
    <section id="staff-directory">
        <h2 class="eu-section-heading">Office of IT — Staff Directory</h2>
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Designation</th>
                    <th>Unit</th>
                    <th>Official Email</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><b>Engr. Tanveer Khandoker</b></td>
                    <td>Director & Lead Systems Architect</td>
                    <td>Office of IT (Head)</td>
                    <td>director.it@eduflow.edu.bd</td>
                </tr>
                <tr>
                    <td><b>Md. Harun-Ar-Rashid</b></td>
                    <td>Senior Software Engineer (MyEU ERP)</td>
                    <td>Software Unit</td>
                    <td>erp.support@eduflow.edu.bd</td>
                </tr>
                <tr>
                    <td><b>Nusrat Jahan</b></td>
                    <td>Database & Security Administrator</td>
                    <td>Software Unit</td>
                    <td>dbadmin@eduflow.edu.bd</td>
                </tr>
                <tr>
                    <td><b>Rafiqul Islam</b></td>
                    <td>Senior Network & Infrastructure Engineer</td>
                    <td>Networking & Hardware Unit</td>
                    <td>network@eduflow.edu.bd</td>
                </tr>
            </tbody>
        </table>
    </section>

</div>

<?php include 'includes/footer.php'; ?>

</body>
</html>