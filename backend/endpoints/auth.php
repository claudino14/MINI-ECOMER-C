<?php
// ============================================================
//  backend/endpoints/auth.php
//  Ponto de entrada HTTP para autenticação
//
//  Rotas disponíveis (via parâmetro ?action=):
//    POST  ?action=register        → registo
//    POST  ?action=login           → login
//    POST  ?action=logout          → logout
//    GET   ?action=session         → utilizador atual
//    POST  ?action=forgot          → recuperar senha
//    POST  ?action=reset           → redefinir senha
// ============================================================

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../controllers/AuthController.php';

// Cabeçalhos CORS — permite que o frontend comunique com o backend
setCorsHeaders();

// Inicia a sessão antes de qualquer operação
startSession();

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

$controller = new AuthController();

// Roteamento simples por action + método HTTP
match (true) {
    $action === 'register' && $method === 'POST'
        => $controller->register(getJsonBody()),

    $action === 'login' && $method === 'POST'
        => $controller->login(getJsonBody()),

    $action === 'logout' && $method === 'POST'
        => $controller->logout(),

    $action === 'session' && $method === 'GET'
        => $controller->session(),

    $action === 'forgot' && $method === 'POST'
        => $controller->forgotPassword(getJsonBody()),

    $action === 'reset' && $method === 'POST'
        => $controller->resetPassword(getJsonBody()),

    default => jsonError('Rota não encontrada.', 404),
};
