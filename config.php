<?php

declare(strict_types=1);

// Dane połączenia z bazą. Wartości przychodzą ze zmiennych środowiskowych,
// które docker-compose.yaml przekazuje do kontenera PHP z pliku .env,
// więc hasło nie trafia do repozytorium.
define('DB_HOST', getenv('DB_HOST') ?: 'db');
define('DB_PORT', (int) (getenv('DB_PORT') ?: 5432));
define('DB_NAME', (string) getenv('DB_NAME'));
define('DB_USERNAME', (string) getenv('DB_USERNAME'));
define('DB_PASSWORD', (string) getenv('DB_PASSWORD'));

// Poczta (SMTP). Lokalnie Mailpit: PHP w Dockerze wysyła na mailpit:1025, a podgląd jest na http://localhost:8025.
// Na deployu podajemy prawdziwy serwer przez zmienne środowiskowe, tak jak DB_* w docker-compose.yaml.
define('MAIL_HOST', getenv('MAIL_HOST') ?: 'mailpit');
define('MAIL_PORT', (int) (getenv('MAIL_PORT') ?: 1025));
define('MAIL_FROM', getenv('MAIL_FROM') ?: 'noreply@cookup.test');
define('MAIL_FROM_NAME', getenv('MAIL_FROM_NAME') ?: 'CookUP+');

// Adres strony do linków w mailach wysyłanych z CRON-a (skrypt nie ma żądania HTTP, z którego wziąłby adres).
define('APP_URL', rtrim(getenv('APP_URL') ?: 'https://localhost', '/'));
