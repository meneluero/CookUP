<?php

declare(strict_types=1);

// Cotygodniowy newsletter: najnowsze pętle z ostatnich 7 dni do osób zapisanych na newsletter,
// każdej w języku jej konta. Uruchamia go CRON w kontenerze php (docker/php/crontab: poniedziałek 8:00 UTC).
// Ręcznie (np. na demo), w terminalu WSL w katalogu projektu:
//   docker compose exec php php scripts/send-newsletter.php
// Każda wysyłka jest zapisana w newsletter_sends, więc ponowne uruchomienie w tym samym tygodniu
// wysyła tylko maile, które wcześniej się nie udały (np. serwer poczty nie działał) - bez duplikatów.

use App\Database;
use App\Repository\LoopRepository;
use App\Repository\UserRepository;
use App\Service\MailService;
use App\Service\Translator;

require_once dirname(__DIR__) . '/vendor/autoload.php';

const NEWSLETTER_DAYS = 7;
const NEWSLETTER_MAX_LOOPS = 10;

// wynik trafia do logu kontenera (docker compose logs php), więc każda linia ma datę
function logLine(string $message): void
{
    echo date('Y-m-d H:i:s'), ' [newsletter] ', $message, PHP_EOL;
}

$database = new Database();
$userRepository = new UserRepository($database);
$loops = (new LoopRepository($database))->findAddedInLastDays(NEWSLETTER_DAYS, NEWSLETTER_MAX_LOOPS);

// bez nowych pętli nie ma czego wysyłać; nikogo nie oznaczamy, więc nic nie przepada
if ($loops === []) {
    logLine('No new loops in the last ' . NEWSLETTER_DAYS . ' days, nothing to send.');
    exit(0);
}

$mailers = [];
foreach (Translator::LANGUAGES as $language) {
    $mailers[$language] = new MailService(new Translator($language));
}

$sent = 0;
$failed = 0;

// shortcut: maile po kolei, każdy przez osobne połączenie SMTP - wystarczy na setki odbiorców;
// przy tysiącach: jedno połączenie (SMTPKeepAlive) albo kolejka z kilkoma procesami.
foreach ($userRepository->findNewsletterRecipients() as $user) {
    try {
        // oznaczenie i wysyłka w jednej transakcji: błąd poczty cofa oznaczenie,
        // więc ta osoba dostanie mail przy następnym uruchomieniu
        $isSent = $userRepository->transaction(static function () use ($userRepository, $mailers, $user, $loops): bool {
            if (!$userRepository->markNewsletterSent($user->getId())) {
                return false; // równoległe uruchomienie już wysłało jej newsletter w tym tygodniu
            }

            $mailers[$user->getLanguage()]->sendNewsletter($user->getEmail(), $user->getName(), $loops);

            return true;
        });

        $sent += (int) $isSent;
    } catch (RuntimeException $exception) { // błąd poczty albo bazy (PDOException też jest RuntimeException)
        $failed++;
        logLine('Failed for user #' . $user->getId() . ': ' . $exception->getMessage());
    }
}

logLine(sprintf('%d new loops, %d emails sent, %d failed.', count($loops), $sent, $failed));

// kod 1 = były błędy (widać w logu); skrypt uruchomiony ponownie dośle brakujące maile
exit($failed > 0 ? 1 : 0);
