<?php
// komponent nawigacji - jeden plik dolaczany do kazdego widoku,
// wiec nowy link dodajemy tylko tutaj. Upload i profil tylko dla zalogowanych.
$activeNav = $activeNav ?? '';
$navItems = ['home' => '/', 'loops' => '/loops'];

if ($currentUserName !== null) {
    $navItems['upload'] = '/loops/new';
    $navItems['profile'] = '/profile';
}

$navItems['pricing'] = '/pricing';
?>
<nav aria-label="<?= $t('nav.label') ?>" class="main-nav">
    <ul>
        <?php foreach ($navItems as $key => $href): ?>
            <li>
                <a href="<?= $href ?>"<?= $key === $activeNav ? ' aria-current="page"' : '' ?>>
                    <?= $t('nav.' . $key) ?>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</nav>
