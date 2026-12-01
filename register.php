<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/mailer.php';

if (isLoggedIn()) {
    header("Location: " . BASE_URL . "/index.php");
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName    = trim($_POST['full_name'] ?? '');
    $studentCode = trim($_POST['student_code'] ?? '');
    $department  = trim($_POST['department'] ?? '');
    $semester    = (int)($_POST['semester'] ?? 1);
    $phone       = trim($_POST['phone'] ?? '');
    $email       = trim($_POST['email'] ?? '');
    $password    = $_POST['password'] ?? '';
    $confirmPass = $_POST['confirm_password'] ?? '';

    if ($fullName === '' || $studentCode === '' || $department === '' || $email === '' || $password === '') {
        $error = "Please fill in all required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long.";
    } elseif ($password !== $confirmPass) {
        $error = "Password and Confirm Password do not match.";
    } elseif ($semester < 1 || $semester > 12) {
        $error = "Semester must be between 1 and 12.";
    } else {
        $pdo = Database::getConnection();

        $checkStmt = $pdo->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");
        $checkStmt->execute([':email' => $email]);
        if ($checkStmt->fetch()) {
            $error = "This email is already registered.";
        } else {
            $codeStmt = $pdo->prepare("SELECT id FROM students WHERE student_code = :code LIMIT 1");
            $codeStmt->execute([':code' => $studentCode]);
            if ($codeStmt->fetch()) {
                $error = "This Student ID is already in use.";
            } else {
                try {
                    $pdo->beginTransaction();

                    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                    $userStmt = $pdo->prepare(
                        "INSERT INTO users (email, password_hash, role, is_active, email_verified)
                         VALUES (:email, :password_hash, 'student', 1, 1)"
                    );
                    $userStmt->execute([
                        ':email'         => $email,
                        ':password_hash' => $passwordHash,
                    ]);
                    $userId = (int)$pdo->lastInsertId();

                    $stuStmt = $pdo->prepare(
                        "INSERT INTO students (user_id, student_code, full_name, phone, department, semester)
                         VALUES (:user_id, :student_code, :full_name, :phone, :department, :semester)"
                    );
                    $stuStmt->execute([
                        ':user_id'      => $userId,
                        ':student_code' => $studentCode,
                        ':full_name'    => $fullName,
                        ':phone'        => $phone !== '' ? $phone : null,
                        ':department'   => $department,
                        ':semester'     => $semester,
                    ]);

                    $pdo->commit();

                    // Send welcome email via PHPMailer SMTP
                    $mailBody = "<h3>Welcome, " . e($fullName) . "!</h3>
                                 <p>Your student account has been created in <strong>" . APP_NAME . "</strong>.</p>
                                 <p><strong>Student ID:</strong> " . e($studentCode) . "<br>
                                 <strong>Department:</strong> " . e($department) . "<br>
                                 <strong>Semester:</strong> " . $semester . "</p>";
                    $mailResult = Mailer::sendMail($email, $fullName, "Registration Confirmation - " . APP_NAME, $mailBody);

                    if ($mailResult['success']) {
                        $success = "Registration successful! A confirmation email has been sent. You can login now.";
                    } else {
                        $success = "Registration successful! You can login now. (Note: Email not sent yet — configure SMTP in config.php)";
                    }
                } catch (Exception $e) {
                    $pdo->rollBack();
                    $error = "Registration failed. Please try again.";
                }
            }
        }
    }
}

$pageTitle = "Student Registration";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="auth-container" style="max-width: 500px; margin-top: 25px;">
    <h2>Student Registration</h2>

    <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if ($success !== ''): ?>
        <div class="alert alert-success"><?= e($success) ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="form-group">
            <label>Full Name *</label>
            <input type="text" name="full_name" value="<?= e($_POST['full_name'] ?? '') ?>" required>
        </div>

        <div class="form-group">
            <label>Student ID / Code *</label>
            <input type="text" name="student_code" value="<?= e($_POST['student_code'] ?? '') ?>" placeholder="e.g. STU-2026-001" required>
        </div>

        <div class="form-group">
            <label>Department *</label>
            <input type="text" name="department" value="<?= e($_POST['department'] ?? '') ?>" placeholder="e.g. CSE" required>
        </div>

        <div class="form-group">
            <label>Semester *</label>
            <input type="number" name="semester" min="1" max="12" value="<?= e($_POST['semester'] ?? '1') ?>" required>
        </div>

        <div class="form-group">
            <label>Phone</label>
            <input type="text" name="phone" value="<?= e($_POST['phone'] ?? '') ?>" placeholder="01XXXXXXXXX">
        </div>

        <div class="form-group">
            <label>Email Address *</label>
            <input type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required>
        </div>

        <div class="form-group">
            <label>Password (min 6 chars) *</label>
            <input type="password" name="password" required>
        </div>

        <div class="form-group">
            <label>Confirm Password *</label>
            <input type="password" name="confirm_password" required>
        </div>

        <button type="submit" class="btn btn-full">Register</button>
    </form>

    <div class="auth-links">
        Already have an account? <a href="<?= BASE_URL ?>/auth/login.php">Login here</a>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>