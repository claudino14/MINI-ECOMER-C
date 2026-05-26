<?php
// ============================================================
//  techshop/teste.php
//  Ficheiro de diagnóstico — APAGA depois de testar!
//  Abre em: http://localhost/techshop/teste.php
// ============================================================

echo "<h2>🔍 Diagnóstico TechShop</h2>";

// 1. Versão do PHP
echo "<p><strong>PHP:</strong> " . phpversion() . "</p>";

// 2. Extensão PDO disponível?
echo "<p><strong>PDO MySQL:</strong> ";
echo extension_loaded('pdo_mysql') ? "✅ OK" : "❌ NÃO disponível";
echo "</p>";

// 3. Teste de ligação à base de dados
echo "<p><strong>Ligação à BD:</strong> ";
try {
    $pdo = new PDO(
        'mysql:host=localhost;dbname=techshop;charset=utf8mb4',
        'root', '',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    echo "✅ Ligado com sucesso!";
} catch (PDOException $e) {
    echo "❌ ERRO: " . htmlspecialchars($e->getMessage());
}
echo "</p>";

// 4. Tabelas existem?
echo "<p><strong>Tabelas na BD:</strong> ";
try {
    $pdo = new PDO('mysql:host=localhost;dbname=techshop;charset=utf8mb4', 'root', '');
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    if (count($tables) > 0) {
        echo "✅ " . implode(', ', $tables);
    } else {
        echo "⚠️ Base de dados existe mas está vazia. Executa o database.sql!";
    }
} catch (PDOException $e) {
    echo "❌ " . htmlspecialchars($e->getMessage());
}
echo "</p>";

// 5. Sessões funcionam?
session_start();
$_SESSION['test'] = 'ok';
echo "<p><strong>Sessões PHP:</strong> ";
echo isset($_SESSION['test']) ? "✅ OK" : "❌ Não funcionam";
echo "</p>";

// 6. Caminho do projecto
echo "<p><strong>Caminho:</strong> " . __DIR__ . "</p>";
echo "<hr>";
echo "<p style='color:red'><strong>⚠️ APAGA este ficheiro (teste.php) depois de testar!</strong></p>";
