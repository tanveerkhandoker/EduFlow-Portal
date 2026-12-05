<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="style.css?v=7">
<link rel="stylesheet" href="assets/css/mobile.css?v=7">

<!-- MOBILE-ONLY TOP ROYAL BLUE UTILITY STRIP (Matches Mobile Reference) -->
<div class="eu-mobile-utility">
    <div class="eu-m-hotline">
        📞 Hunting Number: 096 40 EDUFLOW (338356)
    </div>
    <div class="eu-m-links">
        <a href="portal_info.php?topic=fee-calculator">Tuition Fee Calculator</a>
        <a href="register.php">Online Admission</a>
        <a href="login.php?role=student">Result Archive</a>
    </div>
    <a href="login.php?role=student" class="eu-m-erp-btn">➜ MYEU ERP</a>
</div>

<!-- 1. TOP HEADER (Royal Blue on Desktop | White Logo + Hamburger Bar on Mobile) -->
<header class="eu-topbar">
    <div class="eu-brand-bar">
        <a href="index.php" class="eu-logo-box">
            <img src="assets/images/logo.png" alt="EduFlow University Logo">
            <div class="eu-logo-text">
                <h1>EduFlow<br>University</h1>
                <span>Excellence in Higher Education and Research</span>
            </div>
        </a>

        <button type="button" class="eu-hamburger-btn" aria-label="Open Menu" onclick="document.querySelector('.eu-navbar').classList.toggle('mobile-open')">
            ☰
        </button>
    </div>

    <div class="eu-topbar-right">
        <div class="eu-search-row">
            <form class="eu-search-form" action="portal_info.php" method="GET">
                <input type="text" name="q" placeholder="Search departments, offices, programs...">
                <button type="submit" style="background:none; border:none; color:#facc15; font-size:16px; cursor:pointer;">🔍</button>
            </form>

            <div class="eu-hotline">
                📞 Hunting Number: 096 40 EDUFLOW (338356)
            </div>
        </div>

        <div class="eu-quick-links">
            <a href="portal_info.php?topic=fee-calculator">Tuition Fee Calculator</a>
            <a href="register.php">Online Admission</a>
            <a href="login.php?role=student">Result ▾</a>
            <a href="portal_info.php?topic=library">Library</a>
            <a href="about.php#campus">EU Bus Service</a>
            <a href="index.php#news">Newsletter</a>
            <a href="login.php?role=student">Online Payment</a>
            <a href="portal_info.php?topic=registrar">Apostille</a>
            <a href="portal_info.php?topic=forms">All Forms</a>
            <a href="portal_info.php?topic=convocation" class="eu-yellow-link">Convocation Registration</a>
            <a href="login.php?role=student" class="eu-erp-btn">➜ MYEU ERP</a>
        </div>
    </div>
</header>

<!-- 2. MAIN NAVIGATION BAR (Horizontal on Desktop | Collapsible Drawer on Mobile) -->
<nav class="eu-navbar">
    <!-- Mobile Search Inside Drawer -->
    <form class="eu-mobile-drawer-search" action="portal_info.php" method="GET">
        <input type="text" name="q" placeholder="Search departments, offices, programs...">
        <button type="submit">🔍</button>
    </form>

    <ul class="eu-nav-list">
        <li class="eu-nav-item"><a href="index.php">HOME</a></li>

        <!-- ABOUT -->
        <li class="eu-nav-item">
            <a href="about.php">ABOUT ▾</a>
            <div class="eu-dropdown">
                <a href="about.php#overview">About EU</a>
                <a href="about.php#overview">Mission, Vision & Motto</a>
                <a href="about.php#features">Overview, Features & Facilities</a>
                <a href="about.php#features">Our Unique Features</a>
                <a href="portal_info.php?topic=quality-policy">Quality Policy & Accreditation</a>
                <a href="about.php#campus">Explore Our Campus</a>
                <a href="about.php#campus">EU Bus Service & Campus Life</a>
            </div>
        </li>

        <!-- ACADEMIC -->
        <li class="eu-nav-item">
            <a href="cse.php">ACADEMIC ▾</a>
            <div class="eu-dropdown">
                <a href="portal_info.php?topic=schools">Schools & Faculties</a>
                <a href="portal_info.php?topic=undergrad">Undergraduate Programs</a>
                <a href="portal_info.php?topic=graduate">Graduate Programs</a>
                <a href="dashboard.php">Research & Innovation (OOP Lab)</a>
                <a href="portal_info.php?topic=iqac">IQAC — Quality Assurance Cell</a>
                <a href="portal_info.php?topic=calendar">Academic Calendar & Grading</a>
            </div>
        </li>

        <!-- DEPARTMENT -->
        <li class="eu-nav-item has-mega">
            <a href="cse.php">DEPARTMENT ▾</a>
            <div class="eu-mega-dropdown">
                <a href="cse.php">Department of Computer Science and Engineering</a>
                <a href="portal_info.php?topic=dept-eee">Department of Electrical and Electronic Engineering</a>
                <a href="portal_info.php?topic=dept-bba">Department of Business Administration</a>
                <a href="portal_info.php?topic=dept-civil">Department of Civil Engineering</a>
                <a href="portal_info.php?topic=dept-english">Department of English</a>
                <a href="portal_info.php?topic=dept-law">Department of Law</a>
                <a href="portal_info.php?topic=dept-textile">Department of Textile Engineering</a>
                <a href="portal_info.php?topic=dept-fdt">Department of Fashion Design and Technology</a>
                <a href="portal_info.php?topic=dept-math">Department of Mathematics</a>
                <a href="portal_info.php?topic=dept-physics">Department of Physics</a>
                <a href="portal_info.php?topic=dept-bangla">Department of Bangla</a>
                <a href="portal_info.php?topic=dept-education">Department of Education</a>
                <a href="portal_info.php?topic=dept-islamic">Department of Islamic Studies</a>
                <a href="portal_info.php?topic=dept-pe">Department of Physical Education</a>
                <a href="index.php#departments">Live SQL Course Directory →</a>
            </div>
        </li>

        <!-- ADMISSION -->
        <li class="eu-nav-item">
            <a href="register.php">ADMISSION ▾</a>
            <div class="eu-dropdown">
                <a href="about.php#features">Why Study at EU</a>
                <a href="register.php">Online Admission (SMTP OTP)</a>
                <a href="portal_info.php?topic=scholarship">Spring 2027 Scholarship Policy</a>
                <a href="portal_info.php?topic=entry-req">Entry Requirements & Credit Transfer</a>
                <a href="portal_info.php?topic=fee-calculator">Tuition & Fees Calculator</a>
                <a href="login.php?role=student">Online Payment & Invoice</a>
            </div>
        </li>

        <!-- ADMINISTRATION -->
        <li class="eu-nav-item has-mega">
            <a href="it_office.php">ADMINISTRATION ▾</a>
            <div class="eu-mega-dropdown">
                <a href="portal_info.php?topic=founder">Office of the Founder</a>
                <a href="it_office.php">Office of IT</a>
                <a href="portal_info.php?topic=logistics">Office of Logistics & Procurement</a>
                <a href="portal_info.php?topic=trustees">Office of the Board of Trustees</a>
                <a href="portal_info.php?topic=pr">Office of Public Relations</a>
                <a href="portal_info.php?topic=student-affairs">Office of Student Services & Probation</a>
                <a href="about.php#vc">Office of the Vice-Chancellor</a>
                <a href="portal_info.php?topic=hr">Faculty & HR Office</a>
                <a href="portal_info.php?topic=internal-affairs">Office of Internal Affairs</a>
                <a href="portal_info.php?topic=treasurer">Office of the Treasurer</a>
                <a href="portal_info.php?topic=international">Office of International Affairs</a>
                <a href="portal_info.php?topic=audit">Office of Internal Audit</a>
                <a href="portal_info.php?topic=registrar">Office of the Registrar</a>
                <a href="portal_info.php?topic=student-affairs">Office of Student Affairs</a>
                <a href="portal_info.php?topic=legal">Office of Compliance & Legal Affairs</a>
                <a href="portal_info.php?topic=exam-controller">Office of the Controller of Examinations</a>
                <a href="portal_info.php?topic=medical">Medical & Emergency Center</a>
                <a href="about.php#campus">Office of Transport & Housing</a>
                <a href="portal_info.php?topic=proctor">Office of the Proctor</a>
                <a href="portal_info.php?topic=mental-health">Mental Health & Counseling Unit</a>
                <a href="portal_info.php?topic=ranking">Institutional Ranking Cell</a>
            </div>
        </li>

        <!-- TEACHERS -->
        <li class="eu-nav-item">
            <a href="login.php?role=teacher">TEACHERS ▾</a>
            <div class="eu-dropdown">
                <a href="login.php?role=teacher">Faculty Portal Sign In</a>
                <a href="login.php?role=teacher">Upload Lecture Notes & Materials</a>
                <a href="cse.php#chairman">CSE Faculty Directory</a>
            </div>
        </li>

        <li class="eu-nav-item"><a href="portal_info.php?topic=sustainability">SUSTAINABILITY</a></li>

        <!-- JOURNAL & PUBLICATION -->
        <li class="eu-nav-item">
            <a href="portal_info.php?topic=journal">JOURNAL & PUBLICATION ▾</a>
            <div class="eu-dropdown">
                <a href="portal_info.php?topic=journal">EU Journal of Science & Engineering</a>
                <a href="dashboard.php">Faculty Research & Lab Repository</a>
            </div>
        </li>

        <!-- ALUMNI -->
        <li class="eu-nav-item">
            <a href="portal_info.php?topic=alumni">ALUMNI ▾</a>
            <div class="eu-dropdown">
                <a href="portal_info.php?topic=alumni">EU Alumni Association</a>
                <a href="register.php">Alumni Network Registration</a>
            </div>
        </li>

        <!-- CAREER -->
        <li class="eu-nav-item">
            <a href="portal_info.php?topic=career">CAREER ▾</a>
            <div class="eu-dropdown">
                <a href="portal_info.php?topic=career">Career Placement & Internships</a>
                <a href="portal_info.php?topic=hr">Faculty & Staff Recruitment</a>
            </div>
        </li>

        <!-- CONVOCATION -->
        <li class="eu-nav-item">
            <a href="portal_info.php?topic=convocation">CONVOCATION ▾</a>
            <div class="eu-dropdown">
                <a href="portal_info.php?topic=convocation">Convocation Guidelines & Schedule</a>
                <a href="register.php">Online Convocation Registration</a>
            </div>
        </li>
    </ul>
</nav>

<script>
document.querySelectorAll('.eu-nav-item > a').forEach(function(link) {
    link.addEventListener('click', function(e) {
        if (window.innerWidth <= 992 && this.nextElementSibling) {
            e.preventDefault();
            this.parentElement.classList.toggle('open-sub');
        }
    });
});
</script>