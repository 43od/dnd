<h1>Бросок кубов</h1>

<form id="dice-form" class="dice-form">
    <label>
        Кубы
        <input type="number" name="count" min="1" max="100" value="1" required>
    </label>
    <label>
        Тип
        <select name="sides">
            <option value="4">d4</option>
            <option value="6">d6</option>
            <option value="8">d8</option>
            <option value="10">d10</option>
            <option value="12">d12</option>
            <option value="20" selected>d20</option>
            <option value="100">d100</option>
        </select>
    </label>
    <label>
        Модификатор
        <input type="number" name="modifier" value="0" min="-100" max="100">
    </label>
    <label>
        Причина (необязательно)
        <input type="text" name="reason" placeholder="Атака, Урон…" maxlength="100">
    </label>
    <button type="submit">Бросить</button>
</form>

<div id="dice-result" class="dice-result"></div>

<h2>Последние броски</h2>
<table class="dice-history">
    <thead>
        <tr><th>Когда</th><th>Формула</th><th>Кубы</th><th>Итог</th><th>Причина</th></tr>
    </thead>
    <tbody id="dice-history-body">
        <?php foreach ($recent as $r): ?>
            <tr>
                <td><?= htmlspecialchars($r['created_at']) ?></td>
                <td><?= (int)$r['dice_count'] ?>d<?= (int)substr($r['dice_type'], 1) ?>
                    <?= $r['modifier'] >= 0 ? '+' . $r['modifier'] : $r['modifier'] ?></td>
                <td><?= htmlspecialchars($r['rolls_json']) ?></td>
                <td><strong><?= (int)$r['result'] ?></strong></td>
                <td><?= htmlspecialchars($r['reason'] ?? '—') ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<script src="/assets/js/dice.js"></script>