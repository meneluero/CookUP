<!doctype html>
<html lang="<?= $lang ?>">
<head>
    <?php require __DIR__ . '/partials/head.html.php'; ?>
</head>
<body>
    <?php require __DIR__ . '/partials/header.html.php'; ?>

    <!-- teksty komunikatów i token CSRF dla ulubionych i decyzji o collabach (public/js/loops.js) -->
    <main id="main" class="page"
          data-messages="<?= htmlspecialchars(json_encode($messages, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)) ?>"
          data-csrf-token="<?= htmlspecialchars($csrfToken) ?>">
        <nav aria-label="<?= $t('loop.breadcrumb') ?>" class="breadcrumb">
            <ol>
                <li><a href="/loops"><?= $t('nav.loops') ?></a></li>
                <li><a href="/loops?genre=<?= urlencode($loop->getGenre()) ?>"><?= htmlspecialchars($loop->getGenre()) ?></a></li>
                <li aria-current="page"><?= htmlspecialchars($loop->getTitle()) ?></li>
            </ol>
        </nav>

        <?php if ($uploadedNotice !== null): ?>
            <p role="status" class="notice"><?= htmlspecialchars($uploadedNotice) ?></p>
        <?php endif; ?>

        <article class="loop-detail">
            <img src="<?= htmlspecialchars($loop->getCoverPath()) ?>" alt="<?= $t('loop.cover_alt', ['title' => $loop->getTitle()]) ?>" width="300" height="300" class="loop-cover">

            <div class="loop-detail-info">
                <h1><?= htmlspecialchars($loop->getTitle()) ?></h1>
                <p class="row-meta"><?= $t('loop.prod') ?> <a href="/users/<?= $loop->getUserId() ?>"><?= htmlspecialchars($loop->getProducer()) ?></a></p>
                <ul class="tags">
                    <li><?= $loop->getBpm() ?> BPM</li>
                    <li><?= htmlspecialchars($loop->getMusicalKey()) ?></li>
                    <li><?= htmlspecialchars($loop->getGenre()) ?></li>
                    <li><?= strtoupper($loop->getAudioFormat()) ?></li>
                </ul>
                <?php if ($loop->getDescription() !== null): ?>
                    <p><?= htmlspecialchars($loop->getDescription()) ?></p>
                <?php endif; ?>

                <?php // kształt dźwięku rysuje public/js/player.js z pliku pętli; gdy ta pętla gra, pokazuje postęp, a kliknięcie przewija ?>
                <div class="waveform waveform--large" data-waveform="<?= htmlspecialchars($loop->getAudioPath()) ?>" data-waveform-seek aria-hidden="true"></div>

                <div class="actions">
                    <?php $playLoop = $loop; require __DIR__ . '/partials/play-button.html.php'; ?>

                    <!-- serwer i tak sprawdza uprawnienia w /loops/{id}/download; tu tylko nie kusimy przyciskiem, który da 403 -->
                    <?php if ($downloadState === 'allowed'): ?>
                        <a href="/loops/<?= $loop->getId() ?>/download" class="button"><?= $t('loop.download', ['format' => strtoupper($loop->getAudioFormat())]) ?></a>
                    <?php elseif ($downloadState === 'sign-in'): ?>
                        <a href="<?= htmlspecialchars($loginUrl) ?>" class="button"><?= $t('loop.sign_in_to_download') ?></a>
                    <?php endif; ?>

                    <?php $favoriteLoop = $loop; require __DIR__ . '/partials/favorite-button.html.php'; ?>
                </div>

                <?php if ($downloadState === 'upgrade'): ?>
                    <p class="row-note"><?= $t('loop.wav_pro_only') ?> <a href="/pricing"><?= $t('pricing.cta.upgrade') ?></a></p>
                <?php endif; ?>

                <p role="status" class="status" data-status></p>

                <!-- bez JavaScriptu przycisk Play nie zadziała, więc zostawiamy zwykły odtwarzacz -->
                <noscript>
                    <audio controls preload="none" src="<?= htmlspecialchars($loop->getAudioPath()) ?>" class="loop-audio"></audio>
                </noscript>
            </div>
        </article>

        <section aria-labelledby="collabs-heading" class="collabs">
            <h2 id="collabs-heading"><?= $t('collab.heading', ['count' => count($collabs)]) ?></h2>

            <?php if ($notice !== null): ?>
                <p role="status" class="notice"><?= htmlspecialchars($notice) ?></p>
            <?php endif; ?>

            <?php if ($collabState === 'owner'): ?>
                <p class="row-note"><?= $t('collab.owner_hint') ?></p>
            <?php elseif ($collabState === 'pending'): ?>
                <p class="row-note"><?= $t('collab.pending_hint') ?></p>
            <?php elseif ($collabState === 'send'): ?>
                <a href="/loops/<?= $loop->getId() ?>/collab" class="button button--primary"><?= $t('collab.send.button') ?></a>
            <?php else: ?>
                <a href="<?= htmlspecialchars($loginUrl) ?>" class="button"><?= $t('collab.sign_in_to_send') ?></a>
            <?php endif; ?>

            <?php if ($collabs === []): ?>
                <p class="row-note"><?= $t($isOwner ? 'collab.none_owner' : 'collab.none_accepted') ?></p>
            <?php else: ?>
                <ul class="row-list">
                    <?php foreach ($collabs as $collab): ?>
                        <?php $authorName = $collab->getAuthorName() ?? $deletedAuthor; ?>
                        <?php $author = htmlspecialchars($authorName); ?>
                        <li class="row-card" data-collab="<?= $collab->getId() ?>">
                            <div>
                                <!-- tabindex="-1": po decyzji przyciski znikają, a fokus przechodzi na nagłówek (loops.js) -->
                                <h3 tabindex="-1">
                                    <?php if ($collab->getUserId() === null): ?>
                                        <?= $author ?>
                                    <?php else: ?>
                                        <a href="/users/<?= $collab->getUserId() ?>"><?= $author ?></a>
                                    <?php endif; ?>
                                    <span class="badge badge--<?= $collab->getStatus() ?>" data-collab-badge><?= $t('collab.status.' . $collab->getStatus()) ?></span>
                                </h3>
                                <?php if ($collab->getMessage() !== null): ?>
                                    <p class="row-meta"><?= htmlspecialchars($collab->getMessage()) ?></p>
                                <?php endif; ?>
                                <?php $playLoop = $loop; $playCollab = $collab; require __DIR__ . '/partials/play-button.html.php'; ?>
                                <noscript>
                                    <audio controls preload="none" src="<?= htmlspecialchars($collab->getAudioPath()) ?>">
                                        <a href="<?= htmlspecialchars($collab->getAudioPath()) ?>"><?= $t('collab.listen', ['name' => $authorName]) ?></a>
                                    </audio>
                                </noscript>
                            </div>
                            <?php if ($isOwner && $collab->isPending()): ?>
                                <!-- decyzja przez PATCH /api/collabs/{id} (loops.js); serwer i tak sprawdza, czy to autor pętli -->
                                <div class="row-actions" data-collab-actions>
                                    <button type="button" class="button button--primary" data-collab-review="accepted"><?= $t('collab.accept') ?><span class="visually-hidden"> <?= $t('collab.hidden_from', ['name' => $authorName]) ?></span></button>
                                    <button type="button" class="button button--danger" data-collab-review="rejected"><?= $t('collab.reject') ?><span class="visually-hidden"> <?= $t('collab.hidden_from', ['name' => $authorName]) ?></span></button>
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
