<h1>Бестиарий</h1>
<p class="hint">Всего монстров: <?= (int)$total ?></p>

<?php if (\App\Core\Auth::check()): ?>
    <p><a href="/monsters/create" class="btn-link">+ Создать монстра</a></p>
<?php endif; ?>

<form method="get" action="/monsters" class="filters-form">
    <label>
        Поиск по имени
        <input type="text" name="search" value="<?= htmlspecialchars($filters['search']) ?>" maxlength="100">
    </label>
    <label>
        Тип
        <select name="type">
            <option value="">— любой —</option>
            <?php foreach ($types as $t): ?>
                <option value="<?= htmlspecialchars($t) ?>" <?= $filters['type'] === $t ? 'selected' : '' ?>>
                    <?= htmlspecialchars($t) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>
        Размер
        <select name="size">
            <option value="">— любой —</option>
            <?php foreach (['Tiny','Small','Medium','Large','Huge','Gargantuan'] as $sz): ?>
                <option value="<?= $sz ?>" <?= $filters['size'] === $sz ? 'selected' : '' ?>><?= $sz ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>
        CR от
        <input type="number" step="0.125" name="cr_min" min="0" value="<?= htmlspecialchars((string)$filters['cr_min']) ?>" style="width:80px">
    </label>
    <label>
        до
        <input type="number" step="0.125" name="cr_max" min="0" value="<?= htmlspecialchars((string)$filters['cr_max']) ?>" style="width:80px">
    </label>
    <label>
        Сортировка
        <select name="sort">
            <option value="name" <?= $filters['sort'] === 'name' ? 'selected' : '' ?>>Имя</option>
            <option value="cr"   <?= $filters['sort'] === 'cr'   ? 'selected' : '' ?>>CR</option>
            <option value="hp"   <?= $filters['sort'] === 'hp'   ? 'selected' : '' ?>>HP</option>
            <option value="ac"   <?= $filters['sort'] === 'ac'   ? 'selected' : '' ?>>AC</option>
        </select>
    </label>
    <label>
        Порядок
        <select name="dir">
            <option value="ASC"  <?= strtoupper($filters['dir']) === 'ASC'  ? 'selected' : '' ?>>По возрастанию</option>
            <option value="DESC" <?= strtoupper($filters['dir']) === 'DESC' ? 'selected' : '' ?>>По убыванию</option>
        </select>
    </label>
    <button type="submit">Применить</button>
    <a href="/monsters" class="btn-link" style="background:#888">Сбросить</a>
</form>

<?php if (empty($monsters)): ?>
    <p class="hint">Монстров по таким фильтрам не найдено.</p>
<?php else: ?>
    <table class="monsters-table">
        <thead>
            <tr>
                <th>Название</th><th>Тип</th><th>Размер</th><th>CR</th><th>AC</th><th>HP</th><th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($monsters as $m): ?>
                <tr>
                    <td><?= htmlspecialchars($m['name']) ?></td>
                    <td><?= htmlspecialchars($m['type'] ?? '—') ?></td>
                    <td><?= htmlspecialchars($m['size'] ?? '—') ?></td>
                    <td><?= htmlspecialchars((string)$m['cr']) ?></td>
                    <td><?= htmlspecialchars((string)$m['ac']) ?></td>
                    <td><?= htmlspecialchars((string)$m['hp']) ?></td>
                    <td><a href="/monsters/show?id=<?= (int)$m['id'] ?>">Открыть</a></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <?php if ($pages > 1): ?>
        <div class="pagination">
            <?php
            // Собираем текущие GET-параметры, кроме page
            $query = $_GET;
            unset($query['page']);
            $baseUrl = '/monsters?' . http_build_query($query);
            $baseUrl .= ($query ? '&' : '') . 'page=';
            ?>
            <?php if ($page > 1): ?>
                <a href="<?= htmlspecialchars($baseUrl . ($page - 1)) ?>">← Назад</a>
            <?php endif; ?>
            <span>Страница <?= $page ?> из <?= $pages ?></span>
            <?php if ($page < $pages): ?>
                <a href="<?= htmlspecialchars($baseUrl . ($page + 1)) ?>">Вперёд →</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>