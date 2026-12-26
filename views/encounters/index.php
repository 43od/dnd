<h1>Мои бои</h1>

<form method="post" action="/encounters/create" class="encounter-form">
    <label>
        Название боя
        <input type="text" name="name" maxlength="100" placeholder="Засада гоблинов" required>
    </label>
    <button type="submit">Создать бой</button>
</form>

<?php if (empty($encounters)): ?>
    <p class="hint">Пока нет боёв. Создайте первый!</p>
<?php else: ?>
    <table class="encounters-table">
        <thead>
            <tr><th>Название</th><th>Раунд</th><th>Юнитов</th><th>Статус</th><th></th></tr>
        </thead>
        <tbody>
            <?php foreach ($encounters as $e): ?>
                <tr>
                    <td><?= htmlspecialchars($e['name'] ?: 'Бой #' . $e['id']) ?></td>
                    <td><?= (int)$e['round'] ?></td>
                    <td><?= (int)$e['combatant_count'] ?></td>
                    <td><?= $e['status'] === 'active' ? 'Активен' : 'Завершён' ?></td>
                    <td><a href="/encounters/show?id=<?= (int)$e['id'] ?>">Открыть</a></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>