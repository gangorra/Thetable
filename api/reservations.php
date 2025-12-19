<?php
/**
 * API Reservations Endpoints
 * POST /api/reservations.php - Criar
 * GET /api/reservations.php - Minhas reservas
 * GET /api/reservations.php?id=1 - Detalhes
 * PUT /api/reservations.php?id=1 - Atualizar status
 * DELETE /api/reservations.php?id=1 - Cancelar
 */

require_once 'config.php';
require_once __DIR__ . '/../classes/Reserva.php';

$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

try {
    $pdo = connectDB($GLOBALS['db']);
    $reserva = new Reserva($pdo);
    
    // Validar autenticação
    $auth = requireAuth();
    
    // ========== CRIAR RESERVA ==========
    if ($method === 'POST') {
        $data = getJsonInput();
        
        $errors = validateRequired($data, ['restaurante_id', 'data_reserva', 'numero_pessoas']);
        if (!empty($errors)) {
            ApiResponse::validation($errors);
        }
        
        $restaurante_id = (int)$data['restaurante_id'];
        $data_reserva = $data['data_reserva'];
        $numero_pessoas = (int)$data['numero_pessoas'];
        
        // Validações
        if ($numero_pessoas < 1 || $numero_pessoas > 20) {
            ApiResponse::error("Número de pessoas inválido (1-20)", 422);
        }
        
        if (strtotime($data_reserva) < time()) {
            ApiResponse::error("Data/hora deve ser no futuro", 422);
        }
        
        // Verificar se restaurante existe
        $stmt = $pdo->prepare("SELECT id_restaurante FROM restaurante WHERE id_restaurante = ? AND ativo = 1");
        $stmt->execute([$restaurante_id]);
        if (!$stmt->fetch()) {
            ApiResponse::notFound("Restaurante não encontrado");
        }
        
        // Criar reserva
        $reserva->cliente_id_cliente = $auth['cliente_id'];
        $reserva->restaurante_id_restaurante = $restaurante_id;
        $reserva->data_reserva = $data_reserva;
        $reserva->numero_pessoas = $numero_pessoas;
        
        if ($reserva->create()) {
            $id_reserva = $pdo->lastInsertId();
            
            ApiResponse::success([
                'id' => $id_reserva,
                'status' => 'pendente',
                'data_reserva' => $data_reserva,
                'numero_pessoas' => $numero_pessoas
            ], "Reserva criada com sucesso", 201);
        } else {
            ApiResponse::error("Erro ao criar reserva", 500);
        }
    }
    
    // ========== LISTAR MINHAS RESERVAS ==========
    else if ($method === 'GET' && !$id) {
        $stmt = $reserva->get_by_cliente($auth['cliente_id']);
        $reservas = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $data = array_map(fn($r) => [
            'id' => $r['id_reserva'],
            'restaurante_id' => $r['restaurante_id_restaurante'],
            'restaurante_nome' => $r['nome_restaurante'],
            'data_reserva' => $r['data_reserva'],
            'numero_pessoas' => (int)$r['numero_pessoas'],
            'status' => $r['status'],
            'criado_em' => $r['criado_em'] ?? null
        ], $reservas);
        
        ApiResponse::success($data, "Reservas recuperadas");
    }
    
    // ========== OBTER DETALHES RESERVA ==========
    else if ($method === 'GET' && $id) {
        $stmt = $reserva->get_by_id($id);
        
        if (!$stmt) {
            ApiResponse::notFound("Reserva não encontrada");
        }
        
        $res = $stmt;
        
        // Validar permissão
        if ($res['cliente_id_cliente'] != $auth['cliente_id'] && $auth['profile'] !== 'admin') {
            ApiResponse::forbidden("Sem permissão para ver esta reserva");
        }
        
        $data = [
            'id' => $res['id_reserva'],
            'restaurante_id' => $res['restaurante_id_restaurante'],
            'restaurante_nome' => $res['nome_restaurante'],
            'data_reserva' => $res['data_reserva'],
            'numero_pessoas' => (int)$res['numero_pessoas'],
            'status' => $res['status']
        ];
        
        ApiResponse::success($data, "Detalhes da reserva");
    }
    
    // ========== ATUALIZAR STATUS (ADMIN) ==========
    else if ($method === 'PUT' && $id) {
        // Apenas admin pode atualizar
        if ($auth['profile'] !== 'admin') {
            ApiResponse::forbidden("Apenas admin pode atualizar reservas");
        }
        
        $data = getJsonInput();
        $novo_status = $data['status'] ?? null;
        
        if (!$novo_status) {
            ApiResponse::error("Status é obrigatório", 422);
        }
        
        $status_validos = ['pendente', 'confirmada', 'cancelada', 'concluida'];
        if (!in_array($novo_status, $status_validos)) {
            ApiResponse::error("Status inválido", 422);
        }
        
        if ($reserva->update_status($id, $novo_status)) {
            ApiResponse::success([
                'id' => $id,
                'status' => $novo_status
            ], "Reserva atualizada");
        } else {
            ApiResponse::error("Erro ao atualizar reserva", 500);
        }
    }
    
    // ========== CANCELAR RESERVA ==========
    else if ($method === 'DELETE' && $id) {
        // Obter reserva
        $stmt = $pdo->prepare("SELECT * FROM reserva WHERE id_reserva = ?");
        $stmt->execute([$id]);
        $res = $stmt->fetch();
        
        if (!$res) {
            ApiResponse::notFound("Reserva não encontrada");
        }
        
        // Validar permissão
        if ($res['cliente_id_cliente'] != $auth['cliente_id'] && $auth['profile'] !== 'admin') {
            ApiResponse::forbidden("Sem permissão para cancelar esta reserva");
        }
        
        // Apenas reservas pendentes podem ser canceladas
        if ($res['status'] !== 'pendente' && $res['status'] !== 'confirmada') {
            ApiResponse::error("Apenas reservas pendentes/confirmadas podem ser canceladas", 422);
        }
        
        if ($reserva->update_status($id, 'cancelada')) {
            ApiResponse::success(null, "Reserva cancelada");
        } else {
            ApiResponse::error("Erro ao cancelar reserva", 500);
        }
    }
    
    else {
        ApiResponse::error("Requisição inválida", 400);
    }
    
} catch (Exception $e) {
    ApiResponse::error("Erro: " . $e->getMessage(), 500);
}