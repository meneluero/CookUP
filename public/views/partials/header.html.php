<header class="site-header">
    <a href="#main" class="skip-link"><?= $t('header.skip_to_content') ?></a>

    <a href="/" class="logo">
        <strong>CookUP<span class="logo-plus">+</span></strong>
        <small><?= $t('header.tagline') ?></small>
    </a>

    <!-- przełącznik motywu: aria-pressed="true" = ciemny motyw; stan ustawia public/js/theme.js -->
    <button class="theme-toggle" type="button" aria-label="<?= $t('header.theme') ?>" aria-pressed="false" title="<?= $t('header.theme') ?>">
        <svg class="icon-moon" aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/>
        </svg>
        <svg class="icon-sun" aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
            <circle cx="12" cy="12" r="4"/>
            <path d="M12 2v2M12 20v2M2 12h2M20 12h2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>
        </svg>
    </button>

    <!-- na telefonie i tablecie menu jest zwinięte pod tym przyciskiem (public/js/toggle.js), na desktopie zawsze widoczne -->
    <button class="menu-toggle" type="button" data-toggle aria-controls="site-menu" aria-expanded="false" aria-label="<?= $t('header.menu') ?>">
        <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
            <path d="M4 7h16M4 12h16M4 17h16"/>
        </svg>
    </button>

    <div class="site-menu" id="site-menu">
        <?php // strona z własną wyszukiwarką (lista /loops) ustawia hasPageSearch, wtedy drugiej w nagłówku nie pokazujemy ?>
        <?php if (!($hasPageSearch ?? false)): ?>
            <form action="/loops" method="get" role="search" class="search">
                <label for="site-search" class="visually-hidden"><?= $t('header.search_label') ?></label>
                <input type="search" id="site-search" name="q" placeholder="<?= $t('header.search_placeholder') ?>">
                <button type="submit" class="button search-button">
                    <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                        <circle cx="11" cy="11" r="7"/>
                        <path d="M20 20l-3.5-3.5"/>
                    </svg>
                    <span class="visually-hidden"><?= $t('header.search') ?></span>
                </button>
            </form>
        <?php endif; ?>

        <?php require __DIR__ . '/nav.html.php'; ?>

        <div class="user-menu">
            <?php if ($currentUserName !== null): ?>
                <p class="current-user"><?= $t('header.signed_in_as') ?> <strong><?= htmlspecialchars($currentUserName) ?></strong></p>
                <!-- wylogowanie zmienia stan, więc to formularz POST z tokenem CSRF, a nie zwykły link -->
                <form action="/logout" method="post">
                    <input type="hidden" name="csrfToken" value="<?= htmlspecialchars($csrfToken) ?>">
                    <button type="submit" class="button"><?= $t('header.log_out') ?></button>
                </form>
            <?php else: ?>
                <a href="<?= htmlspecialchars($loginUrl) ?>" class="button button--primary"><?= $t('auth.sign_in') ?></a>
                <a href="/register" class="button"><?= $t('auth.register') ?></a>
            <?php endif; ?>
        </div>

        <!-- zmiana języka zapisuje ciasteczko (POST z tokenem CSRF) i wraca na tę samą stronę -->
        <form action="/language" method="post" class="language-switch" aria-label="<?= $t('header.language') ?>">
            <input type="hidden" name="csrfToken" value="<?= htmlspecialchars($csrfToken) ?>">
            <input type="hidden" name="back" value="<?= htmlspecialchars($currentUrl) ?>">
            <button type="submit" name="lang" value="pl" lang="pl" title="Polski" aria-pressed="<?= $lang === 'pl' ? 'true' : 'false' ?>">PL</button>
            <button type="submit" name="lang" value="en" lang="en" title="English" aria-pressed="<?= $lang === 'en' ? 'true' : 'false' ?>">EN</button>
        </form>
    </div>
</header>
