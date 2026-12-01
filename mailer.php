<?php
require_once __DIR__ . '/../config/config.php';

$phpmailerSrc = __DIR__ . '/../vendor/phpmailer/src/';
if (!file_exists($phpmailerSrc . 'PHPMailer.php')) {
    $phpmailerSrc = __DIR__ . '/../vendor/phpmailer/';
}

require_once $phpmailerSrc . 'Exception.php';
require_once $phpmailerSrc . 'PHPMailer.php';
require_once $phpmailerSrc . 'SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class Mailer {
    public static function sendMail(string $toEmail, string $toName, string $subject, string $htmlBody): array {
        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host       = SMTP_HOST;
            $mail->SMTPAuth   = true;
            $mail->Username   = SMTP_USERNAME;
            $mail->Password   = SMTP_PASSWORD;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = SMTP_PORT;
            $mail->CharSet    = 'UTF-8';

            $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
            $mail->addAddress($toEmail, $toName);

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $htmlBody;
            $mail->AltBody = strip_tags($htmlBody);

            $mail->send();
            return ['success' => true, 'message' => 'Email sent successfully.'];
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Mailer Error: ' . $mail->ErrorInfo];
        }
    }
}