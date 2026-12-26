<?php

namespace App\Repositories;

use App\Core\Database;
use PDO;

class MonsterRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

public function findAll(array $filters = [], int $page = 1, int $perPage = 20): array
{
    $sql = "SELECT id, name, type, size, cr, ac, hp FROM monsters WHERE 1=1";
    $params = [];

    if (!empty($filters['search'])) {
        $sql .= " AND name LIKE :search";
        $params[':search'] = '%' . $filters['search'] . '%';
    }
    if (!empty($filters['type'])) {
        $sql .= " AND type = :type";
        $params[':type'] = $filters['type'];
    }
    if (!empty($filters['size'])) {
        $sql .= " AND size = :size";
        $params[':size'] = $filters['size'];
    }
    if (isset($filters['cr_min']) && $filters['cr_min'] !== '') {
        $sql .= " AND cr >= :cr_min";
        $params[':cr_min'] = (float)$filters['cr_min'];
    }
    if (isset($filters['cr_max']) && $filters['cr_max'] !== '') {
        $sql .= " AND cr <= :cr_max";
        $params[':cr_max'] = (float)$filters['cr_max'];
    }

    // Сортировка
    $allowedSort = ['name', 'cr', 'hp', 'ac'];
    $sort = in_array($filters['sort'] ?? '', $allowedSort, true) ? $filters['sort'] : 'name';
    $dir = strtoupper($filters['dir'] ?? 'ASC') === 'DESC' ? 'DESC' : 'ASC';
    $sql .= " ORDER BY {$sort} {$dir}";

    // Пагинация
    $page = max(1, $page);
    $offset = ($page - 1) * $perPage;
    $sql .= " LIMIT :limit OFFSET :offset";

    $stmt = $this->db->prepare($sql);
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}

public function countAll(array $filters = []): int
{
    $sql = "SELECT COUNT(*) FROM monsters WHERE 1=1";
    $params = [];

    if (!empty($filters['search'])) {
        $sql .= " AND name LIKE :search";
        $params[':search'] = '%' . $filters['search'] . '%';
    }
    if (!empty($filters['type'])) {
        $sql .= " AND type = :type";
        $params[':type'] = $filters['type'];
    }
    if (!empty($filters['size'])) {
        $sql .= " AND size = :size";
        $params[':size'] = $filters['size'];
    }
    if (isset($filters['cr_min']) && $filters['cr_min'] !== '') {
        $sql .= " AND cr >= :cr_min";
        $params[':cr_min'] = (float)$filters['cr_min'];
    }
    if (isset($filters['cr_max']) && $filters['cr_max'] !== '') {
        $sql .= " AND cr <= :cr_max";
        $params[':cr_max'] = (float)$filters['cr_max'];
    }

    $stmt = $this->db->prepare($sql);
    $stmt->execute($params);
    return (int)$stmt->fetchColumn();
}

public function distinctTypes(): array
{
    return $this->db->query("SELECT DISTINCT type FROM monsters WHERE type IS NOT NULL AND type <> '' ORDER BY type")->fetchAll(PDO::FETCH_COLUMN);
}

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM monsters WHERE id = ?");
        $stmt->execute([$id]);
        $monster = $stmt->fetch();
        return $monster ?: null;
    }

    public function findAbilities(int $monsterId): array
    {
        $stmt = $this->db->prepare("SELECT * FROM abilities WHERE monster_id = ? ORDER BY id");
        $stmt->execute([$monsterId]);
        return $stmt->fetchAll();
    }

    public function findByOwner(int $ownerId): array
    {
        $stmt = $this->db->prepare("
            SELECT * FROM monsters
            WHERE owner_id = ? AND is_custom = 1
            ORDER BY name
        ");
        $stmt->execute([$ownerId]);
        return $stmt->fetchAll();
    }

    public function create(int $ownerId, array $data): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO monsters
                (owner_id, name, type, size, cr, ac, hp, hp_formula, speed,
                 str_score, dex_score, con_score, int_score, wis_score, cha_score,
                 senses, languages, is_custom)
            VALUES
                (:owner_id, :name, :type, :size, :cr, :ac, :hp, :hp_formula, :speed,
                 :str, :dex, :con, :int, :wis, :cha,
                 :senses, :languages, 1)
        ");
        $stmt->execute([
            ':owner_id'   => $ownerId,
            ':name'       => $data['name'],
            ':type'       => $data['type'] ?: null,
            ':size'       => $data['size'] ?: null,
            ':cr'         => $data['cr'] !== '' ? (float)$data['cr'] : null,
            ':ac'         => $data['ac'] !== '' ? (int)$data['ac'] : null,
            ':hp'         => $data['hp'] !== '' ? (int)$data['hp'] : null,
            ':hp_formula' => $data['hp_formula'] ?: null,
            ':speed'      => $data['speed'] !== '' ? (int)$data['speed'] : null,
            ':str'        => $data['str_score'] !== '' ? (int)$data['str_score'] : null,
            ':dex'        => $data['dex_score'] !== '' ? (int)$data['dex_score'] : null,
            ':con'        => $data['con_score'] !== '' ? (int)$data['con_score'] : null,
            ':int'        => $data['int_score'] !== '' ? (int)$data['int_score'] : null,
            ':wis'        => $data['wis_score'] !== '' ? (int)$data['wis_score'] : null,
            ':cha'        => $data['cha_score'] !== '' ? (int)$data['cha_score'] : null,
            ':senses'     => $data['senses'] ?: null,
            ':languages'  => $data['languages'] ?: null,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $stmt = $this->db->prepare("
            UPDATE monsters SET
                name = :name, type = :type, size = :size, cr = :cr,
                ac = :ac, hp = :hp, hp_formula = :hp_formula, speed = :speed,
                str_score = :str, dex_score = :dex, con_score = :con,
                int_score = :int, wis_score = :wis, cha_score = :cha,
                senses = :senses, languages = :languages
            WHERE id = :id
        ");
        $stmt->execute([
            ':id'         => $id,
            ':name'       => $data['name'],
            ':type'       => $data['type'] ?: null,
            ':size'       => $data['size'] ?: null,
            ':cr'         => $data['cr'] !== '' ? (float)$data['cr'] : null,
            ':ac'         => $data['ac'] !== '' ? (int)$data['ac'] : null,
            ':hp'         => $data['hp'] !== '' ? (int)$data['hp'] : null,
            ':hp_formula' => $data['hp_formula'] ?: null,
            ':speed'      => $data['speed'] !== '' ? (int)$data['speed'] : null,
            ':str'        => $data['str_score'] !== '' ? (int)$data['str_score'] : null,
            ':dex'        => $data['dex_score'] !== '' ? (int)$data['dex_score'] : null,
            ':con'        => $data['con_score'] !== '' ? (int)$data['con_score'] : null,
            ':int'        => $data['int_score'] !== '' ? (int)$data['int_score'] : null,
            ':wis'        => $data['wis_score'] !== '' ? (int)$data['wis_score'] : null,
            ':cha'        => $data['cha_score'] !== '' ? (int)$data['cha_score'] : null,
            ':senses'     => $data['senses'] ?: null,
            ':languages'  => $data['languages'] ?: null,
        ]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare("DELETE FROM monsters WHERE id = ?");
        $stmt->execute([$id]);
    }
}