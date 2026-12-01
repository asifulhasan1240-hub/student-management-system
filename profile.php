<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('student');

$pdo = Database::getConnection();
$userId = (int)$_SESSION['user_id'];
$error = '';
$success = '';

$stmt = $pdo->prepare(
    "SELECT s.id, s.student_code, s.full_name, s.phone, s.department, s.semester, s.address, u.email
     FROM students s
     JOIN users u ON s.user_id = u.id
     WHERE s.user_id = :user_id
     LIMIT 1"
);
$stmt->execute([':user_id' => $userId]);
$student = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $student) {
    $phone   = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');

    $updStmt = $pdo->prepare(
        "UPDATE students SET phone = :phone, address = :address WHERE user_id = :user_id"
    );
    $updStmt->execute([
        ':phone'   => $phone !== '' ? $phone : null,
        ':address' => $address !== '' ? $address : null,
        ':user_id' => $userId,
    ]);

    $success = "Profile updated successfully.";
    $student['phone'] = $phone;
    $student['address'] = $address;
}

$pageTitle = "My Profile";
require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($error !== ''): ?>
    <div class="alert alert-error"><?= e($error) ?></div>
<?php endif; ?>

<?php if ($success !== ''): ?>
    <div class="alert alert-success"><?= e($success) ?></div>
<?php endif; ?>

<div class="card">
    <h3>Student Profile</h3>
    <?php if (!$student): ?>
        <p>No student record found for your account.</p>
    <?php else: ?>
        <p><strong>Student ID:</strong> <?= e($student['student_code']) ?></p>
        <p><strong>Full Name:</strong> <?= e($student['full_name']) ?></p>
        <p><strong>Email:</strong> <?= e($student['email']) ?></p>
        <p><strong>Department:</strong> <?= e($student['department']) ?></p>
        <p><strong>Semester:</strong> <?= (int)$student['semester'] ?></p>

        <form method="POST" action="" style="margin-top: 20px;">
            <div class="form-group">
                <label>Phone Number</label>
                <input type="text" name="phone" value="<?= e($student['phone'] ?? '') ?>" placeholder="01XXXXXXXXX">
            </div>
            <div class="form-group">
                <label>Address</label>
                <textarea name="address" rows="3" placeholder="Enter your address"><?= e($student['address'] ?? '') ?></textarea>
            </div>
            <button type="submit" class="btn">Update Profile</button>
        </form>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>