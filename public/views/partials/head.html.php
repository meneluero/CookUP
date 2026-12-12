<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($pageTitle) ?></title>
<!-- anty-FOUC: ustawia motyw przed zaladowaniem CSS, dlatego jest przed <link> i bez defer -->
<script>
    (function () {
        const storageKey = 'theme';
        let savedTheme = null;

        try {
            savedTheme = localStorage.getItem(storageKey);
        } catch (error) {
            savedTheme = null;
        }

        const hasSavedTheme = savedTheme === 'light' || savedTheme === 'dark';
        const systemPrefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

        document.documentElement.dataset.theme = hasSavedTheme
            ? savedTheme
            : (systemPrefersDark ? 'dark' : 'light');

        // znak dla CSS, że działa JavaScript - dopiero wtedy menu i filtry mogą być zwinięte (public/js/toggle.js)
        document.documentElement.classList.add('js');
    })();
</script>
<!-- czcionka pobierana od razu, razem z CSS, żeby tekst nie "przeskakiwał" po załadowaniu -->
<link rel="preload" href="/fonts/archivo-latin.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="/css/style.css">
<script src="/js/theme.js" defer></script>
<script src="/js/toggle.js" defer></script>
<script src="/js/forms.js" defer></script>
<script src="/js/player.js" defer></script>
<!-- skrypty tylko dla tej strony - kontroler podaje je w 'scripts' -->
<?php foreach ($scripts ?? [] as $script): ?>
    <script src="<?= htmlspecialchars($script) ?>" defer></script>
<?php endforeach; ?>
