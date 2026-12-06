<?php
// komponent nawigacji - jeden plik dolaczany do kazdego widoku,
// wiec nowy link dodajemy tylko tutaj. Upload i profil tylko dla zalogowanych.
$activeNav = $activeNav ?? '';
$navItems = ['home' => ['label' => 'Home', 'href' => '/'], 'loops' => ['label' => 'Loops', 'href' => '/loops']];

if ($currentUserName !== null) {
    $navItems['upload'] = ['label' => 'Upload', 'href' => '/loops/new'];
    $navItems['profile'] = ['label' => 'Profile', 'href' => '/profile'];
}

$navItems['pricing'] = ['label' => 'Pricing', 'href' => '/pricing'];
?>
<nav aria-label="Main navigation" class="main-nav">
    <ul>
        <?php foreach ($navItems as $key => $item): ?>
            <li>
                <a href="<?= $item['href'] ?>"<?= $key === $activeNav ? ' aria-current="page"' : '' ?>>
                    <?= htmlspecialchars($item['label']) ?>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</nav>
