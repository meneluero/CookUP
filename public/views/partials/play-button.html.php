<?php
// Przycisk "Play": public/js/player.js odtwarza pętlę w dolnym pasku (data-play = adres pliku audio).
// $playLoop = null daje pusty wzór do <template> - dane wstawia wtedy public/js/loops.js.
$playLoop ??= null;
?>
<button type="button" class="button button--primary play-button"
        data-play="<?= htmlspecialchars((string) $playLoop?->getAudioPath()) ?>"
        data-play-title="<?= htmlspecialchars((string) $playLoop?->getTitle()) ?>"
        data-play-producer="<?= htmlspecialchars((string) $playLoop?->getProducer()) ?>"
        data-play-cover="<?= htmlspecialchars((string) $playLoop?->getCoverPath()) ?>">
    <svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M7 4.5v15l12-7.5z"/></svg>
    <span class="button-label"><?= $t('player.play') ?></span><span class="visually-hidden" data-field="hidden-title"><?= $playLoop !== null ? ' ' . htmlspecialchars($playLoop->getTitle()) : '' ?></span>
</button>
