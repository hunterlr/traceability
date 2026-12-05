<?php
class ScanService {
    private $codeRepo;
    private $productRepo;
    private $scanRecordRepo;
    private $settingsRepo;

    public function __construct() {
        $this->codeRepo = new QrcodeCodeRepository();
        $this->productRepo = new ProductRepository();
        $this->scanRecordRepo = new ScanRecordRepository();
        $this->settingsRepo = new SettingRepository();
    }

    public function scan($code) {
        $qrcodeService = new QrcodeService();
        if (!$qrcodeService->validateCode($code)) {
            return ['success' => false, 'message' => '溯源码格式无效'];
        }

        $codeInfo = $this->codeRepo->findByCode($code);
        if (!$codeInfo) {
            return ['success' => false, 'message' => '溯源码无效'];
        }

        $isFirstScan = ($codeInfo['scan_count'] == 0);

        $this->codeRepo->incrementScanCount($codeInfo['id']);
        if ($isFirstScan) {
            $this->codeRepo->setFirstScanTime($codeInfo['id']);
        }

        $batch = $this->getBatchInfo($codeInfo['batch_id']);
        $productId = $batch['product_id'];

        $this->scanRecordRepo->create([
            'code_id' => $codeInfo['id'],
            'product_id' => $productId,
            'scanned_at' => date('Y-m-d H:i:s'),
        ]);
        
        $companySettings = $this->settingsRepo->getCompanyInfo();

        $newScanCount = $isFirstScan ? 1 : $codeInfo['scan_count'] + 1;

        return [
            'success' => true,
            'data' => [
                'code' => $code,
                'is_first_scan' => $isFirstScan,
                'scan_count' => $newScanCount,
                'first_scan_at' => $isFirstScan ? date('Y-m-d H:i:s') : $codeInfo['first_scan_at'],
                'product' => [
                    'name' => $batch['product_name'] ?? '',
                    'batch_number' => $batch['batch_number'] ?? '',
                    'specification' => $batch['specification'] ?? '',
                    'category' => $batch['category'] ?? '',
                    'description' => $batch['description'] ?? '',
                ],
                'company' => $companySettings,
            ]
        ];
    }

    private function getProductIdByCode($codeInfo) {
        $db = Database::getInstance();
        return $db->fetchColumn("SELECT product_id FROM qrcode_batch WHERE id = ?", [$codeInfo['batch_id']]);
    }

    private function getBatchInfo($batchId) {
        $db = Database::getInstance();
        return $db->fetch("SELECT b.*, p.name as product_name FROM qrcode_batch b 
                          LEFT JOIN products p ON b.product_id = p.id 
                          WHERE b.id = ?", [$batchId]);
    }
}
