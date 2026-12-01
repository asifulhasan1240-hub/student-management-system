<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('admin');

$pdo = Database::getConnection();
$error = '';
$success = '';

// Delete student user (cascades to students table)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user_id'])) {
    $deleteUserId = (int)$_POST['delete_user_id'];
    if ($deleteUserId === (int)$_SESSION['user_id']) {
        $error = "You cannot delete your own account.";
    } else {
        $delStmt = $pdo->prepare("DELETE FROM users WHERE id = :id AND role = 'student'");
        $delStmt->execute([':id' => $deleteUserId]);
        if ($delStmt->rowCount() > 0) {
            $success = "Student record deleted successfully.";
        } else {
            $error = "Student could not be deleted.";
        }
    }
}

// Add new student
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_student'])) {
    $fullName    = trim($_POST['full_name'] ?? '');
    $studentCode = trim($_POST['student_code'] ?? '');
    $department  = trim($_POST['department'] ?? '');
    $semester    = (int)($_POST['semester'] ?? 1);
    $phone       = trim($_POST['phone'] ?? '');
    $email       = trim($_POST['email'] ?? '');
    $password    = $_POST['password'] ?? '';

    if ($fullName === '' || $studentCode === '' || $department === '' || $email === '' || $password === '') {
        $error = "Please fill in all required student fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } else {
        $emailCheck = $pdo->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");
        $emailCheck->execute([':email' => $email]);

        $codeCheck = $pdo->prepare("SELECT id FROM students WHERE student_code = :code LIMIT 1");
        $codeCheck->execute([':code' => $studentCode]);

        if ($emailCheck->fetch()) {
            $error = "Email already exists.";
        } elseif ($codeCheck->fetch()) {
            $error = "Student ID already exists.";
        } else {
            try {
                $pdo->beginTransaction();

                $hash = password_hash($password, PASSWORD_DEFAULT);
                $userStmt = $pdo->prepare(
                    "INSERT INTO users (email, password_hash, role, is_active, email_verified)
                     VALUES (:email, :hash, 'student', 1, 1)"
                );
                $userStmt->execute([
                    ':email' => $email,
                    ':hash'  => $hash,
                ]);
                $newUserId = (int)$pdo->lastInsertId();

                $stuStmt = $pdo->prepare(
                    "INSERT INTO students (user_id, student_code, full_name, phone, department, semester)
                     VALUES (:user_id, :code, :name, :phone, :dept, :sem)"
                );
                $stuStmt->execute([
                    ':user_id' => $newUserId,
                    ':code'    => $studentCode,
                    ':name'    => $fullName,
                    ':phone'   => $phone !== '' ? $phone : null,
                    ':dept'    => $department,
                    ':sem'     => $semester,
                ]);

                $pdo->commit();
                $success = "New student added successfully.";
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = "Failed to add student.";
            }
        }
    }
}

// Fetch all students
$studentsStmt = $pdo->query(
    "SELECT s.id, s.user_id, s.student_code, s.full_name, s.phone, s.department, s.semester, u.email
     FROM students s
     JOIN users u ON s.user_id = u.id
     ORDER BY s.id DESC"
);
$students = $studentsStmt->fetchAll();

$pageTitle = "Manage Students";
require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($error !== ''): ?>
    <div class="alert alert-error"><?= e($error) ?></div>
<?php endif; ?>

<?php if ($success !== ''): ?>
    <div class="alert alert-success"><?= e($success) ?></div>
<?php endif; ?>

<div class="card">
    <h3>Add New Student</h3>
    <form method="POST" action="">
        <div class="form-group">
            <label>Full Name *</label>
            <input type="text" name="full_name" required>
        </div>
        <div class="form-group">
            <label>Student ID / Code *</label>
            <input type="text" name="student_code" required>
        </div>
        <div class="form-group">
            <label>Department *</label>
            <input type="text" name="department" required>
        </div>
        <div class="form-group">
            <label>Semester *</label>
            <input type="number" name="semester" min="1" max="12" value="1" required>
        </div>
        <div class="form-group">
            <label>Phone</label>
            <input type="text" name="phone">
        </div>
        <div class="form-group">
            <label>Email *</label>
            <input type="email" name="email" required>
        </div>
        <div class="form-group">
            <label>Initial Password (min 6 chars) *</label>
            <input type="password" name="password" required>
        </div>
        <button type="submit" name="add_student" class="btn">Add Student</button>
    </form>
</div>

<div class="card">
    <h3>Students List (<?= count($students) ?>)</h3>
    <?php if (empty($students)): ?>
        <p>No students found.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Student ID</th>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Department</th>
                    <th>Semester</th>
                    <th>Phone</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($students as $stu): ?>
                    <tr>
                        <td><?= e($stu['student_code']) ?></td>
                        <td><?= e($stu['full_name']) ?></td>
                        <td><?= e($stu['email']) ?></td>
                        <td><?= e($stu['department']) ?></td>
                        <td><?= (int)$stu['semester'] ?></td>
                        <td><?= e($stu['phone'] ?? '-') ?></td>
                        <td>
                            <form method="POST" action="" style="display:inline;" onsubmit="return confirm('Delete this student?');">
                                <input type="hidden" name="delete_user_id" value="<?= (int)$stu['user_id'] ?>">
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