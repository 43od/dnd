<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Repositories\CombatantAbilityRepository;
use App\Repositories\CombatantRepository;
use App\Repositories\DiceRollRepository;
use App\Repositories\EncounterRepository;
use App\Repositories\MonsterRepository;
use App\Repositories\SpellSlotRepository;
use App\Services\DiceService;
use App\Services\InitiativeService;

class EncounterController extends Controller
{
    private EncounterRepository $encounters;
    private CombatantRepository $combatants;
    private MonsterRepository $monsters;
    private CombatantAbilityRepository $abilities;
    private SpellSlotRepository $slots;
    private InitiativeService $initiative;

    public function __construct()
    {
        Auth::requireLogin();
        $this->encounters = new EncounterRepository();
        $this->combatants = new CombatantRepository();
        $this->monsters   = new MonsterRepository();
        $this->abilities  = new CombatantAbilityRepository();
        $this->slots      = new SpellSlotRepository();
        $this->initiative = new InitiativeService();
    }

    public function index(): void
    {
        $list = $this->encounters->findAllByOwner(Auth::id());
        $this->render('encounters/index', [
            'encounters' => $list,
            'title'      => 'Мои бои',
        ]);
    }

    public function create(): void
    {
        $name = trim($_POST['name'] ?? '');
        if ($name === '') $name = 'Бой без названия';
        $id = $this->encounters->create(Auth::id(), $name);
        $this->redirect('/encounters/show?id=' . $id);
    }

    public function show(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        $encounter = $this->encounters->findById($id);

        if ($encounter === null || (int)$encounter['owner_id'] !== Auth::id()) {
            http_response_code(404);
            echo "Бой не найден";
            return;
        }

        $combatants       = $this->combatants->findByEncounter($id);
        $monsters         = $this->monsters->findAll();
        $conditions       = $this->combatants->allConditions();
        $activeConditions = $this->combatants->getConditionsForEncounter($id);
        $log              = $this->encounters->getLog($id);
        $abilities        = $this->abilities->findByEncounter($id);
        $slots            = $this->slots->findByEncounter($id);

        $this->render('encounters/show', [
            'encounter'        => $encounter,
            'combatants'       => $combatants,
            'monsters'         => $monsters,
            'conditions'       => $conditions,
            'activeConditions' => $activeConditions,
            'log'              => $log,
            'abilities'        => $abilities,
            'slots'            => $slots,
            'title'            => $encounter['name'],
        ]);
    }

    public function addMonster(): void
    {
        $encounterId = (int)($_POST['encounter_id'] ?? 0);
        $monsterId   = (int)($_POST['monster_id'] ?? 0);
        $name        = trim($_POST['name'] ?? '');

        $encounter = $this->encounters->findById($encounterId);
        if ($encounter === null || (int)$encounter['owner_id'] !== Auth::id()) {
            http_response_code(403); exit;
        }

        $monster = $this->monsters->findById($monsterId);
        if ($monster === null) { http_response_code(404); exit; }

        if ($name === '') $name = $monster['name'];

        $combatantId = $this->combatants->addMonster($encounterId, $monster, $name);
        $this->abilities->seedForCombatant($combatantId, (int)$monster['id']);

        $this->redirect('/encounters/show?id=' . $encounterId);
    }

    public function addMonsterFromBeastiary(): void
    {
        $encounterId = (int)($_POST['encounter_id'] ?? 0);
        $monsterId   = (int)($_POST['monster_id'] ?? 0);

        $encounter = $this->encounters->findById($encounterId);
        if ($encounter === null || (int)$encounter['owner_id'] !== Auth::id()) {
            http_response_code(403); exit;
        }

        $monster = $this->monsters->findById($monsterId);
        if ($monster === null) { http_response_code(404); exit; }

        $combatantId = $this->combatants->addMonster($encounterId, $monster, $monster['name']);
        $this->abilities->seedForCombatant($combatantId, (int)$monster['id']);

        $this->redirect('/encounters/show?id=' . $encounterId);
    }

    public function addPlayer(): void
    {
        $encounterId = (int)($_POST['encounter_id'] ?? 0);
        $name        = trim($_POST['name'] ?? '');
        $maxHp       = (int)($_POST['max_hp'] ?? 0);
        $ac          = (int)($_POST['ac'] ?? 10);

        $encounter = $this->encounters->findById($encounterId);
        if ($encounter === null || (int)$encounter['owner_id'] !== Auth::id()) {
            http_response_code(403); exit;
        }
        if ($name === '' || $maxHp <= 0) {
            $this->redirect('/encounters/show?id=' . $encounterId);
        }

        $this->combatants->addPlayer($encounterId, $name, $maxHp, $ac);
        $this->redirect('/encounters/show?id=' . $encounterId);
    }

    public function rollInitiative(): void
    {
        $encounterId = (int)($_POST['encounter_id'] ?? 0);
        $encounter = $this->encounters->findById($encounterId);
        if ($encounter === null || (int)$encounter['owner_id'] !== Auth::id()) {
            http_response_code(403); exit;
        }

        $combatants = $this->combatants->findByEncounter($encounterId);
        if (empty($combatants)) {
            $this->redirect('/encounters/show?id=' . $encounterId);
        }

        $rolled = $this->initiative->rollForAll($combatants);

        $orderedIds = [];
        foreach ($rolled as $r) {
            $this->combatants->updateInitiative($r['id'], $r['total']);
            $orderedIds[] = $r['id'];
        }
        $this->combatants->updatePositions($orderedIds);

        $this->encounters->updateTurn($encounterId, 1, 0);

        $this->redirect('/encounters/show?id=' . $encounterId);
    }

    public function deleteCombatant(): void
    {
        $encounterId = (int)($_POST['encounter_id'] ?? 0);
        $combatantId = (int)($_POST['combatant_id'] ?? 0);

        $encounter = $this->encounters->findById($encounterId);
        if ($encounter === null || (int)$encounter['owner_id'] !== Auth::id()) {
            http_response_code(403); exit;
        }

        $this->combatants->delete($combatantId);
        $this->redirect('/encounters/show?id=' . $encounterId);
    }

    public function finish(): void
    {
        $encounterId = (int)($_POST['encounter_id'] ?? 0);
        $encounter = $this->encounters->findById($encounterId);
        if ($encounter === null || (int)$encounter['owner_id'] !== Auth::id()) {
            http_response_code(403); exit;
        }

        $this->encounters->finish($encounterId);
        $this->redirect('/encounters');
    }

    public function nextTurn(): void
    {
        $encounterId = (int)($_POST['encounter_id'] ?? 0);
        $encounter = $this->encounters->findById($encounterId);
        if ($encounter === null || (int)$encounter['owner_id'] !== Auth::id()) {
            http_response_code(403); exit;
        }

        $combatants = $this->combatants->findByEncounter($encounterId);
        if (empty($combatants)) {
            $this->redirect('/encounters/show?id=' . $encounterId);
        }

        $turnIndex = (int)$encounter['turn_index'];
        $round = (int)$encounter['round'];

        $turnIndex++;
        if ($turnIndex >= count($combatants)) {
            $turnIndex = 0;
            $round++;
            $this->combatants->decrementConditionDurations($encounterId);
            $this->abilities->decrementCooldowns($encounterId);
        }

        $this->encounters->updateTurn($encounterId, $round, $turnIndex);

        $current = $combatants[$turnIndex];
        $this->encounters->logEvent(
            $encounterId, $round, null, null, 'turn',
            "Раунд {$round}: ход — {$current['name']}"
        );

        $this->redirect('/encounters/show?id=' . $encounterId);
    }

    public function damage(): void
    {
        $encounterId = (int)($_POST['encounter_id'] ?? 0);
        $combatantId = (int)($_POST['combatant_id'] ?? 0);
        $amount = (int)($_POST['amount'] ?? 0);

        $encounter = $this->encounters->findById($encounterId);
        if ($encounter === null || (int)$encounter['owner_id'] !== Auth::id()) {
            http_response_code(403); exit;
        }
        if ($amount <= 0) { $this->redirect('/encounters/show?id=' . $encounterId); }

        $combatant = $this->combatants->findById($combatantId);
        if ($combatant === null) { http_response_code(404); exit; }

        $newHp = max(0, (int)$combatant['current_hp'] - $amount);
        $this->combatants->updateHp($combatantId, $newHp);

        $this->encounters->logEvent(
            $encounterId, (int)$encounter['round'], null, $combatantId, 'damage',
            "{$combatant['name']} получил {$amount} урона (HP: {$newHp})"
        );

        $this->redirect('/encounters/show?id=' . $encounterId);
    }

    public function heal(): void
    {
        $encounterId = (int)($_POST['encounter_id'] ?? 0);
        $combatantId = (int)($_POST['combatant_id'] ?? 0);
        $amount = (int)($_POST['amount'] ?? 0);

        $encounter = $this->encounters->findById($encounterId);
        if ($encounter === null || (int)$encounter['owner_id'] !== Auth::id()) {
            http_response_code(403); exit;
        }
        if ($amount <= 0) { $this->redirect('/encounters/show?id=' . $encounterId); }

        $combatant = $this->combatants->findById($combatantId);
        if ($combatant === null) { http_response_code(404); exit; }

        $newHp = min((int)$combatant['max_hp'], (int)$combatant['current_hp'] + $amount);
        $this->combatants->updateHp($combatantId, $newHp);

        $this->encounters->logEvent(
            $encounterId, (int)$encounter['round'], null, $combatantId, 'heal',
            "{$combatant['name']} вылечен на {$amount} (HP: {$newHp})"
        );

        $this->redirect('/encounters/show?id=' . $encounterId);
    }

    public function addCondition(): void
    {
        $encounterId = (int)($_POST['encounter_id'] ?? 0);
        $combatantId = (int)($_POST['combatant_id'] ?? 0);
        $conditionId = (int)($_POST['condition_id'] ?? 0);
        $rounds = $_POST['rounds'] ?? '';

        $encounter = $this->encounters->findById($encounterId);
        if ($encounter === null || (int)$encounter['owner_id'] !== Auth::id()) {
            http_response_code(403); exit;
        }

        $roundsLeft = $rounds === '' ? null : (int)$rounds;
        $this->combatants->addCondition($combatantId, $conditionId, $roundsLeft);
        $this->redirect('/encounters/show?id=' . $encounterId);
    }

    public function removeCondition(): void
    {
        $encounterId = (int)($_POST['encounter_id'] ?? 0);
        $conditionRowId = (int)($_POST['condition_row_id'] ?? 0);

        $encounter = $this->encounters->findById($encounterId);
        if ($encounter === null || (int)$encounter['owner_id'] !== Auth::id()) {
            http_response_code(403); exit;
        }

        $this->combatants->removeCondition($conditionRowId);
        $this->redirect('/encounters/show?id=' . $encounterId);
    }

    public function useAbility(): void
    {
        $encounterId = (int)($_POST['encounter_id'] ?? 0);
        $combatantAbilityId = (int)($_POST['combatant_ability_id'] ?? 0);

        $encounter = $this->encounters->findById($encounterId);
        if ($encounter === null || (int)$encounter['owner_id'] !== Auth::id()) {
            http_response_code(403);
            exit;
        }

        $ability = $this->abilities->findById($combatantAbilityId);
        if ($ability === null) {
            http_response_code(404);
            exit;
        }

        if ((int)$ability['cooldown_left'] > 0) {
            $this->redirect('/encounters/show?id=' . $encounterId);
        }

        $combatant = $this->combatants->findById((int)$ability['combatant_id']);
        if ($combatant === null) {
            http_response_code(404);
            exit;
        }

        $messages = ["{$combatant['name']} применяет «{$ability['name']}»"];

        // Ячейка заклинания
        if (!empty($ability['spell_slot_level']) && (int)$ability['spell_slot_level'] > 0) {
            $level = (int)$ability['spell_slot_level'];
            $slot = $this->slots->findAvailable((int)$combatant['id'], $level);

            if ($slot === null) {
                $this->encounters->logEvent(
                    $encounterId, (int)$encounter['round'], (int)$combatant['id'], null, 'custom',
                    "{$combatant['name']}: нет ячеек уровня {$level} для «{$ability['name']}»"
                );
                $this->redirect('/encounters/show?id=' . $encounterId);
                return;
            }

            $this->slots->useSlot((int)$slot['id']);
            $messages[] = "потрачена ячейка ур.{$level}";
        }

        // Бросок атаки (d20 + бонус атаки)
        if (!empty($ability['attack_bonus']) || $ability['attack_bonus'] === 0) {
            $attackRoll = random_int(1, 20);
            $attackTotal = $attackRoll + (int)$ability['attack_bonus'];
            $messages[] = "атака d20+{$ability['attack_bonus']} = {$attackTotal} (d20={$attackRoll})";
        } elseif ($ability['ability_type'] === 'action' && !empty($ability['damage_formula'])) {
            $attackRoll = random_int(1, 20);
            $messages[] = "атака d20 = {$attackRoll}";
        }

        // Бросок урона
        if (!empty($ability['damage_formula'])) {
            $dmg = $this->rollDamageFormula($ability['damage_formula']);
            $rollsStr = !empty($dmg['rolls']) ? ' [' . implode(',', $dmg['rolls']) . ']' : '';
            $messages[] = "урон {$ability['damage_formula']} = {$dmg['total']}{$rollsStr}";
        }

        // Откат
        if (!empty($ability['recharge_min'])) {
            $roll = random_int(1, 6);
            $recharged = $roll >= (int)$ability['recharge_min'];
            $cooldown = $recharged ? 0 : 1;
            $this->abilities->setCooldown($combatantAbilityId, $cooldown);
            $messages[] = "d6={$roll}, " . ($recharged ? 'восстановится сразу' : 'откат 1 раунд');
        }

        $this->encounters->logEvent(
            $encounterId, (int)$encounter['round'], (int)$combatant['id'], null,
            'custom', implode('; ', $messages)
        );

        $this->redirect('/encounters/show?id=' . $encounterId);
    }

    private function rollDamageFormula(string $formula): array
    {
        $formula = str_replace(' ', '', $formula);

        if (preg_match('/^(\d+)d(\d+)([+\-]\d+)?$/', $formula, $m)) {
            $count = (int)$m[1];
            $sides = (int)$m[2];
            $mod = isset($m[3]) ? (int)$m[3] : 0;
            $rolls = [];
            for ($i = 0; $i < $count; $i++) $rolls[] = random_int(1, $sides);
            $total = max(0, array_sum($rolls) + $mod);
            return ['total' => $total, 'rolls' => $rolls, 'formula' => $formula];
        }

        if (is_numeric($formula)) {
            return ['total' => (int)$formula, 'rolls' => [], 'formula' => $formula];
        }

        return ['total' => 0, 'rolls' => [], 'formula' => $formula];
    }

    public function useSpellSlot(): void
    {
        $encounterId = (int)($_POST['encounter_id'] ?? 0);
        $slotId = (int)($_POST['slot_id'] ?? 0);

        $encounter = $this->encounters->findById($encounterId);
        if ($encounter === null || (int)$encounter['owner_id'] !== Auth::id()) {
            http_response_code(403); exit;
        }

        $slot = $this->slots->findById($slotId);
        if ($slot === null) { http_response_code(404); exit; }

        $this->slots->useSlot($slotId);
        $this->encounters->logEvent(
            $encounterId, (int)$encounter['round'], null, (int)$slot['combatant_id'], 'custom',
            "Потрачена ячейка заклинаний уровня {$slot['level']}"
        );

        $this->redirect('/encounters/show?id=' . $encounterId);
    }

    public function restoreSpellSlot(): void
    {
        $encounterId = (int)($_POST['encounter_id'] ?? 0);
        $slotId = (int)($_POST['slot_id'] ?? 0);

        $encounter = $this->encounters->findById($encounterId);
        if ($encounter === null || (int)$encounter['owner_id'] !== Auth::id()) {
            http_response_code(403); exit;
        }

        $this->slots->restoreSlot($slotId);
        $this->redirect('/encounters/show?id=' . $encounterId);
    }

    public function addSpellSlots(): void
    {
        $encounterId = (int)($_POST['encounter_id'] ?? 0);
        $combatantId = (int)($_POST['combatant_id'] ?? 0);

        $encounter = $this->encounters->findById($encounterId);
        if ($encounter === null || (int)$encounter['owner_id'] !== Auth::id()) {
            http_response_code(403); exit;
        }

        $input = trim($_POST['slots'] ?? '');
        $slots = [];
        foreach (explode(',', $input) as $pair) {
            [$level, $max] = array_pad(explode(':', $pair), 2, null);
            if ($level !== null && $max !== null && (int)$level > 0 && (int)$max > 0) {
                $slots[(int)$level] = (int)$max;
            }
        }

        if ($slots) {
            $this->slots->createForCombatant($combatantId, $slots);
        }

        $this->redirect('/encounters/show?id=' . $encounterId);
    }

    public function rollForCombatant(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $encounterId = (int)($_POST['encounter_id'] ?? 0);
        $combatantId = (int)($_POST['combatant_id'] ?? 0);
        $count       = (int)($_POST['count'] ?? 1);
        $sides       = (int)($_POST['sides'] ?? 20);
        $modifier    = (int)($_POST['modifier'] ?? 0);
        $reason      = trim($_POST['reason'] ?? '') ?: null;

        $encounter = $this->encounters->findById($encounterId);
        if ($encounter === null || (int)$encounter['owner_id'] !== Auth::id()) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Forbidden']);
            return;
        }

        $dice = new DiceService();
        $diceRepo = new DiceRollRepository();

        try {
            $result = $dice->roll($count, $sides, $modifier);

            $diceRepo->save([
                'encounter_id' => $encounterId,
                'combatant_id' => $combatantId ?: null,
                'user_id'      => Auth::id(),
                'sides'        => $sides,
                'count'        => $count,
                'modifier'     => $modifier,
                'total'        => $result['total'],
                'rolls'        => $result['rolls'],
                'reason'       => $reason,
            ]);

            $this->encounters->logEvent(
                $encounterId, (int)$encounter['round'], $combatantId ?: null, null, 'roll',
                "Бросок {$result['formula']} = {$result['total']}" . ($reason ? " ({$reason})" : '')
            );

            echo json_encode(['ok' => true, 'result' => $result]);
        } catch (\InvalidArgumentException $e) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
        }
    }
}