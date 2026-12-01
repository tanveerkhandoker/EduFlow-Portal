<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'teacher') {
    header("Location: login.php?role=teacher");
    exit();
}

$msg = "";

if (isset($_POST['add_material'])) {
    $stmt = $pdo->prepare("INSERT INTO materials (course_id, title, description, uploaded_by) VALUES (?, ?, ?, ?)");
    $stmt->execute([$_POST['course_id'], $_POST['title'], $_POST['description'], $_SESSION['full_name']]);
    $msg = "New study material published for students!";
}

if (isset($_POST['update_material'])) {
    $stmt = $pdo->prepare("UPDATE materials SET course_id=?, title=?, description=? WHERE id=?");
    $stmt->execute([$_POST['course_id'], $_POST['title'], $_POST['description'], $_POST['material_id']]);
    $msg = "Study material updated!";
}

$editMat = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM materials WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $editMat = $stmt->fetch(PDO::FETCH_ASSOC);
}

$courses = $pdo->query("SELECT * FROM courses")->fetchAll(PDO::FETCH_ASSOC);
$materials = $pdo->query("SELECT m.*, c.course_code, c.course_title FROM materials m JOIN courses c ON m.course_id = c.id ORDER BY m.id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Teacher Portal - EduFlow</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="uni-header">
    <div class="uni-brand">
        <h1>FACULTY / TEACHER PORTAL</h1>
        <p>Instructor: <?php echo htmlspecialchars($_SESSION['full_name']); ?> (ID: <?php echo $_SESSION['user_code']; ?>)</p>
    </div>
    <nav class="uni-nav">
        <a href="index.php">University Home</a>
        <a href="logout.php" class="btn-danger">Logout</a>
    </nav>
</header>

<div class="container">
    <?php if ($msg): ?>
        <div class="alert alert-success"><?php echo $msg; ?></div>
    <?php endif; ?>

    <div class="grid-2">
        <div class="card">
            <h3><?php echo $editMat ? "Edit Lecture Material" : "Upload New Study Material"; ?></h3>
            <form method="POST" action="teacher_panel.php">
                <?php if ($editMat): ?>
                    <input type="hidden" name="material_id" value="<?php echo $editMat['id']; ?>">
                <?php endif; ?>

                <label>Select Course</label>
                <select name="course_id" required>
                    <?php foreach ($courses as $c): ?>
                        <option value="<?php echo $c['id']; ?>" <?php if ($editMat && $editMat['course_id'] == $c['id']) echo 'selected'; ?>>
                            <?php echo htmlspecialchars($c['course_code'] . " - " . $c['course_title']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label>Material Title</label>
                <input type="text" name="title" value="<?php echo $editMat['title'] ?? ''; ?>" placeholder="e.g., Week 4: SQL Joins & Normalization" required>

                <label>Notes / Description / Resource Link</label>
                <textarea name="description" rows="4" required><?php echo $editMat['description'] ?? ''; ?></textarea>

                <button type="submit" name="<?php echo $editMat ? 'update_material' : 'add_material'; ?>" class="btn">
                    <?php echo $editMat ? "Update Material" : "Publish Material"; ?>
                </button>
                <?php if ($editMat): ?>
                    <a href="teacher_panel.php" class="btn btn-gold">Cancel</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="card">
            <h3>Published Course Materials</h3>
            <table>
                <thead>
                    <tr>
                        <th>Course</th>
                        <th>Title</th>
                        <th>Edit</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($materials as $m): ?>
                        <tr>
                            <td><b><?php echo htmlspecialchars($m['course_code']); ?></b></td>
                            <td>
                                <b><?php echo htmlspecialchars($m['title']); ?></b><br>
                                <small style="color:#64748b;"><?php echo htmlspecialchars($m['description']); ?></small>
                            </td>
                            <td>
                                <a href="teacher_panel.php?edit=<?php echo $m['id']; ?>" class="btn btn-gold btn-sm">Edit</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>