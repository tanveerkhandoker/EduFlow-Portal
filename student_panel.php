<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php?role=student");
    exit();
}

$studentId = $_SESSION['user_id'];
$msg = "";

if (isset($_POST['choose_course'])) {
    $courseId = $_POST['course_id'];
    try {
        $stmt = $pdo->prepare("INSERT INTO enrollments (student_id, course_id) VALUES (?, ?)");
        $stmt->execute([$studentId, $courseId]);
        $msg = "Successfully enrolled in the selected course!";
    } catch (PDOException $e) {
        $msg = "You are already enrolled in this course.";
    }
}

$allCourses = $pdo->query("SELECT * FROM courses")->fetchAll(PDO::FETCH_ASSOC);

$myStmt = $pdo->prepare("SELECT c.* FROM courses c JOIN enrollments e ON c.id = e.course_id WHERE e.student_id = ?");
$myStmt->execute([$studentId]);
$myCourses = $myStmt->fetchAll(PDO::FETCH_ASSOC);

$matStmt = $pdo->prepare("SELECT m.*, c.course_code, c.course_title FROM materials m JOIN courses c ON m.course_id = c.id JOIN enrollments e ON c.id = e.course_id WHERE e.student_id = ? ORDER BY m.id DESC");
$matStmt->execute([$studentId]);
$myMaterials = $matStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Portal - EduFlow</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="uni-header">
    <div class="uni-brand">
        <h1>STUDENT ACADEMIC PORTAL</h1>
        <p>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?> (ID: <?php echo $_SESSION['user_code']; ?>)</p>
    </div>
    <nav class="uni-nav">
        <a href="index.php">University Home</a>
        <a href="dashboard.php">Lab Demos</a>
        <a href="logout.php" class="btn-danger">Logout</a>
    </nav>
</header>

<div class="container">
    <?php if ($msg): ?>
        <div class="alert alert-success"><?php echo $msg; ?></div>
    <?php endif; ?>

    <div class="grid-2">
        <div class="card">
            <h3>Choose / Register New Course</h3>
            <form method="POST" action="student_panel.php">
                <label>Available University Courses</label>
                <select name="course_id" required>
                    <?php foreach ($allCourses as $c): ?>
                        <option value="<?php echo $c['id']; ?>">
                            <?php echo htmlspecialchars($c['course_code'] . " — " . $c['course_title'] . " (" . $c['credits'] . " Credits)"); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" name="choose_course" class="btn btn-gold">Enroll in Course</button>
            </form>
        </div>

        <div class="card">
            <h3>My Enrolled Courses</h3>
            <?php if (empty($myCourses)): ?>
                <p style="font-size:14px; color:#64748b;">You haven't chosen any courses yet. Select one on the left!</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Course Title</th>
                            <th>Instructor</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($myCourses as $mc): ?>
                            <tr>
                                <td><b><?php echo htmlspecialchars($mc['course_code']); ?></b></td>
                                <td><?php echo htmlspecialchars($mc['course_title']); ?></td>
                                <td><?php echo htmlspecialchars($mc['instructor_name']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <h3>Lecture Notes & Study Materials (For Your Enrolled Courses)</h3>
        <?php if (empty($myMaterials)): ?>
            <p style="font-size:14px; color:#64748b;">Enroll in a course above to unlock teacher study materials.</p>
        <?php else: ?>
            <?php foreach ($myMaterials as $mat): ?>
                <div style="border-bottom:1px solid #e2e8f0; padding:12px 0;">
                    <span style="background:#002147; color:white; padding:2px 8px; border-radius:4px; font-size:12px;">
                        <?php echo htmlspecialchars($mat['course_code']); ?>
                    </span>
                    <b style="margin-left:8px; color:#002147;"><?php echo htmlspecialchars($mat['title']); ?></b>
                    <p style="font-size:14px; color:#334155; margin-top:6px;"><?php echo htmlspecialchars($mat['description']); ?></p>
                    <small style="color:#64748b;">Uploaded by: <?php echo htmlspecialchars($mat['uploaded_by']); ?></small>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

</body>
</html>