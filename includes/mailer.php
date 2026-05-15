<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// Composer bilan o'rnatilgan bo'lsa:
// require_once __DIR__ . '/../vendor/autoload.php';

// Qo'lda o'rnatilgan bo'lsa:
require_once __DIR__ . '/../PHPMailer/src/Exception.php';
require_once __DIR__ . '/../PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../PHPMailer/src/SMTP.php';

require_once __DIR__ . '/../config/mail.php';

function sendResetEmail($toEmail, $toName, $resetLink) {
    $mail = new PHPMailer(true);

    try {
        // SMTP sozlamalari
        $mail->isSMTP();
        $mail->Host       = MAIL_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = MAIL_USERNAME;
        $mail->Password   = MAIL_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = MAIL_PORT;
        $mail->CharSet    = 'UTF-8';

        // Kimdan
        $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);

        // Kimga
        $mail->addAddress($toEmail, $toName);

        // Xabar
        $mail->isHTML(true);
        $mail->Subject = 'Parolni tiklash — Shaxsiy Kundalik';
        $mail->Body    = "
        <div style='font-family: Arial, sans-serif; max-width: 500px; margin: 0 auto;'>
            <div style='background: #4f46e5; padding: 30px; text-align: center; border-radius: 12px 12px 0 0;'>
                <h1 style='color: white; margin: 0;'>Shaxsiy Kundalik</h1>
            </div>
            <div style='background: #f9fafb; padding: 30px; border-radius: 0 0 12px 12px;'>
                <h2 style='color: #111827;'>Salom, " . htmlspecialchars($toName) . "!</h2>
                <p style='color: #6b7280;'>
                    Parolni tiklash so'rovi qabul qilindi. 
                    Quyidagi tugmani bosing:
                </p>
                <div style='text-align: center; margin: 30px 0;'>
                    <a href='" . $resetLink . "' 
                       style='background: #4f46e5; color: white; padding: 14px 28px; 
                              border-radius: 8px; text-decoration: none; font-weight: bold;'>
                        🔐 Parolni tiklash
                    </a>
                </div>
                <p style='color: #6b7280; font-size: 0.9rem;'>
                    Havola <strong>1 soat</strong> davomida amal qiladi.
                </p>
                <p style='color: #6b7280; font-size: 0.9rem;'>
                    ⚠️ Agar siz so'rov yubormagan bo'lsangiz, 
                    bu xabarni e'tiborsiz qoldiring.
                </p>
                <hr style='border: none; border-top: 1px solid #e5e7eb; margin: 20px 0;'>
                <p style='color: #9ca3af; font-size: 0.8rem; text-align: center;'>
                    Shaxsiy Kundalik © " . date('Y') . "
                </p>
            </div>
        </div>";

        $mail->AltBody = "Salom, $toName!\n\nParolni tiklash havolasi:\n$resetLink\n\nHavola 1 soat amal qiladi.";

        $mail->send();
        return ['success' => true];

    } catch (Exception $e) {
        return ['success' => false, 'message' => $mail->ErrorInfo];
    }
}