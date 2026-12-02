<?php

declare(strict_types=1);

namespace App\Core;

use PHPMailer\PHPMailer\Exception as MailException;
use PHPMailer\PHPMailer\PHPMailer;

final class Mailer
{
    /**
     * Send an email over SMTP using the SMTP_* settings in .env.
     * Returns false (and logs the reason) instead of throwing, so callers
     * can respond the same way whether or not delivery succeeded.
     */
    public static function send(string $to, string $subject, string $html, string $text): bool
    {
        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host       = Env::get('SMTP_HOST', 'sandbox.smtp.mailtrap.io');
            $mail->Port       = (int) Env::get('SMTP_PORT', '2525');
            $mail->SMTPAuth   = true;
            $mail->Username   = Env::get('SMTP_USER', '');
            $mail->Password   = Env::get('SMTP_PASS', '');
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->CharSet    = PHPMailer::CHARSET_UTF8;
            $mail->Timeout    = 10;

            $mail->setFrom(
                Env::get('MAIL_FROM', 'no-reply@upsolve-the-flag.test'),
                Env::get('MAIL_FROM_NAME', 'Upsolve the Flag')
            );
            $mail->addAddress($to);

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $html;
            $mail->AltBody = $text;

            return $mail->send();
        } catch (MailException $e) {
            error_log('Mailer error: ' . $mail->ErrorInfo);
            return false;
        }
    }
}
