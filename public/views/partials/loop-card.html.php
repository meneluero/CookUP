<?php
// Karta pętli - jeden wzór dla list z PHP (strona główna, profil) i dla <template> na /loops,
// gdzie $cardLoop = null, a dane wstawia public/js/loops.js przez textContent (atrybuty data-field).
// $withFavorite - serduszko tylko na /loops, gdzie API podaje stan ulubionych.
$cardLoop ??= null;
$withFavorite ??= false;
$cardTitle = htmlspecialchars((string) $cardLoop?->getTitle());
$cardHref = $cardLoop !== null ? '/loops/' . $cardLoop->getId() : '';
?>
<li>
    <article class="loop-card">
        <?php // we wzorze (bez pętli) pusty obrazek, bo HTML nie pozwala na src=""; okładkę wstawia loops.js ?>
        <img class="loop-card-cover" src="<?= $cardLoop !== null ? htmlspecialchars($cardLoop->getCoverPath()) : 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7' ?>" alt="" width="56" height="56" loading="lazy" data-field="cover">
        <header>
            <h3><a href="<?= $cardHref ?>" data-field="link"><?= $cardTitle ?></a></h3>
            <p><?= $t('loop.prod') ?> <a href="<?= $cardLoop !== null ? '/users/' . $cardLoop->getUserId() : '' ?>" data-field="producer"><?= htmlspecialchars((string) $cardLoop?->getProducer()) ?></a></p>
        </header>
        <ul class="tags">
            <li><span data-field="bpm"><?= $cardLoop?->getBpm() ?></span> BPM</li>
            <li data-field="key"><?= htmlspecialchars((string) $cardLoop?->getMusicalKey()) ?></li>
            <li data-field="genre"><?= htmlspecialchars((string) $cardLoop?->getGenre()) ?></li>
        </ul>
        <div class="actions">
            <?php $playLoop = $cardLoop; require __DIR__ . '/play-button.html.php'; ?>
            <?php if ($withFavorite): ?>
                <?php $favoriteLoop = $cardLoop; require __DIR__ . '/favorite-button.html.php'; ?>
            <?php endif; ?>
            <a class="button" href="<?= $cardHref ?>" data-field="details"><?= $t('loop.details') ?><span class="visually-hidden" data-field="hidden-title"><?= $cardLoop !== null ? ' ' . $cardTitle : '' ?></span></a>
        </div>
    </article>
</li>
