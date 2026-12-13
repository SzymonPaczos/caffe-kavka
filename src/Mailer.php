<?php declare(strict_types=1);
// Wysyłka maili przez SMTP biblioteką PHPMailer (pliki w lib/, bez Composera).
// Lokalnie maile łapie Mailpit, na hostingu te same ustawienia wskazują prawdziwy serwer poczty.

use PHPMailer\PHPMailer\Exception as MailerException;
use PHPMailer\PHPMailer\PHPMailer;

require ROOT . '/lib/PHPMailer/Exception.php';
require ROOT . '/lib/PHPMailer/PHPMailer.php';
require ROOT . '/lib/PHPMailer/SMTP.php';

final class Mailer {
    // Wysyła mail tekstowy. Przy błędzie zwraca false, a szczegóły zapisuje w logu, nie na ekranie.
    public static function send(string $to, string $subject, string $text): bool {
        $smtp = CONFIG['smtp'];
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = $smtp['host'];
            $mail->Port = $smtp['port'];
            $mail->SMTPSecure = $smtp['secure'];
            $mail->SMTPAuth = $smtp['user'] !== '';
            $mail->Username = $smtp['user'];
            $mail->Password = $smtp['pass'];
            $mail->CharSet = PHPMailer::CHARSET_UTF8;
            $mail->setFrom($smtp['from'], 'Caffè Kavka');
            $mail->addAddress($to);
            $mail->Subject = $subject;
            $mail->Body = "Dzień dobry,\n\n" . $text . "\n\nPozdrawiamy,\nCaffè Kavka\n" . CONFIG['base_url'];
            $mail->send();
            return true;
        } catch (MailerException $e) {
            error_log('Nie wysłano maila: ' . $mail->ErrorInfo);
            return false;
        }
    }
}
