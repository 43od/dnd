<?php

namespace App\Repositories;

use App\Core\Database;
use PDO;

class MonsterAbilityRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function findByMonster(int $monsterId): array
    {
        $stmt = $this->db->prepare("SELECT * FROM abilities WHERE monster_id = ? ORDER BY id");
        $stmt->execute([$monsterId]);
        return $stmt->fetchAll();
    }

    public function deleteByMonster(int $monsterId): void
    {
        $stmt = $this->db->prepare("DELETE FROM abilities WHERE monster_id = ?");
        $stmt->execute([$monsterId]);
    }

    public function create(int $monsterId, array $a): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO abilities
                (monster_id, name, description, ability_type, recharge_min, recharge_max,
                 is_spell, damage_formula, spell_slot_level, attack_bonus)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $monsterId,
            $a['name'],
            $a['description'] ?: null,
            $a['ability_type'] ?: 'action',
            $a['recharge_min'] !== '' && $a['recharge_min'] !== null ? (int)$a['recharge_min'] : null,
            $a['recharge_max'] !== '' && $a['recharge_max'] !== null ? (int)$a['recharge_max'] : null,
            !empty($a['is_spell']) ? 1 : 0,
            $a['damage_formula'] ?: null,
            $a['spell_slot_level'] !== '' && $a['spell_slot_level'] !== null ? (int)$a['spell_slot_level'] : null,
            $a['attack_bonus'] !== '' && $a['attack_bonus'] !== null ? (int)$a['attack_bonus'] : null,
        ]);
        return (int)$this->db->lastInsertId();
    }
}