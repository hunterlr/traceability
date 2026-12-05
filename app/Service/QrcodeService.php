<?php
use Endroid\QrCode\Color\Color;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel\ErrorCorrectionLevelMedium;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\RoundBlockSizeMode\RoundBlockSizeModeMargin;

class QrcodeService {
    private $batchRepo;
    private $codeRepo;
    private $productRepo;
    private $storagePath;

    public function __construct() {
        $this->batchRepo = new QrcodeBatchRepository();
        $this->codeRepo = new QrcodeCodeRepository();
        $this->productRepo = new ProductRepository();
        $this->storagePath = ROOT_PATH . '/public/qrcodes';
    }

    public function generateBatch($productId, $batchNumber, $quantity, $prefix = 'TR') {
        $db = Database::getInstance();
        $existing = $db->fetch("SELECT id FROM qrcode_batch WHERE batch_number = ?", [$batchNumber]);
        if ($existing) {
            return ['success' => false, 'message' => '批次号已存在，请使用不同的批次号'];
        }

        $db->beginTransaction();
        try {
            $batchId = $this->batchRepo->create([
                'product_id' => $productId,
                'batch_number' => $batchNumber,
                'quantity' => $quantity,
                'status' => 1,
            ]);

            $dateStr = date('ymd');
            $codes = [];
            $generatedCodes = [];

            for ($i = 0; $i < $quantity; $i++) {
                $code = $this->generateSecureCode($prefix, $dateStr, $generatedCodes);
                $generatedCodes[$code] = true;
                $codes[] = [
                    'batch_id' => $batchId,
                    'code' => $code,
                ];
            }

            $this->codeRepo->batchCreate($codes);

            $this->batchRepo->update($batchId, ['status' => 2]);

            $db->commit();

            $this->generateQrCodeImages($batchId, $codes);

            return ['success' => true, 'batch_id' => $batchId, 'total' => $quantity];
        } catch (Exception $e) {
            $db->rollBack();
            return ['success' => false, 'message' => '生成失败: ' . $e->getMessage()];
        }
    }

    private function generateSecureCode($prefix, $dateStr, &$existingCodes) {
        do {
            $randomPart = $this->generateRandomString(6);
            $baseCode = $prefix . $dateStr . '-' . $randomPart;
            $checkDigits = $this->generateCheckDigits($baseCode);
            $code = $baseCode . '-' . $checkDigits;
        } while (isset($existingCodes[$code]));

        return $code;
    }

    private function generateRandomString($length = 6) {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $result = '';
        $maxIndex = strlen($chars) - 1;
        for ($i = 0; $i < $length; $i++) {
            $result .= $chars[random_int(0, $maxIndex)];
        }
        return $result;
    }

    private function generateCheckDigits($baseCode) {
        $appConfig = require ROOT_PATH . '/config/app.php';
        $secretKey = $appConfig['code_secret_key'] ?? 'default_secret';
        $hash = hash('md5', $baseCode . $secretKey);
        $num = hexdec(substr($hash, 0, 8)) % 10000;
        return str_pad(dechex($num), 4, '0', STR_PAD_LEFT);
    }

    public function validateCode($code) {
        $parts = explode('-', $code);
        if (count($parts) !== 3) {
            return false;
        }

        $baseCode = $parts[0] . '-' . $parts[1];
        $checkDigits = $parts[2];
        $expectedCheckDigits = $this->generateCheckDigits($baseCode);

        return $checkDigits === $expectedCheckDigits;
    }

    private function generateQrCodeImages($batchId, $codes) {
        $batchDir = $this->storagePath . '/batch_' . $batchId;
        if (!is_dir($batchDir)) {
            mkdir($batchDir, 0755, true);
        }

        foreach ($codes as $item) {
            $code = $item['code'];
            $url = $this->getScanUrl($code);
            $filePath = $batchDir . '/' . $code . '.png';
            $this->generateQrCodePNG($url, $filePath);
        }
    }

    private function getScanUrl($code) {
        $appConfig = require ROOT_PATH . '/config/app.php';
        $appUrl = rtrim($appConfig['app_url'], '/');
        return $appUrl . '/scan/#' . $code;
    }

    private function generateQrCodePNG($text, $filePath) {
        $appConfig = require ROOT_PATH . '/config/app.php';
        $qrConfig = $appConfig['qr_code'] ?? [];

        $fgColor = $qrConfig['foreground_color'] ?? '#000000';
        $bgColor = $qrConfig['background_color'] ?? '#FFFFFF';
        $size = $qrConfig['size'] ?? 300;

        $qrCode = new QrCode(
            $text,
            new Encoding('UTF-8'),
            new ErrorCorrectionLevelMedium(),
            $size,
            10,
            new RoundBlockSizeModeMargin(),
            new Color(
                hexdec(substr($fgColor, 1, 2)),
                hexdec(substr($fgColor, 3, 2)),
                hexdec(substr($fgColor, 5, 2))
            ),
            new Color(
                hexdec(substr($bgColor, 1, 2)),
                hexdec(substr($bgColor, 3, 2)),
                hexdec(substr($bgColor, 5, 2))
            )
        );

        $writer = new PngWriter();
        $result = $writer->write($qrCode);
        $result->saveToFile($filePath);
    }

    public function downloadBatchZip($batchId) {
        $batchDir = $this->storagePath . '/batch_' . $batchId;
        if (!is_dir($batchDir)) {
            return false;
        }

        $zipFile = $this->storagePath . '/batch_' . $batchId . '.zip';
        $zip = new ZipArchive();
        if ($zip->open($zipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return false;
        }

        $files = glob($batchDir . '/*.png');
        foreach ($files as $file) {
            $zip->addFile($file, basename($file));
        }
        $zip->close();

        return $zipFile;
    }

    public function exportCodesExcel($batchId) {
        $codes = $this->codeRepo->findByBatch($batchId, 1, 10000);
        $batch = $this->batchRepo->findById($batchId);

        $filename = 'qrcode_' . ($batch['batch_number'] ?? $batchId) . '.csv';
        $filePath = $this->storagePath . '/' . $filename;

        $fp = fopen($filePath, 'w');
        fputcsv($fp, ['溯源码', '完整URL', '扫码次数', '首次扫码时间', '创建时间']);

        foreach ($codes as $code) {
            $url = $this->getScanUrl($code['code']);
            fputcsv($fp, [
                $code['code'],
                $url,
                $code['scan_count'],
                $code['first_scan_at'] ?? '',
                $code['created_at'],
            ]);
        }
        fclose($fp);

        return $filePath;
    }

    public function cleanBatchImages($batchId) {
        $batchDir = $this->storagePath . '/batch_' . $batchId;
        if (!is_dir($batchDir)) {
            return;
        }

        $files = glob($batchDir . '/*.png');
        foreach ($files as $file) {
            @unlink($file);
        }
        @rmdir($batchDir);
    }
}
