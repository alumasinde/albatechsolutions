<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

abstract class Repository
{
    protected PDO $db;
    protected string $table = '';
    /** Columns that may be written via insert()/update(). */
    protected array $fillable = [];

    public function __construct()
    {
        $this->db = Database::connection();
    }

    protected function one(string $sql, array $params = []): ?array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    protected function many(string $sql, array $params = []): array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    protected function scalar(string $sql, array $params = []): mixed
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    }

    protected function run(string $sql, array $params = []): int
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    public function find(int $id): ?array
    {
        return $this->one("SELECT * FROM `{$this->table}` WHERE id = ? AND deleted_at IS NULL", [$id]);
    }

    public function insert(array $data): int
    {
        $data = array_intersect_key($data, array_flip($this->fillable));
        $cols = array_keys($data);
        $sql = sprintf(
            'INSERT INTO `%s` (%s) VALUES (%s)',
            $this->table,
            implode(', ', array_map(static fn($c) => "`$c`", $cols)),
            implode(', ', array_fill(0, count($cols), '?'))
        );
        $this->run($sql, array_values($data));
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $data = array_intersect_key($data, array_flip($this->fillable));
        if (!$data) {
            return;
        }
        $set = implode(', ', array_map(static fn($c) => "`$c` = ?", array_keys($data)));
        $this->run("UPDATE `{$this->table}` SET $set WHERE id = ?", [...array_values($data), $id]);
    }

    public function softDelete(int $id): void
    {
        $this->run("UPDATE `{$this->table}` SET deleted_at = NOW() WHERE id = ?", [$id]);
    }

    public function slugExists(string $slug, ?int $exceptId = null): bool
    {
        return (bool) $this->scalar(
            "SELECT COUNT(*) FROM `{$this->table}` WHERE slug = ? AND id <> ?",
            [$slug, $exceptId ?? 0]
        );
    }
}
