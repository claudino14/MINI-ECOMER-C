<?php
// ============================================================
//  backend/endpoints/export.php
//  Exportação de relatórios — CSV e PDF
//
//  GET ?action=csv              → exporta encomendas em CSV
//  GET ?action=pdf              → exporta encomendas em PDF
//  GET ?action=pdf&id=X         → exporta uma encomenda em PDF
// ============================================================

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/auth.php';

setCorsHeaders();
startSession();

$action = $_GET['action'] ?? '';

match(true) {
    $action === 'csv' => exportCSV(),
    $action === 'pdf' => exportPDF(),
    default           => jsonError('Rota não encontrada.', 404),
};

// ============================================================
// CSV — exporta todas as encomendas
// ============================================================
function exportCSV(): void {
    requireAdmin();

    $db   = getDB();
    $rows = $db->query("
        SELECT o.id, u.name AS cliente, u.email,
               o.total, o.status, o.created_at,
               COUNT(oi.id) AS itens
          FROM orders o
          JOIN users u ON u.id = o.user_id
          LEFT JOIN order_items oi ON oi.order_id = o.id
      GROUP BY o.id
      ORDER BY o.created_at DESC
    ")->fetchAll();

    $statusPT = [
        'pending'   => 'Pendente',
        'paid'      => 'Pago',
        'shipped'   => 'Enviado',
        'delivered' => 'Entregue',
        'cancelled' => 'Cancelado',
    ];

    $filename = 'encomendas_' . date('Y-m-d') . '.csv';

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: no-cache');

    $out = fopen('php://output', 'w');
    // BOM para Excel reconhecer UTF-8
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));

    // Cabeçalho
    fputcsv($out, ['ID', 'Cliente', 'Email', 'Total (EUR)', 'Estado', 'Itens', 'Data'], ';');

    foreach ($rows as $r) {
        fputcsv($out, [
            $r['id'],
            $r['cliente'],
            $r['email'],
            number_format($r['total'], 2, ',', '.'),
            $statusPT[$r['status']] ?? $r['status'],
            $r['itens'],
            date('d/m/Y H:i', strtotime($r['created_at'])),
        ], ';');
    }

    fclose($out);
    exit;
}

// ============================================================
// PDF — gera relatório de encomendas sem biblioteca externa
// Usa HTML + CSS convertido para PDF via output buffer
// ============================================================
function exportPDF(): void {
    requireAdmin();

    $db      = getDB();
    $orderId = (int) ($_GET['id'] ?? 0);

    if ($orderId > 0) {
        // PDF de uma encomenda específica
        exportSingleOrderPDF($db, $orderId);
    } else {
        // PDF de todas as encomendas
        exportAllOrdersPDF($db);
    }
}

function exportSingleOrderPDF(PDO $db, int $orderId): void {
    $order = $db->prepare("
        SELECT o.*, u.name AS user_name, u.email AS user_email
          FROM orders o JOIN users u ON u.id = o.user_id
         WHERE o.id = ? LIMIT 1
    ");
    $order->execute([$orderId]);
    $o = $order->fetch();
    if (!$o) jsonError('Encomenda não encontrada.', 404);

    $items = $db->prepare("
        SELECT oi.*, p.name AS product_name
          FROM order_items oi JOIN products p ON p.id = oi.product_id
         WHERE oi.order_id = ?
    ");
    $items->execute([$orderId]);
    $its = $items->fetchAll();

    $statusPT = ['pending'=>'Pendente','paid'=>'Pago','shipped'=>'Enviado','delivered'=>'Entregue','cancelled'=>'Cancelado'];

    $rows = '';
    foreach ($its as $i) {
        $sub   = number_format($i['unit_price'] * $i['quantity'], 2, ',', '.');
        $price = number_format($i['unit_price'], 2, ',', '.');
        $rows .= "<tr>
            <td>{$i['product_name']}</td>
            <td style='text-align:center'>{$i['quantity']}</td>
            <td style='text-align:right'>{$price} €</td>
            <td style='text-align:right'><strong>{$sub} €</strong></td>
        </tr>";
    }

    $total  = number_format($o['total'], 2, ',', '.');
    $status = $statusPT[$o['status']] ?? $o['status'];
    $date   = date('d/m/Y H:i', strtotime($o['created_at']));

    $html = buildPDFHtml("Fatura Encomenda #{$orderId}", "
        <h2>⚡ TechShop — Fatura</h2>
        <p><strong>Encomenda:</strong> #{$orderId} &nbsp;|&nbsp;
           <strong>Data:</strong> {$date} &nbsp;|&nbsp;
           <strong>Estado:</strong> {$status}</p>
        <p><strong>Cliente:</strong> {$o['user_name']} ({$o['user_email']})</p>
        <table>
            <thead><tr>
                <th>Produto</th><th>Qtd</th><th>Preço unit.</th><th>Subtotal</th>
            </tr></thead>
            <tbody>{$rows}</tbody>
            <tfoot><tr>
                <td colspan='3' style='text-align:right;font-weight:700'>TOTAL</td>
                <td style='text-align:right;font-weight:700;color:#2563eb'>{$total} €</td>
            </tr></tfoot>
        </table>
        <p style='margin-top:2rem;color:#6b7280;font-size:.85rem'>
            Obrigado pela sua compra! — TechShop
        </p>
    ");

    sendPDF($html, "fatura_encomenda_{$orderId}.html");
}

function exportAllOrdersPDF(PDO $db): void {
    $rows = $db->query("
        SELECT o.id, u.name AS cliente, o.total, o.status, o.created_at,
               COUNT(oi.id) AS itens
          FROM orders o
          JOIN users u ON u.id = o.user_id
          LEFT JOIN order_items oi ON oi.order_id = o.id
      GROUP BY o.id ORDER BY o.created_at DESC
    ")->fetchAll();

    $statusPT = ['pending'=>'Pendente','paid'=>'Pago','shipped'=>'Enviado','delivered'=>'Entregue','cancelled'=>'Cancelado'];

    $tableRows = '';
    $totalGeral = 0;
    foreach ($rows as $r) {
        $total       = number_format($r['total'], 2, ',', '.');
        $totalGeral += $r['total'];
        $status      = $statusPT[$r['status']] ?? $r['status'];
        $date        = date('d/m/Y', strtotime($r['created_at']));
        $tableRows  .= "<tr>
            <td>#{$r['id']}</td>
            <td>{$r['cliente']}</td>
            <td style='text-align:center'>{$r['itens']}</td>
            <td style='text-align:right'>{$total} €</td>
            <td style='text-align:center'>{$status}</td>
            <td style='text-align:center'>{$date}</td>
        </tr>";
    }

    $totalGeralFmt = number_format($totalGeral, 2, ',', '.');
    $hoje          = date('d/m/Y H:i');
    $totalOrders   = count($rows);

    $html = buildPDFHtml('Relatório de Encomendas', "
        <h2>⚡ TechShop — Relatório de Encomendas</h2>
        <p>Gerado em: <strong>{$hoje}</strong> &nbsp;|&nbsp;
           Total de encomendas: <strong>{$totalOrders}</strong> &nbsp;|&nbsp;
           Receita total: <strong style='color:#2563eb'>{$totalGeralFmt} €</strong>
        </p>
        <table>
            <thead><tr>
                <th>#</th><th>Cliente</th><th>Itens</th>
                <th>Total</th><th>Estado</th><th>Data</th>
            </tr></thead>
            <tbody>{$tableRows}</tbody>
        </table>
        <p style='margin-top:2rem;color:#6b7280;font-size:.85rem'>
            Relatório gerado automaticamente pelo sistema TechShop.
        </p>
    ");

    sendPDF($html, 'relatorio_encomendas_' . date('Y-m-d') . '.html');
}

// Gera o HTML do PDF com estilos embutidos
function buildPDFHtml(string $title, string $body): string {
    return '<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>' . $title . '</title>
<style>
  body { font-family: Arial, sans-serif; font-size: 13px; color: #1a1d2e; margin: 40px; }
  h2   { color: #2563eb; border-bottom: 2px solid #2563eb; padding-bottom: .5rem; }
  table { width: 100%; border-collapse: collapse; margin-top: 1rem; }
  th   { background: #2563eb; color: #fff; padding: 8px 10px; text-align: left; font-size: 12px; }
  td   { padding: 7px 10px; border-bottom: 1px solid #dde1ee; font-size: 12px; }
  tr:nth-child(even) td { background: #f4f6fb; }
  tfoot td { border-top: 2px solid #2563eb; border-bottom: none; }
  p    { margin: .4rem 0; }
</style>
</head>
<body>' . $body . '</body>
</html>';
}

// Envia o ficheiro HTML como download (abre no browser para imprimir/guardar como PDF)
function sendPDF(string $html, string $filename): void {
    // Guarda em ficheiro temporário
    $path = EXPORTS_DIR . $filename;
    file_put_contents($path, $html);

    header('Content-Type: text/html; charset=utf-8');
    header('Content-Disposition: inline; filename="' . $filename . '"');
    header('Cache-Control: no-cache');
    echo $html;
    exit;
}
