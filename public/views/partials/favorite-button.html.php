<?php
// Przycisk "Favorite" - kliknięcie obsługuje public/js/loops.js (POST / DELETE /api/loops/{id}/favorite).
// aria-pressed="true" = pętla jest w ulubionych (CSS wypełnia wtedy serduszko).
// $favoriteLoop = null daje pusty wzór do <template>, id i tytuł wstawia wtedy JavaScript.
$favoriteLoop ??= null;
?>
<button type="button" class="button favorite-button"
        data-favorite="<?= $favoriteLoop?->getId() ?>"
        aria-pressed="<?= ($isFavorite ?? false) ? 'true' : 'false' ?>">
    <svg class="icon-heart" aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z"/>
    </svg>
    <span class="button-label"><?= $t('favorites.button') ?></span><span class="visually-hidden" data-field="hidden-title"><?= $favoriteLoop !== null ? ' ' . htmlspecialchars($favoriteLoop->getTitle()) : '' ?></span>
</button>
