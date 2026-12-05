<?php
class ProductController {
    private $productRepo;

    public function __construct() {
        Auth::require();
        $this->productRepo = new ProductRepository();
    }

    public function index() {
        $keyword = Request::input('keyword', '');
        $category = Request::input('category', '');
        $page = (int)Request::input('page', 1);
        $perPage = (int)Request::input('per_page', 20);

        $result = $this->productRepo->search($keyword, $category, $page, $perPage);
        Response::success($result);
    }

    public function create() {
        $data = Request::input();
        if (empty($data['name'])) {
            Response::error('产品名称不能为空');
        }

        $id = $this->productRepo->create([
            'name' => $data['name'],
            'specification' => $data['specification'] ?? '',
            'category' => $data['category'] ?? '',
            'description' => $data['description'] ?? '',
        ]);

        Response::success(['id' => $id], '创建成功');
    }

    public function update($id) {
        $product = $this->productRepo->findById($id);
        if (!$product) {
            Response::error('产品不存在');
        }

        $data = Request::input();
        $updateData = [];
        if (isset($data['name'])) $updateData['name'] = $data['name'];
        if (isset($data['specification'])) $updateData['specification'] = $data['specification'];
        if (isset($data['category'])) $updateData['category'] = $data['category'];
        if (isset($data['description'])) $updateData['description'] = $data['description'];

        $this->productRepo->update($id, $updateData);
        Response::success(null, '更新成功');
    }

    public function delete($id) {
        $product = $this->productRepo->findById($id);
        if (!$product) {
            Response::error('产品不存在');
        }

        $this->productRepo->delete($id);
        Response::success(null, '删除成功');
    }

    public function show($id) {
        $product = $this->productRepo->findById($id);
        if (!$product) {
            Response::error('产品不存在');
        }
        Response::success($product);
    }

    public function categories() {
        $categories = $this->productRepo->getCategories();
        Response::success($categories);
    }
}
