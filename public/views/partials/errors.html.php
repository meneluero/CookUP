<?php // Lista błędów nad formularzem ($errors z kontrolera); role="alert", więc czytnik ekranu odczyta ją od razu. ?>
<?php if ($errors !== []): ?>
    <div class="notice notice--error" role="alert">
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>
