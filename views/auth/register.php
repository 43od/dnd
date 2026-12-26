<h1>Регистрация</h1>

<?php if (!empty($error)): ?>
    <p class="error"><?= $error /* уже экранировано */ ?></p>
<?php endif; ?>

<form method="post" action="/register" class="auth-form">
    <label>
        Логин
        <input type="text" name="login" required minlength="3" value="<?= htmlspecialchars($oldLogin ?? '') ?>">
    </label>
    <label>
        Email
        <input type="email" name="email" required value="<?= htmlspecialchars($oldEmail ?? '') ?>">
    </label>
    <label>
        Пароль
        <input type="password" name="password" required minlength="6">
    </label>
    <label>
        Повторите пароль
        <input type="password" name="password_confirm" required minlength="6">
    </label>
    <button type="submit">Создать аккаунт</button>
</form>

<p>Уже есть аккаунт? <a href="/login">Войти</a></p>