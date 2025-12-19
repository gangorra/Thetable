<?php
/**
 * API Profile Endpoints
 * GET /api/profile.php - Meu perfil
 * PUT /api/profile.php - Atualizar perfil
 */

require_once 'config.php';
require_once __DIR__ . '/../classes/Cliente.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = connectDB($GLOBALS['db']);
    
    // Validar autenticação
    $auth = requireAuth();
    
    // ========== OBTER PERFIL ==========
    if ($method === 'GET') {
        $query = "SELECT c.*, u.username, u.nivel_acesso
                  FROM cliente c
                  LEFT JOIN usuario u ON c.usuario_id_usuario = u.id_usuario
                  WHERE c.id_cliente = :id";
        
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':id', $auth['cliente_id']);
        $stmt->execute();
        
        if ($stmt->rowCount() === 0) {
            ApiResponse::notFound("Cliente não encontrado");
        }
        
        $client = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $data = [
            'id' => $client['id_cliente'],
            'nome' => $client['nome'],
            'email' => $client['email'],
            'telefone' => $client['telefone'],
            'username' => $client['username'],
            'profile' => $client['nivel_acesso'],
            'data_cadastro' => $client['data_cadastro']
        ];
        
        ApiResponse::success($data, "Perfil recuperado");
    }
    
    // ========== ATUALIZAR PERFIL ==========
    else if ($method === 'PUT') {
        $data = getJsonInput();
        
        // Obter cliente atual
        $query = "SELECT id_cliente FROM cliente WHERE id_cliente = :id";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':id', $auth['cliente_id']);
        $stmt->execute();
        
        if ($stmt->rowCount() === 0) {
            ApiResponse::notFound("Cliente não encontrado");
        }
        
        // Campos que podem ser atualizados
        $updates = [];
        $params = [];
        
        if (isset($data['nome']) && !empty($data['nome'])) {
            $updates[] = "nome = :nome";
            $params[':nome'] = $data['nome'];
        }
        
        if (isset($data['email']) && !empty($data['email'])) {
            // Validar email
            if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                ApiResponse::error("Email inválido", 422);
            }
            
            // Verificar se email já existe (para outro cliente)
            $stmt = $pdo->prepare("SELECT id_cliente FROM cliente WHERE email = :email AND id_cliente != :id");
            $stmt->bindParam(':email', $data['email']);
            $stmt->bindParam(':id', $auth['cliente_id']);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                ApiResponse::error("Email já está em uso", 409);
            }
            
            $updates[] = "email = :email";
            $params[':email'] = $data['email'];
        }
        
        if (isset($data['telefone']) && !empty($data['telefone'])) {
            $updates[] = "telefone = :telefone";
            $params[':telefone'] = $data['telefone'];
        }
        
        if (empty($updates)) {
            ApiResponse::error("Nenhum campo para atualizar", 422);
        }
        
        // Executar update
        $query = "UPDATE cliente SET " . implode(", ", $updates) . " WHERE id_cliente = :id";
        $params[':id'] = $auth['cliente_id'];
        
        $stmt = $pdo->prepare($query);
        
        if ($stmt->execute($params)) {
            // Buscar dados atualizados
            $query = "SELECT * FROM cliente WHERE id_cliente = :id";
            $stmt = $pdo->prepare($query);
            $stmt->bindParam(':id', $auth['cliente_id']);
            $stmt->execute();
            
            $client = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $result = [
                'id' => $client['id_cliente'],
                'nome' => $client['nome'],
                'email' => $client['email'],
                'telefone' => $client['telefone']
            ];
            
            ApiResponse::success($result, "Perfil atualizado com sucesso");
        } else {
            ApiResponse::error("Erro ao atualizar perfil", 500);
        }
    }
    
    else {
        ApiResponse::error("Requisição inválida", 400);
    }
    
} catch (Exception $e) {
    ApiResponse::error("Erro: " . $e->getMessage(), 500);
}