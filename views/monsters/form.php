<p><a href="/monsters">← К бестиарию</a></p>
<h1><?= htmlspecialchars($title) ?></h1>

<?php if (!empty($error)): ?>
    <p class="error"><?= htmlspecialchars($error) ?></p>
<?php endif; ?>

<form method="post" action="<?= htmlspecialchars($action) ?>" class="monster-form">
    <fieldset>
        <legend>Основное</legend>
        <label>Имя * <input type="text" name="name" required maxlength="100"
            value="<?= htmlspecialchars($monster['name'] ?? '') ?>"></label>
        <label>Тип <input type="text" name="type" maxlength="50"
            value="<?= htmlspecialchars($monster['type'] ?? '') ?>"></label>
        <label>Размер
            <select name="size">
                <option value="">—</option>
                <?php foreach (['Tiny','Small','Medium','Large','Huge','Gargantuan'] as $sz): ?>
                    <option value="<?= $sz ?>" <?= ($monster['size'] ?? '') === $sz ? 'selected' : '' ?>>
                        <?= $sz ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>CR <input type="number" step="0.125" name="cr" min="0"
            value="<?= htmlspecialchars((string)($monster['cr'] ?? '')) ?>"></label>
    </fieldset>

    <fieldset>
        <legend>Боевые</legend>
        <label>AC <input type="number" name="ac" min="0"
            value="<?= htmlspecialchars((string)($monster['ac'] ?? '')) ?>"></label>
        <label>HP <input type="number" name="hp" min="1"
            value="<?= htmlspecialchars((string)($monster['hp'] ?? '')) ?>"></label>
        <label>Формула HP <input type="text" name="hp_formula" maxlength="20"
            value="<?= htmlspecialchars($monster['hp_formula'] ?? '') ?>"></label>
        <label>Скорость <input type="number" name="speed" min="0"
            value="<?= htmlspecialchars((string)($monster['speed'] ?? '')) ?>"></label>
    </fieldset>

    <fieldset>
        <legend>Характеристики</legend>
        <?php foreach (['str','dex','con','int','wis','cha'] as $ab): ?>
            <label><?= strtoupper($ab) ?>
                <input type="number" name="<?= $ab ?>_score" min="1" max="30"
                    value="<?= htmlspecialchars((string)($monster[$ab . '_score'] ?? '')) ?>">
            </label>
        <?php endforeach; ?>
    </fieldset>

    <fieldset>
        <legend>Прочее</legend>
        <label>Чувства <input type="text" name="senses" maxlength="255"
            value="<?= htmlspecialchars($monster['senses'] ?? '') ?>"></label>
        <label>Языки <input type="text" name="languages" maxlength="255"
            value="<?= htmlspecialchars($monster['languages'] ?? '') ?>"></label>
    </fieldset>

    <fieldset>
        <legend>Ячейки заклинаний</legend>
        <label>
            Уровни и количество (формат: <code>1:4,2:3,3:2</code>)
            <input type="text" name="spell_slots" placeholder="1:4,2:3"
                value="<?php
                    $slotsStr = [];
                    foreach ($monster['spell_slots'] ?? [] as $s) {
                        $slotsStr[] = $s['level'] . ':' . $s['slots_max'];
                    }
                    echo htmlspecialchars(implode(',', $slotsStr));
                ?>">
        </label>
        <p class="hint">Оставь пустым, если монстр не кастует заклинания.</p>
    </fieldset>

    <fieldset>
        <legend>Способности и действия</legend>
        <div id="abilities-container">
            <?php
                $abilities = $monster['abilities'] ?? [];
                if (empty($abilities)) $abilities = [[]];
                foreach ($abilities as $i => $a):
            ?>
            <div class="ability-row">
                <label>Название
                    <input type="text" name="ability_name[]" value="<?= htmlspecialchars($a['name'] ?? '') ?>">
                </label>
                <label>Описание
                    <textarea name="ability_description[]" rows="2"><?= htmlspecialchars($a['description'] ?? '') ?></textarea>
                </label>
                <label>Тип
                    <select name="ability_type[]">
                        <?php foreach (['action'=>'Действие','bonus_action'=>'Бонусное','reaction'=>'Реакция','passive'=>'Пассив'] as $val=>$label): ?>
                            <option value="<?= $val ?>" <?= ($a['ability_type'] ?? '') === $val ? 'selected' : '' ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Формула урона
                    <input type="text" name="ability_damage[]" placeholder="2d6+3" value="<?= htmlspecialchars($a['damage_formula'] ?? '') ?>">
                </label>
                <label>Откат от (d6)
                    <input type="number" name="ability_recharge_min[]" min="1" max="6" value="<?= htmlspecialchars((string)($a['recharge_min'] ?? '')) ?>">
                </label>
                <label>Откат до
                    <input type="number" name="ability_recharge_max[]" min="1" max="6" value="<?= htmlspecialchars((string)($a['recharge_max'] ?? '')) ?>">
                </label>
                <label>Уровень ячейки
                    <input type="number" name="ability_slot_level[]" min="1" max="9" value="<?= htmlspecialchars((string)($a['spell_slot_level'] ?? '')) ?>">
                </label>
                <label>Бонус атаки
                    <input type="number" name="ability_attack_bonus[]" value="<?= htmlspecialchars((string)($a['attack_bonus'] ?? '')) ?>">
                </label>
                <button type="button" class="btn-small btn-danger remove-ability">×</button>
            </div>
            <?php endforeach; ?>
        </div>
        <button type="button" id="add-ability" class="btn-link">+ Добавить способность</button>
    </fieldset>

    <button type="submit">Сохранить</button>
</form>

<script>
document.getElementById('add-ability').addEventListener('click', () => {
    const container = document.getElementById('abilities-container');
    const first = container.querySelector('.ability-row');
    const clone = first.cloneNode(true);
    clone.querySelectorAll('input, textarea, select').forEach(el => el.value = '');
    container.appendChild(clone);
});

document.addEventListener('click', (e) => {
    if (e.target.classList.contains('remove-ability')) {
        const rows = document.querySelectorAll('.ability-row');
        if (rows.length > 1) e.target.closest('.ability-row').remove();
    }
});
</script>