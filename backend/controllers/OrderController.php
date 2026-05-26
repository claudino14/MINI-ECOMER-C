<?php
// ============================================================
//  backend/controllers/OrderController.php
//  Lógica de negócio — encomendas
// ============================================================

require_once __DIR__ . '/../models/OrderModel.php';
require_once __DIR__ . '/../models/ProductModel.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/auth.php';

class OrderController {

    private OrderModel   $orderModel;
    private ProductModel $productModel;

    public function __construct() {
        $this->orderModel   = new OrderModel();
        $this->productModel = new ProductModel();
    }

    // ----------------------------------------------------------
    // Cria encomenda a partir do carrinho
    // carrinho = array de { product_id, quantity }
    // ----------------------------------------------------------
    public function checkout(array $data): void {
        $user  = requireAuth();
        $cart  = $data['cart'] ?? [];

        if (empty($cart)) jsonError('O carrinho está vazio.');

        // Valida cada item e constrói a lista com preços actuais
        $items = [];
        foreach ($cart as $entry) {
            $productId = (int) ($entry['product_id'] ?? 0);
            $qty       = (int) ($entry['quantity']   ?? 1);

            if ($productId <= 0 || $qty <= 0) continue;

            $product = $this->productModel->findById($productId);
            if (!$product) jsonError("Produto #{$productId} não encontrado.");
            if ($product['stock'] < $qty) {
                jsonError("Stock insuficiente para: {$product['name']}");
            }

            $items[] = [
                'product_id' => $productId,
                'quantity'   => $qty,
                'unit_price' => (float) $product['price'],
            ];
        }

        if (empty($items)) jsonError('Nenhum item válido no carrinho.');

        // Cria a encomenda e baixa o stock
        $orderId = $this->orderModel->create($user['id'], $items);

        foreach ($items as $item) {
            $this->productModel->decreaseStock($item['product_id'], $item['quantity']);
        }

        jsonSuccess([
            'order_id' => $orderId,
            'message'  => 'Encomenda realizada com sucesso!',
        ], 201);
    }

    // ----------------------------------------------------------
    // Lista encomendas do utilizador autenticado
    // ----------------------------------------------------------
    public function myOrders(): void {
        $user   = requireAuth();
        $orders = $this->orderModel->findByUser($user['id']);
        jsonSuccess($orders);
    }

    // ----------------------------------------------------------
    // Detalhe de uma encomenda
    // ----------------------------------------------------------
    public function detail(): void {
        $user    = requireAuth();
        $orderId = (int) ($_GET['id'] ?? 0);

        if ($orderId <= 0) jsonError('ID inválido.');

        // Admin pode ver qualquer encomenda; cliente só as suas
        $userId = $user['role'] === 'admin' ? 0 : $user['id'];
        $order  = $this->orderModel->findById($orderId, $userId);

        if (!$order) jsonError('Encomenda não encontrada.', 404);

        jsonSuccess($order);
    }

    // ----------------------------------------------------------
    // Lista todas as encomendas (admin)
    // ----------------------------------------------------------
    public function adminList(): void {
        requireAdmin();
        jsonSuccess($this->orderModel->findAll());
    }

    // ----------------------------------------------------------
    // Actualiza estado da encomenda (admin)
    // ----------------------------------------------------------
    public function updateStatus(array $data): void {
        requireAdmin();
        $orderId = (int) ($_GET['id'] ?? 0);
        $status  = trim($data['status'] ?? '');

        if ($orderId <= 0) jsonError('ID inválido.');
        if (empty($status)) jsonError('Estado inválido.');

        $this->orderModel->updateStatus($orderId, $status);
        jsonSuccess(['message' => 'Estado actualizado!']);
    }

    // ----------------------------------------------------------
    // Estatísticas (admin)
    // ----------------------------------------------------------
    public function stats(): void {
        requireAdmin();
        $stats = $this->orderModel->getStats();

        // Conta utilizadores
        $db       = (new \PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER, DB_PASS
        ));
        $users    = $db->query("SELECT COUNT(*) FROM users WHERE role='customer'")->fetchColumn();
        $products = $db->query("SELECT COUNT(*) FROM products WHERE is_active=1")->fetchColumn();

        jsonSuccess([
            'total_orders'   => $stats['total_orders'],
            'total_revenue'  => $stats['total_revenue'],
            'pending_orders' => $stats['pending_orders'],
            'total_users'    => $users,
            'total_products' => $products,
        ]);
    }
}
