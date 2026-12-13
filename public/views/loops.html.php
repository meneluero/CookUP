<!doctype html>
<html lang="<?= $lang ?>">
<head>
    <?php require __DIR__ . '/partials/head.html.php'; ?>
</head>
<body>
    <?php require __DIR__ . '/partials/header.html.php'; ?>

    <!-- teksty komunikatów i token CSRF dla public/js/loops.js -->
    <main id="main" class="page"
          data-messages="<?= htmlspecialchars(json_encode($messages, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)) ?>"
          data-csrf-token="<?= htmlspecialchars($csrfToken) ?>">
        <div class="page-intro">
            <h1><?= $t('loops.title') ?></h1>
            <p><?= $t('loops.lead') ?></p>
        </div>

        <!-- na telefonie filtry są zwinięte, żeby wyniki były od razu widoczne (public/js/toggle.js) -->
        <button type="button" class="button filters-toggle" data-toggle aria-controls="filters-panel" aria-expanded="false">
            <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                <path d="M4 6h10M18 6h2M4 12h4M12 12h8M4 18h12"/>
                <circle cx="16" cy="6" r="2"/>
                <circle cx="10" cy="12" r="2"/>
                <circle cx="18" cy="18" r="2"/>
            </svg>
            <?= $t('loops.filters') ?>
        </button>

        <section aria-labelledby="filters-heading" class="panel filters-panel" id="filters-panel">
            <h2 id="filters-heading"><?= $t('loops.filters') ?></h2>
            <!-- loops.js po każdej zmianie pobiera listę z /api/loops i zapisuje filtry w adresie strony -->
            <form action="/loops" method="get" class="filters-form" data-loop-filters>
                <div class="field">
                    <label for="loop-search"><?= $t('loops.search_label') ?></label>
                    <input type="search" id="loop-search" name="q" maxlength="100">
                </div>

                <fieldset class="bpm-range">
                    <legend>BPM</legend>
                    <label for="bpm-min" class="visually-hidden"><?= $t('loops.bpm_min') ?></label>
                    <input type="number" id="bpm-min" name="bpm_min" min="<?= $minBpm ?>" max="<?= $maxBpm ?>" inputmode="numeric" placeholder="<?= $t('loops.min') ?>">
                    <span aria-hidden="true">–</span>
                    <label for="bpm-max" class="visually-hidden"><?= $t('loops.bpm_max') ?></label>
                    <input type="number" id="bpm-max" name="bpm_max" min="<?= $minBpm ?>" max="<?= $maxBpm ?>" inputmode="numeric" placeholder="<?= $t('loops.max') ?>">
                </fieldset>

                <div class="field">
                    <label for="key"><?= $t('loop.key') ?></label>
                    <select id="key" name="key">
                        <option value=""><?= $t('loops.all_keys') ?></option>
                        <?php foreach ($keys as $musicalKey): ?>
                            <option value="<?= htmlspecialchars($musicalKey) ?>"><?= htmlspecialchars($musicalKey) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="sort"><?= $t('loops.sort') ?></label>
                    <select id="sort" name="sort">
                        <option value="latest"><?= $t('loops.sort.latest') ?></option>
                        <option value="bpm_asc"><?= $t('loops.sort.bpm_asc') ?></option>
                        <option value="bpm_desc"><?= $t('loops.sort.bpm_desc') ?></option>
                        <option value="title"><?= $t('loops.sort.title') ?></option>
                    </select>
                </div>

                <fieldset class="genres">
                    <legend><?= $t('loop.genre') ?></legend>
                    <label class="chip">
                        <input type="radio" name="genre" value="" checked>
                        <?= $t('loops.all_genres') ?>
                    </label>
                    <?php foreach ($genres as $genre): ?>
                        <label class="chip">
                            <input type="radio" name="genre" value="<?= htmlspecialchars($genre) ?>">
                            <?= htmlspecialchars($genre) ?>
                        </label>
                    <?php endforeach; ?>
                </fieldset>

                <div class="filters-actions">
                    <?php if ($isSignedIn): ?>
                        <label class="checkbox">
                            <input type="checkbox" name="favorites" value="1">
                            <?= $t('loops.favorites_only') ?>
                        </label>
                    <?php endif; ?>
                    <?php // z JavaScriptem lista odświeża się sama po każdej zmianie, więc ten przycisk jest tylko dla wersji bez JS ?>
                    <button type="submit" class="button button--primary filters-submit"><?= $t('loops.apply') ?></button>
                    <button type="reset" class="button"><?= $t('loops.clear') ?></button>
                </div>
            </form>
        </section>

        <section aria-labelledby="results-heading">
            <h2 id="results-heading"><?= $t('loops.results') ?></h2>
            <p role="status" class="status" data-status><?= $t('loops.loading') ?></p>
            <noscript><p class="status"><?= $t('loops.noscript') ?></p></noscript>
            <ul class="loop-list" data-loop-list></ul>
        </section>

        <!-- wzór jednej karty: loops.js kopiuje go i wstawia dane z API przez textContent -->
        <template data-loop-template>
            <?php $cardLoop = null; $withFavorite = true; require __DIR__ . '/partials/loop-card.html.php'; ?>
        </template>

        <?php if ($showProPromo): ?>
            <aside aria-labelledby="pro-heading" class="panel promo">
                <h2 id="pro-heading"><?= $t('loops.pro.title') ?></h2>
                <p><?= $t('loops.pro.text') ?></p>
                <a href="/pricing" class="button button--primary"><?= $t('loops.pro.cta') ?></a>
            </aside>
        <?php endif; ?>
    </main>

    <?php require __DIR__ . '/partials/player.html.php'; ?>
</body>
</html>
