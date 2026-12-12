<!doctype html>
<html lang="<?= $lang ?>">
<head>
    <?php require __DIR__ . '/partials/head.html.php'; ?>
</head>
<body>
    <?php require __DIR__ . '/partials/header.html.php'; ?>

    <main id="main" class="page">
        <div class="page-intro">
            <h1><?= $statusCode ?></h1>
            <p><?= htmlspecialchars($message) ?></p>
        </div>
        <p><a href="/" class="button button--primary"><?= $t('error.back_home') ?></a></p>
    </main>
</body>
</html>
