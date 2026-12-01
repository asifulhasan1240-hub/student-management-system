<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('student');

$pdo = Database::getConnection();
$userId = (int)$_SESSION['user_id'];

// Fetch student info
$stuStmt = $pdo->prepare(
    "SELECT s.id, s.student_code, s.full_name, s.phone, s.department, s.semester, s.address, u.email
     FROM students s
     JOIN users u ON s.user_id = u.id
     WHERE s.user_id = :user_id
     LIMIT 1"
);
$stuStmt->execute([':user_id' => $userId]);
$student = $stuStmt->fetch();

// Fetch enrolled courses & grades (if student record exists)
$enrollments = [];
if ($student) {
    $enrStmt = $pdo->prepare(
        "SELECT c.course_code, c.course_title, c.credit, e.marks, e.grade
         FROM enrollments e
         JOIN courses c ON e.course_id = c.id
         WHERE e.student_id = :student_id
         ORDER BY c.course_code ASC"
    );
    $enrStmt->execute([':student_id' => (int)$student['id']]);
    $enrollments = $enrStmt->fetchAll();
}

// Fetch recent notices
$noticesStmt = $pdo->query(
    "SELECT n.title, n.message, n.created_at
     FROM notices n
     ORDER BY n.id DESC
     LIMIT 10"
);
$notices = $noticesStmt->fetchAll();

$pageTitle = "Student Dashboard";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <h3>Welcome, <?= e($student['full_name'] ?? $_SESSION['email']) ?></h3>
    <?php if ($student): ?>
        <p><strong>Student ID:</strong> <?= e($student['student_code']) ?></p>
        <p><strong>Department:</strong> <?= e($student['department']) ?></p>
        <p><strong>Semester:</strong> <?= (int)$student['semester'] ?></p>
        <p><strong>Email:</strong> <?= e($student['email']) ?></p>
    <?php else: ?>
        <p>Student profile details not found yet.</p>
    <?php endif; ?>
</div>

<div class="card">
    <h3>My Enrolled Courses & Results</h3>
    <?php if (empty($enrollments)): ?>
        <p>No courses enrolled yet.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Course Code</th>
                    <th>Course Title</th>
                    <th>Credit</th>
                    <th>Marks</th>
                    <th>Grade</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($enrollments as $enr): ?>
                    <tr>
                        <td><?= e($enr['course_code']) ?></td>
                        <td><?= e($enr['course_title']) ?></td>
                        <td><?= number_format((float)$enr['credit'], 1) ?></td>
                        <td><?= $enr['marks'] !== null ? e($enr['marks']) : '-' ?></td>
                        <td><strong><?= $enr['grade'] !== null ? e($enr['grade']) : '-' ?></strong></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<div class="card">
    <h3>Notices</h3>
    <?php if (empty($notices)): ?>
        <p>No notices available.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Message</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($notices as $notice): ?>
                    <tr>
                        <td><strong><?= e($notice['title']) ?></strong></td>
                        <td><?= nl2br(e($notice['message'])) ?></td>
                        <td><?= e($notice['created_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>