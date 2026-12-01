<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('admin');

$pdo = Database::getConnection();
$error = '';
$success = '';

function calculateGrade(float $marks): string {
    if ($marks >= 80) return 'A+';
    if ($marks >= 75) return 'A';
    if ($marks >= 70) return 'A-';
    if ($marks >= 65) return 'B+';
    if ($marks >= 60) return 'B';
    if ($marks >= 55) return 'B-';
    if ($marks >= 50) return 'C+';
    if ($marks >= 45) return 'C';
    if ($marks >= 40) return 'D';
    return 'F';
}

// Enroll student in a course
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enroll_student'])) {
    $studentId = (int)($_POST['student_id'] ?? 0);
    $courseId  = (int)($_POST['course_id'] ?? 0);

    if ($studentId <= 0 || $courseId <= 0) {
        $error = "Please select both a student and a course.";
    } else {
        $dupStmt = $pdo->prepare(
            "SELECT id FROM enrollments WHERE student_id = :student_id AND course_id = :course_id LIMIT 1"
        );
        $dupStmt->execute([
            ':student_id' => $studentId,
            ':course_id'  => $courseId,
        ]);

        if ($dupStmt->fetch()) {
            $error = "This student is already enrolled in the selected course.";
        } else {
            $insStmt = $pdo->prepare(
                "INSERT INTO enrollments (student_id, course_id) VALUES (:student_id, :course_id)"
            );
            $insStmt->execute([
                ':student_id' => $studentId,
                ':course_id'  => $courseId,
            ]);
            $success = "Student enrolled in course successfully.";
        }
    }
}

// Update marks & auto-calculate grade
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_marks'])) {
    $enrollmentId = (int)($_POST['enrollment_id'] ?? 0);
    $marksInput   = trim($_POST['marks'] ?? '');

    if ($enrollmentId <= 0 || $marksInput === '' || !is_numeric($marksInput)) {
        $error = "Please enter valid numeric marks (0 - 100).";
    } else {
        $marks = (float)$marksInput;
        if ($marks < 0 || $marks > 100) {
            $error = "Marks must be between 0 and 100.";
        } else {
            $grade = calculateGrade($marks);
            $updStmt = $pdo->prepare(
                "UPDATE enrollments SET marks = :marks, grade = :grade WHERE id = :id"
            );
            $updStmt->execute([
                ':marks' => number_format($marks, 2, '.', ''),
                ':grade' => $grade,
                ':id'    => $enrollmentId,
            ]);
            $success = "Marks updated (Grade: {$grade}).";
        }
    }
}

$students = $pdo->query("SELECT id, student_code, full_name FROM students ORDER BY full_name ASC")->fetchAll();
$courses  = $pdo->query("SELECT id, course_code, course_title FROM courses ORDER BY course_code ASC")->fetchAll();

$enrollmentsStmt = $pdo->query(
    "SELECT e.id, e.marks, e.grade, e.enrolled_at,
            s.student_code, s.full_name,
            c.course_code, c.course_title, c.credit
     FROM enrollments e
     JOIN students s ON e.student_id = s.id
     JOIN courses c ON e.course_id = c.id
     ORDER BY e.id DESC"
);
$enrollments = $enrollmentsStmt->fetchAll();

$pageTitle = "Enrollments & Marks";
require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($error !== ''): ?>
    <div class="alert alert-error"><?= e($error) ?></div>
<?php endif; ?>

<?php if ($success !== ''): ?>
    <div class="alert alert-success"><?= e($success) ?></div>
<?php endif; ?>

<div class="card">
    <h3>Enroll Student in Course</h3>
    <form method="POST" action="">
        <div class="form-group">
            <label>Student *</label>
            <select name="student_id" required>
                <option value="">-- Select Student --</option>
                <?php foreach ($students as $stu): ?>
                    <option value="<?= (int)$stu['id'] ?>">
                        <?= e($stu['student_code']) ?> - <?= e($stu['full_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Course *</label>
            <select name="course_id" required>
                <option value="">-- Select Course --</option>
                <?php foreach ($courses as $course): ?>
                    <option value="<?= (int)$course['id'] ?>">
                        <?= e($course['course_code']) ?> - <?= e($course['course_title']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <button type="submit" name="enroll_student" class="btn">Enroll Student</button>
    </form>
</div>

<div class="card">
    <h3>Enrollments & Marks (<?= count($enrollments) ?>)</h3>
    <?php if (empty($enrollments)): ?>
        <p>No enrollments found yet.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Course</th>
                    <th>Credit</th>
                    <th>Marks</th>
                    <th>Grade</th>
                    <th>Update Marks</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($enrollments as $enr): ?>
                    <tr>
                        <td><?= e($enr['student_code']) ?> - <?= e($enr['full_name']) ?></td>
                        <td><?= e($enr['course_code']) ?> - <?= e($enr['course_title']) ?></td>
                        <td><?= number_format((float)$enr['credit'], 1) ?></td>
                        <td><?= $enr['marks'] !== null ? e($enr['marks']) : '-' ?></td>
                        <td><strong><?= $enr['grade'] !== null ? e($enr['grade']) : '-' ?></strong></td>
                        <td>
                            <form method="POST" action="" style="display:flex; gap:8px; align-items:center;">
                                <input type="hidden" name="enrollment_id" value="<?= (int)$enr['id'] ?>">
                                <input type="number" step="0.01" min="0" max="100" name="marks"
                                       value="<?= e($enr['marks'] ?? '') ?>" placeholder="0-100"
                                       style="width:90px; padding:6px;" required>
                                <button type="submit" name="update_marks" class="btn">Save</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>