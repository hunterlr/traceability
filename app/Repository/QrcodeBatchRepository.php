<?php
class QrcodeBatchRepository extends BaseRepository {
    protected $table = 'qrcode_batch';

    public function findAllWithProduct($page = 1, $perPage = 20) {
        $offset = ($page - 1) * $perPage;
        $sql = "SELECT b.*, p.name as product_name FROM {$this->table} b 
                LEFT JOIN products p ON b.product_id = p.id 
                ORDER BY b.id DESC LIMIT {$perPage} OFFSET {$offset}";
        return $this->db->fetchAll($sql);
    }

    public function countWithProduct() {
        $sql = "SELECT COUNT(*) FROM {$this->table} b LEFT JOIN products p ON b.product_id = p.id";
        return $this->db->fetchColumn($sql);
    }
}
