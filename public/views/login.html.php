<?php $isRegister = $mode === 'register'; ?>
<!doctype html>
<html lang="en">
<head>
    <?php require __DIR__ . '/partials/head.html.php'; ?>
</head>
<body>
    <?php require __DIR__ . '/partials/header.html.php'; ?>

    <main class="page">
        <section aria-labelledby="auth-heading" class="panel auth-card">
            <h1 id="auth-heading"><?= $isRegister ? 'Create your account' : 'Welcome back' ?></h1>
            <p class="row-note">
                <?= $isRegister
                    ? 'Share your loops and send collabs to other producers. Free on the Starter plan.'
                    : 'Sign in to upload loops, save favorites and send collabs.' ?>
            </p>

            <nav aria-label="Account" class="auth-tabs">
                <a href="/login"<?= $isRegister ? '' : ' aria-current="page"' ?>>Sign in</a>
                <a href="/register"<?= $isRegister ? ' aria-current="page"' : '' ?>>Register</a>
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

                <?php if ($isRegister): ?>
                    <div class="field">
                        <label for="name">Name</label>
                        <input type="text" id="name" name="name" value="<?= htmlspecialchars($form['name'] ?? '') ?>" autocomplete="name" maxlength="120" required>
                    </div>
                <?php endif; ?>

                <div class="field">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="<?= htmlspecialchars($form['email'] ?? '') ?>" autocomplete="email" maxlength="255" required>
                </div>

                <div class="field">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" autocomplete="<?= $isRegister ? 'new-password' : 'current-password' ?>"<?= $isRegister ? ' minlength="8" aria-describedby="password-hint"' : '' ?>
                           maxlength="72" required>
                    <?php if ($isRegister): ?>
                        <p id="password-hint" class="field-hint">At least 8 characters.</p>
                    <?php endif; ?>
                </div>

                <?php if ($isRegister): ?>
                    <div class="field">
                        <label for="password-confirmation">Repeat password</label>
                        <input type="password" id="password-confirmation" name="passwordConfirmation" autocomplete="new-password" minlength="8" maxlength="72" required
                               data-match="password" data-mismatch-message="<?= htmlspecialchars($passwordMismatchError) ?>">
                    </div>

                    <label class="checkbox">
                        <input type="checkbox" name="newsletter" value="1"<?= !empty($form['newsletter']) ? ' checked' : '' ?>>
                        Send me a weekly email with new loops.
                    </label>
                <?php endif; ?>

                <button type="submit" class="button button--primary"><?= $isRegister ? 'Create account' : 'Sign in' ?></button>
            </form>
        </section>
    </main>

    <?php require __DIR__ . '/partials/player.html.php'; ?>
</body>
</html>
