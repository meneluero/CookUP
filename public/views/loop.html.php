<!doctype html>
<html lang="en">
<head>
    <?php require __DIR__ . '/partials/head.html.php'; ?>
</head>
<body>
    <?php require __DIR__ . '/partials/header.html.php'; ?>

    <!-- teksty komunikatów i token CSRF dla ulubionych i decyzji o collabach (public/js/loops.js) -->
    <main class="page"
          data-messages="<?= htmlspecialchars(json_encode($messages, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)) ?>"
          data-csrf-token="<?= htmlspecialchars($csrfToken) ?>">
        <nav aria-label="Breadcrumb" class="breadcrumb">
            <ol>
                <li><a href="/loops">Loops</a></li>
                <li><a href="/loops?genre=<?= urlencode($loop->getGenre()) ?>"><?= htmlspecialchars($loop->getGenre()) ?></a></li>
                <li aria-current="page"><?= htmlspecialchars($loop->getTitle()) ?></li>
            </ol>
        </nav>

        <article class="loop-detail">
            <img src="<?= htmlspecialchars($loop->getCoverPath()) ?>" alt="Cover art for <?= htmlspecialchars($loop->getTitle()) ?>" width="300" height="300" class="loop-cover">

            <div class="loop-detail-info">
                <h1><?= htmlspecialchars($loop->getTitle()) ?></h1>
                <p class="row-meta">prod. <?= htmlspecialchars($loop->getProducer()) ?></p>
                <ul class="tags">
                    <li><?= $loop->getBpm() ?> BPM</li>
                    <li><?= htmlspecialchars($loop->getMusicalKey()) ?></li>
                    <li><?= htmlspecialchars($loop->getGenre()) ?></li>
                    <li><?= strtoupper($loop->getAudioFormat()) ?></li>
                </ul>
                <?php if ($loop->getDescription() !== null): ?>
                    <p><?= htmlspecialchars($loop->getDescription()) ?></p>
                <?php endif; ?>

                <div class="actions">
                    <?php $playLoop = $loop; require __DIR__ . '/partials/play-button.html.php'; ?>

                    <!-- serwer i tak sprawdza uprawnienia w /loops/{id}/download; tu tylko nie kusimy przyciskiem, który da 403 -->
                    <?php if ($downloadState === 'allowed'): ?>
                        <a href="/loops/<?= $loop->getId() ?>/download" class="button">Download <?= strtoupper($loop->getAudioFormat()) ?></a>
                    <?php elseif ($downloadState === 'sign-in'): ?>
                        <a href="/login" class="button">Sign in to download</a>
                    <?php endif; ?>

                    <?php $favoriteLoop = $loop; require __DIR__ . '/partials/favorite-button.html.php'; ?>
                </div>

                <?php if ($downloadState === 'upgrade'): ?>
                    <p class="row-note">WAV downloads are available on the Pro plan. <a href="/pricing">Upgrade to Pro</a></p>
                <?php endif; ?>

                <p role="status" class="status" data-status></p>

                <!-- bez JavaScriptu przycisk Play nie zadziała, więc zostawiamy zwykły odtwarzacz -->
                <noscript>
                    <audio controls preload="none" src="<?= htmlspecialchars($loop->getAudioPath()) ?>" class="loop-audio"></audio>
                </noscript>
            </div>
        </article>

        <section aria-labelledby="collabs-heading" class="collabs">
            <h2 id="collabs-heading">Collabs (<?= count($collabs) ?>)</h2>

            <?php if ($notice !== null): ?>
                <p role="status" class="notice"><?= htmlspecialchars($notice) ?></p>
            <?php endif; ?>

            <?php if ($collabState === 'owner'): ?>
                <p class="row-note">Producers send you their own versions of this loop. Listen and accept the ones you like.</p>
            <?php elseif ($collabState === 'pending'): ?>
                <p class="row-note">Your collab for this loop is waiting for review.</p>
            <?php elseif ($collabState === 'send'): ?>
                <a href="/loops/<?= $loop->getId() ?>/collab" class="button button--primary">Send a collab</a>
            <?php else: ?>
                <a href="/login" class="button">Sign in to send a collab</a>
            <?php endif; ?>

            <?php if ($collabs === []): ?>
                <p class="row-note"><?= $isOwner ? 'No collabs yet.' : 'No accepted collabs yet.' ?></p>
            <?php else: ?>
                <ul class="row-list">
                    <?php foreach ($collabs as $collab): ?>
                        <?php $author = htmlspecialchars($collab->getAuthorName()); ?>
                        <li class="row-card" data-collab="<?= $collab->getId() ?>">
                            <div>
                                <!-- tabindex="-1": po decyzji przyciski znikają, a fokus przechodzi na nagłówek (loops.js) -->
                                <h3 tabindex="-1">
                                    <?= $author ?>
                                    <span class="badge badge--<?= $collab->getStatus() ?>" data-collab-badge><?= ucfirst($collab->getStatus()) ?></span>
                                </h3>
                                <?php if ($collab->getMessage() !== null): ?>
                                    <p class="row-meta"><?= htmlspecialchars($collab->getMessage()) ?></p>
                                <?php endif; ?>
                                <audio controls preload="none" src="<?= htmlspecialchars($collab->getAudioPath()) ?>">
                                    <a href="<?= htmlspecialchars($collab->getAudioPath()) ?>">Listen to the collab from <?= $author ?></a>
                                </audio>
                            </div>
                            <?php if ($isOwner && $collab->isPending()): ?>
                                <!-- decyzja przez PATCH /api/collabs/{id} (loops.js); serwer i tak sprawdza, czy to autor pętli -->
                                <div class="row-actions" data-collab-actions>
                                    <button type="button" class="button button--primary" data-collab-review="accepted">Accept<span class="visually-hidden"> collab from <?= $author ?></span></button>
                                    <button type="button" class="button button--danger" data-collab-review="rejected">Reject<span class="visually-hidden"> collab from <?= $author ?></span></button>
                                </div>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </main>

    <?php require __DIR__ . '/partials/player.html.php'; ?>
</body>
</html>
