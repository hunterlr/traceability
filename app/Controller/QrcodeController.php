<?php
class QrcodeController {
    private $qrcodeService;
    private $batchRepo;
    private $codeRepo;
    private $scanRecordRepo;

    public function __construct() {
        Auth::require();
        $this->qrcodeService = new QrcodeService();
        $this->batchRepo = new QrcodeBatchRepository();
        $this->codeRepo = new QrcodeCodeRepository();
        $this->scanRecordRepo = new ScanRecordRepository();
    }

    public function generate() {
        Auth::requirePermission('qrcodes:generate');
        $data = Request::input();
        $productId = $data['product_id'] ?? 0;
        $batchNumber = $data['batch_number'] ?? '';
        $quantity = (int)($data['quantity'] ?? 0);
        $prefix = $data['prefix'] ?? 'TR';

        if (!$productId) {
            Response::error('请选择产品');
        }
        if (!$batchNumber) {
            Response::error('批次号不能为空');
        }
        if ($quantity <= 0 || $quantity > 100000) {
            Response::error('生成数量必须在1-100000之间');
        }

        $result = $this->qrcodeService->generateBatch($productId, $batchNumber, $quantity, $prefix);
        if ($result['success']) {
            Response::success($result, '生成成功');
        } else {
            Response::error($result['message'] ?? '生成失败');
        }
    }

    public function list() {
        $page = (int)Request::input('page', 1);
        $perPage = (int)Request::input('per_page', 20);

        $total = $this->batchRepo->countWithProduct();
        $items = $this->batchRepo->findAllWithProduct($page, $perPage);

        Response::success([
            'total' => $total,
            'items' => $items,
            'page' => $page,
            'per_page' => $perPage,
        ]);
    }

    public function download($batchId) {
        $zipFile = $this->qrcodeService->downloadBatchZip($batchId);
        if (!$zipFile || !file_exists($zipFile)) {
            Response::error('文件不存在');
        }

        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="qrcodes_batch_' . $batchId . '.zip"');
        header('Content-Length: ' . filesize($zipFile));
        readfile($zipFile);
        unlink($zipFile);

        $this->qrcodeService->cleanBatchImages($batchId);
        
        exit;
    }

    public function export($batchId) {
        $csvFile = $this->qrcodeService->exportCodesExcel($batchId);
        if (!$csvFile || !file_exists($csvFile)) {
            Response::error('导出失败');
        }

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="qrcode_codes.csv"');
        readfile($csvFile);
        unlink($csvFile);

        $this->qrcodeService->cleanBatchImages($batchId);
        
        exit;
    }

    public function codes($batchId) {
        $page = (int)Request::input('page', 1);
        $perPage = (int)Request::input('per_page', 50);

        $total = $this->codeRepo->countByBatch($batchId);
        $items = $this->codeRepo->findByBatch($batchId, $page, $perPage);

        Response::success([
            'total' => $total,
            'items' => $items,
            'page' => $page,
            'per_page' => $perPage,
        ]);
    }

    public function scanRecords($batchId) {
        $page = (int)Request::input('page', 1);
        $perPage = (int)Request::input('per_page', 50);

        $total = $this->scanRecordRepo->countByBatchId($batchId);
        $items = $this->scanRecordRepo->findByBatchId($batchId, $page, $perPage);
        $stats = $this->scanRecordRepo->getBatchScanStats($batchId);

        $batch = $this->batchRepo->findById($batchId);

        Response::success([
            'batch' => [
                'id' => $batchId,
                'batch_number' => $batch['batch_number'] ?? '',
                'total_codes' => $batch['quantity'] ?? 0,
            ],
            'stats' => [
                'total_scans' => $stats['total_scans'] ?? 0,
                'scanned_codes_count' => $stats['scanned_codes_count'] ?? 0,
                'first_scan_time' => $stats['first_scan_time'] ?? '',
                'last_scan_time' => $stats['last_scan_time'] ?? '',
            ],
            'records' => [
                'total' => $total,
                'items' => $items,
                'page' => $page,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function codesDetail($batchId) {
        $page = (int)Request::input('page', 1);
        $perPage = (int)Request::input('per_page', 100);

        $total = $this->codeRepo->countByBatch($batchId);
        $items = $this->codeRepo->findByBatch($batchId, $page, $perPage);

        Response::success([
            'total' => $total,
            'items' => $items,
            'page' => $page,
            'per_page' => $perPage,
        ]);
    }
}
