<!doctype html>
<html lang="en">
<head>
    <?php require __DIR__ . '/partials/head.html.php'; ?>
</head>
<body>
    <?php require __DIR__ . '/partials/header.html.php'; ?>

    <main class="page">
        <div class="page-intro">
            <h1>Send a collab</h1>
            <p>
                Add your part to <a href="/loops/<?= $loop->getId() ?>"><?= htmlspecialchars($loop->getTitle()) ?></a>
                by <?= htmlspecialchars($loop->getProducer()) ?> and send it back. The author decides whether to accept it.
            </p>
        </div>

        <audio controls preload="metadata" src="<?= htmlspecialchars($loop->getAudioPath()) ?>" class="loop-audio">
            <a href="<?= htmlspecialchars($loop->getAudioPath()) ?>">Listen to <?= htmlspecialchars($loop->getTitle()) ?></a>
        </audio>

        <?php if ($errors !== []): ?>
            <div class="notice notice--error" role="alert">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($hasPending): ?>
            <p class="notice" role="status">
                Your collab for this loop is waiting for review. You can send another one after the author decides.
            </p>
            <p><a href="/loops/<?= $loop->getId() ?>" class="button">Back to the loop</a></p>
        <?php else: ?>
            <form action="/loops/<?= $loop->getId() ?>/collab" method="post" enctype="multipart/form-data" class="panel upload-form">
                <input type="hidden" name="csrfToken" value="<?= htmlspecialchars($csrfToken) ?>">

                <div class="field field--wide">
                    <label for="audio">Your version (audio file)</label>
                    <input type="file" id="audio" name="audio" accept=".mp3,.wav,audio/mpeg,audio/wav" aria-describedby="audio-hint" required>
                    <p id="audio-hint" class="field-hint">MP3 or WAV, up to 15 MB.</p>
                </div>

                <div class="field field--wide">
                    <label for="message">Message to the author (optional)</label>
                    <textarea id="message" name="message" rows="3" maxlength="500"><?= htmlspecialchars($message) ?></textarea>
                </div>

                <div class="field--wide">
                    <button type="submit" class="button button--primary">Send collab</button>
                </div>
            </form>
        <?php endif; ?>
    </main>

    <?php require __DIR__ . '/partials/player.html.php'; ?>
</body>
</html>
