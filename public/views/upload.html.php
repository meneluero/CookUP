<!doctype html>
<html lang="<?= $lang ?>">
<head>
    <?php require __DIR__ . '/partials/head.html.php'; ?>
</head>
<body>
    <?php require __DIR__ . '/partials/header.html.php'; ?>

    <main id="main" class="page">
        <div class="page-intro">
            <h1><?= $t('upload.title') ?></h1>
            <p><?= $t('upload.lead') ?></p>
        </div>

        <?php // licznik tylko dla Startera; po wykorzystaniu limitu zamiast formularza propozycja przejścia na Pro ?>
        <?php if ($usedLoops !== null): ?>
            <div class="notice loop-limit">
                <?php $limitUsed = $usedLoops; $limitTotal = $loopLimit; require __DIR__ . '/partials/limit-pads.html.php'; ?>
                <?php if ($limitReached): ?>
                    <p><?= $t('upload.limit_reached', ['limit' => $loopLimit]) ?></p>
                    <a href="/pricing" class="button button--primary"><?= $t('pricing.cta.upgrade') ?></a>
                <?php else: ?>
                    <p><?= $t('loop.limit_usage', ['used' => $usedLoops, 'limit' => $loopLimit]) ?></p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($errors !== []): ?>
            <div class="notice notice--error" role="alert">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if (!$limitReached): ?>
            <form action="/loops/new" method="post" enctype="multipart/form-data" class="panel upload-form">
                <input type="hidden" name="csrfToken" value="<?= htmlspecialchars($csrfToken) ?>">

                <div class="field field--wide">
                    <label for="title"><?= $t('upload.field.title') ?></label>
                    <input type="text" id="title" name="title" value="<?= htmlspecialchars($form['title'] ?? '') ?>" maxlength="150" required>
                </div>

                <div class="field">
                    <label for="genre"><?= $t('loop.genre') ?></label>
                    <select id="genre" name="genre" required>
                        <option value=""><?= $t('upload.choose_genre') ?></option>
                        <?php foreach ($genres as $genre): ?>
                            <option value="<?= htmlspecialchars($genre) ?>"<?= ($form['genre'] ?? '') === $genre ? ' selected' : '' ?>><?= htmlspecialchars($genre) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="key"><?= $t('loop.key') ?></label>
                    <select id="key" name="key" required>
                        <option value=""><?= $t('upload.choose_key') ?></option>
                        <?php foreach ($keys as $musicalKey): ?>
                            <option value="<?= htmlspecialchars($musicalKey) ?>"<?= ($form['key'] ?? '') === $musicalKey ? ' selected' : '' ?>><?= htmlspecialchars($musicalKey) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="bpm">BPM</label>
                    <input type="number" id="bpm" name="bpm" value="<?= htmlspecialchars($form['bpm'] ?? '') ?>" min="<?= $minBpm ?>" max="<?= $maxBpm ?>" inputmode="numeric" required>
                </div>

                <div class="field field--wide">
                    <label for="description"><?= $t('upload.field.description') ?></label>
                    <textarea id="description" name="description" rows="3" maxlength="1000"><?= htmlspecialchars($form['description'] ?? '') ?></textarea>
                </div>

                <div class="field">
                    <label for="audio"><?= $t('upload.field.audio') ?></label>
                    <input type="file" id="audio" name="audio" accept=".mp3,.wav,audio/mpeg,audio/wav" aria-describedby="audio-hint" required>
                    <p id="audio-hint" class="field-hint"><?= $t('upload.audio.hint', ['mb' => $maxAudioMb]) ?> <?= $t('upload.audio.hint_mp3') ?></p>
                </div>

                <div class="field">
                    <label for="cover"><?= $t('upload.field.cover') ?></label>
                    <input type="file" id="cover" name="cover" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" aria-describedby="cover-hint" required>
                    <p id="cover-hint" class="field-hint"><?= $t('upload.cover.hint', ['mb' => $maxCoverMb]) ?></p>
                </div>

                <div class="field--wide">
                    <button type="submit" class="button button--primary"><?= $t('upload.submit') ?></button>
                </div>
            </form>
        <?php endif; ?>
    </main>

    <?php require __DIR__ . '/partials/player.html.php'; ?>
</body>
</html>
