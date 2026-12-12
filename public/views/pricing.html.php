<!doctype html>
<html lang="<?= $lang ?>">
<head>
    <?php require __DIR__ . '/partials/head.html.php'; ?>
</head>
<body>
    <?php require __DIR__ . '/partials/header.html.php'; ?>

    <main id="main" class="page">
        <div class="page-intro">
            <h1><?= $t('pricing.title') ?></h1>
            <p><?= $t('pricing.lead') ?></p>
        </div>

        <?php if ($notice !== null): ?>
            <p role="status" class="notice"><?= htmlspecialchars($notice) ?></p>
        <?php endif; ?>

        <section aria-labelledby="plans-heading">
            <h2 id="plans-heading"><?= $t('pricing.plans') ?></h2>
            <div class="plans">
                <?php foreach ($plans as $plan): ?>
                    <article class="panel plan<?= $plan['highlighted'] ? ' plan--highlighted' : '' ?>">
                        <header class="plan-header">
                            <h3><?= htmlspecialchars($plan['name']) ?></h3>
                            <p class="plan-price"><?= htmlspecialchars($plan['price']) ?></p>
                            <p class="plan-note"><?= htmlspecialchars($plan['note']) ?></p>
                        </header>

                        <ul class="plan-features">
                            <?php foreach ($plan['features'] as $feature): ?>
                                <li><?= htmlspecialchars($feature) ?></li>
                            <?php endforeach; ?>
                        </ul>

                        <?php $cta = $plan['cta']; ?>
                        <?php if ($cta['type'] === 'link'): ?>
                            <a href="<?= htmlspecialchars($cta['href']) ?>" class="button<?= $plan['highlighted'] ? ' button--primary' : '' ?>"><?= htmlspecialchars($cta['label']) ?></a>
                        <?php elseif ($cta['type'] === 'upgrade'): ?>
                            <form action="/pricing/upgrade" method="post">
                                <input type="hidden" name="csrfToken" value="<?= htmlspecialchars($csrfToken) ?>">
                                <button type="submit" class="button button--primary"><?= htmlspecialchars($cta['label']) ?></button>
                            </form>
                        <?php else: ?>
                            <p class="plan-current"><?= htmlspecialchars($cta['label']) ?></p>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    </main>

    <?php require __DIR__ . '/partials/player.html.php'; ?>
</body>
</html>
