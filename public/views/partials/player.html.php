<!-- dolny odtwarzacz: public/js/player.js wstawia tu pętlę z przycisku "Play" i pamięta ją między stronami.
     Natywny <audio controls> daje gotowe, dostępne z klawiatury odtwarzanie, przewijanie i głośność. -->
<footer class="player" data-player>
    <div class="player-bar">
        <!-- src: pusty obrazek, bo HTML nie pozwala na src=""; prawdziwą okładkę wstawia player.js -->
        <img class="player-cover" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" alt="" width="48" height="48" data-player-cover hidden>
        <!-- aria-live włącza player.js dopiero po kliknięciu Play, żeby czytnik nie czytał tytułu na każdej stronie -->
        <p class="track-info" data-player-info>
            <strong data-player-title>Nothing playing yet</strong>
            <small data-player-producer>Press Play on any loop to listen while you browse.</small>
        </p>
        <audio class="player-audio" controls preload="none" aria-label="Loop player" data-player-audio hidden></audio>
    </div>
    <p class="copyright"><small>&copy; <?= date('Y') ?> CookUP+</small></p>
</footer>
