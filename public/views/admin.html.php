<!doctype html>
<html lang="<?= $lang ?>">
<head>
    <?php require __DIR__ . '/partials/head.html.php'; ?>
</head>
<body>
    <?php require __DIR__ . '/partials/header.html.php'; ?>

    <main id="main" class="page">
        <div class="page-intro">
            <h1><?= $t('admin.title') ?></h1>
            <p><?= $t('admin.lead') ?></p>
        </div>

        <?php if ($notice !== null): ?>
            <p role="status" class="notice"><?= htmlspecialchars($notice) ?></p>
        <?php endif; ?>

        <section aria-labelledby="admin-users-heading">
            <h2 id="admin-users-heading"><?= $t('admin.users', ['count' => count($users)]) ?></h2>
            <ul class="row-list">
                <?php foreach ($users as $account): ?>
                    <?php $name = htmlspecialchars($account->getName()); ?>
                    <li class="row-card">
                        <div>
                            <h3><?= $name ?></h3>
                            <p class="row-meta">
                                <?= htmlspecialchars($account->getEmail()) ?> •
                                <?= $t('admin.joined') ?> <time datetime="<?= $account->getCreatedAt()->format('Y-m-d') ?>"><?= $account->getCreatedAt()->format($dateFormat) ?></time>
                            </p>
                        </div>

                        <?php if ($account->getId() === $adminId): ?>
                            <p class="row-note"><?= $t('admin.your_account') ?> (<?= $t('role.' . $account->getRole()) ?>)</p>
                        <?php else: ?>
                            <div class="row-actions">
                                <form action="/admin/users/<?= $account->getId() ?>/role" method="post" class="inline-form">
                                    <input type="hidden" name="csrfToken" value="<?= htmlspecialchars($csrfToken) ?>">
                                    <label for="role-<?= $account->getId() ?>" class="visually-hidden"><?= $t('admin.role_of', ['name' => $account->getName()]) ?></label>
                                    <select id="role-<?= $account->getId() ?>" name="role">
                                        <?php foreach ($roles as $role): ?>
                                            <option value="<?= $role ?>"<?= $role === $account->getRole() ? ' selected' : '' ?>><?= $t('role.' . $role) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="button"><?= $t('admin.save') ?><span class="visually-hidden"> <?= $t('admin.hidden_role_of', ['name' => $account->getName()]) ?></span></button>
                                </form>
                                <form action="/admin/users/<?= $account->getId() ?>/delete" method="post"
                                      data-confirm="<?= $t('admin.confirm_user', ['name' => $account->getName()]) ?>">
                                    <input type="hidden" name="csrfToken" value="<?= htmlspecialchars($csrfToken) ?>">
                                    <button type="submit" class="button button--danger"><?= $t('admin.delete') ?><span class="visually-hidden"> <?= $name ?></span></button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>

        <section aria-labelledby="admin-loops-heading">
            <h2 id="admin-loops-heading"><?= $t('admin.loops', ['count' => count($loops)]) ?></h2>
            <?php if ($loops === []): ?>
                <p class="row-note"><?= $t('admin.no_loops') ?></p>
            <?php else: ?>
                <ul class="row-list">
                    <?php foreach ($loops as $loop): ?>
                        <?php $title = htmlspecialchars($loop->getTitle()); ?>
                        <li class="row-card">
                            <div>
                                <h3><a href="/loops/<?= $loop->getId() ?>"><?= $title ?></a></h3>
                                <p class="row-meta">
                                    <?= $t('loop.prod') ?> <?= htmlspecialchars($loop->getProducer()) ?> •
                                    <?= htmlspecialchars($loop->getGenre()) ?> •
                                    <?= $t('admin.added') ?> <time datetime="<?= $loop->getCreatedAt()?->format('Y-m-d') ?>"><?= $loop->getCreatedAt()?->format($dateFormat) ?></time>
                                </p>
                            </div>
                            <form action="/admin/loops/<?= $loop->getId() ?>/delete" method="post"
                                  data-confirm="<?= $t('admin.confirm_loop', ['title' => $loop->getTitle()]) ?>">
                                <input type="hidden" name="csrfToken" value="<?= htmlspecialchars($csrfToken) ?>">
                                <button type="submit" class="button button--danger"><?= $t('admin.delete') ?><span class="visually-hidden"> <?= $title ?></span></button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </main>

    <?php require __DIR__ . '/partials/player.html.php'; ?>
</body>
</html>
