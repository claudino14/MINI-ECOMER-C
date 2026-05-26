<?php
require_once __DIR__ . '/response.php';

function startSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.cookie_samesite', 'Lax');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.gc_maxlifetime', '86400');
        session_name('techshop');
        session_start();
    }
}
function loginUser(array $user): void {
    startSession();
    session_regenerate_id(true);
    $_SESSION['uid']  = $user['id'];
    $_SESSION['name'] = $user['name'];
    $_SESSION['role'] = $user['role'];
}
function getSessionUser(): ?array {
    startSession();
    if (empty($_SESSION['uid'])) return null;
    return ['id'=>$_SESSION['uid'],'name'=>$_SESSION['name'],'role'=>$_SESSION['role']];
}
function requireAuth(): array {
    $u = getSessionUser();
    if (!$u) jsonError('Não autenticado.', 401);
    return $u;
}
function requireAdmin(): array {
    $u = requireAuth();
    if ($u['role'] !== 'admin') jsonError('Acesso negado.', 403);
    return $u;
}
function logoutUser(): void {
    startSession();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(),'',time()-42000,$p['path'],$p['domain'],$p['secure'],$p['httponly']);
    }
    session_destroy();
}
