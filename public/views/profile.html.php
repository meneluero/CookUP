<!doctype html>
<html lang="en">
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
                    <span class="badge"><?= htmlspecialchars(ucfirst($user->getRole())) ?></span>
                    Member since <time datetime="<?= $user->getCreatedAt()->format('Y-m-d') ?>"><?= $user->getCreatedAt()->format('F Y') ?></time>
                </p>
            </div>
            <div class="row-actions">
                <a href="/loops/new" class="button button--primary">Upload a loop</a>
                <?php if ($user->isAdmin()): ?>
                    <a href="/admin" class="button">Open admin panel</a>
                <?php elseif ($user->isStarter()): ?>
                    <a href="/pricing" class="button">Upgrade to Pro</a>
                <?php endif; ?>
            </div>
        </section>

        <section aria-labelledby="my-loops-heading">
            <h2 id="my-loops-heading">My loops (<?= count($loops) ?>)</h2>
            <?php if ($loopLimit !== null): ?>
                <p class="row-note"><?= count($loops) ?> / <?= $loopLimit ?> loops used on the Starter plan.</p>
            <?php endif; ?>

            <?php if ($loops === []): ?>
                <p class="row-note">You have not uploaded any loops yet.</p>
            <?php else: ?>
                <ul class="loop-list">
                    <?php foreach ($loops as $cardLoop): ?>
                        <?php $withFavorite = false; require __DIR__ . '/partials/loop-card.html.php'; ?>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>

        <section aria-labelledby="collabs-heading">
            <h2 id="collabs-heading">Collabs</h2>

            <table class="compare-table">
                <caption>Incoming - collabs sent to your loops</caption>
                <thead>
                    <tr>
                        <th scope="col">Loop</th>
                        <th scope="col">From</th>
                        <th scope="col">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($incomingCollabs as $collab): ?>
                        <tr>
                            <th scope="row"><a href="/loops/<?= $collab->getLoopId() ?>#collabs-heading"><?= htmlspecialchars($collab->getLoopTitle()) ?></a></th>
                            <td><?= htmlspecialchars($collab->getAuthorName()) ?></td>
                            <td><span class="badge badge--<?= $collab->getStatus() ?>"><?= ucfirst($collab->getStatus()) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($incomingCollabs === []): ?>
                        <tr><td colspan="3">No collabs on your loops yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <table class="compare-table">
                <caption>Sent - your collabs to other producers' loops</caption>
                <thead>
                    <tr>
                        <th scope="col">Loop</th>
                        <th scope="col">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sentCollabs as $collab): ?>
                        <tr>
                            <th scope="row"><a href="/loops/<?= $collab->getLoopId() ?>#collabs-heading"><?= htmlspecialchars($collab->getLoopTitle()) ?></a></th>
                            <td><span class="badge badge--<?= $collab->getStatus() ?>"><?= ucfirst($collab->getStatus()) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($sentCollabs === []): ?>
                        <tr><td colspan="2">You have not sent any collabs yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>
    </main>

    <?php require __DIR__ . '/partials/player.html.php'; ?>
</body>
</html>
