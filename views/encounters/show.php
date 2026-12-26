<?php
$current = null;
if (!empty($combatants)) {
    $idx = (int)$encounter['turn_index'];
    $current = $combatants[$idx] ?? null;
}
$combatantNames = [];
foreach ($combatants as $c) {
    $combatantNames[(int)$c['id']] = $c['name'];
}
?>

<p><a href="/encounters">← К списку боёв</a></p>
<h1><?= htmlspecialchars($encounter['name'] ?: 'Бой #' . $encounter['id']) ?></h1>
<p class="hint">Раунд <?= (int)$encounter['round'] ?> · Статус: <?= $encounter['status'] === 'active' ? 'Активен' : 'Завершён' ?></p>

<?php if ($encounter['status'] === 'active'): ?>
    <form method="post" action="/encounters/finish" onsubmit="return confirm('Завершить бой?')">
        <input type="hidden" name="encounter_id" value="<?= (int)$encounter['id'] ?>">
        <button type="submit" class="btn-danger">Завершить бой</button>
    </form>
<?php endif; ?>

<hr>

<?php if ($current && $encounter['status'] === 'active'): ?>
    <div class="current-turn">
        Сейчас ход: <strong><?= htmlspecialchars($current['name']) ?></strong>
    </div>
    <form method="post" action="/encounters/next-turn" class="inline-form">
        <input type="hidden" name="encounter_id" value="<?= (int)$encounter['id'] ?>">
        <button type="submit">Следующий ход →</button>
    </form>

    <?php
        $currentAbilities = array_filter($abilities, fn($a) => (int)$a['combatant_id'] === (int)$current['id']);
        $actions = array_filter($currentAbilities, fn($a) => $a['ability_type'] === 'action');
        $bonusActions = array_filter($currentAbilities, fn($a) => $a['ability_type'] === 'bonus_action');
        $reactions = array_filter($currentAbilities, fn($a) => $a['ability_type'] === 'reaction');
        $passives = array_filter($currentAbilities, fn($a) => $a['ability_type'] === 'passive');

        $currentSlots = array_filter($slots, fn($s) => (int)$s['combatant_id'] === (int)$current['id']);
        $slotsByLevel = [];
        foreach ($currentSlots as $s) {
            $slotsByLevel[(int)$s['level']] = $s;
        }
    ?>

    <h2>Действия <?= htmlspecialchars($current['name']) ?></h2>

    <?php if (!empty($slotsByLevel)): ?>
        <p><strong>Ячейки:</strong>
            <?php foreach ($slotsByLevel as $lvl => $s): ?>
                <span class="slot-badge">Ур.<?= $lvl ?>: <?= (int)$s['slots_used'] ?>/<?= (int)$s['slots_max'] ?></span>
            <?php endforeach; ?>
        </p>
    <?php endif; ?>

    <?php
        $groups = [
            'action' => ['label' => 'Действия', 'list' => $actions],
            'bonus_action' => ['label' => 'Бонусные действия', 'list' => $bonusActions],
            'reaction' => ['label' => 'Реакции', 'list' => $reactions],
            'passive' => ['label' => 'Пассивные', 'list' => $passives],
        ];
    ?>

    <?php foreach ($groups as $type => $group): ?>
        <?php if (!empty($group['list'])): ?>
            <h3><?= $group['label'] ?></h3>
            <div class="ability-actions">
                <?php foreach ($group['list'] as $ab): ?>
                    <?php
                        $onCooldown = (int)$ab['cooldown_left'] > 0;
                        $needsSlot = !empty($ab['spell_slot_level']);
                        $slotOk = !$needsSlot || (isset($slotsByLevel[(int)$ab['spell_slot_level']])
                            && $slotsByLevel[(int)$ab['spell_slot_level']]['slots_used'] < $slotsByLevel[(int)$ab['spell_slot_level']]['slots_max']);
                        $disabled = $onCooldown || !$slotOk || $type === 'passive';
                    ?>
                    <div class="ability-card <?= $disabled ? 'disabled' : '' ?>">
                        <h4><?= htmlspecialchars($ab['name']) ?></h4>
                        <p><?= nl2br(htmlspecialchars($ab['description'] ?? '')) ?></p>
                        <?php if ($ab['damage_formula']): ?>
                            <p><strong>Урон:</strong> <?= htmlspecialchars($ab['damage_formula']) ?></p>
                        <?php endif; ?>
                        <?php if ($ab['attack_bonus'] !== null && $ab['attack_bonus'] !== ''): ?>
                            <p><strong>Атака:</strong> +<?= (int)$ab['attack_bonus'] ?></p>
                        <?php endif; ?>
                        <?php if ($needsSlot): ?>
                            <p><strong>Ячейка:</strong> ур. <?= (int)$ab['spell_slot_level'] ?></p>
                        <?php endif; ?>
                        <?php if ($onCooldown): ?>
                            <p class="cooldown">Откат: <?= (int)$ab['cooldown_left'] ?> р.</p>
                        <?php endif; ?>

                        <?php if ($type !== 'passive'): ?>
                            <form method="post" action="/encounters/use-ability" class="ability-use-form">
                                <input type="hidden" name="encounter_id" value="<?= (int)$encounter['id'] ?>">
                                <input type="hidden" name="combatant_ability_id" value="<?= (int)$ab['combatant_ability_id'] ?>">
                                <button type="submit" <?= $disabled ? 'disabled' : '' ?>>Применить</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>
<?php endif; ?>

<h2>Юниты в бою</h2>

<?php if (empty($combatants)): ?>
    <p class="hint">Пока никого нет. Добавьте монстров или героев ниже.</p>
<?php else: ?>
    <table class="combatants-table">
        <thead>
            <tr>
                <th>#</th><th>Имя</th><th>Инициатива</th><th>HP</th><th>AC</th>
                <th>Состояния</th><th>Действия</th><th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($combatants as $i => $c): ?>
                <?php
                    $isCurrent = $i === (int)$encounter['turn_index'];
                    $conds = array_filter($activeConditions, fn($cc) => (int)$cc['combatant_id'] === (int)$c['id']);
                ?>
                <tr class="<?= $isCurrent ? 'current-row' : '' ?> <?= $c['is_alive'] ? '' : 'dead-row' ?>">
                    <td><?= (int)$c['position'] + 1 ?></td>
                    <td><?= htmlspecialchars($c['name']) ?></td>
                    <td><?= $c['initiative'] !== null ? (int)$c['initiative'] : '—' ?></td>
                    <td><?= (int)$c['current_hp'] ?> / <?= (int)$c['max_hp'] ?></td>
                    <td><?= (int)$c['ac'] ?></td>
                    <td>
                        <?php foreach ($conds as $cc): ?>
                            <span class="condition-tag">
                                <?= htmlspecialchars($cc['name']) ?>
                                <?php if ($cc['rounds_left'] !== null): ?>
                                    (<?= (int)$cc['rounds_left'] ?> р.)
                                <?php endif; ?>
                                <form method="post" action="/encounters/remove-condition" style="display:inline">
                                    <input type="hidden" name="encounter_id" value="<?= (int)$encounter['id'] ?>">
                                    <input type="hidden" name="condition_row_id" value="<?= (int)$cc['id'] ?>">
                                    <button type="submit" class="btn-tiny">×</button>
                                </form>
                            </span>
                        <?php endforeach; ?>
                    </td>
                    <td>
                        <form method="post" action="/encounters/damage" class="hp-form">
                            <input type="hidden" name="encounter_id" value="<?= (int)$encounter['id'] ?>">
                            <input type="hidden" name="combatant_id" value="<?= (int)$c['id'] ?>">
                            <input type="number" name="amount" placeholder="урон" min="1" required style="width:70px">
                            <button type="submit" class="btn-small btn-damage">−</button>
                        </form>
                        <form method="post" action="/encounters/heal" class="hp-form">
                            <input type="hidden" name="encounter_id" value="<?= (int)$encounter['id'] ?>">
                            <input type="hidden" name="combatant_id" value="<?= (int)$c['id'] ?>">
                            <input type="number" name="amount" placeholder="лечить" min="1" required style="width:70px">
                            <button type="submit" class="btn-small btn-heal">+</button>
                        </form>
                        <form method="post" action="/encounters/add-condition" class="hp-form">
                            <input type="hidden" name="encounter_id" value="<?= (int)$encounter['id'] ?>">
                            <input type="hidden" name="combatant_id" value="<?= (int)$c['id'] ?>">
                            <select name="condition_id" required>
                                <option value="">— состояние —</option>
                                <?php foreach ($conditions as $cond): ?>
                                    <option value="<?= (int)$cond['id'] ?>"><?= htmlspecialchars($cond['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <input type="number" name="rounds" placeholder="раунды" min="1" style="width:70px">
                            <button type="submit" class="btn-small">+</button>
                        </form>
                    </td>
                    <td>
                        <form method="post" action="/encounters/delete-combatant" style="display:inline"
                              onsubmit="return confirm('Удалить?')">
                            <input type="hidden" name="encounter_id" value="<?= (int)$encounter['id'] ?>">
                            <input type="hidden" name="combatant_id" value="<?= (int)$c['id'] ?>">
                            <button type="submit" class="btn-small">×</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <form method="post" action="/encounters/roll-initiative" style="margin-top:12px">
        <input type="hidden" name="encounter_id" value="<?= (int)$encounter['id'] ?>">
        <button type="submit">🎲 Бросить инициативу для всех</button>
    </form>
<?php endif; ?>

<hr>

<h2>Добавить монстра из бестиария</h2>
<form method="post" action="/encounters/add-monster" class="inline-form">
    <input type="hidden" name="encounter_id" value="<?= (int)$encounter['id'] ?>">
    <select name="monster_id" required>
        <option value="">— выбрать монстра —</option>
        <?php foreach ($monsters as $m): ?>
            <option value="<?= (int)$m['id'] ?>">
                <?= htmlspecialchars($m['name']) ?> (CR <?= htmlspecialchars((string)$m['cr']) ?>)
            </option>
        <?php endforeach; ?>
    </select>
    <input type="text" name="name" placeholder="Имя в бою (необязательно)" maxlength="100">
    <button type="submit">Добавить</button>
</form>

<h2>Добавить героя игрока</h2>
<form method="post" action="/encounters/add-player" class="inline-form">
    <input type="hidden" name="encounter_id" value="<?= (int)$encounter['id'] ?>">
    <input type="text" name="name" placeholder="Имя героя" required maxlength="100">
    <input type="number" name="max_hp" placeholder="Max HP" min="1" required>
    <input type="number" name="ac" placeholder="AC" min="1" max="30" value="10" required>
    <button type="submit">Добавить героя</button>
</form>

<hr>

<h2>Ячейки заклинаний (ручное управление)</h2>
<?php if (empty($slots)): ?>
    <p class="hint">Ячеек нет. Добавьте их ниже или создайте монстра с ячейками в бестиарии.</p>
<?php else: ?>
    <table class="abilities-table">
        <thead><tr><th>Юнит</th><th>Уровень</th><th>Потрачено / Всего</th><th></th></tr></thead>
        <tbody>
            <?php foreach ($slots as $s): ?>
                <tr>
                    <td><?= htmlspecialchars($combatantNames[(int)$s['combatant_id']] ?? '?') ?></td>
                    <td><?= (int)$s['level'] ?></td>
                    <td><?= (int)$s['slots_used'] ?> / <?= (int)$s['slots_max'] ?></td>
                    <td>
                        <form method="post" action="/encounters/use-spell-slot" style="display:inline">
                            <input type="hidden" name="encounter_id" value="<?= (int)$encounter['id'] ?>">
                            <input type="hidden" name="slot_id" value="<?= (int)$s['id'] ?>">
                            <button type="submit" class="btn-small btn-damage">−</button>
                        </form>
                        <form method="post" action="/encounters/restore-spell-slot" style="display:inline">
                            <input type="hidden" name="encounter_id" value="<?= (int)$encounter['id'] ?>">
                            <input type="hidden" name="slot_id" value="<?= (int)$s['id'] ?>">
                            <button type="submit" class="btn-small btn-heal">+</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<h3>Добавить ячейки юниту</h3>
<form method="post" action="/encounters/add-spell-slots" class="inline-form">
    <input type="hidden" name="encounter_id" value="<?= (int)$encounter['id'] ?>">
    <select name="combatant_id" required>
        <option value="">— юнит —</option>
        <?php foreach ($combatants as $c): ?>
            <option value="<?= (int)$c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <input type="text" name="slots" placeholder="1:4,2:3,3:2" required style="width:200px">
    <button type="submit">Добавить</button>
</form>

<hr>

<h2>Бросок кубов в бою</h2>
<form id="combat-roll-form" class="inline-form">
    <input type="hidden" name="encounter_id" value="<?= (int)$encounter['id'] ?>">
    <select name="combatant_id">
        <option value="">— без юнита —</option>
        <?php foreach ($combatants as $c): ?>
            <option value="<?= (int)$c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <input type="number" name="count" value="1" min="1" max="100" style="width:60px">
    <select name="sides">
        <option value="4">d4</option><option value="6">d6</option>
        <option value="8">d8</option><option value="10">d10</option>
        <option value="12">d12</option><option value="20" selected>d20</option>
        <option value="100">d100</option>
    </select>
    <input type="number" name="modifier" value="0" style="width:60px">
    <input type="text" name="reason" placeholder="Причина" maxlength="100">
    <button type="submit">Бросить</button>
</form>
<div id="combat-roll-result" class="dice-result"></div>

<script>
document.getElementById('combat-roll-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    const data = new FormData(e.target);
    const res = await fetch('/encounters/roll-for-combatant', { method: 'POST', body: data });
    const json = await res.json();
    const box = document.getElementById('combat-roll-result');
    if (!json.ok) { box.textContent = 'Ошибка: ' + json.error; return; }
    box.innerHTML = `<p class="dice-total">${json.result.total}</p>
        <p>${json.result.formula}: [${json.result.rolls.join(', ')}]</p>`;
    setTimeout(() => location.reload(), 1200);
});
</script>

<hr>

<h2>История боя</h2>
<?php if (empty($log)): ?>
    <p class="hint">Пока событий нет.</p>
<?php else: ?>
    <ul class="combat-log">
        <?php foreach ($log as $entry): ?>
            <li>
                <span class="log-round">[Р<?= (int)$entry['round'] ?>]</span>
                <span class="log-type log-<?= htmlspecialchars($entry['event_type'] ?? 'custom') ?>">
                    <?= htmlspecialchars($entry['event_type'] ?? '') ?>
                </span>
                <?= htmlspecialchars($entry['message']) ?>
                <span class="log-time"><?= htmlspecialchars($entry['created_at']) ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>