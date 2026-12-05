<!doctype html>
<html lang="en">
<head>
    <?php require __DIR__ . '/partials/head.html.php'; ?>
</head>
<body>
    <?php require __DIR__ . '/partials/header.html.php'; ?>

    <!-- teksty komunikatów i token CSRF dla przycisku ulubionych (public/js/loops.js) -->
    <main data-messages="<?= htmlspecialchars(json_encode($messages, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)) ?>"
          data-csrf-token="<?= htmlspecialchars($csrfToken) ?>">
        <nav aria-label="Breadcrumb">
            <ol>
                <li><a href="/loops">Loops vault</a></li>
                <li><?= htmlspecialchars($loop->getGenre()) ?></li>
                <li aria-current="page"><?= htmlspecialchars($loop->getTitle()) ?></li>
            </ol>
        </nav>

        <article>
            <header>
                <p>Verified master stem</p>
                <h1><?= htmlspecialchars($loop->getTitle()) ?></h1>
                <p>prod. <a href="/profile"><?= htmlspecialchars($loop->getProducer()) ?></a></p>
                <?php if ($loop->getDescription() !== null): ?>
                    <p><?= htmlspecialchars($loop->getDescription()) ?></p>
                <?php endif; ?>
                <img src="<?= htmlspecialchars($loop->getCoverPath()) ?>" alt="Cover art for <?= htmlspecialchars($loop->getTitle()) ?>" width="300" height="300" class="loop-cover">
                <audio controls preload="metadata" src="<?= htmlspecialchars($loop->getAudioPath()) ?>" class="loop-audio">
                    <a href="<?= htmlspecialchars($loop->getAudioPath()) ?>">Listen to <?= htmlspecialchars($loop->getTitle()) ?></a>
                </audio>

                <!-- serwer i tak sprawdza uprawnienia w /loops/{id}/download; tu tylko nie kusimy przyciskiem, który da 403 -->
                <?php if ($downloadState === 'allowed'): ?>
                    <a href="/loops/<?= $loop->getId() ?>/download" class="button button--primary">Download <?= strtoupper($loop->getAudioFormat()) ?></a>
                <?php elseif ($downloadState === 'upgrade'): ?>
                    <p>WAV downloads are available on the Pro plan. <a href="/pricing">Upgrade to Pro</a></p>
                <?php else: ?>
                    <a href="/login" class="button">Sign in to download</a>
                <?php endif; ?>

                <?php $favoriteLoop = $loop; require __DIR__ . '/partials/favorite-button.html.php'; ?>
                <p role="status" class="status" data-status></p>
                <button type="button">Share</button>
                <a href="#stems-heading">Export stems (WAV + MIDI)</a>
            </header>

            <section aria-labelledby="waveform-heading">
                <h2 id="waveform-heading">Waveform</h2>
                <figure>
                    <!-- TODO: wizualizacja waveformu (canvas / SVG) -->
                    <figcaption>
                        Arrangement markers: Bar 1 Intro, Bar 8 Rhodes in, Bar 16 Main drop, Bar 24 Hook B, Bar 32 Bridge
                    </figcaption>
                </figure>
                <button type="button">Pause</button>
                <button type="button">Loop region</button>
                <label for="pitch">Pitch</label>
                <select id="pitch" name="pitch">
                    <option value="0">Original (0 st)</option>
                    <option value="-1">-1 st</option>
                    <option value="1">+1 st</option>
                </select>
                <p><time datetime="PT1M14S">01:14.28</time> / <time datetime="PT3M28S">03:28.00</time></p>
            </section>

            <section aria-labelledby="specs-heading">
                <h2 id="specs-heading">Specifications &amp; master clearance</h2>
                <dl>
                    <dt>Key signature</dt>
                    <dd><?= htmlspecialchars($loop->getMusicalKey()) ?></dd>
                    <dt>Tempo / meter</dt>
                    <dd><?= $loop->getBpm() ?> BPM, 4/4</dd>
                    <dt>Format</dt>
                    <dd><?= strtoupper($loop->getAudioFormat()) ?></dd>
                    <dt>Stems included</dt>
                    <dd><?= count($stems) ?> discrete channels</dd>
                    <dt>Licensing &amp; rights</dt>
                    <dd>100% royalty free</dd>
                </dl>
            </section>

            <section aria-labelledby="stems-heading">
                <h2 id="stems-heading">Stems breakdown inspector</h2>
                <a href="#">Download all (ZIP)</a>
                <ol>
                    <?php foreach ($stems as $stem): ?>
                        <li>
                            <h3><?= htmlspecialchars($stem['name']) ?></h3>
                            <p><?= htmlspecialchars($stem['details']) ?></p>
                            <button type="button">Mute</button>
                            <button type="button">Solo</button>
                            <button type="button">Download</button>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </section>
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

        <section aria-labelledby="feedback-heading">
            <h2 id="feedback-heading">Session feedback (<?= count($comments) ?> notes)</h2>
            <form action="#" method="post">
                <label for="comment">Leave feedback</label>
                <textarea id="comment" name="comment" rows="3" placeholder="Add feedback or tie note at 01:14"></textarea>
                <button type="submit">Post</button>
            </form>

            <?php foreach ($comments as $comment): ?>
                <article>
                    <header>
                        <h3><?= htmlspecialchars($comment['author']) ?></h3>
                        <p><?= htmlspecialchars($comment['time']) ?> • at <?= htmlspecialchars($comment['marker']) ?></p>
                    </header>
                    <p><?= htmlspecialchars($comment['text']) ?></p>
                </article>
            <?php endforeach; ?>
        </section>
    </main>

    <?php require __DIR__ . '/partials/player.html.php'; ?>
</body>
</html>
