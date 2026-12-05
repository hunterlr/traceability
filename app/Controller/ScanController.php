<?php
class ScanController {
    private $scanService;

    public function __construct() {
        $this->scanService = new ScanService();
    }

    public function scan($code) {
        if (!$code) {
            Response::error('溯源码不能为空');
        }

        $result = $this->scanService->scan($code);
        Response::success($result['data'] ?? null, $result['message'] ?? '查询成功');
    }
}
