<?php
// Przycisk "Play": public/js/player.js odtwarza w dolnym pasku plik z data-play, a w czasie grania zmienia napis na "Pauza".
// $playLoop - pętla; $playLoop = null daje pusty wzór do <template> (dane wstawia wtedy public/js/loops.js).
// $playCollab - opcjonalnie collab tej pętli: gra plik collabu, a w pasku jest "Collab: autor" (wymaga $deletedAuthor).
$playLoop ??= null;
$playCollab ??= null;
$playAuthor = $playCollab === null ? null : ($playCollab->getAuthorName() ?? $deletedAuthor);
?>
<button type="button" class="button play-button"
        data-play="<?= htmlspecialchars((string) ($playCollab ?? $playLoop)?->getAudioPath()) ?>"
        data-play-title="<?= htmlspecialchars((string) $playLoop?->getTitle()) ?>"
        data-play-producer="<?= $playAuthor === null ? htmlspecialchars((string) $playLoop?->getProducer()) : $t('player.collab_by', ['name' => $playAuthor]) ?>"
        data-play-cover="<?= htmlspecialchars((string) $playLoop?->getCoverPath()) ?>">
    <?php require __DIR__ . '/play-icons.html.php'; ?>
    <span class="button-label"><?= $t('player.play') ?></span><span class="visually-hidden" data-field="hidden-title"><?php if ($playAuthor !== null): ?> <?= $t('collab.hidden_from', ['name' => $playAuthor]) ?><?php elseif ($playLoop !== null): ?> <?= htmlspecialchars($playLoop->getTitle()) ?><?php endif; ?></span>
</button>
<?php $playCollab = null; // zmienne zostają w widoku - kolejny przycisk ma znowu grać pętlę, nie collab ?>
