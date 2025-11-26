<?php
/**
 * API Restaurants Endpoints
 * GET /api/restaurants.php - Listar todos
 * GET /api/restaurants.php?id=1 - Detalhes
 * GET /api/restaurants.php?search=pizzaria - Buscar
 */

require_once 'config.php';
require_once __DIR__ . '/../classes/Restaurante.php';
require_once __DIR__ . '/../classes/Avaliacao.php';
require_once __DIR__ . '/../classes/FotoRestaurante.php';
require_once __DIR__ . '/../classes/HorarioFuncionamento.php';

$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;
$search = isset($_GET['search']) ? trim($_GET['search']) : null;

try {
    $pdo = connectDB($GLOBALS['db']);
    $restaurante = new Restaurante($pdo);
    $avaliacao = new Avaliacao($pdo);
    $foto = new FotoRestaurante($pdo);
    $horario = new HorarioFuncionamento($pdo);
    
    // ========== LISTAR TODOS ==========
    if ($method === 'GET' && !$id && !$search) {
        $query = "SELECT r.*, 
                  AVG(a.nota) as media_nota,
                  COUNT(a.id_avaliacao) as total_avaliacoes
                  FROM restaurante r
                  LEFT JOIN avaliacoes a ON a.restaurante_id_restaurante = r.id_restaurante AND a.verificado = 1
                  WHERE r.ativo = 1
                  GROUP BY r.id_restaurante
                  ORDER BY r.nome ASC";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute();
        $restaurantes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $data = [];
        foreach ($restaurantes as $r) {
            $data[] = [
                'id' => $r['id_restaurante'],
                'nome' => $r['nome'],
                'endereco' => $r['endereco'],
                'telefone' => $r['telefone'],
                'preco_medio' => (float)$r['preco_medio'],
                'descricao' => $r['descricao'],
                'media_nota' => round($r['media_nota'] ?? 0, 1),
                'total_avaliacoes' => (int)$r['total_avaliacoes'],
                'ativo' => (bool)$r['ativo']
            ];
        }
        
        ApiResponse::success($data, "Restaurantes recuperados", 200);
    }
    
    // ========== BUSCAR POR ID ==========
    else if ($method === 'GET' && $id) {
        if (!$restaurante->get_by_id($id) || !$restaurante->ativo) {
            ApiResponse::notFound("Restaurante não encontrado");
        }
        
        // Fotos
        $fotos_stmt = $foto->get_by_restaurante($id);
        $fotos = $fotos_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Horários
        $horarios_stmt = $horario->get_by_restaurante($id);
        $horarios = $horarios_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Média de avaliações
        $media = $avaliacao->get_media_nota($id);
        
        // Avaliações recentes
        $avaliacoes_stmt = $avaliacao->get_by_restaurante($id);
        $avaliacoes = [];
        while ($av = $avaliacoes_stmt->fetch(PDO::FETCH_ASSOC)) {
            $avaliacoes[] = [
                'id' => $av['id_avaliacao'],
                'cliente_nome' => $av['cliente_nome'],
                'nota' => (int)$av['nota'],
                'comentario' => $av['comentario']
            ];
        }
        
        $data = [
            'id' => $restaurante->id_restaurante,
            'nome' => $restaurante->nome,
            'endereco' => $restaurante->endereco,
            'telefone' => $restaurante->telefone,
            'preco_medio' => (float)$restaurante->preco_medio,
            'descricao' => $restaurante->descricao,
            'horario_abre' => $restaurante->horario_abre,
            'horario_fecha' => $restaurante->horario_fecha,
            'media_nota' => round($media, 1),
            'fotos' => array_map(fn($f) => [
                'id' => $f['id_foto'],
                'url' => url('/' . $f['url_foto']),
                'tipo' => $f['tipo']
            ], $fotos),
            'horarios' => array_map(fn($h) => [
                'dia' => $h['dia_semana'],
                'abre' => $h['hora_abre'],
                'fecha' => $h['hora_fecha'],
                'fechado' => (bool)$h['fechado']
            ], $horarios),
            'avaliacoes' => $avaliacoes
        ];
        
        ApiResponse::success($data, "Detalhes do restaurante");
    }
    
    // ========== BUSCAR RESTAURANTES ==========
    else if ($method === 'GET' && $search) {
        $searchTerm = "%$search%";
        
        $query = "SELECT r.*, 
                  AVG(a.nota) as media_nota,
                  COUNT(a.id_avaliacao) as total_avaliacoes
                  FROM restaurante r
                  LEFT JOIN avaliacoes a ON a.restaurante_id_restaurante = r.id_restaurante AND a.verificado = 1
                  WHERE r.ativo = 1 AND (r.nome LIKE :search OR r.descricao LIKE :search)
                  GROUP BY r.id_restaurante
                  ORDER BY r.nome ASC";
        
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':search', $searchTerm);
        $stmt->execute();
        $restaurantes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $data = [];
        foreach ($restaurantes as $r) {
            $data[] = [
                'id' => $r['id_restaurante'],
                'nome' => $r['nome'],
                'endereco' => $r['endereco'],
                'telefone' => $r['telefone'],
                'preco_medio' => (float)$r['preco_medio'],
                'descricao' => $r['descricao'],
                'media_nota' => round($r['media_nota'] ?? 0, 1),
                'total_avaliacoes' => (int)$r['total_avaliacoes']
            ];
        }
        
        ApiResponse::success($data, "Resultados da busca");
    }
    
    else {
        ApiResponse::error("Requisição inválida", 400);
    }
    
} catch (Exception $e) {
    ApiResponse::error("Erro ao recuperar restaurantes", 500);
}

/**
 * Gerar URL absoluta
 */
function url($path) {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
    $url = $protocol . $_SERVER['HTTP_HOST'];
    return $url . $path;
}
