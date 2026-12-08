<!doctype html>
<html lang="<?= $lang ?>">
<head>
    <?php require __DIR__ . '/partials/head.html.php'; ?>
</head>
<body>
    <?php require __DIR__ . '/partials/header.html.php'; ?>

    <main class="page">
        <section aria-labelledby="profile-heading" class="panel profile-card">
            <div>
                <h1 id="profile-heading"><?= htmlspecialchars($user->getName()) ?></h1>
                <p class="row-meta">
                    <span class="badge"><?= $t('role.' . $user->getRole()) ?></span>
                    <?= $t('profile.member_since') ?> <time datetime="<?= $user->getCreatedAt()->format('Y-m-d') ?>"><?= $user->getCreatedAt()->format($dateFormat) ?></time>
                </p>
            </div>
            <div class="row-actions">
                <a href="/loops/new" class="button button--primary"><?= $t('loop.upload_cta') ?></a>
                <?php if ($user->isAdmin()): ?>
                    <a href="/admin" class="button"><?= $t('profile.open_admin') ?></a>
                <?php elseif ($user->isStarter()): ?>
                    <a href="/pricing" class="button"><?= $t('pricing.cta.upgrade') ?></a>
                <?php endif; ?>
            </div>
        </section>

        <section aria-labelledby="my-loops-heading">
            <h2 id="my-loops-heading"><?= $t('profile.my_loops', ['count' => count($loops)]) ?></h2>
            <?php if ($loopLimit !== null): ?>
                <p class="row-note"><?= $t('loop.limit_usage', ['used' => count($loops), 'limit' => $loopLimit]) ?></p>
            <?php endif; ?>

            <?php if ($loops === []): ?>
                <p class="row-note"><?= $t('profile.no_loops') ?></p>
            <?php else: ?>
                <ul class="loop-list">
                    <?php foreach ($loops as $cardLoop): ?>
                        <?php $withFavorite = false; require __DIR__ . '/partials/loop-card.html.php'; ?>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>

        <section aria-labelledby="collabs-heading">
            <h2 id="collabs-heading"><?= $t('profile.collabs') ?></h2>

            <table class="compare-table">
                <caption><?= $t('profile.incoming') ?></caption>
                <thead>
                    <tr>
                        <th scope="col"><?= $t('profile.col.loop') ?></th>
                        <th scope="col"><?= $t('profile.col.from') ?></th>
                        <th scope="col"><?= $t('profile.col.status') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($incomingCollabs as $collab): ?>
                        <tr>
                            <th scope="row"><a href="/loops/<?= $collab->getLoopId() ?>#collabs-heading"><?= htmlspecialchars($collab->getLoopTitle()) ?></a></th>
                            <td><?= htmlspecialchars($collab->getAuthorName() ?? $deletedAuthor) ?></td>
                            <td><span class="badge badge--<?= $collab->getStatus() ?>"><?= $t('collab.status.' . $collab->getStatus()) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($incomingCollabs === []): ?>
                        <tr><td colspan="3"><?= $t('profile.no_incoming') ?></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <table class="compare-table">
                <caption><?= $t('profile.sent') ?></caption>
                <thead>
                    <tr>
                        <th scope="col"><?= $t('profile.col.loop') ?></th>
                        <th scope="col"><?= $t('profile.col.status') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sentCollabs as $collab): ?>
                        <tr>
                            <th scope="row"><a href="/loops/<?= $collab->getLoopId() ?>#collabs-heading"><?= htmlspecialchars($collab->getLoopTitle()) ?></a></th>
                            <td><span class="badge badge--<?= $collab->getStatus() ?>"><?= $t('collab.status.' . $collab->getStatus()) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($sentCollabs === []): ?>
                        <tr><td colspan="2"><?= $t('profile.no_sent') ?></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>
    </main>

    <?php require __DIR__ . '/partials/player.html.php'; ?>
</body>
</html>
