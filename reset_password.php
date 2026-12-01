<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

if (isLoggedIn()) {
    header("Location: " . BASE_URL . "/index.php");
    exit;
}

$error = '';
$success = '';
$emailPrefill = trim($_POST['email'] ?? ($_GET['email'] ?? ($_SESSION['reset_email'] ?? '')));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email       = trim($_POST['email'] ?? '');
    $otpCode     = trim($_POST['otp_code'] ?? '');
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPass = $_POST['confirm_password'] ?? '';
    $emailPrefill = $email;

    if ($email === '' || $otpCode === '' || $newPassword === '' || $confirmPass === '') {
        $error = "Please fill in all fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif (strlen($newPassword) < 6) {
        $error = "New password must be at least 6 characters long.";
    } elseif ($newPassword !== $confirmPass) {
        $error = "New password and Confirm password do not match.";
    } else {
        $pdo = Database::getConnection();

        $userStmt = $pdo->prepare("SELECT id FROM users WHERE email = :email AND is_active = 1 LIMIT 1");
        $userStmt->execute([':email' => $email]);
        $user = $userStmt->fetch();

        if (!$user) {
            $error = "Invalid email address or inactive account.";
        } else {
            $userId = (int)$user['id'];

            $otpStmt = $pdo->prepare(
                "SELECT id, expires_at FROM otp_tokens
                 WHERE user_id = :user_id
                   AND otp_code = :otp_code
                   AND purpose = 'password_reset'
                   AND is_used = 0
                 ORDER BY id DESC
                 LIMIT 1"
            );
            $otpStmt->execute([
                ':user_id'  => $userId,
                ':otp_code' => $otpCode,
            ]);
            $otpRow = $otpStmt->fetch();

            if (!$otpRow) {
                $error = "Invalid OTP code.";
            } elseif (strtotime($otpRow['expires_at']) < time()) {
                $error = "This OTP has expired. Please request a new OTP.";
            } else {
                try {
                    $pdo->beginTransaction();

                    $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
                    $updatePassStmt = $pdo->prepare("UPDATE users SET password_hash = :hash WHERE id = :id");
                    $updatePassStmt->execute([
                        ':hash' => $newHash,
                        ':id'   => $userId,
                    ]);

                    $markUsedStmt = $pdo->prepare("UPDATE otp_tokens SET is_used = 1 WHERE id = :id");
                    $markUsedStmt->execute([':id' => (int)$otpRow['id']]);

                    $pdo->commit();
                    unset($_SESSION['reset_email']);
                    $success = "Password reset successful! You can now log in with your new password.";
                } catch (Exception $e) {
                    $pdo->rollBack();
                    $error = "Could not reset password. Please try again.";
                }
            }
        }
    }
}

$pageTitle = "Reset Password";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="auth-container">
    <h2>Reset Password</h2>

    <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if ($success !== ''): ?>
        <div class="alert alert-success">
            <?= e($success) ?> <a href="<?= BASE_URL ?>/auth/login.php">Login Now</a>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="form-group">
            <label>Email Address</label>
            <input type="email" name="email" value="<?= e($emailPrefill) ?>" required>
        </div>

        <div class="form-group">
            <label>6-Digit OTP Code</label>
            <input type="text" name="otp_code" maxlength="6" value="<?= e($_POST['otp_code'] ?? '') ?>" placeholder="123456" required>
        </div>

        <div class="form-group">
            <label>New Password (min 6 chars)</label>
            <input type="password" name="new_password" required>
        </div>

        <div class="form-group">
            <label>Confirm New Password</label>
            <input type="password" name="confirm_password" required>
        </div>

        <button type="submit" class="btn btn-full">Reset Password</button>
    </form>

    <div class="auth-links">
        <a href="<?= BASE_URL ?>/auth/forgot_password.php">Resend OTP</a> |
        <a href="<?= BASE_URL ?>/auth/login.php">Back to Login</a>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>