<?php
class Request {
    public static function method() {
        return $_SERVER['REQUEST_METHOD'];
    }

    public static function uri() {
        return $_SERVER['REQUEST_URI'];
    }

    public static function get($key = null, $default = null) {
        if ($key === null) return $_GET;
        return $_GET[$key] ?? $default;
    }

    public static function post($key = null, $default = null) {
        if ($key === null) return $_POST;
        return $_POST[$key] ?? $default;
    }

    public static function json($key = null, $default = null) {
        static $input = null;
        if ($input === null) {
            $raw = file_get_contents('php://input');
            $input = json_decode($raw, true) ?? [];
        }
        if ($key === null) return $input;
        return $input[$key] ?? $default;
    }

    public static function all() {
        $method = self::method();
        if ($method === 'GET') return self::get();
        if (strpos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
            return self::json();
        }
        return self::post();
    }

    public static function input($key = null, $default = null) {
        $all = self::all();
        if ($key === null) return $all;
        return $all[$key] ?? $default;
    }
}
