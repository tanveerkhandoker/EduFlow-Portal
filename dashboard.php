<?php
session_start();
require_once 'classes/EduSystem.php';

// Protect route using Session Handling
if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

// Initialize sample student records in session if empty
if (!isset($_SESSION['records'])) {
    $_SESSION['records'] = [
        ['name' => 'Tanveer Khandoker', 'id' => '2243081129', 'course' => 'Web Programming'],
        ['name' => 'Sazzad Hossain', 'id' => '2243081105', 'course' => 'Artificial Intelligence'],
        ['name' => 'Atik Hasan', 'id' => '2243081118', 'course' => 'Database Systems']
    ];
}

// Handle POST Request: Enroll New Student
$emailTrace = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enroll'])) {
    $newName = htmlspecialchars(trim($_POST['student_name']));
    $newId = htmlspecialchars(trim($_POST['student_id']));
    $newCourse = htmlspecialchars($_POST['course']);

    if ($newName && $newId) {
        $_SESSION['records'][] = [
            'name' => $newName,
            'id' => $newId,
            'course' => $newCourse
        ];

        // Simulate Email Working Procedure on enrollment
        $emailTrace = "Confirmation email dispatched for <b>$newName</b> via: 
        <br><span class='flow-step'>MUA (EduFlow)</span> → 
        <span class='flow-step'>SMTP Server</span> → 
        <span class='flow-step'>DNS MX Lookup</span> → 
        <span class='flow-step'>Student Mail Server</span> → 
        <span class='flow-step'>IMAP/POP3 Inbox</span>";
    }
}

// Instantiate PHP OOP Objects from session data
$studentObjects = [];
foreach ($_SESSION['records'] as $rec) {
    $studentObjects[] = new Student($rec['name'], $rec['id'], $rec['course']);
}

// Handle GET Request: Filter by Course in URL
$selectedCourse = isset($_GET['filter_course']) ? $_GET['filter_course'] : '';
$filteredRecords = $_SESSION['records'];
if ($selectedCourse !== '') {
    $filteredRecords = array_filter($_SESSION['records'], function($item) use ($selectedCourse) {
        return $item['course'] === $selectedCourse;
    });
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>EduFlow Dashboard</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
</head>
<body>

<div class="sidebar">
    <div>
        <div class="brand">EduFlow</div>
        <div class="brand-sub">Web Programming Project</div>
        <div class="nav-links">
            <a href="dashboard.php" class="active">Dashboard & OOP</a>
            <a href="security_lab.php">SQLi & XSS Shield</a>
            <a href="architecture.php">Network & Architecture</a>
            <a href="api/export_data.php?format=json" target="_blank">Export JSON Feed ↗</a>
            <a href="api/export_data.php?format=xml" target="_blank">Export XML Feed ↗</a>
        </div>
    </div>
    <a href="logout.php" class="logout-btn">Logout (Destroy Session)</a>
</div>

<div class="main-content">
    <div class="top-bar">
        <div>
            <h2>Welcome, <?php echo $_SESSION['user']; ?></h2>
            <small style="color:#64748b;">Role: <?php echo $_SESSION['role']; ?> | Session ID: <?php echo session_id(); ?></small>
        </div>
        <div class="badge"><?php echo Student::getPortalBanner(); ?></div>
    </div>

    <?php if ($emailTrace): ?>
        <div class="alert alert-success"><?php echo $emailTrace; ?></div>
    <?php endif; ?>

    <div class="grid-2">
        <!-- POST Form -->
        <div class="card">
            <h3>1. Enroll Student (HTML Form + POST)</h3>
            <form method="POST" action="dashboard.php">
                <label>Student Name</label>
                <input type="text" name="student_name" placeholder="Enter student name" required>

                <label>Student ID</label>
                <input type="text" name="student_id" placeholder="e.g., 2243081129" required>

                <label>Select Course</label>
                <select name="course">
                    <option value="Web Programming">Web Programming</option>
                    <option value="Artificial Intelligence">Artificial Intelligence</option>
                    <option value="Database Systems">Database Systems</option>
                </select>

                <button type="submit" name="enroll" class="btn">Enroll Student (POST)</button>
            </form>
        </div>

        <!-- jQuery AJAX Live Search + GET Filter -->
        <div class="card">
            <h3>2. Instant Search (jQuery AJAX) & GET Filter</h3>
            <label>Live Search by Name or ID (No Reload via AJAX)</label>
            <input type="text" id="liveSearch" placeholder="Start typing a name or ID...">

            <form method="GET" action="dashboard.php" style="margin-top:10px;">
                <label>Filter by Course (Uses GET — Check URL)</label>
                <select name="filter_course">
                    <option value="">-- Show All Courses --</option>
                    <option value="Web Programming" <?php if($selectedCourse=='Web Programming') echo 'selected'; ?>>Web Programming</option>
                    <option value="Artificial Intelligence" <?php if($selectedCourse=='Artificial Intelligence') echo 'selected'; ?>>Artificial Intelligence</option>
                    <option value="Database Systems" <?php if($selectedCourse=='Database Systems') echo 'selected'; ?>>Database Systems</option>
                </select>
                <button type="submit" class="btn btn-secondary">Apply GET Filter</button>
            </form>
        </div>
    </div>

    <!-- Enrolled Students Table -->
    <div class="card">
        <h3>3. Enrolled Students Directory</h3>
        <table>
            <thead>
                <tr>
                    <th>Student ID</th>
                    <th>Name</th>
                    <th>Course</th>
                </tr>
            </thead>
            <tbody id="studentTableBody">
                <?php foreach ($filteredRecords as $row): ?>
                    <tr>
                        <td><b><?php echo $row['id']; ?></b></td>
                        <td><?php echo $row['name']; ?></td>
                        <td><?php echo $row['course']; ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- OOP Constructor / Destructor Lifecycle Log -->
    <div class="card">
        <h3>4. PHP OOP Object Lifecycle (Constructor & Destructor Trace)</h3>
        <p style="font-size:13px; color:#64748b;">Demonstrates <code>__construct()</code> initialization, inheritance, and <code>__destruct()</code> cleanup when objects are unset:</p>
        <div class="code-block">
            <?php
            // Explicitly unset objects to trigger __destruct() visibly
            unset($studentObjects);
            foreach (Person::$logs as $log) {
                echo $log . "<br>";
            }
            ?>
        </div>
    </div>
</div>

<script>
// jQuery AJAX Live Search
$(document).ready(function() {
    $("#liveSearch").on("keyup", function() {
        let keyword = $(this).val();
        $.ajax({
            url: "api/ajax_search.php",
            type: "POST",
            data: { query: keyword },
            success: function(htmlRows) {
                $("#studentTableBody").html(htmlRows);
            }
        });
    });
});
</script>

</body>
</html>