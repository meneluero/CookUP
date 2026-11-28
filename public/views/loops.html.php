<!doctype html>
<html lang="en">
<head>
    <?php require __DIR__ . '/partials/head.html.php'; ?>
</head>
<body>
    <?php require __DIR__ . '/partials/header.html.php'; ?>

    <!-- teksty komunikatów i token CSRF dla public/js/loops.js -->
    <main class="page"
          data-messages="<?= htmlspecialchars(json_encode($messages, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)) ?>"
          data-csrf-token="<?= htmlspecialchars($csrfToken) ?>">
        <div class="page-intro">
            <h1>Browse loops</h1>
            <p>Find a loop by genre, tempo and key.</p>
        </div>

        <section aria-labelledby="filters-heading" class="panel">
            <h2 id="filters-heading">Filters</h2>
            <!-- loops.js po każdej zmianie pobiera listę z /api/loops i zapisuje filtry w adresie strony -->
            <form action="/loops" method="get" class="filters-form" data-loop-filters>
                <div class="field">
                    <label for="loop-search">Search by title or producer</label>
                    <input type="search" id="loop-search" name="q" maxlength="100">
                </div>

                <fieldset class="bpm-range">
                    <legend>BPM</legend>
                    <label for="bpm-min" class="visually-hidden">Minimum BPM</label>
                    <input type="number" id="bpm-min" name="bpm_min" min="<?= $minBpm ?>" max="<?= $maxBpm ?>" inputmode="numeric" placeholder="Min">
                    <span aria-hidden="true">–</span>
                    <label for="bpm-max" class="visually-hidden">Maximum BPM</label>
                    <input type="number" id="bpm-max" name="bpm_max" min="<?= $minBpm ?>" max="<?= $maxBpm ?>" inputmode="numeric" placeholder="Max">
                </fieldset>

                <div class="field">
                    <label for="key">Key</label>
                    <select id="key" name="key">
                        <option value="">All keys</option>
                        <?php foreach ($keys as $musicalKey): ?>
                            <option value="<?= htmlspecialchars($musicalKey) ?>"><?= htmlspecialchars($musicalKey) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="sort">Sort</label>
                    <select id="sort" name="sort">
                        <option value="latest">Latest</option>
                        <option value="bpm_asc">BPM: low to high</option>
                        <option value="bpm_desc">BPM: high to low</option>
                        <option value="title">Title A–Z</option>
                    </select>
                </div>

                <fieldset class="genres">
                    <legend>Genre</legend>
                    <label class="chip">
                        <input type="radio" name="genre" value="" checked>
                        All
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
                            Favorites only
                        </label>
                    <?php endif; ?>
                    <button type="submit" class="button button--primary">Apply filters</button>
                    <button type="reset" class="button">Clear filters</button>
                </div>
            </form>
        </section>

        <section aria-labelledby="results-heading">
            <h2 id="results-heading">Results</h2>
            <p role="status" class="status" data-status>Loading loops…</p>
            <noscript><p class="status">Turn on JavaScript to see the loops.</p></noscript>
            <ul class="loop-list" data-loop-list></ul>
        </section>

        <!-- wzór jednej karty: loops.js kopiuje go i wstawia dane z API przez textContent -->
        <template data-loop-template>
            <li>
                <article class="loop-card">
                    <header>
                        <h3><a data-field="link"></a></h3>
                        <p>prod. <span data-field="producer"></span></p>
                    </header>
                    <ul class="tags">
                        <li><span data-field="bpm"></span> BPM</li>
                        <li data-field="key"></li>
                        <li data-field="genre"></li>
                        <li><time data-field="duration"></time></li>
                    </ul>
                    <div class="actions">
                        <?php $favoriteLoop = null; require __DIR__ . '/partials/favorite-button.html.php'; ?>
                        <a class="button" data-field="details">Details<span class="visually-hidden" data-field="hidden-title"></span></a>
                    </div>
                </article>
            </li>
        </template>

        <aside aria-labelledby="pack-heading" class="panel promo">
            <h2 id="pack-heading">CookUP Pro Pack Vol. 03</h2>
            <p>Lossless 32-bit stems + MIDI patterns included.</p>
            <a href="/pricing" class="button button--primary">Download pack</a>
        </aside>
    </main>

    <?php require __DIR__ . '/partials/player.html.php'; ?>
</body>
</html>
