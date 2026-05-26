<?php
// ============================================================
//  backend/models/OrderModel.php
//  Acesso a dados — tabelas orders e order_items
// ============================================================

require_once __DIR__ . '/../config/database.php';

class OrderModel {

    private PDO $db;

    public function __construct() {
        $this->db = getDB();
    }

    // ----------------------------------------------------------
    // Cria uma encomenda e os seus itens (transacção)
    // ----------------------------------------------------------
    public function create(int $userId, array $items): int {
        $this->db->beginTransaction();

        try {
            // Calcula o total
            $total = array_reduce($items, fn($sum, $i) => $sum + ($i['unit_price'] * $i['quantity']), 0);

            // Insere a encomenda
            $stmt = $this->db->prepare("
                INSERT INTO orders (user_id, total, status) VALUES (?, ?, 'pending')
            ");
            $stmt->execute([$userId, $total]);
            $orderId = (int) $this->db->lastInsertId();

            // Insere cada item
            $stmtItem = $this->db->prepare("
                INSERT INTO order_items (order_id, product_id, quantity, unit_price)
                VALUES (?, ?, ?, ?)
            ");
            foreach ($items as $item) {
                $stmtItem->execute([
                    $orderId,
                    $item['product_id'],
                    $item['quantity'],
                    $item['unit_price'],
                ]);
            }

            $this->db->commit();
            return $orderId;

        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    // ----------------------------------------------------------
    // Encomendas de um utilizador
    // ----------------------------------------------------------
    public function findByUser(int $userId): array {
        $stmt = $this->db->prepare("
            SELECT o.id, o.total, o.status, o.created_at,
                   COUNT(oi.id) AS item_count
              FROM orders o
              LEFT JOIN order_items oi ON oi.order_id = o.id
             WHERE o.user_id = ?
          GROUP BY o.id
          ORDER BY o.created_at DESC
        ");
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    // ----------------------------------------------------------
    // Detalhes de uma encomenda (com itens)
    // ----------------------------------------------------------
    public function findById(int $orderId, int $userId = 0): ?array {
        // Busca a encomenda
        $stmt = $this->db->prepare("
            SELECT o.*, u.name AS user_name, u.email AS user_email
              FROM orders o
              JOIN users u ON u.id = o.user_id
             WHERE o.id = ?
               AND (? = 0 OR o.user_id = ?)
             LIMIT 1
        ");
        $stmt->execute([$orderId, $userId, $userId]);
        $order = $stmt->fetch();
        if (!$order) return null;

        // Busca os itens
        $stmtItems = $this->db->prepare("
            SELECT oi.*, p.name AS product_name, p.image_url
              FROM order_items oi
              JOIN products p ON p.id = oi.product_id
             WHERE oi.order_id = ?
        ");
        $stmtItems->execute([$orderId]);
        $order['items'] = $stmtItems->fetchAll();

        return $order;
    }

    // ----------------------------------------------------------
    // Todas as encomendas (admin)
    // ----------------------------------------------------------
    public function findAll(): array {
        $stmt = $this->db->query("
            SELECT o.id, o.total, o.status, o.created_at,
                   u.name AS user_name, u.email AS user_email,
                   COUNT(oi.id) AS item_count
              FROM orders o
              JOIN users u ON u.id = o.user_id
              LEFT JOIN order_items oi ON oi.order_id = o.id
          GROUP BY o.id
          ORDER BY o.created_at DESC
        ");
        return $stmt->fetchAll();
    }

    // ----------------------------------------------------------
    // Actualiza estado da encomenda (admin)
    // ----------------------------------------------------------
    public function updateStatus(int $orderId, string $status): void {
        $allowed = ['pending', 'paid', 'shipped', 'delivered', 'cancelled'];
        if (!in_array($status, $allowed)) return;

        $stmt = $this->db->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $stmt->execute([$status, $orderId]);
    }

    // ----------------------------------------------------------
    // Estatísticas para o painel admin
    // ----------------------------------------------------------
    public function getStats(): array {
        $row = $this->db->query("
            SELECT COUNT(*) AS total_orders,
                   COALESCE(SUM(total), 0) AS total_revenue,
                   COUNT(CASE WHEN status = 'pending' THEN 1 END) AS pending_orders
              FROM orders
        ")->fetch();
        return $row;
    }
}
