<?php
// ============================================================
//  backend/models/ProductModel.php
//  Acesso a dados — tabelas products e categories
// ============================================================

require_once __DIR__ . '/../config/database.php';

class ProductModel {

    private PDO $db;

    public function __construct() {
        $this->db = getDB();
    }

    // ----------------------------------------------------------
    // Lista todos os produtos activos (com nome da categoria)
    // ----------------------------------------------------------
    public function findAll(string $lang = 'pt'): array {
        $catName = $lang === 'fr' ? 'c.name_fr' : 'c.name_pt';
        $stmt = $this->db->prepare("
            SELECT p.id, p.name, p.description, p.price, p.stock,
                   p.image_url, p.is_active, p.category_id,
                   {$catName} AS category_name
              FROM products p
              JOIN categories c ON c.id = p.category_id
             WHERE p.is_active = 1
          ORDER BY p.id DESC
        ");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // ----------------------------------------------------------
    // Filtra por categoria
    // ----------------------------------------------------------
    public function findByCategory(int $categoryId, string $lang = 'pt'): array {
        $catName = $lang === 'fr' ? 'c.name_fr' : 'c.name_pt';
        $stmt = $this->db->prepare("
            SELECT p.id, p.name, p.description, p.price, p.stock,
                   p.image_url, p.category_id,
                   {$catName} AS category_name
              FROM products p
              JOIN categories c ON c.id = p.category_id
             WHERE p.is_active = 1 AND p.category_id = ?
          ORDER BY p.id DESC
        ");
        $stmt->execute([$categoryId]);
        return $stmt->fetchAll();
    }

    // ----------------------------------------------------------
    // Pesquisa por nome
    // ----------------------------------------------------------
    public function search(string $query, string $lang = 'pt'): array {
        $catName = $lang === 'fr' ? 'c.name_fr' : 'c.name_pt';
        $stmt = $this->db->prepare("
            SELECT p.id, p.name, p.description, p.price, p.stock,
                   p.image_url, p.category_id,
                   {$catName} AS category_name
              FROM products p
              JOIN categories c ON c.id = p.category_id
             WHERE p.is_active = 1
               AND (p.name LIKE ? OR p.description LIKE ?)
          ORDER BY p.id DESC
        ");
        $like = '%' . $query . '%';
        $stmt->execute([$like, $like]);
        return $stmt->fetchAll();
    }

    // ----------------------------------------------------------
    // Produto por ID
    // ----------------------------------------------------------
    public function findById(int $id): ?array {
        $stmt = $this->db->prepare("
            SELECT p.*, c.name_pt AS category_pt, c.name_fr AS category_fr
              FROM products p
              JOIN categories c ON c.id = p.category_id
             WHERE p.id = ? AND p.is_active = 1
             LIMIT 1
        ");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    // ----------------------------------------------------------
    // Cria produto (admin)
    // ----------------------------------------------------------
    public function create(array $data): int {
        $stmt = $this->db->prepare("
            INSERT INTO products (category_id, name, description, price, stock, image_url)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $data['category_id'],
            $data['name'],
            $data['description'] ?? '',
            $data['price'],
            $data['stock'] ?? 0,
            $data['image_url'] ?? null,
        ]);
        return (int) $this->db->lastInsertId();
    }

    // ----------------------------------------------------------
    // Actualiza produto (admin)
    // ----------------------------------------------------------
    public function update(int $id, array $data): void {
        $stmt = $this->db->prepare("
            UPDATE products
               SET category_id = ?, name = ?, description = ?,
                   price = ?, stock = ?, image_url = ?
             WHERE id = ?
        ");
        $stmt->execute([
            $data['category_id'],
            $data['name'],
            $data['description'] ?? '',
            $data['price'],
            $data['stock'],
            $data['image_url'] ?? null,
            $id,
        ]);
    }

    // ----------------------------------------------------------
    // Desactiva produto — soft delete (admin)
    // ----------------------------------------------------------
    public function delete(int $id): void {
        $stmt = $this->db->prepare("UPDATE products SET is_active = 0 WHERE id = ?");
        $stmt->execute([$id]);
    }

    // ----------------------------------------------------------
    // Lista todas as categorias
    // ----------------------------------------------------------
    public function getCategories(string $lang = 'pt'): array {
        $col = $lang === 'fr' ? 'name_fr' : 'name_pt';
        $stmt = $this->db->query("SELECT id, {$col} AS name, slug FROM categories ORDER BY name");
        return $stmt->fetchAll();
    }

    // ----------------------------------------------------------
    // Reduz stock após compra
    // ----------------------------------------------------------
    public function decreaseStock(int $productId, int $qty): void {
        $stmt = $this->db->prepare("
            UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?
        ");
        $stmt->execute([$qty, $productId, $qty]);
    }
}
