<?php
// ============================================================
//  backend/config/app.php
//  Configurações gerais da aplicação
// ============================================================

// URL base do projeto (ajusta conforme o nome da tua pasta no XAMPP)
define('BASE_URL', 'http://localhost/techshop');

// Chave secreta para sessões e tokens (muda em produção!)
define('SECRET_KEY', 'techshop_secret_2024_muda_isto');

// Tempo de expiração do token de recuperação de senha (em minutos)
define('RESET_TOKEN_EXPIRE', 30);

// Idiomas suportados
define('SUPPORTED_LANGS', ['pt', 'fr']);
define('DEFAULT_LANG', 'pt');

// Pasta de exportações
define('EXPORTS_DIR', __DIR__ . '/../../exports/');

// Ativa exibição de erros apenas em desenvolvimento
// Muda para false em produção!
define('DEBUG_MODE', true);

if (DEBUG_MODE) {
    ini_set('display_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    error_reporting(0);
}
