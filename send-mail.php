<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/PHPMailer/Exception.php';
require __DIR__ . '/PHPMailer/PHPMailer.php';
require __DIR__ . '/PHPMailer/SMTP.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

$secrets = file_exists(__DIR__ . '/secrets.php')
    ? require __DIR__ . '/secrets.php'
    : [
        'smtp_password'    => '',
        'recaptcha_secret' => '',
    ];

$smtpHost        = 'mail.japhielmalalad.com';
$smtpPort        = 465;
$smtpUsername    = 'contact@japhielmalalad.com';
$smtpPassword    = (string) ($secrets['smtp_password'] ?? '');
$recipientEmail  = 'japhielquintos@gmail.com';
$recaptchaSecret = (string) ($secrets['recaptcha_secret'] ?? '');

$fullName = trim($_POST['full_name'] ?? '');
$email    = trim($_POST['email'] ?? '');
$phone    = trim($_POST['phone'] ?? '');
$subject  = trim($_POST['subject'] ?? '');
$message  = trim($_POST['message'] ?? '');

if ($fullName === '' || $subject === '' || $message === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    exit('Please complete all required fields with a valid email address.');
}

// Prevent CRLF header injection in email headers
if (
    preg_match('/[\r\n]/', $fullName) ||
    preg_match('/[\r\n]/', $email) ||
    preg_match('/[\r\n]/', $subject)
) {
    http_response_code(400);
    exit('Invalid characters in input.');
}

$recaptchaToken  = trim($_POST['g-recaptcha-response'] ?? '');

if ($recaptchaToken === '') {
    http_response_code(400);
    exit('Please complete the reCAPTCHA verification.');
}

$verifyUrl  = 'https://www.google.com/recaptcha/api/siteverify';
$postData   = http_build_query([
    'secret'   => $recaptchaSecret,
    'response' => $recaptchaToken,
    'remoteip' => $_SERVER['REMOTE_ADDR'] ?? '',
]);

$context = stream_context_create([
    'http' => [
        'method'        => 'POST',
        'header'        => "Content-Type: application/x-www-form-urlencoded\r\n",
        'content'       => $postData,
        'timeout'       => 10,
        'ignore_errors' => true,
    ],
]);

$rawVerify    = @file_get_contents($verifyUrl, false, $context);
$verifyResult = $rawVerify ? json_decode($rawVerify, true) : null;

if (!is_array($verifyResult) || empty($verifyResult['success'])) {
    http_response_code(400);
    exit('reCAPTCHA verification failed. Please try again.');
}

$mail = new PHPMailer(true);

try {
    $mail->isSMTP();
    $mail->Host       = $smtpHost;
    $mail->SMTPAuth   = true;
    $mail->Username   = $smtpUsername;
    $mail->Password   = $smtpPassword;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
    $mail->Port       = $smtpPort;
    $mail->CharSet    = 'UTF-8';

    $mail->setFrom($smtpUsername, 'Portfolio Contact Form');
    $mail->addAddress($recipientEmail);
    $mail->addReplyTo($email, $fullName);

    $mail->Subject = 'Contact Form: ' . $subject;
    $mail->Body    = "Name: {$fullName}\n"
                   . "Email: {$email}\n"
                   . "Phone: " . ($phone !== '' ? $phone : 'Not provided') . "\n"
                   . "Subject: {$subject}\n\n"
                   . "Message:\n{$message}\n";

    $mail->send();
    echo 'Message sent successfully.';
} catch (Exception $e) {
    http_response_code(500);
    echo 'Unable to send message at this time.';
}