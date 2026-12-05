<?php
class QrcodeCodeRepository extends BaseRepository {
    protected $table = 'qrcode_codes';

    public function findByCode($code) {
        return $this->db->fetch("SELECT * FROM {$this->table} WHERE code = ?", [$code]);
    }

    public function incrementScanCount($codeId) {
        $sql = "UPDATE {$this->table} SET scan_count = scan_count + 1, last_scan_at = NOW() WHERE id = ?";
        return $this->db->execute($sql, [$codeId]);
    }

    public function setFirstScanTime($codeId) {
        $sql = "UPDATE {$this->table} SET first_scan_at = NOW() WHERE id = ? AND first_scan_at IS NULL";
        return $this->db->execute($sql, [$codeId]);
    }

    public function batchCreate($codes) {
        $sql = "INSERT INTO {$this->table} (batch_id, code) VALUES ";
        $values = [];
        $placeholders = [];
        foreach ($codes as $code) {
            $placeholders[] = "(?, ?)";
            $values[] = $code['batch_id'];
            $values[] = $code['code'];
        }
        $sql .= implode(', ', $placeholders);
        $this->db->execute($sql, $values);
    }

    public function countByBatch($batchId) {
        return $this->db->fetchColumn("SELECT COUNT(*) FROM {$this->table} WHERE batch_id = ?", [$batchId]);
    }

    public function findByBatch($batchId, $page = 1, $perPage = 50) {
        $offset = ($page - 1) * $perPage;
        return $this->findAll("batch_id = ?", [$batchId], 'id ASC', "{$perPage}", $offset);
    }
}
