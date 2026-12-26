<?php

namespace App\Repositories;

use App\Core\Database;
use PDO;

class EncounterRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function findAllByOwner(int $ownerId): array
    {
        $stmt = $this->db->prepare("
            SELECT e.*,
                   (SELECT COUNT(*) FROM combatants c WHERE c.encounter_id = e.id) AS combatant_count
            FROM encounters e
            WHERE e.owner_id = ?
            ORDER BY e.created_at DESC
        ");
        $stmt->execute([$ownerId]);
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM encounters WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function create(int $ownerId, string $name): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO encounters (owner_id, name, round, turn_index, status)
            VALUES (?, ?, 1, 0, 'active')
        ");
        $stmt->execute([$ownerId, $name]);
        return (int)$this->db->lastInsertId();
    }

    public function finish(int $id): void
    {
        $stmt = $this->db->prepare("
            UPDATE encounters
            SET status = 'finished', finished_at = datetime('now')
            WHERE id = ?
        ");
        $stmt->execute([$id]);
    }
    public function updateTurn(int $encounterId, int $round, int $turnIndex): void
{
    $stmt = $this->db->prepare("
        UPDATE encounters SET round = ?, turn_index = ? WHERE id = ?
    ");
    $stmt->execute([$round, $turnIndex, $encounterId]);
}

public function logEvent(
    int $encounterId,
    int $round,
    ?int $actorId,
    ?int $targetId,
    string $eventType,
    string $message
): void {
    $stmt = $this->db->prepare("
        INSERT INTO encounter_logs
            (encounter_id, round, actor_id, target_id, event_type, message)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$encounterId, $round, $actorId, $targetId, $eventType, $message]);
}

public function getLog(int $encounterId): array
{
    $stmt = $this->db->prepare("
        SELECT l.*,
               a.name AS actor_name,
               t.name AS target_name
        FROM encounter_logs l
        LEFT JOIN combatants a ON a.id = l.actor_id
        LEFT JOIN combatants t ON t.id = l.target_id
        WHERE l.encounter_id = ?
        ORDER BY l.id DESC
        LIMIT 100
    ");
    $stmt->execute([$encounterId]);
    return $stmt->fetchAll();
}
}