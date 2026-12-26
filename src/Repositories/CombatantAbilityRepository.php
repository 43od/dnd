<?php

namespace App\Repositories;

use App\Core\Database;
use PDO;

class CombatantAbilityRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function findByEncounter(int $encounterId): array
    {
        $stmt = $this->db->prepare("
            SELECT ca.id AS combatant_ability_id,
                   ca.combatant_id,
                   ca.cooldown_left,
                   ca.uses_left,
                   a.id AS ability_id,
                   a.name,
                   a.description,
                   a.ability_type,
                   a.recharge_min,
                   a.recharge_max,
                   a.is_spell,
                   a.damage_formula,
                   a.spell_slot_level,
                   a.attack_bonus
            FROM combatant_abilities ca
            JOIN abilities a ON a.id = ca.ability_id
            JOIN combatants c ON c.id = ca.combatant_id
            WHERE c.encounter_id = ?
            ORDER BY ca.combatant_id, a.ability_type, a.name
        ");
        $stmt->execute([$encounterId]);
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT ca.*, a.name, a.recharge_min, a.recharge_max, a.is_spell,
                   a.damage_formula, a.spell_slot_level
            FROM combatant_abilities ca
            JOIN abilities a ON a.id = ca.ability_id
            WHERE ca.id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function seedForCombatant(int $combatantId, int $monsterId): void
    {
        $stmt = $this->db->prepare("SELECT id FROM abilities WHERE monster_id = ?");
        $stmt->execute([$monsterId]);
        $abilities = $stmt->fetchAll();

        $insert = $this->db->prepare("
            INSERT INTO combatant_abilities (combatant_id, ability_id, cooldown_left, uses_left)
            VALUES (?, ?, 0, NULL)
        ");
        foreach ($abilities as $a) {
            $insert->execute([$combatantId, (int)$a['id']]);
        }
    }

    public function setCooldown(int $id, int $cooldownLeft): void
    {
        $stmt = $this->db->prepare("UPDATE combatant_abilities SET cooldown_left = ? WHERE id = ?");
        $stmt->execute([$cooldownLeft, $id]);
    }

    public function decrementCooldowns(int $encounterId): void
    {
        $stmt = $this->db->prepare("
            UPDATE combatant_abilities
            SET cooldown_left = cooldown_left - 1
            WHERE cooldown_left > 0 AND combatant_id IN (
                SELECT id FROM combatants WHERE encounter_id = ?
            )
        ");
        $stmt->execute([$encounterId]);
    }
}