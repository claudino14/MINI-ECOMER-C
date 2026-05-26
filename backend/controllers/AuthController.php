<?php
// ============================================================
//  backend/controllers/AuthController.php
//  Lógica de negócio — autenticação
//  REGRA: aqui validamos dados e tomamos decisões. Sem SQL direto.
// ============================================================

require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../config/app.php';

class AuthController {

    private UserModel $userModel;

    public function __construct() {
        $this->userModel = new UserModel();
    }

    // ----------------------------------------------------------
    // REGISTO — cria uma nova conta
    // ----------------------------------------------------------
    public function register(array $data): void {
        // 1. Validar campos obrigatórios
        $name     = trim($data['name']     ?? '');
        $email    = trim($data['email']    ?? '');
        $password = trim($data['password'] ?? '');
        $confirm  = trim($data['confirm']  ?? '');

        if (empty($name) || empty($email) || empty($password)) {
            jsonError('Todos os campos são obrigatórios.');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            jsonError('Email inválido.');
        }

        if (strlen($password) < 6) {
            jsonError('A senha deve ter pelo menos 6 caracteres.');
        }

        if ($password !== $confirm) {
            jsonError('As senhas não coincidem.');
        }

        // 2. Verificar se o email já existe
        if ($this->userModel->emailExists($email)) {
            jsonError('Este email já está registado.');
        }

        // 3. Criar o utilizador com senha encriptada
        // password_hash usa bcrypt — nunca guarda a senha em texto simples!
        $hash   = password_hash($password, PASSWORD_BCRYPT);
        $userId = $this->userModel->create($name, $email, $hash);

        jsonSuccess(['message' => 'Conta criada com sucesso!', 'user_id' => $userId], 201);
    }

    // ----------------------------------------------------------
    // LOGIN — verifica credenciais e inicia sessão
    // ----------------------------------------------------------
    public function login(array $data): void {
        $email    = trim($data['email']    ?? '');
        $password = trim($data['password'] ?? '');

        if (empty($email) || empty($password)) {
            jsonError('Email e senha são obrigatórios.');
        }

        // Procura o utilizador pelo email
        $user = $this->userModel->findByEmail($email);

        // password_verify compara com o hash guardado na BD
        // Usamos a mesma mensagem para email inválido e senha errada
        // (evita que atacantes descubram quais emails existem)
        if (!$user || !password_verify($password, $user['password_hash'])) {
            jsonError('Email ou senha incorretos.', 401);
        }

        // Inicia sessão
        loginUser($user);

        jsonSuccess([
            'message' => 'Login realizado com sucesso!',
            'user'    => [
                'id'   => $user['id'],
                'name' => $user['name'],
                'role' => $user['role'],
            ],
        ]);
    }

    // ----------------------------------------------------------
    // LOGOUT — termina a sessão
    // ----------------------------------------------------------
    public function logout(): void {
        logoutUser();
        jsonSuccess(['message' => 'Sessão terminada.']);
    }

    // ----------------------------------------------------------
    // SESSÃO — retorna utilizador atual (para o frontend verificar)
    // ----------------------------------------------------------
    public function session(): void {
        $user = getSessionUser();

        if (!$user) {
            jsonSuccess(['authenticated' => false, 'user' => null]);
        }

        jsonSuccess([
            'authenticated' => true,
            'user'          => $user,
        ]);
    }

    // ----------------------------------------------------------
    // FORGOT PASSWORD — gera token e simula envio de email
    // ----------------------------------------------------------
    public function forgotPassword(array $data): void {
        $email = trim($data['email'] ?? '');

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            jsonError('Email inválido.');
        }

        $user = $this->userModel->findByEmail($email);

        // Respondemos sempre com sucesso para não revelar se o email existe
        if (!$user) {
            jsonSuccess(['message' => 'Se o email existir, receberá um link de recuperação.']);
        }

        // Gera token seguro com validade de 30 minutos
        $token   = generateResetToken();
        $expires = date('Y-m-d H:i:s', strtotime('+' . RESET_TOKEN_EXPIRE . ' minutes'));

        $this->userModel->saveResetToken($user['id'], $token, $expires);

        // Em produção, enviaríamos email aqui com mail() ou PHPMailer
        // Para desenvolvimento, guardamos o link no ficheiro de log
        $resetLink = BASE_URL . '/frontend/pages/reset-password.html?token=' . $token;
        $logFile   = __DIR__ . '/../../exports/reset_links.log';
        file_put_contents($logFile, date('Y-m-d H:i:s') . ' | ' . $email . ' | ' . $resetLink . PHP_EOL, FILE_APPEND);

        jsonSuccess([
            'message'    => 'Link de recuperação gerado.',
            'reset_link' => $resetLink,  // apenas para desenvolvimento!
        ]);
    }

    // ----------------------------------------------------------
    // RESET PASSWORD — define nova senha com o token
    // ----------------------------------------------------------
    public function resetPassword(array $data): void {
        $token    = trim($data['token']    ?? '');
        $password = trim($data['password'] ?? '');
        $confirm  = trim($data['confirm']  ?? '');

        if (empty($token) || empty($password)) {
            jsonError('Token e nova senha são obrigatórios.');
        }

        if (strlen($password) < 6) {
            jsonError('A senha deve ter pelo menos 6 caracteres.');
        }

        if ($password !== $confirm) {
            jsonError('As senhas não coincidem.');
        }

        // Verifica se o token existe e não expirou
        $user = $this->userModel->findByResetToken($token);

        if (!$user) {
            jsonError('Token inválido ou expirado.', 400);
        }

        // Atualiza a senha
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $this->userModel->updatePassword($user['id'], $hash);

        jsonSuccess(['message' => 'Senha alterada com sucesso! Pode fazer login.']);
    }
}
