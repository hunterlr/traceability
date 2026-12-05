<?php
class SettingRepository extends BaseRepository {
    protected $table = 'settings';

    public function getValue($key, $default = null) {
        $result = $this->db->fetch("SELECT value FROM {$this->table} WHERE `key` = ?", [$key]);
        return $result ? $result['value'] : $default;
    }

    public function setValue($key, $value) {
        $existing = $this->db->fetch("SELECT id FROM {$this->table} WHERE `key` = ?", [$key]);
        if ($existing) {
            $this->db->execute("UPDATE {$this->table} SET value = ? WHERE `key` = ?", [$value, $key]);
        } else {
            $this->create(['key' => $key, 'value' => $value]);
        }
    }

    public function getCompanyInfo() {
        $settings = $this->db->fetchAll("SELECT `key`, value FROM {$this->table}");
        $result = [];
        foreach ($settings as $row) {
            $result[$row['key']] = $row['value'];
        }
        return [
            'name' => $result['company_name'] ?? '',
            'address' => $result['company_address'] ?? '',
            'phone' => $result['company_phone'] ?? '',
            'logo' => $result['company_logo'] ?? '',
        ];
    }

    public function updateCompanyInfo($data) {
        foreach ($data as $key => $value) {
            $this->setValue($key, $value);
        }
    }
}
