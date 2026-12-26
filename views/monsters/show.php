<p><a href="/monsters">← К бестиарию</a></p>

<?php if (\App\Core\Auth::check() && (int)$monster['owner_id'] === \App\Core\Auth::id() && $monster['is_custom']): ?>
    <p>
        <a href="/monsters/edit?id=<?= (int)$monster['id'] ?>" class="btn-link">Редактировать</a>
        <form method="post" action="/monsters/delete" style="display:inline"
              onsubmit="return confirm('Удалить монстра?')">
            <input type="hidden" name="id" value="<?= (int)$monster['id'] ?>">
            <button type="submit" class="btn-small btn-danger">Удалить</button>
        </form>
    </p>
<?php endif; ?>

<?php if (\App\Core\Auth::check()): ?>
    <form method="post" action="/encounters/add-monster-from-beastiary" class="inline-form" style="margin-bottom:16px">
        <input type="hidden" name="monster_id" value="<?= (int)$monster['id'] ?>">
        <label>
            В какой бой:
            <?php
                $encRepo = new \App\Repositories\EncounterRepository();
                $encounters = $encRepo->findAllByOwner(\App\Core\Auth::id());
                $active = array_filter($encounters, fn($e) => $e['status'] === 'active');
            ?>
            <?php if (empty($active)): ?>
                <a href="/encounters">Сначала создайте бой</a>
            <?php else: ?>
                <select name="encounter_id" required>
                    <?php foreach ($active as $e): ?>
                        <option value="<?= (int)$e['id'] ?>"><?= htmlspecialchars($e['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit">Добавить в бой</button>
            <?php endif; ?>
        </label>
    </form>
<?php endif; ?>

<h1><?= htmlspecialchars($monster['name']) ?></h1>

<table class="monster-stats">
    <tr><th>Тип</th><td><?= htmlspecialchars($monster['type'] ?? '—') ?></td></tr>
    <tr><th>Размер</th><td><?= htmlspecialchars($monster['size'] ?? '—') ?></td></tr>
    <tr><th>CR</th><td><?= htmlspecialchars((string)$monster['cr']) ?></td></tr>
    <tr><th>AC</th><td><?= htmlspecialchars((string)$monster['ac']) ?></td></tr>
    <tr><th>HP</th><td><?= htmlspecialchars((string)$monster['hp']) ?> (<?= htmlspecialchars($monster['hp_formula'] ?? '') ?>)</td></tr>
    <tr><th>Скорость</th><td><?= htmlspecialchars((string)$monster['speed']) ?> фт</td></tr>
    <tr>
        <th>Характеристики</th>
        <td>
            STR <?= $monster['str_score'] ?> · DEX <?= $monster['dex_score'] ?> · CON <?= $monster['con_score'] ?> ·
            INT <?= $monster['int_score'] ?> · WIS <?= $monster['wis_score'] ?> · CHA <?= $monster['cha_score'] ?>
        </td>
    </tr>
    <tr><th>Чувства</th><td><?= htmlspecialchars($monster['senses'] ?? '—') ?></td></tr>
    <tr><th>Языки</th><td><?= htmlspecialchars($monster['languages'] ?? '—') ?></td></tr>
</table>

<?php if (!empty($slots)): ?>
    <h2>Ячейки заклинаний</h2>
    <table class="monster-stats">
        <tr><th>Уровень</th><th>Всего</th></tr>
        <?php foreach ($slots as $s): ?>
            <tr>
                <td>Уровень <?= (int)$s['level'] ?></td>
                <td><?= (int)$s['slots_max'] ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<h2>Способности и действия</h2>
<?php if (empty($abilities)): ?>
    <p>Способностей нет.</p>
<?php else: ?>
    <?php foreach ($abilities as $a): ?>
        <div class="ability">
            <h3><?= htmlspecialchars($a['name']) ?> <small>(<?= htmlspecialchars($a['ability_type'] ?? '') ?>)</small></h3>
            <p><?= nl2br(htmlspecialchars($a['description'] ?? '')) ?></p>
            <?php if ($a['damage_formula']): ?>
                <p><strong>Урон:</strong> <?= htmlspecialchars($a['damage_formula']) ?></p>
            <?php endif; ?>
            <?php if (!empty($a['spell_slot_level'])): ?>
                <p><strong>Тратит ячейку:</strong> уровень <?= (int)$a['spell_slot_level'] ?></p>
            <?php endif; ?>
            <?php if (!empty($a['recharge_min'])): ?>
                <p><em>Откат: <?= (int)$a['recharge_min'] ?>–<?= (int)$a['recharge_max'] ?></em></p>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
