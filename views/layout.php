<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($title ?? 'DnD Combat Manager') ?></title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <header class="site-header">
        <a href="/" class="logo">DnD Combat Manager</a>
<nav>
    <a href="/monsters">Бестиарий</a>
    <a href="/dice">Кубы</a>
    <a href="/encounters">Бои</a>
    <?php if (\App\Core\Auth::check()): ?>
        <span class="user-info">
            <?= htmlspecialchars(\App\Core\Auth::user()['login']) ?>
            | <a href="/logout">Выйти</a>
        </span>
    <?php else: ?>
        <a href="/login">Вход</a>
        <a href="/register">Регистрация</a>
    <?php endif; ?>
</nav>
    </header>
    <main>
        <?= $content ?>
    </main>
</body>
</html>