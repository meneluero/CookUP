<!doctype html>
<html lang="en">
<head>
    <?php require __DIR__ . '/partials/head.html.php'; ?>
</head>
<body>
    <?php require __DIR__ . '/partials/header.html.php'; ?>

    <main class="page">
        <section aria-labelledby="hero-heading" class="hero">
            <p class="eyebrow">Loops &amp; collabs for beatmakers</p>
            <h1 id="hero-heading">Share a loop. Cook up a track together.</h1>
            <p class="hero-lead">
                Upload your loop, let other producers add their part and pick the versions you like.
                Listen to everything right here while you browse.
            </p>
            <div class="hero-actions">
                <a href="/loops" class="button button--primary">Browse loops</a>
                <?php if ($isSignedIn): ?>
                    <a href="/loops/new" class="button">Upload a loop</a>
                <?php else: ?>
                    <a href="/register" class="button">Create free account</a>
                <?php endif; ?>
            </div>
        </section>

        <section aria-labelledby="latest-heading">
            <h2 id="latest-heading">Latest loops</h2>
            <?php if ($loops === []): ?>
                <p class="row-note">No loops yet - be the first to upload one.</p>
            <?php else: ?>
                <ul class="loop-list">
                    <?php foreach ($loops as $cardLoop): ?>
                        <?php $withFavorite = false; require __DIR__ . '/partials/loop-card.html.php'; ?>
                    <?php endforeach; ?>
                </ul>
                <p><a href="/loops">See all loops and filter by genre, BPM or key</a></p>
            <?php endif; ?>
        </section>

        <section aria-labelledby="how-heading">
            <h2 id="how-heading">How it works</h2>
            <ol class="steps">
                <li class="panel">
                    <h3>Upload a loop</h3>
                    <p>Add an MP3 or WAV with a cover, genre, BPM and key. Starter accounts can share up to 5 loops.</p>
                </li>
                <li class="panel">
                    <h3>Get collabs</h3>
                    <p>Other producers download your loop, add drums, bass or vocals and send their version back.</p>
                </li>
                <li class="panel">
                    <h3>Pick the best</h3>
                    <p>Listen to every collab and accept the ones you like - they appear under your loop for everyone.</p>
                </li>
            </ol>
        </section>
    </main>

    <?php require __DIR__ . '/partials/player.html.php'; ?>
</body>
</html>
