<?php
class BaseRepository {
    protected $db;
    protected $table;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function findById($id) {
        return $this->db->fetch("SELECT * FROM {$this->table} WHERE id = ?", [$id]);
    }

    public function findAll($where = '', $params = [], $orderBy = 'id DESC', $limit = '', $offset = 0) {
        $sql = "SELECT * FROM {$this->table}";
        if ($where) $sql .= " WHERE {$where}";
        if ($orderBy) $sql .= " ORDER BY {$orderBy}";
        if ($limit) $sql .= " LIMIT {$limit}";
        if ($offset > 0) $sql .= " OFFSET {$offset}";
        return $this->db->fetchAll($sql, $params);
    }

    public function count($where = '', $params = []) {
        $sql = "SELECT COUNT(*) as cnt FROM {$this->table}";
        if ($where) $sql .= " WHERE {$where}";
        $result = $this->db->fetch($sql, $params);
        return (int)($result['cnt'] ?? 0);
    }

    public function create($data) {
        $columns = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));
        $sql = "INSERT INTO {$this->table} ({$columns}) VALUES ({$placeholders})";
        $this->db->execute($sql, array_values($data));
        return $this->db->lastInsertId();
    }

    public function update($id, $data) {
        $fields = [];
        foreach (array_keys($data) as $key) {
            $fields[] = "{$key} = ?";
        }
        $sql = "UPDATE {$this->table} SET " . implode(', ', $fields) . " WHERE id = ?";
        $values = array_values($data);
        $values[] = $id;
        return $this->db->execute($sql, $values);
    }

    public function delete($id) {
        return $this->db->execute("DELETE FROM {$this->table} WHERE id = ?", [$id]);
    }
}
