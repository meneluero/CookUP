<?php

declare(strict_types=1);

// Dodaje przykładowe pętle i collaby do bazy przez aplikację (repozytoria).
// Każdy plik audio to wygenerowany WAV (krótki dźwięk), okładka to PNG - bez cudzych nagrań w repozytorium.
// Uruchomienie w terminalu WSL, w katalogu projektu (najpierw konta demo):
//   docker compose exec php php scripts/seed-users.php
//   docker compose exec php php scripts/seed-loops.php
// Pętle i collaby dodaje tylko wtedy, gdy jeszcze ich nie ma, więc skrypt można uruchomić wiele razy.

use App\Database;
use App\Entity\Collab;
use App\Entity\Loop;
use App\Repository\CollabRepository;
use App\Repository\LoopRepository;
use App\Repository\UserRepository;

require_once dirname(__DIR__) . '/vendor/autoload.php';

const PUBLIC_DIR = __DIR__ . '/../public';

$database = new Database();
$loops = new LoopRepository($database);
$users = new UserRepository($database);
$collabs = new CollabRepository($database);

$starter = $users->findByEmail('starter@cookup.test');
$pro = $users->findByEmail('pro@cookup.test');

if ($starter === null || $pro === null) {
    echo "Demo accounts are missing - run scripts/seed-users.php first.\n";
    exit(1);
}

// Starter dostaje 4 pętle: na demo jeszcze jeden upload przejdzie (5/5), a kolejny zablokuje limit
$samples = [
    [$starter, 'Midnight Tape V2 - Soul Chords', 'R&B / Soul', 130, 'F# minor', 'Warm Rhodes chords with tape saturation and a soft vinyl noise floor.', 220.0, [124, 58, 237]],
    [$starter, 'Obsidian Sub 808 & Textures', 'Trap', 144, 'C minor', 'Deep 808 layers with granular textures for modern trap low end.', 130.8, [17, 24, 39]],
    [$starter, 'Tokyo Rain Vintage Rhodes', 'Lo-fi', 88, 'Eb major', 'Late-night Rhodes voicings through a vintage tape echo.', 311.1, [14, 116, 144]],
    [$starter, 'Velvet Guitar Lick 135', 'Acoustic', 135, 'A minor', 'Nylon-string guitar lick with subtle room ambience.', 440.0, [180, 83, 9]],
    [$pro, 'Analog Prophet Brass Stabs', 'Synthwave', 148, 'Bb minor', 'Punchy polysynth brass stabs, great for synthwave and drill.', 233.1, [190, 18, 60]],
];

if ($loops->findAll() !== []) {
    echo "Table loops already has data - skipping loops.\n";
} else {
    foreach ($samples as [$owner, $title, $genre, $bpm, $key, $description, $frequency, $color]) {
        $loop = new Loop(
            id: null,
            userId: $owner->getId(),
            title: $title,
            genre: $genre,
            bpm: $bpm,
            musicalKey: $key,
            audioPath: saveFile('audio', 'wav', toneWav($frequency)),
            coverPath: saveFile('covers', 'png', coverPng($color)),
            description: $description,
        );
        $loops->save($loop);

        printf("Added loop #%d: %s (%s)\n", $loop->getId(), $title, $owner->getEmail());
    }
}

// collaby w obie strony i w różnych stanach, żeby na demo było widać przychodzące i wysłane
if ($collabs->findIncoming($starter->getId()) !== [] || $collabs->findIncoming($pro->getId()) !== []) {
    echo "Table collabs already has data - skipping collabs.\n";
    exit(0);
}

$starterLoops = $loops->findByUser($starter->getId());
$proLoops = $loops->findByUser($pro->getId());

$demoCollabs = [
    [$pro, $starterLoops[0], 'Added live drums and a warm bass line.', Collab::STATUS_ACCEPTED, 110.0],
    [$pro, $starterLoops[1], 'Hi-hats and a vocal chop on top - let me know what you think.', Collab::STATUS_PENDING, 164.8],
    [$starter, $proLoops[0], 'My take with a darker 808 underneath.', Collab::STATUS_PENDING, 98.0],
];

foreach ($demoCollabs as [$author, $loop, $message, $status, $frequency]) {
    $collab = new Collab(null, $loop->getId(), $author->getId(), saveFile('collabs', 'wav', toneWav($frequency)), $message, $status);
    $collabs->save($collab);

    printf("Added collab #%d: %s -> %s (%s)\n", $collab->getId(), $author->getEmail(), $loop->getTitle(), $status);
}

// zapis pod losową nazwą, tak samo jak pliki z formularza (UploadService)
function saveFile(string $folder, string $extension, string $content): string
{
    $path = '/uploads/' . $folder . '/' . bin2hex(random_bytes(16)) . '.' . $extension;

    if (!is_dir(PUBLIC_DIR . '/uploads/' . $folder)) {
        mkdir(PUBLIC_DIR . '/uploads/' . $folder, 0775, true);
    }

    file_put_contents(PUBLIC_DIR . $path, $content);

    return $path;
}

// 2 sekundy sinusa, 16-bit mono 22,05 kHz, z wyciszeniem na końcu (bez trzasku)
function toneWav(float $frequency): string
{
    $rate = 22050;
    $count = $rate * 2;
    $samples = '';

    for ($i = 0; $i < $count; $i++) {
        $fade = min(1.0, ($count - $i) / ($rate * 0.3));
        $samples .= pack('v', (int) (sin(2 * M_PI * $frequency * $i / $rate) * 10000 * $fade) & 0xFFFF);
    }

    return 'RIFF' . pack('V', 36 + strlen($samples)) . 'WAVE'
        . 'fmt ' . pack('VvvVVvv', 16, 1, 1, $rate, $rate * 2, 2, 16)
        . 'data' . pack('V', strlen($samples)) . $samples;
}

// kwadratowa okładka w kolorze pętli z "płytą" na środku
function coverPng(array $rgb): string
{
    $image = imagecreatetruecolor(600, 600);
    imagefill($image, 0, 0, imagecolorallocate($image, ...$rgb));
    imagefilledellipse($image, 300, 300, 420, 420, imagecolorallocate($image, 15, 15, 15));
    imagefilledellipse($image, 300, 300, 130, 130, imagecolorallocate($image, ...$rgb));
    imagefilledellipse($image, 300, 300, 18, 18, imagecolorallocate($image, 245, 245, 245));

    ob_start();
    imagepng($image);

    return (string) ob_get_clean();
}
