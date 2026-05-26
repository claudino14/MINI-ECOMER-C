<?php
// ============================================================
//  backend/endpoints/products.php
//  Rotas de produtos e categorias
//
//  GET  ?action=list                     → lista produtos
//  GET  ?action=list&category=2          → filtra por categoria
//  GET  ?action=list&search=samsung      → pesquisa
//  GET  ?action=get&id=1                 → detalhe
//  GET  ?action=categories               → lista categorias
//  POST ?action=create                   → cria (admin)
//  POST ?action=update&id=1              → actualiza (admin)
//  POST ?action=delete&id=1              → elimina (admin)
// ============================================================

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../controllers/ProductController.php';

setCorsHeaders();
startSession();

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

$controller = new ProductController();

match (true) {
    $action === 'list'       && $method === 'GET'  => $controller->list(),
    $action === 'get'        && $method === 'GET'  => $controller->get(),
    $action === 'categories' && $method === 'GET'  => $controller->categories(),
    $action === 'create'     && $method === 'POST' => $controller->create(getJsonBody()),
    $action === 'update'     && $method === 'POST' => $controller->update(getJsonBody()),
    $action === 'delete'     && $method === 'POST' => $controller->delete(),
    default => jsonError('Rota não encontrada.', 404),
};
