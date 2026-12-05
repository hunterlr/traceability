<?php
class ProductRepository extends BaseRepository {
    protected $table = 'products';

    public function search($keyword, $category = '', $page = 1, $perPage = 20) {
        $where = '1=1';
        $params = [];
        
        if ($keyword) {
            $where .= ' AND name LIKE ?';
            $params[] = "%{$keyword}%";
        }
        
        if ($category) {
            $where .= ' AND category = ?';
            $params[] = $category;
        }
        
        $offset = ($page - 1) * $perPage;
        $total = $this->count($where, $params);
        $items = $this->findAll($where, $params, 'id DESC', "{$perPage}", $offset);
        
        return ['total' => $total, 'items' => $items, 'page' => $page, 'per_page' => $perPage];
    }

    public function getCategories() {
        return $this->db->fetchAll("SELECT DISTINCT category FROM {$this->table} WHERE category != ''");
    }
}
