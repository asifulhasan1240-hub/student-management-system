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
    $email = trim($_POST['email'] ?? '');

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid registered email address.";
    } else {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT id, email FROM users WHERE email = :email AND is_active = 1 LIMIT 1");
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if (!$user) {
            $error = "No active account found with that email address.";
        } else {
            // Generate 6-digit OTP & 10-minute expiry
            $otpCode   = (string)random_int(100000, 999999);
            $expiresAt = date('Y-m-d H:i:s', strtotime('+10 minutes'));
            $userId    = (int)$user['id'];

            // Mark previous unused password_reset OTPs as used
            $invalidateStmt = $pdo->prepare(
                "UPDATE otp_tokens SET is_used = 1
                 WHERE user_id = :user_id AND purpose = 'password_reset' AND is_used = 0"
            );
            $invalidateStmt->execute([':user_id' => $userId]);

            // Insert new OTP token
            $insertStmt = $pdo->prepare(
                "INSERT INTO otp_tokens (user_id, otp_code, purpose, expires_at, is_used)
                 VALUES (:user_id, :otp_code, 'password_reset', :expires_at, 0)"
            );
            $insertStmt->execute([
                ':user_id'    => $userId,
                ':otp_code'   => $otpCode,
                ':expires_at' => $expiresAt,
            ]);

            $mailBody = "<h3>Password Reset OTP</h3>
                         <p>You requested to reset your password for <strong>" . APP_NAME . "</strong>.</p>
                         <p style='font-size: 22px; letter-spacing: 4px;'><strong>" . e($otpCode) . "</strong></p>
                         <p>This OTP is valid for <strong>10 minutes</strong>. If you did not request this, please ignore this email.</p>";

            $mailResult = Mailer::sendMail($user['email'], 'User', "Password Reset OTP - " . APP_NAME, $mailBody);

            if ($mailResult['success']) {
                $_SESSION['reset_email'] = $user['email'];
                header("Location: " . BASE_URL . "/auth/reset_password.php?email=" . urlencode($user['email']));
                exit;
            } else {
                $error = "Could not send OTP email right now. Please check SMTP settings in config/config.php. (" . $mailResult['message'] . ")";
            }
        }
    }
}

$pageTitle = "Forgot Password";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="auth-container">
    <h2>Forgot Password</h2>

    <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if ($success !== ''): ?>
        <div class="alert alert-success"><?= e($success) ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="form-group">
            <label>Registered Email Address</label>
            <input type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required>
        </div>

        <button type="submit" class="btn btn-full">Send OTP</button>
    </form>

    <div class="auth-links">
        <a href="<?= BASE_URL ?>/auth/login.php">Back to Login</a>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>