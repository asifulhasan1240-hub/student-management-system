<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('admin');

$pdo = Database::getConnection();
$error = '';
$success = '';

// Delete course
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_course_id'])) {
    $deleteCourseId = (int)$_POST['delete_course_id'];
    $delStmt = $pdo->prepare("DELETE FROM courses WHERE id = :id");
    $delStmt->execute([':id' => $deleteCourseId]);
    if ($delStmt->rowCount() > 0) {
        $success = "Course deleted successfully.";
    } else {
        $error = "Course could not be deleted.";
    }
}

// Add new course
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_course'])) {
    $courseCode  = strtoupper(trim($_POST['course_code'] ?? ''));
    $courseTitle = trim($_POST['course_title'] ?? '');
    $credit      = (float)($_POST['credit'] ?? 3.0);
    $semester    = (int)($_POST['semester'] ?? 1);

    if ($courseCode === '' || $courseTitle === '') {
        $error = "Please enter both course code and course title.";
    } elseif ($credit <= 0 || $credit > 10) {
        $error = "Credit must be between 0.5 and 10.0.";
    } elseif ($semester < 1 || $semester > 12) {
        $error = "Semester must be between 1 and 12.";
    } else {
        $checkStmt = $pdo->prepare("SELECT id FROM courses WHERE course_code = :code LIMIT 1");
        $checkStmt->execute([':code' => $courseCode]);
        if ($checkStmt->fetch()) {
            $error = "Course code already exists.";
        } else {
            $insStmt = $pdo->prepare(
                "INSERT INTO courses (course_code, course_title, credit, semester)
                 VALUES (:code, :title, :credit, :semester)"
            );
            $insStmt->execute([
                ':code'     => $courseCode,
                ':title'    => $courseTitle,
                ':credit'   => $credit,
                ':semester' => $semester,
            ]);
            $success = "New course added successfully.";
        }
    }
}

$courses = $pdo->query("SELECT id, course_code, course_title, credit, semester FROM courses ORDER BY id DESC")->fetchAll();

$pageTitle = "Manage Courses";
require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($error !== ''): ?>
    <div class="alert alert-error"><?= e($error) ?></div>
<?php endif; ?>

<?php if ($success !== ''): ?>
    <div class="alert alert-success"><?= e($success) ?></div>
<?php endif; ?>

<div class="card">
    <h3>Add New Course</h3>
    <form method="POST" action="">
        <div class="form-group">
            <label>Course Code *</label>
            <input type="text" name="course_code" placeholder="e.g. CSE-301" required>
        </div>
        <div class="form-group">
            <label>Course Title *</label>
            <input type="text" name="course_title" placeholder="e.g. Database Systems" required>
        </div>
        <div class="form-group">
            <label>Credit *</label>
            <input type="number" step="0.5" min="0.5" max="10" name="credit" value="3.0" required>
        </div>
        <div class="form-group">
            <label>Semester *</label>
            <input type="number" min="1" max="12" name="semester" value="1" required>
        </div>
        <button type="submit" name="add_course" class="btn">Add Course</button>
    </form>
</div>

<div class="card">
    <h3>Courses List (<?= count($courses) ?>)</h3>
    <?php if (empty($courses)): ?>
        <p>No courses found.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Course Code</th>
                    <th>Course Title</th>
                    <th>Credit</th>
                    <th>Semester</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($courses as $course): ?>
                    <tr>
                        <td><?= e($course['course_code']) ?></td>
                        <td><?= e($course['course_title']) ?></td>
                        <td><?= number_format((float)$course['credit'], 1) ?></td>
                        <td><?= (int)$course['semester'] ?></td>
                        <td>
                            <form method="POST" action="" style="display:inline;" onsubmit="return confirm('Delete this course?');">
                                <input type="hidden" name="delete_course_id" value="<?= (int)$course['id'] ?>">
                                <button type="submit" class="btn btn-danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>