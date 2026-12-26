<?php

namespace App\Repositories;

use App\Core\Database;
use PDO;

class MonsterSpellSlotRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function findByMonster(int $monsterId): array
    {
        $stmt = $this->db->prepare("SELECT * FROM monster_spell_slots WHERE monster_id = ? ORDER BY level");
        $stmt->execute([$monsterId]);
        return $stmt->fetchAll();
    }

    public function deleteByMonster(int $monsterId): void
    {
        $stmt = $this->db->prepare("DELETE FROM monster_spell_slots WHERE monster_id = ?");
        $stmt->execute([$monsterId]);
    }

    public function create(int $monsterId, int $level, int $max): void
    {
        $stmt = $this->db->prepare("INSERT INTO monster_spell_slots (monster_id, level, slots_max) VALUES (?, ?, ?)");
        $stmt->execute([$monsterId, $level, $max]);
    }
}