<?php

namespace App\Repositories;

use App\Core\Database;
use PDO;

class SpellSlotRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function findByEncounter(int $encounterId): array
    {
        $stmt = $this->db->prepare("
            SELECT ss.*
            FROM spell_slots ss
            JOIN combatants c ON c.id = ss.combatant_id
            WHERE c.encounter_id = ?
            ORDER BY ss.combatant_id, ss.level
        ");
        $stmt->execute([$encounterId]);
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM spell_slots WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function findAvailable(int $combatantId, int $level): ?array
    {
        $stmt = $this->db->prepare("
            SELECT * FROM spell_slots
            WHERE combatant_id = ? AND level = ? AND slots_used < slots_max
            ORDER BY id LIMIT 1
        ");
        $stmt->execute([$combatantId, $level]);
        return $stmt->fetch() ?: null;
    }

    public function useSlot(int $id): void
    {
        $stmt = $this->db->prepare("
            UPDATE spell_slots
            SET slots_used = MIN(slots_max, slots_used + 1)
            WHERE id = ?
        ");
        $stmt->execute([$id]);
    }

    public function restoreSlot(int $id): void
    {
        $stmt = $this->db->prepare("
            UPDATE spell_slots
            SET slots_used = MAX(0, slots_used - 1)
            WHERE id = ?
        ");
        $stmt->execute([$id]);
    }

    public function createForCombatant(int $combatantId, array $slots): void
    {
        $stmt = $this->db->prepare("
            INSERT INTO spell_slots (combatant_id, level, slots_max, slots_used)
            VALUES (?, ?, ?, 0)
        ");
        foreach ($slots as $level => $max) {
            if ($max > 0) {
                $stmt->execute([$combatantId, (int)$level, (int)$max]);
            }
        }
    }
}