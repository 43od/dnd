<?php

namespace App\Repositories;

use App\Core\Database;
use PDO;

class UserRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function findByLogin(string $login): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE login = ?");
        $stmt->execute([$login]);
        return $stmt->fetch() ?: null;
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetch() ?: null;
    }

    public function create(string $login, string $email, string $password): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO users (login, email, password_hash, role)
            VALUES (?, ?, ?, 'master')
        ");
        $stmt->execute([
            $login,
            $email,
            password_hash($password, PASSWORD_DEFAULT),
        ]);
        return (int)$this->db->lastInsertId();
    }
}