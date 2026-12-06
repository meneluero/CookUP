// Dolny odtwarzacz: przycisk z data-play odtwarza pętlę w pasku na dole każdej strony.
// Utwór i miejsce zapisujemy w sessionStorage, więc po przejściu na inną stronę pasek je pamięta.
// Przeglądarki nie pozwalają same włączyć dźwięku po wejściu na stronę - wznowienie to jedno kliknięcie Play.
(() => {
    const player = document.querySelector('[data-player]');

    if (!player) {
        return;
    }

    const audio = player.querySelector('[data-player-audio]');
    const info = player.querySelector('[data-player-info]');
    const title = player.querySelector('[data-player-title]');
    const producer = player.querySelector('[data-player-producer]');
    const cover = player.querySelector('[data-player-cover]');
    const storageKey = 'player';

    // tylko textContent i atrybuty - dane pętli nigdy nie trafiają do HTML jako kod
    function show(track) {
        title.textContent = track.title;
        producer.textContent = track.producer;
        cover.src = track.cover;
        cover.hidden = !track.cover;
        audio.hidden = false;

        if (audio.getAttribute('src') !== track.src) {
            audio.src = track.src;
        }
    }

    function save() {
        if (!audio.getAttribute('src')) {
            return;
        }

        try {
            sessionStorage.setItem(storageKey, JSON.stringify({
                src: audio.getAttribute('src'),
                title: title.textContent,
                producer: producer.textContent,
                cover: cover.hidden ? '' : cover.getAttribute('src'),
                time: audio.currentTime,
            }));
        } catch (error) {
            // sessionStorage niedostępny (np. tryb prywatny) - odtwarzacz działa, tylko nie pamięta utworu
        }
    }

    // pętla z poprzedniej strony wraca do paska w tym samym miejscu (jeszcze bez dźwięku)
    try {
        const saved = JSON.parse(sessionStorage.getItem(storageKey) ?? 'null');

        if (saved?.src) {
            audio.preload = 'metadata';
            audio.addEventListener('loadedmetadata', () => {
                audio.currentTime = saved.time || 0;
            }, { once: true });
            show(saved);
        }
    } catch (error) {
        // uszkodzony zapis - zaczynamy od pustego paska
    }

    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-play]');

        if (!button) {
            return;
        }

        // ta sama pętla, która właśnie gra: przycisk działa jak pauza
        if (audio.getAttribute('src') === button.dataset.play && !audio.paused) {
            audio.pause();
            return;
        }

        // od teraz czytnik ekranu ogłasza zmianę utworu (wybraną przez użytkownika, a nie przywróconą przy wejściu na stronę)
        info.setAttribute('aria-live', 'polite');
        show({
            src: button.dataset.play,
            title: button.dataset.playTitle,
            producer: button.dataset.playProducer,
            cover: button.dataset.playCover,
        });
        // błąd odtwarzania (np. brak pliku) pokazuje sam odtwarzacz
        audio.play().catch(() => {});
    });

    audio.addEventListener('play', save);
    audio.addEventListener('pause', save);
    window.addEventListener('pagehide', save);
})();
