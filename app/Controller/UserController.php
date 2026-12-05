<?php
class UserController {
    private $userRepo;
    private $permRepo;

    public function __construct() {
        Auth::requirePermission('users:manage');
        $this->userRepo = new UserRepository();
        $this->permRepo = new PermissionRepository();
    }

    public function index() {
        $page = (int)Request::input('page', 1);
        $perPage = (int)Request::input('per_page', 20);
        $keyword = Request::input('keyword', '');

        $where = '';
        $params = [];
        if ($keyword) {
            $where = "username LIKE ? OR real_name LIKE ?";
            $params = ["%{$keyword}%", "%{$keyword}%"];
        }

        $total = $this->userRepo->count($where, $params);
        $items = $this->userRepo->findAll($where, $params, 'id DESC', "{$perPage}", ($page - 1) * $perPage);

        foreach ($items as &$item) {
            unset($item['password_hash']);
            $item['role_name'] = $this->getRoleName($item['role']);
        }

        Response::success([
            'total' => $total,
            'items' => $items,
            'page' => $page,
            'per_page' => $perPage,
        ]);
    }

    public function create() {
        $data = Request::input();
        if (!$data['username']) {
            Response::error('用户名不能为空');
        }
        if (!$data['password']) {
            Response::error('密码不能为空');
        }
        if (strlen($data['password']) < 6) {
            Response::error('密码长度不能少于6位');
        }

        $existing = $this->userRepo->findByUsername($data['username']);
        if ($existing) {
            Response::error('用户名已存在');
        }

        $this->userRepo->create([
            'username' => $data['username'],
            'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
            'role' => $data['role'] ?? 'operator',
            'real_name' => $data['real_name'] ?? '',
            'status' => $data['status'] ?? 1,
        ]);

        Response::success(null, '创建成功');
    }

    public function update($id) {
        $data = Request::input();
        $user = $this->userRepo->findById($id);
        if (!$user) {
            Response::error('用户不存在');
        }

        $updateData = [];
        if (isset($data['real_name'])) $updateData['real_name'] = $data['real_name'];
        if (isset($data['role'])) $updateData['role'] = $data['role'];
        if (isset($data['status'])) $updateData['status'] = (int)$data['status'];
        if (!empty($data['password'])) {
            if (strlen($data['password']) < 6) {
                Response::error('密码长度不能少于6位');
            }
            $updateData['password_hash'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }

        if (!empty($updateData)) {
            $this->userRepo->update($id, $updateData);
        }

        Response::success(null, '更新成功');
    }

    public function delete($id) {
        $user = $this->userRepo->findById($id);
        if (!$user) {
            Response::error('用户不存在');
        }
        if ($user['username'] === 'admin') {
            Response::error('不能删除超级管理员');
        }

        $this->userRepo->delete($id);
        Response::success(null, '删除成功');
    }

    public function roles() {
        $roles = [
            ['value' => 'admin', 'label' => '超级管理员', 'desc' => '拥有所有权限'],
            ['value' => 'operator', 'label' => '操作员', 'desc' => '产品管理、二维码生成'],
            ['value' => 'viewer', 'label' => '查看者', 'desc' => '仅查看权限'],
        ];

        $perms = [];
        foreach ($roles as $role) {
            $perms[$role['value']] = $this->permRepo->getRolePermissions($role['value']);
        }

        Response::success([
            'roles' => $roles,
            'permissions' => $perms,
        ]);
    }

    public function updateRolePermissions() {
        $data = Request::input();
        $role = $data['role'] ?? '';
        $permissions = $data['permissions'] ?? [];

        if (!in_array($role, ['admin', 'operator', 'viewer'])) {
            Response::error('无效的角色');
        }
        if ($role === 'admin') {
            Response::error('不能修改超级管理员权限');
        }

        $this->permRepo->savePermissions($role, $permissions);
        Response::success(null, '权限更新成功');
    }

    private function getRoleName($role) {
        $map = [
            'admin' => '超级管理员',
            'operator' => '操作员',
            'viewer' => '查看者',
        ];
        return $map[$role] ?? $role;
    }
}
