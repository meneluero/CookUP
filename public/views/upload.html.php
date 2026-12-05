<!doctype html>
<html lang="en">
<head>
    <?php require __DIR__ . '/partials/head.html.php'; ?>
</head>
<body>
    <?php require __DIR__ . '/partials/header.html.php'; ?>

    <main class="page">
        <div class="page-intro">
            <h1>Upload a loop</h1>
            <p>Share an audio loop with a cover. Other producers can listen to it, download it and send you a collab.</p>
        </div>

        <?php if ($limitReached): ?>
            <p class="notice notice--error" role="alert">
                You have used all <?= $loopLimit ?> loops on the Starter plan.
                <a href="/pricing">Upgrade to Pro</a> to upload as many loops as you like.
            </p>
        <?php elseif ($usedLoops !== null): ?>
            <p class="notice"><?= $usedLoops ?> / <?= $loopLimit ?> loops used on the Starter plan.</p>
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
                    <label for="title">Title</label>
                    <input type="text" id="title" name="title" value="<?= htmlspecialchars($form['title'] ?? '') ?>" maxlength="150" required>
                </div>

                <div class="field">
                    <label for="genre">Genre</label>
                    <select id="genre" name="genre" required>
                        <option value="">Choose a genre</option>
                        <?php foreach ($genres as $genre): ?>
                            <option value="<?= htmlspecialchars($genre) ?>"<?= ($form['genre'] ?? '') === $genre ? ' selected' : '' ?>><?= htmlspecialchars($genre) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="key">Key</label>
                    <select id="key" name="key" required>
                        <option value="">Choose a key</option>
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
                    <label for="description">Description (optional)</label>
                    <textarea id="description" name="description" rows="3" maxlength="1000"><?= htmlspecialchars($form['description'] ?? '') ?></textarea>
                </div>

                <div class="field">
                    <label for="audio">Audio file</label>
                    <input type="file" id="audio" name="audio" accept=".mp3,.wav,audio/mpeg,audio/wav" aria-describedby="audio-hint" required>
                    <p id="audio-hint" class="field-hint">MP3 or WAV, up to 15 MB. Starter accounts download MP3 only, so MP3 reaches more producers.</p>
                </div>

                <div class="field">
                    <label for="cover">Cover image</label>
                    <input type="file" id="cover" name="cover" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" aria-describedby="cover-hint" required>
                    <p id="cover-hint" class="field-hint">JPG, PNG or WEBP, up to 2 MB.</p>
                </div>

                <div class="field--wide">
                    <button type="submit" class="button button--primary">Upload loop</button>
                </div>
            </form>
        <?php endif; ?>
    </main>

    <?php require __DIR__ . '/partials/player.html.php'; ?>
</body>
</html>
