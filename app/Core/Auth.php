<?php
class Auth {
    private static $userCache = null;
    private static $sessionStarted = false;

    private static function ensureSession() {
        if (!self::$sessionStarted) {
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            self::$sessionStarted = true;
        }
    }

    public static function check() {
        self::ensureSession();
        return isset($_SESSION['admin_id']);
    }

    public static function user() {
        if (self::$userCache !== null) {
            return self::$userCache;
        }
        self::ensureSession();
        if (!isset($_SESSION['admin_id'])) {
            return null;
        }
        $db = Database::getInstance();
        $user = $db->fetch("SELECT id, username, role, real_name, status FROM users WHERE id = ?", [$_SESSION['admin_id']]);
        self::$userCache = $user;
        return $user;
    }

    public static function login($userId) {
        self::ensureSession();
        $_SESSION['admin_id'] = $userId;
        $db = Database::getInstance();
        $db->execute("UPDATE users SET last_login_at = NOW() WHERE id = ?", [$userId]);
    }

    public static function logout() {
        self::ensureSession();
        session_destroy();
        self::$sessionStarted = false;
    }

    public static function require() {
        if (!self::check()) {
            if (self::isApiRequest()) {
                Response::error('未登录', 401);
            } else {
                Response::redirect('/admin/login');
            }
        }
        
        $user = self::user();
        if ($user && $user['status'] == 0) {
            if (self::isApiRequest()) {
                Response::error('账号已被禁用', 403);
            } else {
                self::logout();
                Response::redirect('/admin/login');
            }
        }
    }

    public static function requirePermission($permission) {
        self::require();
        $user = self::user();
        if (!$user) {
            Response::error('未登录', 401);
        }
        
        $permRepo = new PermissionRepository();
        if (!$permRepo->hasPermission($user['role'], $permission)) {
            Response::error('没有权限执行此操作', 403);
        }
    }

    public static function hasPermission($permission) {
        $user = self::user();
        if (!$user) {
            return false;
        }
        $permRepo = new PermissionRepository();
        return $permRepo->hasPermission($user['role'], $permission);
    }

    public static function getPermissions() {
        $user = self::user();
        if (!$user) {
            return [];
        }
        $permRepo = new PermissionRepository();
        return $permRepo->getRolePermissions($user['role']);
    }

    private static function isApiRequest() {
        return strpos($_SERVER['REQUEST_URI'], '/api/') !== false;
    }
}
