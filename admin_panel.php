<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php?role=admin");
    exit();
}

$msg = "";

if (isset($_POST['add_course'])) {
    $stmt = $pdo->prepare("INSERT INTO courses (course_code, course_title, department, credits, instructor_name) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$_POST['course_code'], $_POST['course_title'], $_POST['department'], $_POST['credits'], $_POST['instructor_name']]);
    $msg = "New course added to SQL database!";
}

if (isset($_POST['update_course'])) {
    $stmt = $pdo->prepare("UPDATE courses SET course_code=?, course_title=?, department=?, credits=?, instructor_name=? WHERE id=?");
    $stmt->execute([$_POST['course_code'], $_POST['course_title'], $_POST['department'], $_POST['credits'], $_POST['instructor_name'], $_POST['course_id']]);
    $msg = "Course updated successfully!";
}

if (isset($_GET['delete_course'])) {
    $stmt = $pdo->prepare("DELETE FROM courses WHERE id = ?");
    $stmt->execute([$_GET['delete_course']]);
    $msg = "Course deleted from database.";
}

if (isset($_GET['delete_material'])) {
    $stmt = $pdo->prepare("DELETE FROM materials WHERE id = ?");
    $stmt->execute([$_GET['delete_material']]);
    $msg = "Study material removed.";
}

$editCourse = null;
if (isset($_GET['edit_course'])) {
    $stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ?");
    $stmt->execute([$_GET['edit_course']]);
    $editCourse = $stmt->fetch(PDO::FETCH_ASSOC);
}

$courses = $pdo->query("SELECT * FROM courses ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
$materials = $pdo->query("SELECT m.*, c.course_code FROM materials m JOIN courses c ON m.course_id = c.id ORDER BY m.id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Control Panel - EduFlow</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="uni-header">
    <div class="uni-brand">
        <h1>ADMIN CONTROL PANEL</h1>
        <p>Logged in as: <?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
    </div>
    <nav class="uni-nav">
        <a href="index.php">Public Site</a>
        <a href="api/export_data.php?format=json" target="_blank">JSON API</a>
        <a href="api/export_data.php?format=xml" target="_blank">XML API</a>
        <a href="logout.php" class="btn-danger">Logout</a>
    </nav>
</header>

<div class="container">
    <?php if ($msg): ?>
        <div class="alert alert-success"><?php echo $msg; ?></div>
    <?php endif; ?>

    <div class="grid-2">
        <div class="card">
            <h3><?php echo $editCourse ? "Edit Course (ID #{$editCourse['id']})" : "Add New University Course"; ?></h3>
            <form method="POST" action="admin_panel.php">
                <?php if ($editCourse): ?>
                    <input type="hidden" name="course_id" value="<?php echo $editCourse['id']; ?>">
                <?php endif; ?>

                <label>Course Code</label>
                <input type="text" name="course_code" value="<?php echo $editCourse['course_code'] ?? ''; ?>" placeholder="e.g., CSE-410" required>

                <label>Course Title</label>
                <input type="text" name="course_title" value="<?php echo $editCourse['course_title'] ?? ''; ?>" placeholder="e.g., Computer Networking" required>

                <label>Department</label>
                <input type="text" name="department" value="<?php echo $editCourse['department'] ?? 'CSE'; ?>" required>

                <label>Credits</label>
                <input type="number" name="credits" value="<?php echo $editCourse['credits'] ?? '3'; ?>" required>

                <label>Assigned Teacher</label>
                <input type="text" name="instructor_name" value="<?php echo $editCourse['instructor_name'] ?? ''; ?>" placeholder="e.g., Md. Harun-Ar-Rashid" required>

                <?php if ($editCourse): ?>
                    <button type="submit" name="update_course" class="btn btn-gold">Save Changes</button>
                    <a href="admin_panel.php" class="btn">Cancel</a>
                <?php else: ?>
                    <button type="submit" name="add_course" class="btn">Add Course to SQL</button>
                <?php endif; ?>
            </form>
        </div>

        <div class="card">
            <h3>Manage Course Materials (All Faculty)</h3>
            <table>
                <thead>
                    <tr>
                        <th>Course</th>
                        <th>Title</th>
                        <th>By</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($materials as $m): ?>
                        <tr>
                            <td><b><?php echo htmlspecialchars($m['course_code']); ?></b></td>
                            <td><?php echo htmlspecialchars($m['title']); ?></td>
                            <td><?php echo htmlspecialchars($m['uploaded_by']); ?></td>
                            <td>
                                <a href="admin_panel.php?delete_material=<?php echo $m['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this material?');">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <h3>SQL Courses Directory (Edit / Delete)</h3>
        <table>
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Course Title</th>
                    <th>Dept</th>
                    <th>Credits</th>
                    <th>Instructor</th>
                    <th>Actions</th>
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
                        <td>
                            <a href="admin_panel.php?edit_course=<?php echo $c['id']; ?>" class="btn btn-gold btn-sm">Edit</a>
                            <a href="admin_panel.php?delete_course=<?php echo $c['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this course?');">Delete</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>