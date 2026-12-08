<?php

declare(strict_types=1);

namespace App\Service;

use PHPMailer\PHPMailer\Exception as MailerException;
use PHPMailer\PHPMailer\PHPMailer;
use RuntimeException;

require_once dirname(__DIR__, 2) . '/config.php';

/*
 Wysyłka poczty przez SMTP (PHPMailer). Kontroler woła tylko metody typu sendWelcomeEmail(),
 a połączenie, nagłówki i kodowanie polskich znaków zostają tutaj.
 Błąd wysyłki = RuntimeException z opisem do logu (kontroler nie musi znać biblioteki).
 Treść maili jest w lang/*.php - mail idzie w języku, w którym użytkownik korzysta ze strony.
*/
final class MailService
{
    public function __construct(private readonly Translator $translator)
    {
    }

    public function sendWelcomeEmail(string $to, string $name): void
    {
        $this->send($to, $name, $this->translator->get('mail.welcome.subject'), $this->translator->get('mail.welcome.body', ['name' => $name]));
    }

    // ktoś podał przy rejestracji zajęty adres - piszemy do właściciela konta, a formularz niczego nie zdradza
    public function sendAccountExistsEmail(string $to): void
    {
        $this->send($to, '', $this->translator->get('mail.exists.subject'), $this->translator->get('mail.exists.body'));
    }

    private function send(string $to, string $name, string $subject, string $body): void
    {
        $mail = new PHPMailer(true); // true = błędy jako wyjątki zamiast cichego false

        try {
            $mail->isSMTP();
            $mail->Host = MAIL_HOST;
            $mail->Port = MAIL_PORT;
            $mail->Timeout = 10;            // domyślnie 300 s - rejestracja nie może tyle wisieć
            $mail->CharSet = PHPMailer::CHARSET_UTF8; // polskie znaki w temacie i treści
            $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
            $mail->addAddress($to, $name);  // PHPMailer usuwa z imienia znaki nowej linii (bez wstrzykiwania nagłówków)
            $mail->Subject = $subject;
            $mail->Body = $body;            // zwykły tekst, więc imię nie zostanie potraktowane jak HTML
            $mail->send();
        } catch (MailerException $exception) {
            throw new RuntimeException('Sending email to ' . $to . ' failed: ' . $exception->getMessage(), 0, $exception);
        }
    }
}
