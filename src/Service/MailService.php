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
*/
final class MailService
{
    public function sendWelcomeEmail(string $to, string $name): void
    {
        $this->send($to, $name, 'Witaj w CookUP+ – Twoje konto już działa', "Cześć {$name},\n\n"
            . "Twoje konto w CookUP+ jest gotowe. Zaloguj się, przeglądaj pętle innych producentów\n"
            . "i dodawaj ulubione - a już niedługo wrzucisz własne i zaprosisz innych do collabu.\n\n"
            . "Do usłyszenia,\n"
            . "Zespół CookUP+");
    }

    // ktoś podał przy rejestracji zajęty adres - piszemy do właściciela konta, a formularz niczego nie zdradza
    public function sendAccountExistsEmail(string $to): void
    {
        $this->send($to, '', 'Próba rejestracji w CookUP+', "Cześć,\n\n"
            . "ktoś próbował założyć konto w CookUP+ na ten adres e-mail. Masz już u nas konto,\n"
            . "więc wystarczy się zalogować. Jeśli to nie Ty, możesz zignorować tę wiadomość.\n\n"
            . "Zespół CookUP+");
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
