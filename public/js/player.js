// Dolny odtwarzacz: przycisk z data-play odtwarza pętlę albo collab w pasku na dole każdej strony.
// Pasek ma własne sterowanie: Play/Pauza, kształt dźwięku z suwakiem przewijania i czas. Spacja = Play/Pauza.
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
    const transport = player.querySelector('[data-player-transport]');
    const toggle = player.querySelector('[data-player-toggle]');
    const seekArea = player.querySelector('[data-player-seek-area]');
    const seek = player.querySelector('[data-player-seek]');
    const time = player.querySelector('[data-player-time]');
    const playerWave = player.querySelector('[data-waveform]');
    // teksty z lang/ podaje PHP w atrybutach data- (labelPlay, labelPause, timeOf, error)
    const texts = player.dataset;
    const storageKey = 'player';
    let track = null;
    let frame = 0;

    // ---------- kształt dźwięku ----------
    // Liczy go przeglądarka z pliku audio, więc w bazie nic nie trzymamy. Plik dekodujemy w niskiej jakości
    // (8000 próbek na sekundę) - do rysunku wystarczy, a zajmuje mało pamięci.
    const bars = 120;
    // shortcut: większe pliki zostają z prostym paskiem postępu, bo dekodowanie byłoby wolne; przy dłuższych pętlach podnieść limit
    const maxWaveBytes = 10 * 1024 * 1024;
    const waves = new Map();

    // najgłośniejsze miejsce w każdym z kawałków pliku, przeliczone na 0-1 względem całego pliku
    function peaks(samples) {
        const size = Math.max(1, Math.floor(samples.length / bars));
        const values = [];

        for (let bar = 0; bar < bars; bar++) {
            let peak = 0;

            for (let index = bar * size; index < Math.min((bar + 1) * size, samples.length); index++) {
                peak = Math.max(peak, Math.abs(samples[index]));
            }

            values.push(peak);
        }

        const loudest = Math.max(...values) || 1;

        return values.map((value) => value / loudest);
    }

    // słupki jako obrazek SVG (same liczby, bez danych użytkownika); CSS używa go jako maski, więc kolory biorą się z motywu
    function waveImage(values) {
        const path = values.map((value, index) => {
            const height = Math.max(value * 40, 1.5).toFixed(1);

            return `M${index * 3} ${((40 - height) / 2).toFixed(1)}h2v${height}h-2z`;
        }).join('');
        const svg = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${bars * 3 - 1} 40" preserveAspectRatio="none"><path d="${path}"/></svg>`;

        return `url("data:image/svg+xml,${encodeURIComponent(svg)}")`;
    }

    // każdy plik liczymy raz - dolny pasek i strona pętli korzystają z tego samego wyniku
    function loadWave(src) {
        if (!waves.has(src)) {
            waves.set(src, fetch(src)
                .then((response) => {
                    if (!response.ok || Number(response.headers.get('Content-Length')) > maxWaveBytes) {
                        // przerywamy pobieranie, żeby za duży plik nie ściągał się na darmo
                        response.body?.cancel();
                        throw new Error('waveform unavailable');
                    }

                    return response.arrayBuffer();
                })
                .then((data) => new OfflineAudioContext(1, 1, 8000).decodeAudioData(data))
                .then((buffer) => waveImage(peaks(buffer.getChannelData(0)))));
        }

        return waves.get(src);
    }

    function drawWave(element) {
        const src = element.dataset.waveform;

        element.classList.remove('has-wave');
        element.style.removeProperty('mask-image');

        if (!src) {
            return;
        }

        loadWave(src)
            .then((image) => {
                // w międzyczasie mógł zacząć grać inny utwór
                if (element.dataset.waveform === src) {
                    element.style.setProperty('mask-image', image);
                    element.classList.add('has-wave');
                }
            })
            // bez kształtu zostaje zwykły pasek postępu
            .catch(() => {});
    }

    // ---------- stan odtwarzania ----------
    function formatTime(seconds) {
        const whole = Number.isFinite(seconds) ? Math.floor(seconds) : 0;

        return `${Math.floor(whole / 60)}:${String(whole % 60).padStart(2, '0')}`;
    }

    function showProgress() {
        const src = audio.getAttribute('src');
        const duration = Number.isFinite(audio.duration) ? audio.duration : 0;
        const percent = duration > 0 ? (audio.currentTime / duration) * 100 : 0;

        // postęp widać na każdym kształcie tego pliku (dolny pasek i strona pętli)
        document.querySelectorAll('[data-waveform]').forEach((element) => {
            element.style.setProperty('--progress', `${element.dataset.waveform === src ? percent : 0}%`);
        });

        seek.max = String(duration);
        seek.value = String(audio.currentTime);

        const current = formatTime(audio.currentTime);
        const total = formatTime(duration);
        const text = `${current} / ${total}`;

        // tekst zmieniamy tylko co sekundę, a nie w każdej klatce
        if (time.textContent !== text) {
            time.textContent = text;
            seek.setAttribute('aria-valuetext', texts.timeOf.replace('{current}', current).replace('{total}', total));
        }
    }

    // płynny postęp w czasie grania (zdarzenie timeupdate przychodzi tylko kilka razy na sekundę)
    function tick() {
        showProgress();
        frame = audio.paused ? 0 : requestAnimationFrame(tick);
    }

    function setPlayState(button, isPlaying) {
        button.classList.toggle('is-playing', isPlaying);
        button.querySelector('.button-label').textContent = isPlaying ? texts.labelPause : texts.labelPlay;
    }

    // grający przycisk "świeci" i ma napis "Pauza", pozostałe wracają do "Odtwórz"
    function syncButtons() {
        const src = audio.getAttribute('src');
        const isPlaying = !audio.paused;

        document.querySelectorAll('[data-play]').forEach((button) => {
            setPlayState(button, isPlaying && button.dataset.play === src);
        });
        setPlayState(toggle, isPlaying);
    }

    // tylko textContent i atrybuty - dane pętli nigdy nie trafiają do HTML jako kod
    function show(next) {
        track = { src: next.src, title: next.title, producer: next.producer, cover: next.cover };
        title.textContent = track.title;
        producer.textContent = track.producer;
        cover.src = track.cover;
        cover.hidden = !track.cover;
        transport.hidden = false;

        if (audio.getAttribute('src') !== track.src) {
            audio.src = track.src;
            playerWave.dataset.waveform = track.src;
            drawWave(playerWave);
        }

        showProgress();
    }

    function togglePlayback() {
        if (audio.paused) {
            // błąd odtwarzania (np. brak pliku) obsługuje zdarzenie error niżej
            audio.play().catch(() => {});
        } else {
            audio.pause();
        }
    }

    function save() {
        if (!track) {
            return;
        }

        try {
            sessionStorage.setItem(storageKey, JSON.stringify({ ...track, time: audio.currentTime }));
        } catch (error) {
            // sessionStorage niedostępny (np. tryb prywatny) - odtwarzacz działa, tylko nie pamięta utworu
        }
    }

    // kształt dźwięku na stronie pętli
    document.querySelectorAll('[data-waveform]').forEach(drawWave);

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

        // ten sam plik, który jest w pasku: przycisk działa jak Play/Pauza
        if (audio.getAttribute('src') === button.dataset.play) {
            togglePlayback();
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
        audio.play().catch(() => {});
    });

    toggle.addEventListener('click', togglePlayback);

    // suwak: przeciąganie i strzałki na klawiaturze
    seek.addEventListener('input', () => {
        audio.currentTime = Number(seek.value);
        showProgress();
    });

    // miejsce kliknięcia w kształcie dźwięku jako ułamek długości pliku (0-1)
    function clickRatio(element, event) {
        const area = element.getBoundingClientRect();

        return area.width > 0 ? Math.min(Math.max((event.clientX - area.left) / area.width, 0), 1) : 0;
    }

    function seekToRatio(ratio) {
        if (Number.isFinite(audio.duration)) {
            audio.currentTime = ratio * audio.duration;
            showProgress();
        }
    }

    // kliknięcie w kształt dźwięku przewija w to miejsce (na iPhonie suwak nie reaguje na samo stuknięcie)
    seekArea.addEventListener('click', (event) => seekToRatio(clickRatio(seekArea, event)));

    // duży kształt dźwięku na stronie pętli działa jak pasek postępu: przewija i włącza tę pętlę od tego miejsca.
    // To tylko skrót dla myszy i dotyku (aria-hidden) - z klawiatury są Play i suwak w dolnym pasku.
    document.querySelectorAll('[data-waveform-seek]').forEach((wave) => {
        wave.addEventListener('click', (event) => {
            const ratio = clickRatio(wave, event);

            if (audio.getAttribute('src') === wave.dataset.waveform) {
                seekToRatio(ratio);
                audio.play().catch(() => {});
                return;
            }

            // w pasku jest inny utwór: przycisk Play tej pętli ładuje plik, a przewijamy, gdy znana jest jego długość
            // (sprawdzamy plik, bo po błędzie ładowania zdarzenie może przyjść dopiero dla innego utworu)
            audio.addEventListener('loadedmetadata', () => {
                if (audio.getAttribute('src') === wave.dataset.waveform) {
                    seekToRatio(ratio);
                }
            }, { once: true });
            document.querySelector(`[data-play="${CSS.escape(wave.dataset.waveform)}"]`)?.click();
        });
    });

    // Spacja = Play/Pauza, gdy nic nie ma fokusu albo fokus jest na suwaku (zostaje tam po kliknięciu w kształt dźwięku).
    // W polu tekstowym albo na przycisku Spacja robi swoje.
    document.addEventListener('keydown', (event) => {
        if (event.code !== 'Space' || ![document.body, seek].includes(event.target) || event.repeat || !track) {
            return;
        }

        event.preventDefault();
        togglePlayback();
    });

    audio.addEventListener('play', () => {
        syncButtons();
        save();
        cancelAnimationFrame(frame);
        frame = requestAnimationFrame(tick);
    });

    // pause przychodzi też na końcu pliku
    audio.addEventListener('pause', () => {
        syncButtons();
        save();
        showProgress();
    });

    audio.addEventListener('loadedmetadata', showProgress);
    audio.addEventListener('seeked', showProgress);

    audio.addEventListener('error', () => {
        // nie każda przeglądarka sama zatrzymuje odtwarzacz po błędzie pliku - bez tego przycisk dalej pokazywałby "Pauza"
        audio.pause();
        info.setAttribute('aria-live', 'polite');
        producer.textContent = texts.error;
        syncButtons();
    });

    // loops.js po każdym odświeżeniu listy rysuje nowe przyciski - zaznaczamy ten, który gra
    document.addEventListener('loops-rendered', syncButtons);
    window.addEventListener('pagehide', save);
})();
