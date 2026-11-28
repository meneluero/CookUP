// Lista pętli z /api/loops (Fetch API) na stronie /loops i przycisk "Favorite" (także na stronie pętli).
// Dane z API wstawiamy tylko przez textContent, więc np. tytuł pętli nigdy nie zostanie potraktowany jak HTML.
// Teksty komunikatów i token CSRF podaje PHP w atrybutach <main data-messages data-csrf-token>.
(() => {
    const main = document.querySelector('main[data-messages]');
    const status = document.querySelector('[data-status]');

    if (!main || !status) {
        return;
    }

    const messages = JSON.parse(main.dataset.messages);
    const csrfToken = main.dataset.csrfToken;

    function showStatus(message, isError = false) {
        status.textContent = message;
        status.classList.toggle('is-error', isError);
    }

    // Wspólne wywołanie API: zwraca JSON (null dla 204), a każdy błąd zamienia na Error z komunikatem
    // dla użytkownika - brak sieci to messages.networkError, błąd z serwera to pole "error" z jego JSON-a.
    async function request(url, options = {}) {
        let response;

        try {
            response = await fetch(url, {
                ...options,
                headers: { Accept: 'application/json', 'X-CSRF-Token': csrfToken },
            });
        } catch (error) {
            // fetch() odrzuca obietnicę tylko przy braku połączenia albo przerwaniu żądania
            throw error.name === 'AbortError' ? error : new Error(messages.networkError);
        }

        if (response.status === 204) {
            return null;
        }

        const payload = await response.json().catch(() => null);

        // dla fetch() odpowiedź 404 czy 500 też jest "udana", dlatego sprawdzamy response.ok
        if (!response.ok || payload === null) {
            throw new Error(payload?.error ?? messages.genericError);
        }

        return payload;
    }

    // ---------- Filtry i lista (tylko na stronie /loops) ----------
    const form = document.querySelector('[data-loop-filters]');
    const list = document.querySelector('[data-loop-list]');
    const template = document.querySelector('[data-loop-template]');

    if (form && list && template) {
        let controller = null;
        let searchTimer = null;

        // parametry z formularza bez pustych pól i domyślnego sortowania - krótszy adres
        const filterParams = () => {
            const params = new URLSearchParams();

            for (const [name, value] of new FormData(form)) {
                if (value !== '' && !(name === 'sort' && value === 'latest')) {
                    params.append(name, value);
                }
            }

            return params;
        };

        const createCard = (loop) => {
            const item = template.content.firstElementChild.cloneNode(true);
            const field = (name) => item.querySelector(`[data-field="${name}"]`);

            field('link').href = `/loops/${loop.id}`;
            field('link').textContent = loop.title;
            field('producer').textContent = loop.producer;
            field('bpm').textContent = loop.bpm;
            field('key').textContent = loop.key;
            field('genre').textContent = loop.genre;
            field('duration').dateTime = `PT${loop.durationSeconds}S`;
            field('duration').textContent = loop.duration;
            field('details').href = `/loops/${loop.id}`;

            // tytuł dla czytnika ekranu, żeby przyciski brzmiały np. "Favorite Velvet Guitar Lick"
            item.querySelectorAll('[data-field="hidden-title"]').forEach((element) => {
                element.textContent = ` ${loop.title}`;
            });

            const favorite = item.querySelector('[data-favorite]');
            favorite.dataset.favorite = loop.id;
            favorite.setAttribute('aria-pressed', String(loop.isFavorite));

            return item;
        };

        const loadLoops = async () => {
            // starsze żądanie przerywamy, żeby jego spóźniona odpowiedź nie nadpisała nowszej
            controller?.abort();
            const current = new AbortController();
            controller = current;

            const query = filterParams().toString();
            // filtry trafiają też do adresu strony - po odświeżeniu albo wysłaniu linku wynik jest ten sam
            history.replaceState(null, '', query === '' ? '/loops' : `/loops?${query}`);

            showStatus(messages.loading);
            list.setAttribute('aria-busy', 'true');

            try {
                const payload = await request(`/api/loops?${query}`, { signal: current.signal });

                list.replaceChildren(...payload.data.map(createCard));
                showStatus(payload.data.length === 0
                    ? messages.empty
                    : messages.count.replace('{count}', payload.data.length));
            } catch (error) {
                if (current.signal.aborted) {
                    return;
                }

                // przy błędzie poprzednia lista zostaje na ekranie, a status pokazuje komunikat
                showStatus(error.message, true);
            } finally {
                if (controller === current) {
                    list.removeAttribute('aria-busy');
                }
            }
        };

        // filtry z adresu (np. /loops?genre=Trap albo wyszukiwarka w nagłówku: /loops?q=rhodes) -> pola formularza
        for (const [name, value] of new URLSearchParams(window.location.search)) {
            const field = form.elements.namedItem(name);

            if (field instanceof HTMLInputElement && field.type === 'checkbox') {
                field.checked = value === '1';
            } else if (field) {
                field.value = value;
            }
        }

        form.addEventListener('submit', (event) => {
            event.preventDefault();
            loadLoops();
        });

        // gatunek, BPM, tonacja, sortowanie i checkbox - lista odświeża się od razu po zmianie
        form.addEventListener('change', (event) => {
            if (event.target.type !== 'search') {
                loadLoops();
            }
        });

        // wyszukiwarka - chwilę po ostatnim wpisanym znaku, a nie po każdej literze
        form.addEventListener('input', (event) => {
            if (event.target.type === 'search') {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(loadLoops, 300);
            }
        });

        // przeglądarka czyści pola dopiero po zdarzeniu reset, więc listę ładujemy chwilę później
        form.addEventListener('reset', () => setTimeout(loadLoops));

        loadLoops();
    }

    // ---------- Ulubione (strona /loops i strona pętli) ----------
    // POST dodaje, DELETE usuwa. Jeden nasłuchiwacz na dokumencie obsługuje też karty dodane później.
    document.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-favorite]');

        if (!button || button.getAttribute('aria-busy') === 'true') {
            return;
        }

        const wasFavorite = button.getAttribute('aria-pressed') === 'true';
        // aria-busy zamiast disabled - wyłączony przycisk zgubiłby fokus klawiatury
        button.setAttribute('aria-busy', 'true');

        try {
            await request(`/api/loops/${button.dataset.favorite}/favorite`, {
                method: wasFavorite ? 'DELETE' : 'POST',
            });

            button.setAttribute('aria-pressed', String(!wasFavorite));
            showStatus(wasFavorite ? messages.removed : messages.added);
        } catch (error) {
            showStatus(error.message, true);
        } finally {
            button.removeAttribute('aria-busy');
        }
    });
})();
