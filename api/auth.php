<?php
/**
 * API Authentication Endpoints
 * POST /api/auth.php?action=login - Login
 * POST /api/auth.php?action=register - Registar
 */

require_once 'config.php';
require_once __DIR__ . '/../classes/Cliente.php';
require_once __DIR__ . '/../classes/Usuario.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : null;

try {
    $pdo = connectDB($GLOBALS['db']);
    
    // ========== LOGIN ==========
    if ($method === 'POST' && $action === 'login') {
        $data = getJsonInput();
        
        // Validar campos obrigatórios - aceita username OU email
        if ((!isset($data['username']) && !isset($data['email'])) || !isset($data['password'])) {
            ApiResponse::validation(['login' => 'Username ou email é obrigatório', 'password' => 'Password é obrigatória']);
        }
        
        $identifier = isset($data['username']) ? trim($data['username']) : trim($data['email']);
        $password = $data['password'];
        
        // Verificar se é email ou username
        $isEmail = filter_var($identifier, FILTER_VALIDATE_EMAIL);
        
        if ($isEmail) {
            // Login com email
            $query = "SELECT c.*, u.id_usuario, u.username, u.senha_hash, u.nivel_acesso
                      FROM cliente c
                      INNER JOIN usuario u ON c.usuario_id_usuario = u.id_usuario
                      WHERE c.email = :identifier";
        } else {
            // Login com username
            $query = "SELECT c.*, u.id_usuario, u.username, u.senha_hash, u.nivel_acesso
                      FROM usuario u
                      LEFT JOIN cliente c ON c.usuario_id_usuario = u.id_usuario
                      WHERE u.username = :identifier";
        }
        
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':identifier', $identifier);
        $stmt->execute();
        
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Verificar se existe e se a password está correta
        if (!$user || !password_verify($password, $user['senha_hash'])) {
            ApiResponse::error("Username/email ou password incorretos", 401);
        }
        
        // Atualizar último login
        //$update = $pdo->prepare("UPDATE usuario SET ultimo_login = NOW() WHERE id_usuario = ?");
        //$update->execute([$user['id_usuario']]);
        
        // Gerar token JWT
        $token = JwtToken::generate([
            'cliente_id' => $user['id_cliente'],
            'user_id' => $user['id_usuario'],
            'email' => $user['email'],
            'profile' => $user['nivel_acesso']
        ], 86400); // 24 horas
        
        // Preparar resposta
        $responseData = [
            'user' => [
                'id' => $user['id_cliente'],
                'nome' => $user['nome'],
                'email' => $user['email'],
                'telefone' => $user['telefone'],
                'username' => $user['username'],
                'profile' => $user['nivel_acesso']
            ],
            'token' => $token,
            'expires_in' => 86400
        ];
        
        ApiResponse::success($responseData, "Login realizado com sucesso");
    }
    
    // ========== REGISTER ==========
    else if ($method === 'POST' && $action === 'register') {
        $data = getJsonInput();
        
        // Validar campos obrigatórios
        $errors = validateRequired($data, ['nome', 'email', 'telefone', 'username', 'password']);
        if (!empty($errors)) {
            ApiResponse::validation($errors);
        }
        
        $nome = trim($data['nome']);
        $email = filter_var(trim($data['email']), FILTER_SANITIZE_EMAIL);
        $telefone = trim($data['telefone']);
        $username = trim($data['username']);
        $password = $data['password'];
        
        // Validações
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            ApiResponse::error("Email inválido", 422);
        }
        
        if (strlen($password) < 6) {
            ApiResponse::error("Password deve ter no mínimo 6 caracteres", 422);
        }
        
        if (strlen($username) < 3) {
            ApiResponse::error("Username deve ter no mínimo 3 caracteres", 422);
        }
        
        // Verificar se email já existe
        $stmt = $pdo->prepare("SELECT id_cliente FROM cliente WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            ApiResponse::error("Email já está registado", 409);
        }
        
        // Verificar se username já existe
        $stmt = $pdo->prepare("SELECT id_usuario FROM usuario WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            ApiResponse::error("Username já está em uso", 409);
        }
        
        // Iniciar transação
        $pdo->beginTransaction();
        
        try {
            // Criar usuário
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $pdo->prepare("INSERT INTO usuario (username, senha_hash, nivel_acesso) 
                                   VALUES (?, ?, 'cliente')");
            $stmt->execute([$username, $password_hash]);
            $usuario_id = $pdo->lastInsertId();
            
            // Criar cliente
            $stmt = $pdo->prepare("INSERT INTO cliente (nome, email, telefone, usuario_id_usuario) 
                                   VALUES (?, ?, ?, ?)");
            $stmt->execute([$nome, $email, $telefone, $usuario_id]);
            $cliente_id = $pdo->lastInsertId();
            
            $pdo->commit();
            
            // Gerar token
            $token = JwtToken::generate([
                'cliente_id' => $cliente_id,
                'user_id' => $usuario_id,
                'email' => $email,
                'profile' => 'cliente'
            ], 86400);
            
            // Resposta
            $responseData = [
                'user' => [
                    'id' => $cliente_id,
                    'nome' => $nome,
                    'email' => $email,
                    'telefone' => $telefone,
                    'username' => $username,
                    'profile' => 'cliente'
                ],
                'token' => $token,
                'expires_in' => 86400
            ];
            
            ApiResponse::success($responseData, "Conta criada com sucesso", 201);
            
        } catch (Exception $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
    
    else {
        ApiResponse::error("Ação inválida", 400);
    }
    
} catch (Exception $e) {
    
    if (DEBUG) {
        ApiResponse::error("Erro: " . $e->getMessage(), 500);
    } else {
        ApiResponse::error("Erro no servidor", 500);
    }
}