<?php

declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '1');

spl_autoload_register(function (string $class) {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/../src/';
    if (!str_starts_with($class, $prefix)) return;
    $relative = substr($class, strlen($prefix));
    $file = $baseDir . str_replace('\\', '/', $relative) . '.php';
    if (file_exists($file)) require $file;
});

use App\Core\Database;

$db = Database::getConnection();

$count = (int)$db->query("SELECT COUNT(*) FROM monsters")->fetchColumn();
if ($count > 0) {
    echo "В БД уже есть {$count} монстров. Удали storage/database.sqlite и запусти заново." . PHP_EOL;
    exit;
}

echo "Старт заполнения..." . PHP_EOL;

// 1. Пользователь
$stmt = $db->prepare("INSERT INTO users (login, email, password_hash, role) VALUES (?, ?, ?, 'master')");
$stmt->execute(['master', 'master@example.com', password_hash('123456', PASSWORD_DEFAULT)]);
$userId = (int)$db->lastInsertId();
echo "Создан пользователь master (id={$userId}, пароль: 123456)" . PHP_EOL;

// 2. Состояния
$conditions = [
    ['Отравлен', 'Помеха на броски атаки и проверки характеристик.'],
    ['Оглушён', 'Не может действовать, скорость 0, проваливает спасброски STR и DEX.'],
    ['Сбит с ног', 'Может только ползти или встать. Атаки по нему с преимуществом в ближнем бою.'],
    ['Испуган', 'Помеха на проверки и атаки, пока источник страха в поле зрения.'],
    ['Очарован', 'Не может атаковать источник очарования.'],
    ['Ослеплён', 'Не видит, проваливает проверки, требующие зрения.'],
    ['Схвачен', 'Скорость 0, пока не освободится.'],
    ['Парализован', 'Не может действовать, атаки по нему с преимуществом.'],
];
$stmt = $db->prepare("INSERT INTO conditions (name, description) VALUES (?, ?)");
foreach ($conditions as $c) $stmt->execute($c);
echo "Добавлено состояний: " . count($conditions) . PHP_EOL;

// 3. Монстры
// Формат способности:
// [название, описание, тип, recharge_min, recharge_max, damage_formula, spell_slot_level, attack_bonus]
$monsters = [
    [
        'name' => 'Гоблин', 'type' => 'Гуманоид', 'size' => 'Small', 'cr' => 0.25,
        'ac' => 15, 'hp' => 7, 'hp_formula' => '2d6', 'speed' => 30,
        'str' => 8, 'dex' => 14, 'con' => 10, 'int' => 10, 'wis' => 8, 'cha' => 8,
        'senses' => 'Тёмное зрение 60 фт, пассивное восприятие 9', 'languages' => 'Общий, Гоблинский',
        'abilities' => [
            ['Ловкий побег', 'Может бонусным действием совершить действие Отход или Засада.', 'bonus_action', null, null, null, null, null],
            ['Скимитар', 'Рукопашная атака.', 'action', null, null, '1d6+2', null, 4],
            ['Короткий лук', 'Дальнобойная атака.', 'action', null, null, '1d6+2', null, 4],
        ],
        'spell_slots' => [],
    ],
    [
        'name' => 'Орк', 'type' => 'Гуманоид', 'size' => 'Medium', 'cr' => 0.5,
        'ac' => 13, 'hp' => 15, 'hp_formula' => '2d8+4', 'speed' => 30,
        'str' => 16, 'dex' => 12, 'con' => 16, 'int' => 7, 'wis' => 11, 'cha' => 10,
        'senses' => 'Тёмное зрение 60 фт, пассивное восприятие 10', 'languages' => 'Общий, Орочий',
        'abilities' => [
            ['Агрессивный', 'Бонусным действием может переместиться к врагу.', 'bonus_action', null, null, null, null, null],
            ['Секира', 'Рукопашная атака.', 'action', null, null, '1d12+3', null, 5],
        ],
        'spell_slots' => [],
    ],
    [
        'name' => 'Скелет', 'type' => 'Нежить', 'size' => 'Medium', 'cr' => 0.25,
        'ac' => 13, 'hp' => 13, 'hp_formula' => '2d8+4', 'speed' => 30,
        'str' => 10, 'dex' => 14, 'con' => 15, 'int' => 6, 'wis' => 8, 'cha' => 5,
        'senses' => 'Тёмное зрение 60 фт, пассивное восприятие 9', 'languages' => 'Понимает языки, но не говорит',
        'abilities' => [
            ['Короткий меч', 'Рукопашная атака.', 'action', null, null, '1d6+2', null, 4],
        ],
        'spell_slots' => [],
    ],
    [
        'name' => 'Зомби', 'type' => 'Нежить', 'size' => 'Medium', 'cr' => 0.25,
        'ac' => 8, 'hp' => 22, 'hp_formula' => '3d8+9', 'speed' => 20,
        'str' => 13, 'dex' => 6, 'con' => 16, 'int' => 3, 'wis' => 6, 'cha' => 5,
        'senses' => 'Тёмное зрение 60 фт, пассивное восприятие 8', 'languages' => 'Понимает языки, но не говорит',
        'abilities' => [
            ['Удар', 'Рукопашная атака.', 'action', null, null, '1d6+1', null, 3],
            ['Стойкость нежити', 'Если урон должен опустить HP до 0, спасбросок CON DC 5 + урон.', 'passive', null, null, null, null, null],
        ],
        'spell_slots' => [],
    ],
    [
        'name' => 'Волк', 'type' => 'Зверь', 'size' => 'Medium', 'cr' => 0.25,
        'ac' => 13, 'hp' => 11, 'hp_formula' => '2d8+2', 'speed' => 40,
        'str' => 12, 'dex' => 15, 'con' => 12, 'int' => 3, 'wis' => 12, 'cha' => 6,
        'senses' => 'Пассивное восприятие 13', 'languages' => '—',
        'abilities' => [
            ['Укус', 'Рукопашная атака. При попадании цель спасбросок STR DC 11 или сбита с ног.', 'action', null, null, '2d4+2', null, 4],
            ['Тактика стаи', 'Преимущество на атаку, если рядом союзник.', 'passive', null, null, null, null, null],
        ],
        'spell_slots' => [],
    ],
    [
        'name' => 'Огр', 'type' => 'Великан', 'size' => 'Large', 'cr' => 2,
        'ac' => 11, 'hp' => 59, 'hp_formula' => '7d10+21', 'speed' => 40,
        'str' => 19, 'dex' => 8, 'con' => 16, 'int' => 5, 'wis' => 7, 'cha' => 7,
        'senses' => 'Тёмное зрение 60 фт, пассивное восприятие 8', 'languages' => 'Общий, Великаний',
        'abilities' => [
            ['Дубина', 'Рукопашная атака.', 'action', null, null, '2d8+4', null, 6],
        ],
        'spell_slots' => [],
    ],
    [
        'name' => 'Тролль', 'type' => 'Великан', 'size' => 'Large', 'cr' => 5,
        'ac' => 15, 'hp' => 84, 'hp_formula' => '8d10+40', 'speed' => 30,
        'str' => 18, 'dex' => 13, 'con' => 20, 'int' => 7, 'wis' => 9, 'cha' => 7,
        'senses' => 'Тёмное зрение 60 фт, пассивное восприятие 12', 'languages' => 'Великаний',
        'abilities' => [
            ['Мультиатака', 'Совершает три атаки: укус и два удара когтями.', 'action', null, null, null, null, null],
            ['Коготь', 'Рукопашная атака.', 'action', null, null, '2d6+4', null, 7],
            ['Регенерация', 'Восстанавливает 10 HP в начале своего хода, если не получал урон огнём или кислотой.', 'passive', null, null, null, null, null],
        ],
        'spell_slots' => [],
    ],
    [
        'name' => 'Молодой красный дракон', 'type' => 'Дракон', 'size' => 'Large', 'cr' => 10,
        'ac' => 18, 'hp' => 178, 'hp_formula' => '17d10+85', 'speed' => 40,
        'str' => 23, 'dex' => 10, 'con' => 21, 'int' => 14, 'wis' => 11, 'cha' => 19,
        'senses' => 'Слепое зрение 30 фт, тёмное зрение 120 фт, пассивное восприятие 18', 'languages' => 'Общий, Драконий',
        'abilities' => [
            ['Мультиатака', 'Совершает три атаки: укус и два удара когтями.', 'action', null, null, null, null, null],
            ['Укус', 'Рукопашная атака.', 'action', null, null, '2d10+6', null, 10],
            ['Коготь', 'Рукопашная атака.', 'action', null, null, '2d6+6', null, 10],
            ['Огненное дыхание', 'Конус 30 фт, спасбросок DEX DC 17, половина при успехе.', 'action', 5, 6, '16d6', null, null],
            ['Иммунитет к огню', 'Не получает урон огнём.', 'passive', null, null, null, null, null],
        ],
        'spell_slots' => [],
    ],
    [
        'name' => 'Кобольд', 'type' => 'Гуманоид', 'size' => 'Small', 'cr' => 0.125,
        'ac' => 12, 'hp' => 5, 'hp_formula' => '2d6-2', 'speed' => 30,
        'str' => 7, 'dex' => 15, 'con' => 9, 'int' => 8, 'wis' => 7, 'cha' => 8,
        'senses' => 'Тёмное зрение 60 фт, пассивное восприятие 8', 'languages' => 'Общий, Драконий',
        'abilities' => [
            ['Кинжал', 'Рукопашная атака.', 'action', null, null, '1d4+2', null, 4],
            ['Чувствительность к солнцу', 'Помеха на атаки и восприятие при прямом солнечном свете.', 'passive', null, null, null, null, null],
        ],
        'spell_slots' => [],
    ],
    [
        'name' => 'Бандит', 'type' => 'Гуманоид', 'size' => 'Medium', 'cr' => 0.125,
        'ac' => 12, 'hp' => 11, 'hp_formula' => '2d8+2', 'speed' => 30,
        'str' => 10, 'dex' => 12, 'con' => 12, 'int' => 10, 'wis' => 10, 'cha' => 10,
        'senses' => 'Пассивное восприятие 10', 'languages' => 'Общий',
        'abilities' => [
            ['Скимитар', 'Рукопашная атака.', 'action', null, null, '1d6+1', null, 3],
            ['Арбалет', 'Дальнобойная атака.', 'action', null, null, '1d8+1', null, 3],
        ],
        'spell_slots' => [],
    ],
    [
        'name' => 'Крыса-гигант', 'type' => 'Зверь', 'size' => 'Small', 'cr' => 0.125,
        'ac' => 12, 'hp' => 7, 'hp_formula' => '2d6', 'speed' => 30,
        'str' => 7, 'dex' => 15, 'con' => 11, 'int' => 2, 'wis' => 10, 'cha' => 4,
        'senses' => 'Тёмное зрение 60 фт, пассивное восприятие 10', 'languages' => '—',
        'abilities' => [
            ['Укус', 'Рукопашная атака.', 'action', null, null, '1d4+2', null, 4],
        ],
        'spell_slots' => [],
    ],
    [
        'name' => 'Призрак', 'type' => 'Нежить', 'size' => 'Medium', 'cr' => 4,
        'ac' => 11, 'hp' => 45, 'hp_formula' => '10d8', 'speed' => 0,
        'str' => 7, 'dex' => 13, 'con' => 10, 'int' => 10, 'wis' => 12, 'cha' => 17,
        'senses' => 'Тёмное зрение 60 фт, пассивное восприятие 11', 'languages' => 'Все известные при жизни',
        'abilities' => [
            ['Иссушающее прикосновение', 'Рукопашная атака некротическим уроном.', 'action', null, null, '4d6+2', null, 4],
            ['Эфемерность', 'Может проходить сквозь существ и объекты.', 'passive', null, null, null, null, null],
        ],
        'spell_slots' => [],
    ],
    // Маг-противник с ячейками и заклинаниями
    [
        'name' => 'Тёмный маг', 'type' => 'Гуманоид', 'size' => 'Medium', 'cr' => 4,
        'ac' => 12, 'hp' => 40, 'hp_formula' => '9d8', 'speed' => 30,
        'str' => 9, 'dex' => 14, 'con' => 11, 'int' => 17, 'wis' => 12, 'cha' => 11,
        'senses' => 'Пассивное восприятие 11', 'languages' => 'Общий, Инфернальный',
        'abilities' => [
            ['Посох', 'Рукопашная атака.', 'action', null, null, '1d6', null, 3],
            ['Волшебная стрела', 'Три дротика магической силы. Тратит ячейку 1-го уровня.', 'action', null, null, '3d4+3', 1, null],
            ['Огненный шар', 'Взрыв огня радиусом 20 фт. Тратит ячейку 3-го уровня.', 'action', null, null, '8d6', 3, null],
            ['Щит', 'Реакция: +5 к AC до начала следующего хода. Тратит ячейку 1-го уровня.', 'reaction', null, null, null, 1, null],
        ],
        'spell_slots' => [1 => 3, 2 => 2, 3 => 1],
    ],
];

$stmtMonster = $db->prepare("
    INSERT INTO monsters (owner_id, name, type, size, cr, ac, hp, hp_formula, speed,
        str_score, dex_score, con_score, int_score, wis_score, cha_score,
        senses, languages, is_custom)
    VALUES (NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0)
");
$stmtAbility = $db->prepare("
    INSERT INTO abilities
        (monster_id, name, description, ability_type, recharge_min, recharge_max,
         damage_formula, spell_slot_level, attack_bonus)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
");
$stmtSlot = $db->prepare("INSERT INTO monster_spell_slots (monster_id, level, slots_max) VALUES (?, ?, ?)");

$monsterCount = 0;
$abilityCount = 0;
foreach ($monsters as $m) {
    $stmtMonster->execute([
        $m['name'], $m['type'], $m['size'], $m['cr'], $m['ac'], $m['hp'], $m['hp_formula'], $m['speed'],
        $m['str'], $m['dex'], $m['con'], $m['int'], $m['wis'], $m['cha'],
        $m['senses'], $m['languages'],
    ]);
    $monsterId = (int)$db->lastInsertId();
    $monsterCount++;

    foreach ($m['abilities'] as $a) {
        // [name, desc, type, rech_min, rech_max, damage, slot_level, attack_bonus]
        $stmtAbility->execute([
            $monsterId, $a[0], $a[1], $a[2], $a[3], $a[4], $a[5], $a[6], $a[7],
        ]);
        $abilityCount++;
    }

    foreach ($m['spell_slots'] as $level => $max) {
        $stmtSlot->execute([$monsterId, (int)$level, (int)$max]);
    }
}

echo "Добавлено монстров: {$monsterCount}" . PHP_EOL;
echo "Добавлено способностей: {$abilityCount}" . PHP_EOL;
echo "Готово!" . PHP_EOL;