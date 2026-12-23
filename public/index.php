<?php

declare(strict_types=1);

use App\Controller\AdminController;
use App\Controller\ApiErrorController;
use App\Controller\AppController;
use App\Controller\CollabApiController;
use App\Controller\CollabController;
use App\Controller\DefaultController;
use App\Controller\LanguageController;
use App\Controller\LoopApiController;
use App\Controller\LoopController;
use App\Controller\PricingController;
use App\Controller\ProfileController;
use App\Controller\SecurityController;
use App\Database;
use App\Repository\CollabRepository;
use App\Repository\FailedLoginRepository;
use App\Repository\FavoriteRepository;
use App\Repository\LoopRepository;
use App\Repository\UserRepository;
use App\Routing;
use App\Service\MailService;
use App\Service\Translator;
use App\Service\UploadService;

require_once dirname(__DIR__) . '/vendor/autoload.php';

// Sesja startuje w jednym miejscu, zanim cokolwiek trafi do przeglądarki.
// strict mode: PHP nie przyjmie identyfikatora sesji wymyślonego przez klienta
ini_set('session.use_strict_mode', '1');
// nocache = nagłówek Cache-Control: no-store na każdej stronie z sesją, więc po wylogowaniu
// przycisk Wstecz nie pokaże chronionej strony z pamięci przeglądarki (to wartość domyślna, ustawiamy ją jawnie)
session_cache_limiter('nocache');

session_set_cookie_params([
    'lifetime' => 0,          // ciasteczko sesyjne - znika po zamknięciu przeglądarki
    'path' => '/',
    'secure' => true,         // tylko przez HTTPS (nginx przekierowuje cały ruch HTTP na HTTPS)
    'httponly' => true,       // JavaScript nie odczyta ciasteczka (utrudnia kradzież po XSS)
    'samesite' => 'Lax',      // obce strony nie dołączą ciasteczka do swoich żądań POST
]);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Punkt składania aplikacji: tutaj tworzymy zależności i przekazujemy je kontrolerom,
// więc kontroler dostaje gotowe repozytorium i sam nie tworzy połączenia z bazą.

// język interfejsu z ciasteczka (przełącznik PL / EN w nagłówku), domyślnie polski
$translator = new Translator(Translator::languageFrom($_COOKIE[LanguageController::COOKIE] ?? null));
AppController::useTranslator($translator);

$database = new Database();
$loopRepository = new LoopRepository($database);
$userRepository = new UserRepository($database);
$favoriteRepository = new FavoriteRepository($database);
$collabRepository = new CollabRepository($database);
// pliki użytkowników lądują w public/uploads/ (katalog tego pliku = public/)
$uploadService = new UploadService(__DIR__);

$routing = new Routing([
    DefaultController::class => static fn (): DefaultController => new DefaultController($loopRepository),
    LoopController::class => static fn (): LoopController => new LoopController($loopRepository, $favoriteRepository, $userRepository, $collabRepository, $uploadService),
    CollabController::class => static fn (): CollabController => new CollabController($loopRepository, $collabRepository, $userRepository, $uploadService),
    CollabApiController::class => static fn (): CollabApiController => new CollabApiController($collabRepository, $userRepository),
    LoopApiController::class => static fn (): LoopApiController => new LoopApiController($loopRepository, $favoriteRepository, $userRepository),
    ProfileController::class => static fn (): ProfileController => new ProfileController($loopRepository, $userRepository, $collabRepository),
    SecurityController::class => static fn (): SecurityController => new SecurityController($userRepository, new FailedLoginRepository($database), new MailService($translator)),
    PricingController::class => static fn (): PricingController => new PricingController($userRepository),
    LanguageController::class => static fn (): LanguageController => new LanguageController($userRepository),
    AdminController::class => static fn (): AdminController => new AdminController($userRepository, $loopRepository, $uploadService, $collabRepository),
]);

// lista tras to biała lista operacji - nazwy kontrolera ani metody nie bierzemy z adresu URL
$routing->get('/', DefaultController::class, 'index');
$routing->get('/pricing', PricingController::class, 'index');
$routing->post('/pricing/upgrade', PricingController::class, 'upgrade');
$routing->post('/language', LanguageController::class, 'switch');
$routing->get('/loops', LoopController::class, 'index');
$routing->get('/loops/new', LoopController::class, 'upload');
$routing->post('/loops/new', LoopController::class, 'upload');
$routing->get('/loops/{id}', LoopController::class, 'show');
$routing->get('/loops/{id}/download', LoopController::class, 'download');
$routing->get('/loops/{id}/collab', CollabController::class, 'send');
$routing->post('/loops/{id}/collab', CollabController::class, 'send');
$routing->get('/login', SecurityController::class, 'login');
$routing->post('/login', SecurityController::class, 'login');
$routing->get('/register', SecurityController::class, 'register');
$routing->post('/register', SecurityController::class, 'register');
$routing->post('/logout', SecurityController::class, 'logout');
$routing->get('/profile', ProfileController::class, 'index');
$routing->post('/profile/newsletter', ProfileController::class, 'newsletter');
$routing->get('/users/{id}', ProfileController::class, 'show');
$routing->get('/admin', AdminController::class, 'index');
$routing->post('/admin/users/{id}/role', AdminController::class, 'changeRole');
$routing->post('/admin/users/{id}/delete', AdminController::class, 'deleteUser');
$routing->post('/admin/loops/{id}/delete', AdminController::class, 'deleteLoop');

// API dla JavaScriptu (fetch) - odpowiedzi w JSON
$routing->get('/api/loops', LoopApiController::class, 'index');
$routing->post('/api/loops/{id}/favorite', LoopApiController::class, 'addFavorite');
$routing->delete('/api/loops/{id}/favorite', LoopApiController::class, 'removeFavorite');
$routing->patch('/api/collabs/{id}', CollabApiController::class, 'review');

// błędy w API odpowiadają JSON-em, na pozostałych adresach zwykłą stroną
$errorController = str_starts_with($_SERVER['REQUEST_URI'], '/api/') ? new ApiErrorController() : new DefaultController($loopRepository);

try {
    $routeFound = $routing->dispatch(
        $_SERVER['REQUEST_METHOD'],
        $_SERVER['REQUEST_URI'],
    );

    if (!$routeFound) {
        $errorController->notFound();
    }
} catch (Throwable $exception) {
    // szczegóły (host, nazwa bazy, ścieżki plików) tylko do logu serwera,
    // użytkownik dostaje ogólny komunikat i kod 500
    error_log((string) $exception);
    $errorController->serverError();
}
