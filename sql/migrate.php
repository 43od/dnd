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

// Проверяем, применена ли уже миграция
$cols = $db->query("PRAGMA table_info(abilities)")->fetchAll();
$hasDamage = false;
foreach ($cols as $c) {
    if ($c['name'] === 'damage_formula') { $hasDamage = true; break; }
}

if ($hasDamage) {
    echo "Миграция уже применена" . PHP_EOL;
    exit;
}

$sql = file_get_contents(__DIR__ . '/migration_abilities.sql');
$db->exec($sql);

echo "Миграция применена" . PHP_EOL;