<!doctype html>
<html lang="<?= $lang ?>">
<head>
    <?php require __DIR__ . '/partials/head.html.php'; ?>
</head>
<body>
    <?php require __DIR__ . '/partials/header.html.php'; ?>

    <main id="main" class="page">
        <section aria-labelledby="hero-heading" class="hero">
            <h1 id="hero-heading"><?= $t('home.heading') ?></h1>
            <p class="hero-lead"><?= $t('home.lead') ?></p>
            <div class="hero-actions">
                <a href="/loops" class="button button--primary"><?= $t('home.browse') ?></a>
                <?php if ($isSignedIn): ?>
                    <a href="/loops/new" class="button"><?= $t('loop.upload_cta') ?></a>
                <?php else: ?>
                    <a href="/register" class="button"><?= $t('pricing.cta.create_account') ?></a>
                <?php endif; ?>
            </div>
        </section>

        <section aria-labelledby="latest-heading">
            <h2 id="latest-heading"><?= $t('home.latest') ?></h2>
            <?php if ($loops === []): ?>
                <p class="row-note"><?= $t('home.empty') ?></p>
            <?php else: ?>
                <ul class="loop-list">
                    <?php foreach ($loops as $cardLoop): ?>
                        <?php $withFavorite = false; require __DIR__ . '/partials/loop-card.html.php'; ?>
                    <?php endforeach; ?>
                </ul>
                <p><a href="/loops"><?= $t('home.see_all') ?></a></p>
            <?php endif; ?>
        </section>

        <?php // zalogowany już wie, jak działa serwis - instrukcję widzi tylko gość ?>
        <?php if (!$isSignedIn): ?>
            <section aria-labelledby="how-heading">
                <h2 id="how-heading"><?= $t('home.how') ?></h2>
                <ol class="steps">
                    <li>
                        <h3><?= $t('home.step1.title') ?></h3>
                        <p><?= $t('home.step1.text', ['limit' => $loopLimit]) ?></p>
                    </li>
                    <li>
                        <h3><?= $t('home.step2.title') ?></h3>
                        <p><?= $t('home.step2.text') ?></p>
                    </li>
                    <li>
                        <h3><?= $t('home.step3.title') ?></h3>
                        <p><?= $t('home.step3.text') ?></p>
                    </li>
                </ol>
            </section>
        <?php endif; ?>

    </main>

    <?php require __DIR__ . '/partials/player.html.php'; ?>
</body>
</html>
