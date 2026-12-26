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

use App\Core\Router;
use App\Controllers\MonsterController;
use App\Controllers\DiceController;
use App\Controllers\AuthController;
use App\Core\Auth;
use App\Controllers\EncounterController;

$router = new Router();

$router->get('/', function () {
    $user = \App\Core\Auth::user();
    $name = $user ? htmlspecialchars($user['login']) : 'гость';
    echo "<h1>DnD Combat Manager</h1>";
    echo "<p>Привет, {$name}!</p>";
    echo "<ul>";
    echo "<li><a href='/monsters'>Бестиарий</a></li>";
    echo "<li><a href='/dice'>Кубы</a></li>";
    echo "</ul>";
});

$router->get('/monsters', [MonsterController::class, 'index']);
$router->get('/monsters/show', [MonsterController::class, 'show']);
$router->get('/dice', [DiceController::class, 'index']);
$router->post('/dice/roll', [DiceController::class, 'roll']);
$router->get('/encounters', [EncounterController::class, 'index']);
$router->post('/encounters/create', [EncounterController::class, 'create']);
$router->get('/encounters/show', [EncounterController::class, 'show']);
$router->post('/encounters/add-monster', [EncounterController::class, 'addMonster']);
$router->post('/encounters/add-player', [EncounterController::class, 'addPlayer']);
$router->post('/encounters/roll-initiative', [EncounterController::class, 'rollInitiative']);
$router->post('/encounters/delete-combatant', [EncounterController::class, 'deleteCombatant']);
$router->post('/encounters/finish', [EncounterController::class, 'finish']);
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login']);
$router->get('/register', [AuthController::class, 'showRegister']);
$router->post('/register', [AuthController::class, 'register']);
$router->get('/logout', [AuthController::class, 'logout']);
$router->post('/encounters/next-turn', [EncounterController::class, 'nextTurn']);
$router->post('/encounters/damage', [EncounterController::class, 'damage']);
$router->post('/encounters/heal', [EncounterController::class, 'heal']);
$router->post('/encounters/add-condition', [EncounterController::class, 'addCondition']);
$router->post('/encounters/remove-condition', [EncounterController::class, 'removeCondition']);
$router->post('/encounters/use-ability', [EncounterController::class, 'useAbility']);
$router->post('/encounters/use-spell-slot', [EncounterController::class, 'useSpellSlot']);
$router->post('/encounters/restore-spell-slot', [EncounterController::class, 'restoreSpellSlot']);
$router->post('/encounters/add-spell-slots', [EncounterController::class, 'addSpellSlots']);
$router->post('/encounters/roll-for-combatant', [EncounterController::class, 'rollForCombatant']);
$router->get('/monsters/create', [MonsterController::class, 'createForm']);
$router->post('/monsters/create', [MonsterController::class, 'create']);
$router->get('/monsters/edit', [MonsterController::class, 'editForm']);
$router->post('/monsters/edit', [MonsterController::class, 'edit']);
$router->post('/monsters/delete', [MonsterController::class, 'delete']);
$router->post('/encounters/add-monster-from-beastiary', [EncounterController::class, 'addMonsterFromBeastiary']);
Auth::start();

$router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);