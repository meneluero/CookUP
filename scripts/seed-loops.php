<?php

declare(strict_types=1);

// Dodaje przykładowe pętle, collaby i ulubione przez aplikację (repozytoria), a pliki audio i okładki
// kopiuje ze scripts/demo do public/uploads. Dźwięki i okładki są zrobione na potrzeby projektu - bez cudzych nagrań.
// Uruchomienie w terminalu WSL, w katalogu projektu (najpierw konta demo):
//   docker compose exec php php scripts/seed-users.php
//   docker compose exec php php scripts/seed-loops.php
// Skrypt można uruchomić wiele razy: pliki kopiuje zawsze, a dane dodaje tylko do pustej tabeli loops.
// Dzięki temu po imporcie database/cookup.sql (same dane, bez plików) dokłada brakujące pliki.

use App\Database;
use App\Entity\Collab;
use App\Entity\Loop;
use App\Repository\CollabRepository;
use App\Repository\FavoriteRepository;
use App\Repository\LoopRepository;
use App\Repository\UserRepository;

require_once dirname(__DIR__) . '/vendor/autoload.php';

$database = new Database();
$loops = new LoopRepository($database);
$users = new UserRepository($database);
$collabs = new CollabRepository($database);
$favorites = new FavoriteRepository($database);

$starter = $users->findByEmail('starter@cookup.test');
$pro = $users->findByEmail('pro@cookup.test');

if ($starter === null || $pro === null) {
    echo "Demo accounts are missing - run scripts/seed-users.php first.\n";
    exit(1);
}

copyDemoFiles();

if ($loops->findAll() !== []) {
    echo "Table loops already has data - copied only the demo files.\n";
    exit(0);
}

// Starter dostaje 4 pętle: na demo jeszcze jeden upload przejdzie (5/5), a kolejny zablokuje limit.
// Pro ma pętle w MP3 (Starter je pobierze) i w WAV (Starter dostanie 403). Ostatnia pętla jest na stronie pierwsza.
$demoLoops = [
    [$starter, 'Zielony koc', 'Acoustic', 104, 'G major', 'Gitara grana palcami, cztery takty. Dużo miejsca na wokal albo miękką perkusję.', 'zielony-koc.mp3'],
    [$pro, 'Duszny parkiet', 'Other', 124, 'Bb minor', 'Krótkie akordy, bas i stopa na cztery. Gotowa podstawa pod house, brakuje tylko melodii.', 'duszny-parkiet.mp3'],
    [$starter, 'Blok 12', 'Boom Bap', 90, 'C minor', 'Pianino, bas i surowa perkusja, dwa takty. Szukam kogoś, kto dołoży hi-haty i motyw na refren.', 'blok-12.wav'],
    [$pro, 'Zimny beton', 'Drill', 142, 'F minor', 'Ciemne pianino i 808 ze slajdami. Środek jest pusty celowo, zostawiam go na Twój pomysł.', 'zimny-beton.wav'],
    [$starter, 'Kawa o trzeciej', 'R&B / Soul', 92, 'F# minor', 'Akordy na Rhodesie i spokojny bas. Najlepiej brzmi z lekko opóźnionym werblem.', 'kawa-o-trzeciej.mp3'],
    [$pro, 'Most o północy', 'Synthwave', 110, 'E minor', 'Pulsujący bas, szerokie pady i prosta melodia. Czeka na solo albo wokal.', 'most-o-polnocy.mp3'],
    [$pro, 'Szkło', 'Trap', 144, 'A minor', 'Same dzwonki i pad, bez perkusji. Zrób z tego bit po swojemu.', 'szklo.wav'],
    [$starter, 'Ostatni tramwaj', 'Lo-fi', 82, 'D minor', 'Ciepłe akordy z szumem płyty, nagrane późno w nocy. Bez bębnów, żeby każdy mógł dograć swoje.', 'ostatni-tramwaj.mp3'],
];

// collaby w obie strony i we wszystkich stanach, żeby na demo było widać przychodzące, wysłane i decyzje
$demoCollabs = [
    [$pro, 'Ostatni tramwaj', 'Perkusja z lekkim swingiem i miękki bas. Twoje akordy zostały bez zmian.', Collab::STATUS_ACCEPTED, 'ostatni-tramwaj-bas-i-perkusja.mp3'],
    [$pro, 'Blok 12', 'Szybkie hi-haty i dzwonki na górze. Daj znać, czy nie za gęsto.', Collab::STATUS_PENDING, 'blok-12-hihaty.mp3'],
    [$starter, 'Szkło', 'Mocna 808 i perkusja pod Twoje dzwonki.', Collab::STATUS_PENDING, 'szklo-808.mp3'],
    [$starter, 'Zimny beton', 'Wypełniony środek: ciepłe akordy na Rhodesie.', Collab::STATUS_REJECTED, 'zimny-beton-rhodes.mp3'],
];

$demoFavorites = [[$starter, 'Szkło'], [$starter, 'Most o północy'], [$pro, 'Ostatni tramwaj']];

// jedna transakcja: przerwany skrypt nie zostawi połowy danych, więc można go po prostu uruchomić jeszcze raz
$loops->transaction(function () use ($loops, $collabs, $favorites, $demoLoops, $demoCollabs, $demoFavorites): void {
    $ids = [];

    foreach ($demoLoops as [$owner, $title, $genre, $bpm, $key, $description, $file]) {
        $loop = new Loop(
            id: null,
            userId: $owner->getId(),
            title: $title,
            genre: $genre,
            bpm: $bpm,
            musicalKey: $key,
            audioPath: demoPath('audio', $file),
            coverPath: demoPath('covers', pathinfo($file, PATHINFO_FILENAME) . '.png'),
            description: $description,
        );
        $loops->save($loop);
        $ids[$title] = $loop->getId();

        printf("Added loop #%d: %s (%s)\n", $loop->getId(), $title, $owner->getEmail());
    }

    foreach ($demoCollabs as [$author, $title, $message, $status, $file]) {
        $collabs->save(new Collab(null, $ids[$title], $author->getId(), demoPath('collabs', $file), $message, $status));

        printf("Added collab: %s -> %s (%s)\n", $author->getEmail(), $title, $status);
    }

    foreach ($demoFavorites as [$user, $title]) {
        $favorites->add($user->getId(), $ids[$title]);
    }
});

// Stałe nazwy (nie losowe, jak przy uploadzie z formularza), bo te same ścieżki są w database/cookup.sql.
function demoPath(string $folder, string $file): string
{
    return '/uploads/' . $folder . '/demo-' . $file;
}

function copyDemoFiles(): void
{
    foreach (glob(__DIR__ . '/demo/*/*') as $source) {
        $target = dirname(__DIR__) . '/public' . demoPath(basename(dirname($source)), basename($source));

        if (!is_dir(dirname($target))) {
            mkdir(dirname($target), 0775, true);
        }

        if (!copy($source, $target)) {
            throw new RuntimeException('Cannot copy demo file ' . $source);
        }
    }
}
