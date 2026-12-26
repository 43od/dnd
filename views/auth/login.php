<h1>Вход</h1>

<?php if (!empty($error)): ?>
    <p class="error"><?= htmlspecialchars($error) ?></p>
<?php endif; ?>

<form method="post" action="/login" class="auth-form">
    <label>
        Логин
        <input type="text" name="login" required value="<?= htmlspecialchars($oldLogin ?? '') ?>">
    </label>
    <label>
        Пароль
        <input type="password" name="password" required>
    </label>
    <button type="submit">Войти</button>
</form>

<p>Нет аккаунта? <a href="/register">Зарегистрироваться</a></p>
<p class="hint">Тестовый пользователь: <code>master</code> / <code>123456</code></p>