<?php
class AuthController {
    private $userRepo;

    public function __construct() {
        $this->userRepo = new UserRepository();
    }

    public function login() {
        $data = Request::all();
        $username = $data['username'] ?? '';
        $password = $data['password'] ?? '';

        if (!$username || !$password) {
            Response::error('用户名和密码不能为空');
        }

        $user = $this->userRepo->findByUsername($username);
        if (!$user || !password_verify($password, $user['password_hash'])) {
            Response::error('用户名或密码错误');
        }

        Auth::login($user['id']);
        $this->userRepo->updateLastLogin($user['id']);

        Response::success(['id' => $user['id'], 'username' => $user['username']], '登录成功');
    }

    public function logout() {
        Auth::logout();
        Response::success(null, '退出成功');
    }

    public function check() {
        if (Auth::check()) {
            $user = Auth::user();
            $permissions = Auth::getPermissions();
            Response::success([
                'logged_in' => true,
                'user' => [
                    'id' => $user['id'],
                    'username' => $user['username'],
                    'role' => $user['role'],
                    'real_name' => $user['real_name'] ?? '',
                ],
                'permissions' => $permissions,
            ]);
        } else {
            Response::error('未登录', 401);
        }
    }

    public function changePassword() {
        Auth::require();
        $data = Request::input();
        $user = Auth::user();
        
        $db = Database::getInstance();
        $currentUser = $db->fetch("SELECT password_hash FROM users WHERE id = ?", [$user['id']]);
        
        if (!$currentUser || !password_verify($data['old_password'], $currentUser['password_hash'])) {
            Response::error('原密码不正确');
        }
        
        if (strlen($data['new_password']) < 6) {
            Response::error('新密码长度不能少于6位');
        }
        
        $newHash = password_hash($data['new_password'], PASSWORD_DEFAULT);
        $db->execute("UPDATE users SET password_hash = ? WHERE id = ?", [$newHash, $user['id']]);
        
        Response::success(null, '密码修改成功');
    }
}
