<?php

declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '1');

// Автозагрузка (та же, что в public/index.php)
spl_autoload_register(function (string $class) {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/../src/';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = $baseDir . str_replace('\\', '/', $relative) . '.php';
    if (file_exists($file)) {
        require $file;
    }
});

use App\Core\Database;

echo "Старт инициализации..." . PHP_EOL;

$db = Database::getConnection();
echo "БД подключена." . PHP_EOL;

$tables = $db->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'")->fetchAll();

if (count($tables) > 0) {
    echo "В БД уже есть таблицы: " . implode(', ', array_column($tables, 'name')) . PHP_EOL;
    echo "Если хочешь пересоздать — удали файл storage/database.sqlite" . PHP_EOL;
    exit;
}

$schema = file_get_contents(__DIR__ . '/schema.sql');
if ($schema === false) {
    die("Не удалось прочитать schema.sql" . PHP_EOL);
}

$db->exec($schema);

echo "Схема БД успешно создана." . PHP_EOL;
$tables = $db->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'")->fetchAll();
echo "Таблицы: " . implode(', ', array_column($tables, 'name')) . PHP_EOL;