<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Loop;
use PHPMailer\PHPMailer\Exception as MailerException;
use PHPMailer\PHPMailer\PHPMailer;
use RuntimeException;

require_once dirname(__DIR__, 2) . '/config.php';

/*
 Wysyłka poczty przez SMTP (PHPMailer). Kontroler woła tylko metody typu sendWelcomeEmail(),
 a połączenie, nagłówki i kodowanie polskich znaków zostają tutaj.
 Błąd wysyłki = RuntimeException z opisem do logu (kontroler nie musi znać biblioteki).
 Treść maili jest w lang/*.php - w języku strony (rejestracja) albo w języku konta (newsletter).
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

    /**
     * Cotygodniowy newsletter z nowymi pętlami (scripts/send-newsletter.php).
     *
     * @param list<Loop> $loops
     */
    public function sendNewsletter(string $to, string $name, array $loops): void
    {
        $paragraphs = [$this->translator->get('mail.newsletter.intro', ['name' => $name])];

        foreach ($loops as $loop) {
            $paragraphs[] = $this->translator->get('mail.newsletter.loop', [
                'title' => $loop->getTitle(),
                'producer' => $loop->getProducer(),
                'genre' => $loop->getGenre(),
                'bpm' => $loop->getBpm(),
                'key' => $loop->getMusicalKey(),
                'url' => APP_URL . '/loops/' . $loop->getId(),
            ]);
        }

        $paragraphs[] = $this->translator->get('mail.newsletter.footer', [
            'loopsUrl' => APP_URL . '/loops',
            'profileUrl' => APP_URL . '/profile',
        ]);

        $this->send($to, $name, $this->translator->get('mail.newsletter.subject'), implode("\n\n", $paragraphs));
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
