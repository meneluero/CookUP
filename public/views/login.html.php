<?php $isRegister = $mode === 'register'; ?>
<!doctype html>
<html lang="<?= $lang ?>">
<head>
    <?php require __DIR__ . '/partials/head.html.php'; ?>
</head>
<body>
    <?php require __DIR__ . '/partials/header.html.php'; ?>

    <main id="main" class="page">
        <section aria-labelledby="auth-heading" class="panel auth-card">
            <h1 id="auth-heading"><?= $t($isRegister ? 'auth.register.heading' : 'auth.sign_in.heading') ?></h1>
            <p class="row-note"><?= $t($isRegister ? 'auth.register.lead' : 'auth.sign_in.lead') ?></p>

            <nav aria-label="<?= $t('auth.tabs') ?>" class="auth-tabs">
                <a href="/login"<?= $isRegister ? '' : ' aria-current="page"' ?>><?= $t('auth.sign_in') ?></a>
                <a href="/register"<?= $isRegister ? ' aria-current="page"' : '' ?>><?= $t('auth.register') ?></a>
            </nav>

            <?php if ($notice !== null): ?>
                <p role="status" class="notice"><?= htmlspecialchars($notice) ?></p>
            <?php endif; ?>

            <?php if ($errors !== []): ?>
                <div role="alert" class="notice notice--error">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?= htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form action="<?= $isRegister ? '/register' : '/login' ?>" method="post" class="auth-form">
                <input type="hidden" name="csrfToken" value="<?= htmlspecialchars($csrfToken) ?>">
                <?php if (!$isRegister): ?>
                    <?php // po zalogowaniu powrót na stronę, z której przyszedł użytkownik (sprawdzony adres z SecurityController) ?>
                    <input type="hidden" name="back" value="<?= htmlspecialchars($back) ?>">
                <?php endif; ?>

                <?php if ($isRegister): ?>
                    <div class="field">
                        <label for="name"><?= $t('auth.field.name') ?></label>
                        <input type="text" id="name" name="name" value="<?= htmlspecialchars($form['name'] ?? '') ?>" autocomplete="name" maxlength="120" required>
                    </div>
                <?php endif; ?>

                <div class="field">
                    <label for="email"><?= $t('auth.field.email') ?></label>
                    <input type="email" id="email" name="email" value="<?= htmlspecialchars($form['email'] ?? '') ?>" autocomplete="email" maxlength="255" required>
                </div>

                <div class="field">
                    <label for="password"><?= $t('auth.field.password') ?></label>
                    <input type="password" id="password" name="password" autocomplete="<?= $isRegister ? 'new-password' : 'current-password' ?>"<?= $isRegister ? ' minlength="' . $minPasswordLength . '" aria-describedby="password-hint"' : '' ?>
                           maxlength="72" required>
                    <?php if ($isRegister): ?>
                        <p id="password-hint" class="field-hint"><?= $t('auth.password_hint', ['min' => $minPasswordLength]) ?></p>
                    <?php endif; ?>
                </div>

                <?php if ($isRegister): ?>
                    <div class="field">
                        <label for="password-confirmation"><?= $t('auth.field.password_repeat') ?></label>
                        <input type="password" id="password-confirmation" name="passwordConfirmation" autocomplete="new-password" minlength="<?= $minPasswordLength ?>" maxlength="72" required
                               data-match="password" data-mismatch-message="<?= htmlspecialchars($passwordMismatchError) ?>">
                    </div>

                    <label class="checkbox">
                        <input type="checkbox" name="newsletter" value="1"<?= !empty($form['newsletter']) ? ' checked' : '' ?>>
                        <?= $t('auth.newsletter') ?>
                    </label>
                <?php endif; ?>

                <button type="submit" class="button button--primary"><?= $t($isRegister ? 'auth.register.submit' : 'auth.sign_in') ?></button>
            </form>
        </section>
    </main>

    <?php require __DIR__ . '/partials/player.html.php'; ?>
</body>
</html>
