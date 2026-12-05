<?php
class UserRepository extends BaseRepository {
    protected $table = 'users';

    public function findByUsername($username) {
        return $this->db->fetch("SELECT * FROM {$this->table} WHERE username = ?", [$username]);
    }

    public function updateLastLogin($id) {
        $this->db->execute("UPDATE {$this->table} SET last_login_at = NOW() WHERE id = ?", [$id]);
    }
}
