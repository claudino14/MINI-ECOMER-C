<?php
// ============================================================
//  backend/endpoints/orders.php
//  Rotas de encomendas
//
//  POST ?action=checkout       → finaliza compra
//  GET  ?action=my             → encomendas do utilizador
//  GET  ?action=detail&id=1    → detalhe de encomenda
//  GET  ?action=admin          → todas (admin)
//  POST ?action=status&id=1    → actualiza estado (admin)
//  GET  ?action=stats          → estatísticas (admin)
// ============================================================

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../controllers/OrderController.php';

setCorsHeaders();
startSession();

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

$controller = new OrderController();

match (true) {
    $action === 'checkout' && $method === 'POST' => $controller->checkout(getJsonBody()),
    $action === 'my'       && $method === 'GET'  => $controller->myOrders(),
    $action === 'detail'   && $method === 'GET'  => $controller->detail(),
    $action === 'admin'    && $method === 'GET'  => $controller->adminList(),
    $action === 'status'   && $method === 'POST' => $controller->updateStatus(getJsonBody()),
    $action === 'stats'    && $method === 'GET'  => $controller->stats(),
    default => jsonError('Rota não encontrada.', 404),
};
