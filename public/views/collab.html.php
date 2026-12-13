<!doctype html>
<html lang="<?= $lang ?>">
<head>
    <?php require __DIR__ . '/partials/head.html.php'; ?>
</head>
<body>
    <?php require __DIR__ . '/partials/header.html.php'; ?>

    <main id="main" class="page">
        <div class="page-intro">
            <h1><?= $t('collab.send.title') ?></h1>
            <p>
                <?= $t('collab.send.lead_before') ?>
                <a href="/loops/<?= $loop->getId() ?>"><?= htmlspecialchars($loop->getTitle()) ?></a>
                (<?= $t('loop.prod') ?> <a href="/users/<?= $loop->getUserId() ?>"><?= htmlspecialchars($loop->getProducer()) ?></a>)
                <?= $t('collab.send.lead_after') ?>
            </p>
        </div>

        <?php // pętlę słychać w dolnym pasku (public/js/player.js); bez JavaScriptu zostaje zwykły odtwarzacz ?>
        <p>
            <?php $playLoop = $loop; require __DIR__ . '/partials/play-button.html.php'; ?>
        </p>
        <noscript>
            <audio controls preload="metadata" src="<?= htmlspecialchars($loop->getAudioPath()) ?>" class="loop-audio">
                <a href="<?= htmlspecialchars($loop->getAudioPath()) ?>"><?= $t('collab.send.listen', ['title' => $loop->getTitle()]) ?></a>
            </audio>
        </noscript>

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
            <p class="notice" role="status"><?= $t('collab.send.pending') ?></p>
            <p><a href="/loops/<?= $loop->getId() ?>" class="button"><?= $t('collab.send.back') ?></a></p>
        <?php else: ?>
            <form action="/loops/<?= $loop->getId() ?>/collab" method="post" enctype="multipart/form-data" class="panel upload-form">
                <input type="hidden" name="csrfToken" value="<?= htmlspecialchars($csrfToken) ?>">

                <div class="field field--wide">
                    <label for="audio"><?= $t('collab.send.audio') ?></label>
                    <input type="file" id="audio" name="audio" accept=".mp3,.wav,audio/mpeg,audio/wav" aria-describedby="audio-hint" required>
                    <p id="audio-hint" class="field-hint"><?= $t('upload.audio.hint', ['mb' => $maxAudioMb]) ?></p>
                </div>

                <div class="field field--wide">
                    <label for="message"><?= $t('collab.send.message') ?></label>
                    <textarea id="message" name="message" rows="3" maxlength="500"><?= htmlspecialchars($message) ?></textarea>
                </div>

                <div class="field--wide">
                    <button type="submit" class="button button--primary"><?= $t('collab.send.submit') ?></button>
                </div>
            </form>
        <?php endif; ?>
    </main>

    <?php require __DIR__ . '/partials/player.html.php'; ?>
</body>
</html>
