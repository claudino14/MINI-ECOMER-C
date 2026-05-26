<?php
// ============================================================
//  backend/controllers/ProductController.php
//  Lógica de negócio — produtos e categorias
// ============================================================

require_once __DIR__ . '/../models/ProductModel.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/auth.php';

class ProductController {

    private ProductModel $model;

    public function __construct() {
        $this->model = new ProductModel();
    }

    // ----------------------------------------------------------
    // Lista produtos (com filtro opcional por categoria ou pesquisa)
    // ----------------------------------------------------------
    public function list(): void {
        $lang       = $_GET['lang']     ?? 'pt';
        $categoryId = isset($_GET['category']) ? (int) $_GET['category'] : 0;
        $search     = trim($_GET['search'] ?? '');

        if ($search !== '') {
            $products = $this->model->search($search, $lang);
        } elseif ($categoryId > 0) {
            $products = $this->model->findByCategory($categoryId, $lang);
        } else {
            $products = $this->model->findAll($lang);
        }

        jsonSuccess($products);
    }

    // ----------------------------------------------------------
    // Detalhe de um produto
    // ----------------------------------------------------------
    public function get(): void {
        $id = (int) ($_GET['id'] ?? 0);
        if ($id <= 0) jsonError('ID inválido.');

        $product = $this->model->findById($id);
        if (!$product) jsonError('Produto não encontrado.', 404);

        jsonSuccess($product);
    }

    // ----------------------------------------------------------
    // Lista categorias
    // ----------------------------------------------------------
    public function categories(): void {
        $lang = $_GET['lang'] ?? 'pt';
        jsonSuccess($this->model->getCategories($lang));
    }

    // ----------------------------------------------------------
    // Cria produto (apenas admin)
    // ----------------------------------------------------------
    public function create(array $data): void {
        requireAdmin();

        $name  = trim($data['name']  ?? '');
        $price = (float) ($data['price'] ?? 0);
        $catId = (int)   ($data['category_id'] ?? 0);

        if (empty($name))   jsonError('O nome é obrigatório.');
        if ($price <= 0)    jsonError('O preço deve ser maior que zero.');
        if ($catId <= 0)    jsonError('Selecciona uma categoria.');

        $id = $this->model->create($data);
        jsonSuccess(['id' => $id, 'message' => 'Produto criado com sucesso!'], 201);
    }

    // ----------------------------------------------------------
    // Actualiza produto (apenas admin)
    // ----------------------------------------------------------
    public function update(array $data): void {
        requireAdmin();

        $id = (int) ($_GET['id'] ?? 0);
        if ($id <= 0) jsonError('ID inválido.');

        $name  = trim($data['name']  ?? '');
        $price = (float) ($data['price'] ?? 0);

        if (empty($name)) jsonError('O nome é obrigatório.');
        if ($price <= 0)  jsonError('O preço deve ser maior que zero.');

        $this->model->update($id, $data);
        jsonSuccess(['message' => 'Produto actualizado!']);
    }

    // ----------------------------------------------------------
    // Elimina produto — soft delete (apenas admin)
    // ----------------------------------------------------------
    public function delete(): void {
        requireAdmin();
        $id = (int) ($_GET['id'] ?? 0);
        if ($id <= 0) jsonError('ID inválido.');
        $this->model->delete($id);
        jsonSuccess(['message' => 'Produto removido!']);
    }
}
