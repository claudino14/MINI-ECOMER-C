<?php
// ============================================================
//  backend/helpers/lang.php
//  Sistema de tradução multi-idioma (pt / fr)
// ============================================================

require_once __DIR__ . '/../config/app.php';

/**
 * Carrega as traduções do idioma atual.
 * O idioma é guardado numa variável global após ser determinado.
 */
function loadTranslations(): array {
    $lang = getCurrentLang();
    $file = __DIR__ . '/../../lang/' . $lang . '.php';

    if (!file_exists($file)) {
        $file = __DIR__ . '/../../lang/' . DEFAULT_LANG . '.php';
    }

    return require $file;
}

/**
 * Determina o idioma atual:
 * 1.º Parâmetro GET: ?lang=fr
 * 2.º Sessão: $_SESSION['lang']
 * 3.º Padrão: DEFAULT_LANG
 */
function getCurrentLang(): string {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Se o utilizador mudou de idioma via ?lang=
    if (isset($_GET['lang']) && in_array($_GET['lang'], SUPPORTED_LANGS)) {
        $_SESSION['lang'] = $_GET['lang'];
    }

    return $_SESSION['lang'] ?? DEFAULT_LANG;
}

/**
 * Retorna a tradução de uma chave.
 * Se a chave não existir, retorna a própria chave (nunca falha silenciosamente).
 */
function t(string $key): string {
    static $translations = null;

    if ($translations === null) {
        $translations = loadTranslations();
    }

    return $translations[$key] ?? '[' . $key . ']';
}
