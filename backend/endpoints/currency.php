<?php
// ============================================================
//  backend/endpoints/currency.php
//  Endpoint para taxas de câmbio
//
//  GET ?action=rates              → todas as taxas
//  GET ?action=convert&amount=X&to=AOA  → converte valor
//  GET ?action=currencies         → lista moedas disponíveis
// ============================================================

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/currency.php';

setCorsHeaders();

$action = $_GET['action'] ?? '';

match(true) {

    $action === 'rates' => (function() {
        $rates = getExchangeRates();
        jsonSuccess($rates);
    })(),

    $action === 'convert' => (function() {
        $amount = (float) ($_GET['amount'] ?? 0);
        $to     = strtoupper(trim($_GET['to'] ?? 'EUR'));
        if ($amount <= 0) jsonError('Valor inválido.');
        jsonSuccess([
            'original'  => $amount,
            'currency'  => $to,
            'converted' => convertCurrency($amount, $to),
        ]);
    })(),

    $action === 'currencies' => (function() {
        jsonSuccess(getAvailableCurrencies());
    })(),

    default => jsonError('Rota não encontrada.', 404),
};
