<?php
class Response {
    public static function json($data, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function success($data = null, $message = '成功') {
        self::json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ]);
    }

    public static function error($message = '失败', $statusCode = 400) {
        self::json([
            'success' => false,
            'message' => $message,
        ], $statusCode);
    }

    public static function redirect($url) {
        header('Location: ' . $url);
        exit;
    }
}
