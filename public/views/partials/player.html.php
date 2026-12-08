<!-- dolny odtwarzacz: public/js/player.js wstawia tu pętlę z przycisku "Play" i pamięta ją między stronami.
     Natywny <audio controls> daje gotowe, dostępne z klawiatury odtwarzanie, przewijanie i głośność. -->
<footer class="player" data-player>
    <div class="player-bar">
        <?php // src: pusty obrazek, bo HTML nie pozwala na pusty src; prawdziwą okładkę wstawia player.js ?>
        <img class="player-cover" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" alt="" width="48" height="48" data-player-cover hidden>
        <?php // aria-live włącza player.js dopiero po kliknięciu Play, żeby czytnik nie czytał tytułu na każdej stronie ?>
        <p class="track-info" data-player-info>
            <strong data-player-title><?= $t('player.empty_title') ?></strong>
            <small data-player-producer><?= $t('player.empty_hint') ?></small>
        </p>
        <audio class="player-audio" controls preload="none" aria-label="<?= $t('player.label') ?>" data-player-audio hidden></audio>
    </div>
    <p class="copyright"><small>&copy; <?= date('Y') ?> CookUP+</small></p>
</footer>
