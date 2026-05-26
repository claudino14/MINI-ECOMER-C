<?php
function getExchangeRates(): array {
    $cache = __DIR__.'/../../exports/rates.json';
    if (file_exists($cache) && (time()-filemtime($cache)) < 3600) {
        return json_decode(file_get_contents($cache), true) ?: [];
    }
    $json = @file_get_contents('https://open.er-api.com/v6/latest/EUR');
    if ($json) {
        $d = json_decode($json, true);
        if (!empty($d['rates'])) {
            file_put_contents($cache, json_encode($d['rates']));
            return $d['rates'];
        }
    }
    return ['EUR'=>1,'USD'=>1.08,'AOA'=>980,'GBP'=>0.86,'BRL'=>5.40];
}
function convertCurrency(float $eur, string $to): float {
    $rates = getExchangeRates();
    return round($eur * ($rates[$to] ?? 1), 2);
}
