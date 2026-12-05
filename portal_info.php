<?php
$topic = $_GET['topic'] ?? 'schools';
$searchQuery = trim($_GET['q'] ?? '');

$pages = [
    // Departments
    'dept-eee' => [
        'cat' => 'Department',
        'title' => 'Department of Electrical and Electronic Engineering (EEE)',
        'lead' => 'Advancing power systems, embedded electronics, VLSI design, and renewable energy technologies at EduFlow University (EU).',
        'points' => [
            '4-Year BSc in Electrical and Electronic Engineering (144 Credits, OBE Curriculum)',
            'Specialized Power Electronics, Microprocessor, Digital Signal Processing & High-Voltage Labs',
            'Industry partnerships with national power grids, telecom operators, and automation firms',
            'Dedicated IEEE EU Student Branch hosting robotics and hardware design competitions'
        ],
        'contact' => 'eee@eduflow.edu.bd'
    ],
    'dept-bba' => [
        'cat' => 'Department',
        'title' => 'Department of Business Administration (BBA & MBA)',
        'lead' => 'Developing ethical business leaders, financial analysts, and entrepreneurs equipped for global markets.',
        'points' => [
            'Programs: BBA, Regular MBA, and Executive MBA (EMBA) with Finance, Marketing, HRM & MIS majors',
            'Case-study driven learning, corporate simulation labs, and stock market analysis workshops',
            'Mandatory industry internship and career placement support with leading banks and MNCs'
        ],
        'contact' => 'bba@eduflow.edu.bd'
    ],
    'dept-civil' => [
        'cat' => 'Department',
        'title' => 'Department of Civil Engineering',
        'lead' => 'Training structural, geotechnical, transportation, and environmental engineers to build resilient infrastructure.',
        'points' => [
            'BSc in Civil Engineering with Strength of Materials, Surveying, Hydraulics & Environmental Labs',
            'Hands-on training in AutoCAD, ETABS, SAP2000, and GIS mapping software',
            'Field visits to major bridge, metro rail, and sustainable urban development projects'
        ],
        'contact' => 'civil@eduflow.edu.bd'
    ],
    'dept-english' => [
        'cat' => 'Department',
        'title' => 'Department of English',
        'lead' => 'Fostering critical inquiry, literary scholarship, applied linguistics, and professional communication.',
        'points' => [
            'Programs: BA (Hons) in English and MA in English Literature & ELT',
            'Modern Multimedia Language Lab for phonetics, public speaking, and academic writing',
            'Active Literary Society, Drama Club, and annual university magazine publication'
        ],
        'contact' => 'english@eduflow.edu.bd'
    ],
    'dept-law' => [
        'cat' => 'Department',
        'title' => 'Department of Law (LLB & LLM)',
        'lead' => 'Cultivating legal excellence, constitutional advocacy, and commitment to justice.',
        'points' => [
            'Programs: 4-Year LLB (Hons) and 1-Year LLM in Corporate & International Law',
            'Dedicated Moot Court Room for mock trials, appellate advocacy, and legal aid clinics',
            'Seminars led by senior advocates, judges, and human rights scholars'
        ],
        'contact' => 'law@eduflow.edu.bd'
    ],
    'dept-textile' => [
        'cat' => 'Department',
        'title' => 'Department of Textile Engineering',
        'lead' => 'Supporting Bangladesh’s flagship export sector with sustainable yarn, fabric, wet processing, and apparel engineering.',
        'points' => [
            'BSc in Textile Engineering with Yarn Manufacturing, Weaving, Knitting & Wet Processing Labs',
            'Modern textile testing & quality control instrumentation aligned with global compliance standards',
            'Direct factory attachments and R&D collaboration with leading textile groups'
        ],
        'contact' => 'textile@eduflow.edu.bd'
    ],
    'dept-fdt' => [
        'cat' => 'Department',
        'title' => 'Department of Fashion Design and Technology',
        'lead' => 'Blending creative apparel design, pattern engineering, and digital fashion merchandising.',
        'points' => [
            'BSc in Fashion Design and Technology with CAD Pattern Studios & Garment Construction Labs',
            'Annual EU Fashion Runway & Portfolio Exhibition judged by industry designers'
        ],
        'contact' => 'fdt@eduflow.edu.bd'
    ],
    'dept-math' => [
        'cat' => 'Department',
        'title' => 'Department of Mathematics',
        'lead' => 'Providing foundational analytical modeling, applied statistics, and computational mathematics across all EU schools.',
        'points' => [
            'BSc (Hons) and MSc in Applied Mathematics & Data Analytics',
            'Computational modeling workshops using MATLAB, Python, and R'
        ],
        'contact' => 'math@eduflow.edu.bd'
    ],
    'dept-physics' => [
        'cat' => 'Department',
        'title' => 'Department of Physics',
        'lead' => 'Exploring condensed matter, nanotechnology, optics, and fundamental physical sciences.',
        'points' => [
            'BSc (Hons) and MSc in Physics with Optics, Solid-State, and Nanotechnology Research Labs',
            'Undergraduate research assistantships in clean energy and materials science'
        ],
        'contact' => 'physics@eduflow.edu.bd'
    ],
    'dept-bangla' => [
        'cat' => 'Department',
        'title' => 'Department of Bangla',
        'lead' => 'Preserving and researching Bengali language, heritage, folklore, and contemporary literature.',
        'points' => [
            'BA (Hons) and MA in Bangla Language & Literature',
            'Cultural festivals, recitation workshops, and linguistic research publications'
        ],
        'contact' => 'bangla@eduflow.edu.bd'
    ],
    'dept-education' => [
        'cat' => 'Department',
        'title' => 'Department of Education',
        'lead' => 'Preparing modern educators, curriculum specialists, and academic leaders.',
        'points' => [
            'BEd and MEd programs focused on digital pedagogy, educational psychology, and assessment'
        ],
        'contact' => 'education@eduflow.edu.bd'
    ],
    'dept-islamic' => [
        'cat' => 'Department',
        'title' => 'Department of Islamic Studies',
        'lead' => 'Promoting ethical scholarship, comparative religion, and Islamic history and civilization.',
        'points' => [
            'BA (Hons) and MA in Islamic Studies with emphasis on ethics, social welfare, and heritage'
        ],
        'contact' => 'islamicstudies@eduflow.edu.bd'
    ],
    'dept-pe' => [
        'cat' => 'Department',
        'title' => 'Department of Physical Education & Sports Science',
        'lead' => 'Advancing athletic performance, sports physiology, and campus wellness programs.',
        'points' => [
            'Bachelor of Physical Education (BPEd) and inter-university sports tournament management'
        ],
        'contact' => 'sports@eduflow.edu.bd'
    ],

    // Administrative Offices
    'founder' => [
        'cat' => 'Administration',
        'title' => 'Office of the Founder',
        'lead' => 'Guiding the founding vision of EduFlow University to make quality higher education accessible, innovative, and socially impactful.',
        'points' => [
            'Strategic long-term institutional development and philanthropic scholarship endowments',
            'Oversight of campus expansion and international academic partnerships'
        ],
        'contact' => 'founder.office@eduflow.edu.bd'
    ],
    'trustees' => [
        'cat' => 'Administration',
        'title' => 'Office of the Board of Trustees',
        'lead' => 'The apex policy-making and governing body of EduFlow University ensuring financial stewardship and institutional integrity.',
        'points' => [
            'Approves annual budgets, infrastructure investments, and academic expansion policies',
            'Ensures full compliance with national higher education regulations'
        ],
        'contact' => 'bot@eduflow.edu.bd'
    ],
    'registrar' => [
        'cat' => 'Administration',
        'title' => 'Office of the Registrar',
        'lead' => 'Custodian of official academic records, student admissions, transcripts, apostille verification, and syndicate documentation.',
        'points' => [
            'Student ID issuance, course registration records, and transfer certificates',
            'Degree verification, apostille attestation, and official academic transcripts'
        ],
        'contact' => 'registrar@eduflow.edu.bd'
    ],
    'treasurer' => [
        'cat' => 'Administration',
        'title' => 'Office of the Treasurer & Student Accounts',
        'lead' => 'Managing university finances, tuition fee collection, scholarships, and digital payment invoices.',
        'points' => [
            'Online tuition payment processing (bKash, Nagad, Rocket & Card) via MyEU ERP',
            'Official payment receipt verification and merit scholarship disbursement'
        ],
        'contact' => 'treasurer@eduflow.edu.bd'
    ],
    'exam-controller' => [
        'cat' => 'Administration',
        'title' => 'Office of the Controller of Examinations',
        'lead' => 'Conducting fair, transparent midterm and final examinations, grade processing, and provisional certificate issuance.',
        'points' => [
            'Publishes semester exam schedules, admit cards, and official GPA/CGPA results',
            'Processes grade sheet requests and graduation clearance'
        ],
        'contact' => 'exam@eduflow.edu.bd'
    ],
    'proctor' => [
        'cat' => 'Administration',
        'title' => 'Office of the Proctor',
        'lead' => 'Maintaining a safe, disciplined, and respectful campus environment for all students, faculty, and visitors.',
        'points' => [
            '24/7 campus security coordination, anti-harassment cell, and student code-of-conduct enforcement'
        ],
        'contact' => 'proctor@eduflow.edu.bd'
    ],
    'student-affairs' => [
        'cat' => 'Administration',
        'title' => 'Office of Student Affairs & Services',
        'lead' => 'Supporting student clubs, leadership workshops, academic advising, and co-curricular life at EU.',
        'points' => [
            'Coordinates 20+ student clubs including EU Computer Club, Debate Club, and Cultural Society',
            'Academic probation counseling and peer mentorship programs'
        ],
        'contact' => 'studentaffairs@eduflow.edu.bd'
    ],
    'hr' => [
        'cat' => 'Administration',
        'title' => 'Faculty & Human Resources Office',
        'lead' => 'Recruiting and supporting distinguished educators, researchers, and administrative professionals.',
        'points' => [
            'Faculty onboarding, professional development grants, and service records'
        ],
        'contact' => 'hr@eduflow.edu.bd'
    ],
    'international' => [
        'cat' => 'Administration',
        'title' => 'Office of International Affairs',
        'lead' => 'Building global student exchange programs, joint research MoUs, and international student support.',
        'points' => [
            'Visa assistance, credit transfer partnerships, and international summer school opportunities'
        ],
        'contact' => 'international@eduflow.edu.bd'
    ],
    'medical' => [
        'cat' => 'Administration',
        'title' => 'Medical & Emergency Center',
        'lead' => 'Providing on-campus primary healthcare, first aid, and emergency medical response for students and staff.',
        'points' => [
            'Full-time campus physicians, nursing support, and emergency ambulance standby'
        ],
        'contact' => 'medical@eduflow.edu.bd'
    ],
    'mental-health' => [
        'cat' => 'Administration',
        'title' => 'Mental Health & Counseling Unit',
        'lead' => 'Confidential psychological counseling and stress-management support to help students thrive.',
        'points' => [
            'One-on-one confidential counseling sessions and exam wellness workshops'
        ],
        'contact' => 'counseling@eduflow.edu.bd'
    ],
    'pr' => [
        'cat' => 'Administration',
        'title' => 'Office of Public Relations & Brand Communication',
        'lead' => 'Managing institutional publications, media relations, press releases, and university events.',
        'points' => ['Publishes EU Newsletter, press briefings, and official social media communications'],
        'contact' => 'pr@eduflow.edu.bd'
    ],
    'logistics' => [
        'cat' => 'Administration',
        'title' => 'Office of Logistics & Procurement',
        'lead' => 'Ensuring timely procurement of laboratory equipment, classroom infrastructure, and campus supplies.',
        'points' => ['Transparent vendor management and campus facility maintenance'],
        'contact' => 'logistics@eduflow.edu.bd'
    ],
    'internal-affairs' => [
        'cat' => 'Administration',
        'title' => 'Office of Internal Affairs',
        'lead' => 'Coordinating inter-departmental operations and administrative workflow efficiency across EduFlow University.',
        'points' => ['Internal policy implementation and administrative coordination'],
        'contact' => 'internal@eduflow.edu.bd'
    ],
    'audit' => [
        'cat' => 'Administration',
        'title' => 'Office of Internal Audit',
        'lead' => 'Conducting independent financial and operational audits to uphold transparency and accountability.',
        'points' => ['Periodic compliance reviews and budgetary audit reporting'],
        'contact' => 'audit@eduflow.edu.bd'
    ],
    'legal' => [
        'cat' => 'Administration',
        'title' => 'Office of Compliance & Legal Affairs',
        'lead' => 'Advising the university on statutory compliance, regulatory standards, and institutional agreements.',
        'points' => ['UGC regulatory reporting, MoU vetting, and institutional governance compliance'],
        'contact' => 'legal@eduflow.edu.bd'
    ],
    'ranking' => [
        'cat' => 'Administration',
        'title' => 'Institutional Ranking & Quality Cell',
        'lead' => 'Tracking global academic benchmarks, research citations, and sustainability metrics for international rankings.',
        'points' => ['Coordinates data submissions for QS, THE Impact, and UI GreenMetric rankings'],
        'contact' => 'ranking@eduflow.edu.bd'
    ],

    // Academic, Admission, Alumni, Career, Convocation
    'schools' => [
        'cat' => 'Academic',
        'title' => 'Schools & Faculties at EduFlow University',
        'lead' => 'EduFlow University organizes its 14 academic departments under 5 interdisciplinary schools.',
        'points' => [
            'School of Science & Engineering (CSE, EEE, Civil, Textile, Mathematics, Physics)',
            'School of Business Administration (BBA, MBA, EMBA)',
            'School of Arts & Social Sciences (English, Bangla, Islamic Studies)',
            'School of Law (LLB Hons, LLM)',
            'School of Education & Physical Sciences (Education, Physical Education, FDT)'
        ],
        'contact' => 'academic@eduflow.edu.bd'
    ],
    'undergrad' => [
        'cat' => 'Academic',
        'title' => 'Undergraduate Programs (Spring 2027)',
        'lead' => 'Four-year bachelor degree programs built on Outcome-Based Education (OBE) and practical lab training.',
        'points' => [
            'BSc in Computer Science & Engineering (CSE) — Regular & Evening',
            'BSc in Electrical & Electronic Engineering (EEE), Civil Engineering & Textile Engineering',
            'Bachelor of Business Administration (BBA), BA (Hons) in English, and LLB (Hons)'
        ],
        'contact' => 'admission@eduflow.edu.bd'
    ],
    'graduate' => [
        'cat' => 'Academic',
        'title' => 'Graduate & Postgraduate Programs',
        'lead' => 'Master’s programs tailored for researchers, engineers, and working professionals.',
        'points' => [
            'MSc in Computer Science & Engineering (Thesis & Project tracks)',
            'Master of Business Administration (MBA & Executive MBA)',
            'MA in English Literature & ELT, and LLM'
        ],
        'contact' => 'admission@eduflow.edu.bd'
    ],
    'iqac' => [
        'cat' => 'Academic',
        'title' => 'IQAC — Institutional Quality Assurance Cell',
        'lead' => 'Ensuring continuous improvement in curriculum design, faculty pedagogy, and laboratory standards.',
        'points' => ['Conducts semester course evaluations, OBE audits, and faculty training workshops'],
        'contact' => 'iqac@eduflow.edu.bd'
    ],
    'calendar' => [
        'cat' => 'Academic',
        'title' => 'Academic Calendar & Grading System',
        'lead' => 'EduFlow University operates on a structured semester calendar with transparent GPA/CGPA evaluation.',
        'points' => [
            'A+ (80% & above = 4.00) | A (75–79% = 3.75) | A- (70–74% = 3.50) | B+ (65–69% = 3.25) | B (60–64% = 3.00)',
            'Includes midterm exams, lab evaluations, assignments, and final examinations'
        ],
        'contact' => 'registrar@eduflow.edu.bd'
    ],
    'scholarship' => [
        'cat' => 'Admission',
        'title' => 'Spring 2027 Scholarship & Tuition Waiver Policy',
        'lead' => 'Up to 100% tuition fee waivers based on SSC/HSC results, semester CGPA, and financial need.',
        'points' => [
            'Golden GPA 5.00 in both SSC & HSC: Up to 100% Merit Tuition Waiver',
            'GPA 5.00 in HSC: 50% Tuition Waiver | Female & Sibling Waiver: Additional 10%',
            'Freedom Fighter Quota & Founder’s Need-Based Financial Aid available'
        ],
        'contact' => 'admission@eduflow.edu.bd'
    ],
    'entry-req' => [
        'cat' => 'Admission',
        'title' => 'Entry Requirements & Credit Transfer',
        'lead' => 'Clear admission criteria for local, international, and credit-transfer applicants.',
        'points' => [
            'Minimum GPA 2.50 in both SSC & HSC (or equivalent O/A Levels) for Undergraduate admission',
            'Diploma engineers eligible for course waivers in BSc in CSE, EEE, Civil & Textile',
            'Credit transfer accepted from UGC-approved universities with minimum CGPA 2.50'
        ],
        'contact' => 'admission@eduflow.edu.bd'
    ],
    'fee-calculator' => [
        'cat' => 'Admission',
        'title' => 'Tuition Fee Structure & Calculator',
        'lead' => 'Transparent per-credit tuition fees with flexible semester installments and online MyEU ERP invoicing.',
        'points' => [
            'Standard Undergraduate Tuition Rate: 3,000 BDT per credit',
            'Example: A 3-credit course costs 9,000 BDT (payable online via bKash, Nagad, Rocket, or Card)',
            'Log in to MyEU ERP Student Portal to enroll in courses and print official payment invoices'
        ],
        'contact' => 'accounts@eduflow.edu.bd'
    ],
    'library' => [
        'cat' => 'Campus Services',
        'title' => 'EduFlow University Central & Digital Library',
        'lead' => 'Over 45,000 print volumes, IEEE/ACM digital journals, e-books, and quiet study zones.',
        'points' => [
            'Open Saturday to Thursday (8:30 AM – 8:30 PM) with RFID book borrowing',
            'Off-campus remote access to international research databases for EU students and faculty'
        ],
        'contact' => 'library@eduflow.edu.bd'
    ],
    'forms' => [
        'cat' => 'Student Services',
        'title' => 'Downloadable Academic & Administrative Forms',
        'lead' => 'Access standard university applications or complete processes digitally via MyEU ERP.',
        'points' => [
            'Course Add/Drop & Semester Registration Form (Available online in Student Portal)',
            'Transcript, Provisional Certificate & Apostille Verification Application',
            'Merit Scholarship Renewal & Internship Placement Request Form'
        ],
        'contact' => 'registrar@eduflow.edu.bd'
    ],
    'quality-policy' => [
        'cat' => 'About EU',
        'title' => 'Quality Policy & Accreditations',
        'lead' => 'EduFlow University is committed to maintaining the highest standards of teaching, research, and institutional governance.',
        'points' => [
            'Approved by the Government of Bangladesh and University Grants Commission (UGC)',
            'Outcome-Based Education (OBE) curriculum aligned with BAETE accreditation standards'
        ],
        'contact' => 'iqac@eduflow.edu.bd'
    ],
    'sustainability' => [
        'cat' => 'Campus Initiative',
        'title' => 'Sustainability & Green Campus Initiative',
        'lead' => 'Building an eco-friendly smart campus powered by solar energy, rainwater harvesting, and zero-paper digital ERP workflows.',
        'points' => [
            'Paperless academic administration through MyEU ERP digital invoices and online portals',
            'Rooftop solar microgrid and green botanical zones across the permanent campus'
        ],
        'contact' => 'sustainability@eduflow.edu.bd'
    ],
    'journal' => [
        'cat' => 'Research',
        'title' => 'EU Journal of Science, Engineering & Business',
        'lead' => 'Peer-reviewed biannual research publication showcasing innovations by EU faculty and international scholars.',
        'points' => [
            'Publishes original papers in Artificial Intelligence, Software Engineering, Renewable Energy, and Economics',
            'Open-access digital archive with DOI indexing'
        ],
        'contact' => 'journal@eduflow.edu.bd'
    ],
    'alumni' => [
        'cat' => 'Community',
        'title' => 'EduFlow University Alumni Association',
        'lead' => 'Connecting 32,000+ EU graduates working across leading global tech companies, banks, government agencies, and academia.',
        'points' => [
            'Alumni mentorship network, annual homecoming reunion, and career referral portal',
            'Register via the portal to receive your digital EU Alumni Membership ID'
        ],
        'contact' => 'alumni@eduflow.edu.bd'
    ],
    'career' => [
        'cat' => 'Career & Placement',
        'title' => 'Office of Career Placement & Industrial Linkages',
        'lead' => 'Bridging the gap between classroom learning and industry careers through internships, job fairs, and CV clinics.',
        'points' => [
            'Annual EU Career Fair featuring 60+ software, telecom, banking, and engineering employers',
            'Mock technical interviews and portfolio preparation workshops for final-year students'
        ],
        'contact' => 'career@eduflow.edu.bd'
    ],
    'convocation' => [
        'cat' => 'Graduation',
        'title' => 'Convocation Registration & Graduation Guidelines',
        'lead' => 'Celebrating the academic achievements of graduating undergraduate and postgraduate students of EduFlow University.',
        'points' => [
            'Graduates who have completed all required credits and cleared accounts are eligible to register',
            'Online registration includes gown booking, guest pass issuance, and official degree conferral'
        ],
        'contact' => 'convocation@eduflow.edu.bd'
    ]
];

if ($searchQuery !== '') {
    $data = [
        'cat' => 'Search Results',
        'title' => 'Search Results for "' . htmlspecialchars($searchQuery) . '"',
        'lead' => 'Explore matching departments, academic programs, administrative offices, or log in to MyEU ERP.',
        'points' => [
            'Department of Computer Science & Engineering (CSE) — View courses & faculty',
            'Office of IT — Software Unit, Networking Unit & Staff Directory',
            'MyEU ERP Portal — Student Course Enrollment, Payment & Printable Invoices'
        ],
        'contact' => 'info@eduflow.edu.bd'
    ];
} else {
    $data = $pages[$topic] ?? $pages['schools'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($data['title']); ?> | EduFlow University (EU)</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include 'includes/header.php'; ?>

<div class="eu-dept-hero">
    <h1><?php echo htmlspecialchars($data['title']); ?></h1>
    <div class="eu-breadcrumb">
        <a href="index.php">Home</a> / <?php echo htmlspecialchars($data['cat']); ?> / <?php echo htmlspecialchars($data['title']); ?>
    </div>
</div>

<div class="eu-subnav">
    <a href="index.php">Home</a>
    <a href="cse.php">CSE Department</a>
    <a href="it_office.php">Office of IT</a>
    <a href="about.php">About EU</a>
    <a href="register.php">Online Admission</a>
    <a href="login.php?role=student" class="active">MyEU ERP Portal</a>
</div>

<div class="eu-page-wrap">
    <div class="card" style="padding:30px;">
        <span style="background:#e0f2fe; color:#00469b; padding:4px 10px; border-radius:4px; font-size:12px; font-weight:800;">
            EDUFLOW UNIVERSITY (EU) • <?php echo strtoupper(htmlspecialchars($data['cat'])); ?>
        </span>
        <h2 class="eu-section-heading" style="margin-top:12px;"><?php echo htmlspecialchars($data['title']); ?></h2>
        <p style="font-size:15.5px; color:#334155; margin-bottom:20px; line-height:1.7;">
            <?php echo htmlspecialchars($data['lead']); ?>
        </p>

        <h4 style="color:#031d44; margin-bottom:12px;">Key Highlights & Services:</h4>
        <div style="display:grid; gap:10px; margin-bottom:24px;">
            <?php foreach ($data['points'] as $pt): ?>
                <div class="eu-feature-item"><?php echo htmlspecialchars($pt); ?></div>
            <?php endforeach; ?>
        </div>

        <div style="background:#f8fafc; border:1px solid #e2e8f0; padding:16px; border-radius:6px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
            <div style="font-size:13.5px; color:#334155;">
                <strong>Official Desk Email:</strong>
                <a href="mailto:<?php echo htmlspecialchars($data['contact']); ?>" style="color:#00469b; font-weight:700;">
                    <?php echo htmlspecialchars($data['contact']); ?>
                </a>
            </div>
            <div>
                <a href="register.php" class="btn btn-gold btn-sm">Apply Online</a>
                <a href="login.php?role=student" class="btn btn-sm" style="margin-left:8px;">Sign in to MyEU ERP</a>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

</body>
</html>