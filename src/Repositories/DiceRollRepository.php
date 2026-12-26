<?php

namespace App\Repositories;

use App\Core\Database;
use PDO;

class DiceRollRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function save(array $data): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO dice_rolls
                (encounter_id, combatant_id, user_id, dice_type, dice_count, modifier, result, rolls_json, reason)
            VALUES
                (:encounter_id, :combatant_id, :user_id, :dice_type, :dice_count, :modifier, :result, :rolls_json, :reason)
        ");
        $stmt->execute([
            ':encounter_id' => $data['encounter_id'] ?? null,
            ':combatant_id' => $data['combatant_id'] ?? null,
            ':user_id'      => $data['user_id'],
            ':dice_type'    => 'd' . $data['sides'],
            ':dice_count'   => $data['count'],
            ':modifier'     => $data['modifier'],
            ':result'       => $data['total'],
            ':rolls_json'   => json_encode($data['rolls']),
            ':reason'       => $data['reason'] ?? null,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function recent(int $limit = 20): array
    {
        $stmt = $this->db->prepare("
            SELECT * FROM dice_rolls
            ORDER BY created_at DESC, id DESC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }
}