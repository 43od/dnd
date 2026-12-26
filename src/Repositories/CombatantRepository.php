<?php

namespace App\Repositories;

use App\Core\Database;
use PDO;

class CombatantRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function findByEncounter(int $encounterId): array
    {
        $stmt = $this->db->prepare("
            SELECT c.*, m.dex_score, m.type, m.size, m.cr
            FROM combatants c
            LEFT JOIN monsters m ON m.id = c.monster_id
            WHERE c.encounter_id = ?
            ORDER BY c.position ASC, c.id ASC
        ");
        $stmt->execute([$encounterId]);
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM combatants WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function addMonster(int $encounterId, array $monster, string $name): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO combatants
                (encounter_id, monster_id, name, is_player, current_hp, max_hp, temp_hp, ac, is_alive)
            VALUES (?, ?, ?, 0, ?, ?, 0, ?, 1)
        ");
        $stmt->execute([$encounterId, $monster['id'], $name, $monster['hp'], $monster['hp'], $monster['ac']]);
        $combatantId = (int)$this->db->lastInsertId();

        // Копируем ячейки заклинаний монстра
        $slots = $this->db->prepare("SELECT level, slots_max FROM monster_spell_slots WHERE monster_id = ?");
        $slots->execute([(int)$monster['id']]);
        $insertSlot = $this->db->prepare("
            INSERT INTO spell_slots (combatant_id, level, slots_max, slots_used)
            VALUES (?, ?, ?, 0)
        ");
        foreach ($slots->fetchAll() as $s) {
            $insertSlot->execute([$combatantId, (int)$s['level'], (int)$s['slots_max']]);
        }

        return $combatantId;
    }

    public function addPlayer(int $encounterId, string $name, int $maxHp, int $ac): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO combatants
                (encounter_id, monster_id, name, is_player, current_hp, max_hp, temp_hp, ac, is_alive)
            VALUES (?, NULL, ?, 1, ?, ?, 0, ?, 1)
        ");
        $stmt->execute([$encounterId, $name, $maxHp, $maxHp, $ac]);
        return (int)$this->db->lastInsertId();
    }

    public function updateInitiative(int $combatantId, int $initiative): void
    {
        $stmt = $this->db->prepare("UPDATE combatants SET initiative = ? WHERE id = ?");
        $stmt->execute([$initiative, $combatantId]);
    }

    public function updatePositions(array $orderedIds): void
    {
        $stmt = $this->db->prepare("UPDATE combatants SET position = ? WHERE id = ?");
        foreach ($orderedIds as $index => $id) {
            $stmt->execute([$index, $id]);
        }
    }

    public function updateHp(int $combatantId, int $newHp): void
    {
        $alive = $newHp > 0 ? 1 : 0;
        $stmt = $this->db->prepare("UPDATE combatants SET current_hp = ?, is_alive = ? WHERE id = ?");
        $stmt->execute([$newHp, $alive, $combatantId]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare("DELETE FROM combatants WHERE id = ?");
        $stmt->execute([$id]);
    }

    public function addCondition(int $combatantId, int $conditionId, ?int $roundsLeft): void
    {
        $stmt = $this->db->prepare("
            INSERT INTO combatant_conditions (combatant_id, condition_id, rounds_left)
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$combatantId, $conditionId, $roundsLeft]);
    }

    public function removeCondition(int $combatantConditionId): void
    {
        $stmt = $this->db->prepare("DELETE FROM combatant_conditions WHERE id = ?");
        $stmt->execute([$combatantConditionId]);
    }

    public function allConditions(): array
    {
        return $this->db->query("SELECT * FROM conditions ORDER BY name")->fetchAll();
    }

    public function getConditionsForEncounter(int $encounterId): array
    {
        $stmt = $this->db->prepare("
            SELECT cc.id, cc.combatant_id, cc.rounds_left, c.name
            FROM combatant_conditions cc
            JOIN conditions c ON c.id = cc.condition_id
            JOIN combatants co ON co.id = cc.combatant_id
            WHERE co.encounter_id = ?
            ORDER BY cc.id
        ");
        $stmt->execute([$encounterId]);
        return $stmt->fetchAll();
    }

    public function decrementConditionDurations(int $encounterId): void
    {
        $stmt = $this->db->prepare("
            UPDATE combatant_conditions
            SET rounds_left = rounds_left - 1
            WHERE combatant_id IN (
                SELECT id FROM combatants WHERE encounter_id = ?
            ) AND rounds_left IS NOT NULL
        ");
        $stmt->execute([$encounterId]);

        $stmt = $this->db->prepare("
            DELETE FROM combatant_conditions
            WHERE rounds_left IS NOT NULL AND rounds_left <= 0
        ");
        $stmt->execute();
    }
}