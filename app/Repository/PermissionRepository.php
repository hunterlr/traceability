<?php
class PermissionRepository extends BaseRepository {
    protected $table = 'role_permissions';

    public function getPermissions($role) {
        return $this->db->fetchAll(
            "SELECT permission FROM {$this->table} WHERE role = ?",
            [$role]
        );
    }

    public function hasPermission($role, $permission) {
        $result = $this->db->fetch(
            "SELECT id FROM {$this->table} WHERE role = ? AND permission = ?",
            [$role, $permission]
        );
        return !empty($result);
    }

    public function getRolePermissions($role) {
        $perms = $this->getPermissions($role);
        return array_column($perms, 'permission');
    }

    public function savePermissions($role, $permissions) {
        $this->db->execute("DELETE FROM {$this->table} WHERE role = ?", [$role]);
        foreach ($permissions as $perm) {
            $this->db->execute(
                "INSERT INTO {$this->table} (role, permission) VALUES (?, ?)",
                [$role, $perm]
            );
        }
    }

    public function getAllRoles() {
        return $this->db->fetchAll(
            "SELECT DISTINCT role FROM {$this->table} ORDER BY role"
        );
    }
}
