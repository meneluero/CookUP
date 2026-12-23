<?php

declare(strict_types=1);

// Usuwa stare wpisy o nieudanych logowaniach (e-mail i adres IP), żeby nie trzymać ich bez końca.
// Blokada logowania patrzy tylko na ostatnie 15 minut, więc 30 dni wystarcza do sprawdzenia, co się działo.
// Uruchamia go CRON w kontenerze php (docker/php/crontab: codziennie o 3:00 UTC). Ręcznie, w terminalu WSL:
//   docker compose exec php php scripts/clean-failed-logins.php
// Można uruchamiać wiele razy - usuwa tylko to, co jest za stare.

use App\Database;
use App\Repository\FailedLoginRepository;

require_once dirname(__DIR__) . '/vendor/autoload.php';

const KEEP_DAYS = 30;

$deleted = (new FailedLoginRepository(new Database()))->deleteOlderThan(KEEP_DAYS);

// wynik trafia do logu kontenera (docker compose logs php), tak samo jak newsletter
printf("%s [failed-logins] %d entries older than %d days deleted.\n", date('Y-m-d H:i:s'), $deleted, KEEP_DAYS);
