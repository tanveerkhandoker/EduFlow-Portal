# EduFlow University (EU) — Academic & MyEU ERP Portal

A full-stack, responsive university web portal and enterprise resource planning (**MyEU ERP**) system built with **PHP (OOP)**, **SQLite (PDO)**, **HTML5/CSS3**, and **JavaScript**. Modeled on modern higher-education portals, the platform unifies public academic information with dedicated **Student**, **Faculty**, and **Admin** dashboards.

🔗 **Live Website:** [https://eduflow-bd.free.je](https://eduflow-bd.free.je)

---

## ✨ Key Features

### 1. Public University Portal (`index.php`, `about.php`, `cse.php`, `portal_info.php`)
- **Responsive Desktop & Mobile Header:** Royal blue utility top-bar with live department search, quick links, and inline **MYEU ERP** access on desktop; dedicated utility strip, brand header, and collapsible navigation drawer on mobile devices.
- **3-Column Navy Mega-Menus:** Interactive dropdowns for **Departments**, **Administration**, **Academics**, **Admissions**, **Journals**, and **Convocation**.
- **Hero Banner Slider & Smooth Notice Ticker:** Auto-rotating campus showcase paired with a GPU-accelerated, single-track scrolling notice bar that pauses on hover.
- **Live SQLite Course & Material Feed:** Dynamically displays offered CSE courses and newly uploaded faculty study materials directly on the homepage.

### 2. MyEU Student ERP (`student_panel.php`, `invoice.php`)
- **Academic Dashboard:** Displays **Required Credits**, **Earned Credits**, **Current Credit Load**, and real-time payment adjustment status.
- **Student Profile:** Structured academic and personal records (Student ID, Registration No, UGC ID, Batch, Program, Waiver %, and Contact details).
- **Financial & Payment Dues Ledger:** Multi-semester fee breakdown (Semester Fee, Tuition Fee, Waiver Amount, Redemption, Net Payable, Monthly Payable, and Total Due) with **Online Payment** simulation and printable **Payslip / Invoice** generation.
- **Course Registration & Results:** Live course enrollment, semester grade sheet (CGPA tracking), contact updates, and **EU Bus Service** route schedules.

### 3. MyEU Faculty ERP (`teacher_panel.php`)
- **Faculty Dashboard & Section Management:** Overview of assigned courses, active sections, class schedules, and enrolled student counts.
- **Campus Gate RFID Smart-Card Log:** Real-time **Punch IN / Punch OUT** gate terminal tracking for faculty campus attendance.
- **Student Attendance & Marks Entry:** Interactive section-wise attendance sheet (`Present`, `Absent`, `Late`) and midterm/final grade evaluation table.
- **Study Material Publisher:** Uploads lecture notes and lab sheets directly to the SQLite database for instant student access.

### 4. Security, Authentication & Administration (`register.php`, `verify_otp.php`, `admin_panel.php`, `security_lab.php`)
- **SMTP Two-Factor Verification:** Email OTP verification flow during student admission and registration.
- **Role-Based Access Control:** Separate authenticated sessions for Students, Teachers, and Administrators.
- **AJAX Live Search & Data Export:** Asynchronous search (`api/ajax_search.php`) and structured export (`api/export_data.php`) endpoints, plus an interactive **SQL Injection & XSS Security Lab** (`security_lab.php`).

---

## 🛠️ Tech Stack

- **Backend:** PHP 8+ (Object-Oriented Architecture)
- **Database:** SQLite3 via PHP Data Objects (`PDO`) with prepared statements
- **Frontend:** Semantic HTML5, Modular CSS3 (`style.css` + `assets/css/mobile.css`), Vanilla JavaScript & AJAX
- **Hosting & Version Control:** InfinityFree Web Hosting (`eduflow-bd.free.je`), Google Search Console Indexed, Git & GitHub

---

## 📂 Project Structure

```text
EduFlow-Portal/
├── api/
│   ├── ajax_search.php        # Live search endpoint
│   └── export_data.php        # Data export handler
├── assets/
│   ├── css/
│   │   └── mobile.css         # Desktop mega-menu, ticker & mobile responsive overrides
│   └── images/                # University logo, hero banners, campus & news media
├── classes/
│   └── EduSystem.php          # Core OOP helper class
├── config/
│   ├── db.php                 # SQLite PDO connection & schema initialization
│   └── smtp_mail.php          # SMTP OTP email configuration
├── includes/
│   ├── header.php             # Shared responsive header & navigation bar
│   └── footer.php             # Shared university footer
├── index.php                  # Main university homepage
├── student_panel.php          # MyEU Student ERP portal
├── teacher_panel.php          # MyEU Faculty ERP portal (Attendance & RFID Gate Log)
├── admin_panel.php            # Administrator management panel
├── register.php & verify_otp.php # Admission registration & OTP verification
├── login.php & logout.php     # Role-based authentication
├── invoice.php                # Printable tuition fee invoice & payslip
├── cse.php, about.php, it_office.php, architecture.php, portal_info.php
├── security_lab.php           # Web security demonstration lab
├── style.css                  # Base desktop stylesheet
└── eduflow.sqlite             # SQLite database file