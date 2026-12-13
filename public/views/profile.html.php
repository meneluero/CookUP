<?php // jeden widok dla własnego profilu (/profile) i publicznego (/users/{id}, $isPublic = true) ?>
<!doctype html>
<html lang="<?= $lang ?>">
<head>
    <?php require __DIR__ . '/partials/head.html.php'; ?>
</head>
<body>
    <?php require __DIR__ . '/partials/header.html.php'; ?>

    <main id="main" class="page">
        <section aria-labelledby="profile-heading" class="panel profile-card">
            <div>
                <h1 id="profile-heading"><?= htmlspecialchars($user->getName()) ?></h1>
                <p class="row-meta">
                    <span class="badge"><?= $t('role.' . $user->getRole()) ?></span>
                    <?= $t('profile.member_since') ?> <time datetime="<?= $user->getCreatedAt()->format('Y-m-d') ?>"><?= $user->getCreatedAt()->format($dateFormat) ?></time>
                </p>
                <?php if (!$isPublic): ?>
                    <form action="/profile/newsletter" method="post" class="inline-form newsletter-form">
                        <input type="hidden" name="csrfToken" value="<?= htmlspecialchars($csrfToken) ?>">
                        <input type="hidden" name="newsletter" value="<?= $user->wantsNewsletter() ? '0' : '1' ?>">
                        <p class="row-note"><?= $t($user->wantsNewsletter() ? 'profile.newsletter.on' : 'profile.newsletter.off') ?></p>
                        <button type="submit" class="button"><?= $t($user->wantsNewsletter() ? 'profile.newsletter.unsubscribe' : 'profile.newsletter.subscribe') ?></button>
                    </form>
                <?php endif; ?>
            </div>
            <?php if (!$isPublic): ?>
                <div class="row-actions">
                    <a href="/loops/new" class="button button--primary"><?= $t('loop.upload_cta') ?></a>
                    <a href="/users/<?= $user->getId() ?>" class="button"><?= $t('profile.view_public') ?></a>
                    <?php if ($user->isAdmin()): ?>
                        <a href="/admin" class="button"><?= $t('profile.open_admin') ?></a>
                    <?php elseif ($user->isStarter()): ?>
                        <a href="/pricing" class="button"><?= $t('pricing.cta.upgrade') ?></a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </section>

        <section aria-labelledby="loops-heading">
            <h2 id="loops-heading"><?= $t($isPublic ? 'profile.loops' : 'profile.my_loops', ['count' => count($loops)]) ?></h2>
            <?php if (!$isPublic && $loopLimit !== null): ?>
                <p class="loop-limit">
                    <?php $limitUsed = count($loops); $limitTotal = $loopLimit; require __DIR__ . '/partials/limit-pads.html.php'; ?>
                    <span class="row-note"><?= $t('loop.limit_usage', ['used' => count($loops), 'limit' => $loopLimit]) ?></span>
                </p>
            <?php endif; ?>

            <?php if ($loops === []): ?>
                <p class="row-note"><?= $t($isPublic ? 'profile.no_public_loops' : 'profile.no_loops') ?></p>
            <?php else: ?>
                <ul class="loop-list">
                    <?php foreach ($loops as $cardLoop): ?>
                        <?php $withFavorite = false; require __DIR__ . '/partials/loop-card.html.php'; ?>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>

        <?php if (!$isPublic): ?>
            <section aria-labelledby="favorites-heading">
                <h2 id="favorites-heading"><?= $t('profile.favorites', ['count' => count($favorites)]) ?></h2>
                <?php if ($favorites === []): ?>
                    <p class="row-note"><?= $t('profile.no_favorites') ?></p>
                <?php else: ?>
                    <ul class="loop-list">
                        <?php foreach ($favorites as $cardLoop): ?>
                            <?php $withFavorite = false; require __DIR__ . '/partials/loop-card.html.php'; ?>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>

            <section aria-labelledby="collabs-heading">
                <h2 id="collabs-heading"><?= $t('profile.collabs') ?></h2>
                <?php if ($pendingCount > 0): ?>
                    <p class="to-review"><?= $t('profile.to_review', ['count' => $pendingCount]) ?></p>
                <?php endif; ?>

                <table class="data-table">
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
                                <td>
                                    <?php if ($collab->getUserId() === null): ?>
                                        <?= htmlspecialchars($deletedAuthor) ?>
                                    <?php else: ?>
                                        <a href="/users/<?= $collab->getUserId() ?>"><?= htmlspecialchars($collab->getAuthorName()) ?></a>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge badge--<?= $collab->getStatus() ?>"><?= $t('collab.status.' . $collab->getStatus()) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if ($incomingCollabs === []): ?>
                            <tr><td colspan="3"><?= $t('profile.no_incoming') ?></td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>

                <table class="data-table">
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
        <?php endif; ?>
    </main>

    <?php require __DIR__ . '/partials/player.html.php'; ?>
</body>
</html>
