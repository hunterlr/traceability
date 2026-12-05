<?php
class DashboardController {
    private $productRepo;
    private $batchRepo;
    private $codeRepo;
    private $scanRecordRepo;

    public function __construct() {
        Auth::require();
        $this->productRepo = new ProductRepository();
        $this->batchRepo = new QrcodeBatchRepository();
        $this->codeRepo = new QrcodeCodeRepository();
        $this->scanRecordRepo = new ScanRecordRepository();
    }

    public function index() {
        $totalProducts = $this->productRepo->count();
        $totalBatches = $this->batchRepo->count();
        $totalCodes = $this->codeRepo->count();
        
        $db = Database::getInstance();
        $todayScans = (int)$db->fetchColumn("SELECT COUNT(*) FROM scan_records WHERE DATE(scanned_at) = CURDATE()");
        $totalScans = (int)$db->fetchColumn("SELECT COUNT(*) FROM scan_records");
        
        $scannedCodes = $this->codeRepo->count('scan_count > 0');
        $topProducts = $this->getTopProducts();
        $dailyStats = $this->getDailyStats();
        $latestRecords = $this->getLatestRecords();

        Response::success([
            'today_scans' => $todayScans,
            'total_scans' => $totalScans,
            'total_products' => $totalProducts,
            'total_batches' => $totalBatches,
            'total_codes' => $totalCodes,
            'scanned_codes' => $scannedCodes,
            'top_products' => $topProducts,
            'daily_stats' => $dailyStats,
            'latest_records' => $latestRecords,
        ]);
    }

    private function getTopProducts($limit = 10) {
        $db = Database::getInstance();
        $sql = "SELECT p.name as product_name, COUNT(sr.id) as scan_count 
                FROM scan_records sr 
                LEFT JOIN products p ON sr.product_id = p.id 
                GROUP BY sr.product_id 
                ORDER BY scan_count DESC 
                LIMIT ?";
        return $db->fetchAll($sql, [$limit]);
    }

    private function getDailyStats($days = 7) {
        $db = Database::getInstance();
        return $db->fetchAll(
            "SELECT DATE(scanned_at) as date, COUNT(*) as count 
             FROM scan_records 
             WHERE scanned_at >= DATE_SUB(CURDATE(), INTERVAL ? DAY) 
             GROUP BY DATE(scanned_at) 
             ORDER BY date ASC",
            [$days]
        );
    }

    private function getLatestRecords($limit = 10) {
        $db = Database::getInstance();
        return $db->fetchAll(
            "SELECT c.code, p.name as product_name, sr.scanned_at 
             FROM scan_records sr 
             LEFT JOIN qrcode_codes c ON sr.code_id = c.id 
             LEFT JOIN products p ON sr.product_id = p.id 
             ORDER BY sr.scanned_at DESC 
             LIMIT ?",
            [$limit]
        );
    }
}
