<?php
// ============================================================
//  backend/models/UserModel.php
//  Acesso a dados — tabela users
//  REGRA: aqui só existem queries SQL. Sem lógica de negócio.
// ============================================================

require_once __DIR__ . '/../config/database.php';

class UserModel {

    private PDO $db;

    public function __construct() {
        $this->db = getDB();
    }

    // ----------------------------------------------------------
    // Procura um utilizador pelo email
    // ----------------------------------------------------------
    public function findByEmail(string $email): ?array {
        $stmt = $this->db->prepare(
            'SELECT id, name, email, password_hash, role
               FROM users
              WHERE email = ?
              LIMIT 1'
        );
        $stmt->execute([$email]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    // ----------------------------------------------------------
    // Procura um utilizador pelo ID
    // ----------------------------------------------------------
    public function findById(int $id): ?array {
        $stmt = $this->db->prepare(
            'SELECT id, name, email, role, created_at
               FROM users
              WHERE id = ?
              LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    // ----------------------------------------------------------
    // Cria um novo utilizador (registo)
    // ----------------------------------------------------------
    public function create(string $name, string $email, string $passwordHash, string $role = 'customer'): int {
        $stmt = $this->db->prepare(
            'INSERT INTO users (name, email, password_hash, role)
             VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$name, $email, $passwordHash, $role]);
        return (int) $this->db->lastInsertId();
    }

    // ----------------------------------------------------------
    // Verifica se um email já está registado
    // ----------------------------------------------------------
    public function emailExists(string $email): bool {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM users WHERE email = ?'
        );
        $stmt->execute([$email]);
        return (int) $stmt->fetchColumn() > 0;
    }

    // ----------------------------------------------------------
    // Guarda o token de recuperação de senha
    // ----------------------------------------------------------
    public function saveResetToken(int $userId, string $token, string $expires): void {
        $stmt = $this->db->prepare(
            'UPDATE users
                SET reset_token = ?, reset_expires = ?
              WHERE id = ?'
        );
        $stmt->execute([$token, $expires, $userId]);
    }

    // ----------------------------------------------------------
    // Procura utilizador pelo token de reset (apenas se válido)
    // ----------------------------------------------------------
    public function findByResetToken(string $token): ?array {
        $stmt = $this->db->prepare(
            'SELECT id, name, email
               FROM users
              WHERE reset_token = ?
                AND reset_expires > NOW()
              LIMIT 1'
        );
        $stmt->execute([$token]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    // ----------------------------------------------------------
    // Atualiza a senha e limpa o token de reset
    // ----------------------------------------------------------
    public function updatePassword(int $userId, string $newHash): void {
        $stmt = $this->db->prepare(
            'UPDATE users
                SET password_hash = ?,
                    reset_token   = NULL,
                    reset_expires = NULL
              WHERE id = ?'
        );
        $stmt->execute([$newHash, $userId]);
    }

    // ----------------------------------------------------------
    // Lista todos os utilizadores (para admin)
    // ----------------------------------------------------------
    public function findAll(): array {
        $stmt = $this->db->query(
            'SELECT id, name, email, role, created_at
               FROM users
           ORDER BY created_at DESC'
        );
        return $stmt->fetchAll();
    }
}
