<!-- dolny odtwarzacz: public/js/player.js wstawia tu pętlę albo collab z przycisku "Play" i pamięta je między stronami.
     Własne sterowanie zamiast natywnego <audio controls>; teksty dla skryptu (Play/Pauza, czas, błąd) są w atrybutach data-. -->
<footer class="player" data-player
        data-label-play="<?= $t('player.play') ?>"
        data-label-pause="<?= $t('player.pause') ?>"
        data-time-of="<?= $t('player.time_of') ?>"
        data-error="<?= $t('player.error') ?>">
    <div class="player-bar">
        <?php // src: pusty obrazek, bo HTML nie pozwala na pusty src; prawdziwą okładkę wstawia player.js ?>
        <img class="player-cover" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" alt="" width="48" height="48" data-player-cover hidden>
        <?php // aria-live włącza player.js dopiero po kliknięciu Play, żeby czytnik nie czytał tytułu na każdej stronie ?>
        <p class="track-info" data-player-info>
            <strong data-player-title><?= $t('player.empty_title') ?></strong>
            <small data-player-producer><?= $t('player.empty_hint') ?></small>
        </p>
        <?php // sterowanie pokazuje player.js, gdy w pasku jest utwór; niewidoczny suwak leży na kształcie dźwięku (klik, przeciąganie, strzałki) ?>
        <div class="transport" role="group" aria-label="<?= $t('player.label') ?>" data-player-transport hidden>
            <button type="button" class="button play-button" data-player-toggle>
                <?php require __DIR__ . '/play-icons.html.php'; ?>
                <span class="button-label visually-hidden"><?= $t('player.play') ?></span>
            </button>
            <div class="waveform-seek" data-player-seek-area>
                <div class="waveform" data-waveform="" aria-hidden="true"></div>
                <input type="range" class="seek" min="0" max="0" step="any" value="0" aria-label="<?= $t('player.seek') ?>" data-player-seek>
            </div>
            <span class="player-time" aria-hidden="true" data-player-time>0:00 / 0:00</span>
        </div>
        <audio preload="none" data-player-audio></audio>
    </div>
    <p class="copyright"><small>&copy; <?= date('Y') ?> CookUP+</small></p>
</footer>
