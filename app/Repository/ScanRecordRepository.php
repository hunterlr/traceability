<?php
class ScanRecordRepository extends BaseRepository {
    protected $table = 'scan_records';

    public function findByBatchId($batchId, $page = 1, $perPage = 50) {
        $offset = ($page - 1) * $perPage;
        return $this->db->fetchAll(
            "SELECT sr.id, c.code, c.scan_count, c.first_scan_at, c.last_scan_at, p.name as product_name, sr.scanned_at 
             FROM {$this->table} sr 
             JOIN qrcode_codes c ON sr.code_id = c.id 
             JOIN products p ON sr.product_id = p.id 
             WHERE c.batch_id = ? 
             ORDER BY sr.scanned_at DESC 
             LIMIT {$perPage} OFFSET {$offset}",
            [$batchId]
        );
    }

    public function countByBatchId($batchId) {
        return $this->db->fetchColumn(
            "SELECT COUNT(*) FROM {$this->table} sr 
             JOIN qrcode_codes c ON sr.code_id = c.id 
             WHERE c.batch_id = ?",
            [$batchId]
        );
    }

    public function getBatchScanStats($batchId) {
        return $this->db->fetch(
            "SELECT 
                 COUNT(DISTINCT sr.code_id) as scanned_codes_count,
                 COUNT(sr.id) as total_scans,
                 MIN(sr.scanned_at) as first_scan_time,
                 MAX(sr.scanned_at) as last_scan_time
             FROM {$this->table} sr 
             JOIN qrcode_codes c ON sr.code_id = c.id 
             WHERE c.batch_id = ?",
            [$batchId]
        );
    }

    public function create($data) {
        $sql = "INSERT INTO {$this->table} (code_id, product_id, scanned_at) VALUES (?, ?, ?)";
        $this->db->execute($sql, [$data['code_id'], $data['product_id'], $data['scanned_at'] ?? date('Y-m-d H:i:s')]);
        return $this->db->lastInsertId();
    }
}
