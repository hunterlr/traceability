<?php
class OperationLog {
    public static function log($action, $details = '') {
        $db = Database::getInstance();
        $userId = Auth::user();
        $db->execute(
            "INSERT INTO operation_logs (user_id, action, details) VALUES (?, ?, ?)",
            [$userId, $action, is_array($details) ? json_encode($details, JSON_UNESCAPED_UNICODE) : $details]
        );
    }
}
