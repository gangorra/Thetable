<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once 'config.php';
require_once 'core.php';
require_once 'classes/Reserva.php';
require_once 'classes/Restaurante.php';

require_login();

// Verificar se é cliente
if ($_SESSION['user_profile'] !== 'cliente') {
    header('Location: admin/index.php');
    exit();
}

$pdo = connectDB($db);

// Obter cliente_id através da tabela cliente
$query = "SELECT id_cliente FROM cliente WHERE usuario_id_usuario = :id";
$stmt = $pdo->prepare($query);
$stmt->bindParam(':id', $_SESSION['user_id'], PDO::PARAM_INT);
$stmt->execute();
$cliente = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$cliente) {
    die("Erro: Utilizador sem cliente associado.");
}

$cliente_id = $cliente['id_cliente'];

// Definir qual página mostrar (dashboard ou restaurantes)
$page = isset($_GET['page']) ? htmlspecialchars($_GET['page'], ENT_QUOTES, 'UTF-8') : 'dashboard';
$allowed_pages = ['dashboard', 'restaurantes'];

if (!in_array($page, $allowed_pages)) {
    $page = 'dashboard';
}

// === DASHBOARD: Buscar reservas ===
if ($page === 'dashboard') {
    $query = "SELECT r.*, 
              res.nome as restaurante_nome,
              res.endereco as restaurante_endereco
              FROM reserva r 
              LEFT JOIN restaurante res ON r.restaurante_id_restaurante = res.id_restaurante
              WHERE r.cliente_id_cliente = :cliente_id
              ORDER BY r.data_reserva DESC
              LIMIT 5";
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':cliente_id', $cliente_id, PDO::PARAM_INT);
    $stmt->execute();
    $reservas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Estatísticas
    $query_stats = "SELECT 
                    SUM(CASE WHEN status = 'pendente' THEN 1 ELSE 0 END) as pendentes,
                    SUM(CASE WHEN status = 'confirmada' THEN 1 ELSE 0 END) as confirmadas,
                    SUM(CASE WHEN status = 'concluida' THEN 1 ELSE 0 END) as concluidas,
                    COUNT(*) as total
                    FROM reserva WHERE cliente_id_cliente = :cliente_id";
    $stmt_stats = $pdo->prepare($query_stats);
    $stmt_stats->bindParam(':cliente_id', $cliente_id, PDO::PARAM_INT);
    $stmt_stats->execute();
    $stats = $stmt_stats->fetch(PDO::FETCH_ASSOC);
}

// === RESTAURANTES: Buscar e filtrar ===
if ($page === 'restaurantes') {
    $search = isset($_GET['search']) ? htmlspecialchars(trim($_GET['search']), ENT_QUOTES, 'UTF-8') : '';
    $ordem = isset($_GET['ordem']) ? htmlspecialchars($_GET['ordem'], ENT_QUOTES, 'UTF-8') : 'nome';
    
    $allowed_ordem = ['nome', 'preco_asc', 'preco_desc', 'nota'];
    if (!in_array($ordem, $allowed_ordem)) {
        $ordem = 'nome';
    }

    $query = "SELECT r.*, 
              ROUND(AVG(a.nota), 1) as media_nota,
              COUNT(a.id_avaliacao) as total_avaliacoes
              FROM restaurante r
              LEFT JOIN avaliacoes a ON a.restaurante_id_restaurante = r.id_restaurante AND a.verificado = 1
              WHERE r.ativo = 1";

    $params = [];

    if (!empty($search)) {
        $query .= " AND (r.nome LIKE :search OR r.descricao LIKE :search)";
        $params[':search'] = "%$search%";
    }

    $query .= " GROUP BY r.id_restaurante";

    // Usar switch mais seguro com ORDER BY preparado
    switch ($ordem) {
        case 'preco_asc':
            $query .= " ORDER BY r.preco_medio ASC";
            break;
        case 'preco_desc':
            $query .= " ORDER BY r.preco_medio DESC";
            break;
        case 'nota':
            $query .= " ORDER BY media_nota DESC";
            break;
        default:
            $query .= " ORDER BY r.nome ASC";
    }

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $restaurantes = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Processar cancelamento com validação melhorada
if (isset($_GET['cancelar'])) {
    $reserva_id = filter_input(INPUT_GET, 'cancelar', FILTER_VALIDATE_INT);
    
    if ($reserva_id) {
        // Verificar se a reserva pertence ao cliente antes de cancelar
        $verify_query = "SELECT id_reserva FROM reserva 
                         WHERE id_reserva = :reserva_id AND cliente_id_cliente = :cliente_id";
        $verify_stmt = $pdo->prepare($verify_query);
        $verify_stmt->bindParam(':reserva_id', $reserva_id, PDO::PARAM_INT);
        $verify_stmt->bindParam(':cliente_id', $cliente_id, PDO::PARAM_INT);
        $verify_stmt->execute();
        
        if ($verify_stmt->fetch()) {
            $reserva = new Reserva($pdo);
            $reserva->update_status($reserva_id, 'cancelada');
            header('Location: index.php?msg=cancelada');
            exit();
        }
    }
    
    header('Location: index.php?msg=erro');
    exit();
}

// Função helper para status labels
function getStatusLabel($status) {
    $labels = [
        'pendente' => '⏳ Pendente',
        'confirmada' => '✅ Confirmada',
        'cancelada' => '❌ Cancelada',
        'concluida' => '✔️ Concluída'
    ];
    return $labels[$status] ?? htmlspecialchars($status);
}

// Função helper para renderizar estrelas
function renderStars($nota) {
    $nota_rounded = round($nota);
    $stars = '';
    for ($i = 1; $i <= 5; $i++) {
        $stars .= $i <= $nota_rounded ? '★' : '☆';
    }
    return $stars;
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cliente - Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.9.1/font/bootstrap-icons.css">

    <style>
        :root {
            --primary: #667eea;
            --secondary: #764ba2;
            --danger: #dc3545;
            --warning: #ffc107;
            --success: #28a745;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding: 20px 0;
        }

        .sidebar {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            min-height: 100vh;
            padding: 30px 0;
            position: fixed;
            width: 250px;
            left: 0;
            top: 0;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            z-index: 1000;
        }

        .sidebar-brand {
            color: white;
            font-size: 20px;
            font-weight: bold;
            padding: 20px;
            margin-bottom: 30px;
            border-bottom: 2px solid rgba(255,255,255,0.2);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 15px 20px;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            transition: all 0.3s;
            gap: 12px;
            font-size: 14px;
        }

        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background: rgba(255,255,255,0.1);
            color: white;
            border-left: 4px solid white;
            padding-left: 16px;
        }

        .sidebar-menu i {
            font-size: 18px;
            width: 24px;
        }

        .sidebar-divider {
            height: 1px;
            background: rgba(255,255,255,0.2);
            margin: 20px 0;
        }

        .sidebar-footer {
            position: absolute;
            bottom: 20px;
            left: 0;
            right: 0;
            padding: 0 20px;
        }

        .logout-btn {
            width: 100%;
            background: rgba(255,255,255,0.2);
            color: white;
            border: 1px solid rgba(255,255,255,0.3);
            padding: 10px;
            border-radius: 6px;
            transition: all 0.3s;
            cursor: pointer;
            text-decoration: none;
            display: block;
            text-align: center;
        }

        .logout-btn:hover {
            background: rgba(255,255,255,0.3);
            color: white;
        }

        .main-content {
            margin-left: 250px;
            padding: 30px;
        }

        .header-section {
            background: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }

        .header-section h2 {
            color: var(--primary);
            margin: 0 0 10px 0;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .header-section h2 i {
            font-size: 32px;
        }

        .alert-custom {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }

        .stat-card.pending {
            background: linear-gradient(135deg, #ffc107 0%, #ff9800 100%);
        }

        .stat-card.confirmed {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        }

        .stat-card.completed {
            background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
        }

        .stat-number {
            font-size: 36px;
            font-weight: 700;
            margin: 10px 0;
        }

        .stat-label {
            font-size: 14px;
            opacity: 0.9;
        }

        .search-filters {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 15px;
            margin-bottom: 30px;
        }

        .form-control-custom {
            padding: 12px 14px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
        }

        .form-control-custom:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .btn-buscar {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-buscar:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(102, 126, 234, 0.4);
        }

        .restaurante-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            transition: all 0.3s;
            border-left: 5px solid var(--primary);
        }

        .restaurante-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.12);
        }

        .card-header {
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1) 0%, rgba(118, 75, 162, 0.1) 100%);
            padding: 20px;
            border-bottom: 1px solid #eee;
        }

        .card-title {
            font-size: 20px;
            font-weight: 700;
            color: var(--primary);
            margin: 0 0 10px 0;
        }

        .card-preco {
            font-size: 14px;
            color: #999;
        }

        .card-body {
            padding: 20px;
        }

        .card-description {
            color: #666;
            font-size: 14px;
            margin-bottom: 15px;
            line-height: 1.5;
        }

        .card-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 20px;
            border-top: 1px solid #eee;
            background: #f8f9fa;
        }

        .rating {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .stars {
            color: #ffc107;
            font-size: 14px;
        }

        .btn-ver {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-ver:hover {
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(102, 126, 234, 0.3);
        }

        .reserva-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            border-left: 4px solid var(--primary);
            transition: all 0.3s;
        }

        .reserva-card:hover {
            box-shadow: 0 4px 15px rgba(0,0,0,0.12);
        }

        .reserva-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .restaurante-name {
            font-size: 18px;
            font-weight: 700;
            color: var(--primary);
        }

        .status-badge {
            padding: 6px 12px;
            border-radius: 15px;
            font-weight: 600;
            font-size: 11px;
            text-transform: uppercase;
        }

        .status-pendente {
            background: #fff3cd;
            color: #856404;
        }

        .status-confirmada {
            background: #d4edda;
            color: #155724;
        }

        .status-cancelada {
            background: #f8d7da;
            color: #721c24;
        }

        .status-concluida {
            background: #d1ecf1;
            color: #0c5460;
        }

        .reserva-details {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            color: #666;
            font-size: 14px;
        }

        .detail-item {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .detail-item i {
            color: var(--primary);
        }

        .empty-state {
            text-align: center;
            padding: 60px 30px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }

        .empty-icon {
            font-size: 64px;
            color: #ddd;
            margin-bottom: 20px;
        }

        .empty-title {
            font-size: 24px;
            color: #333;
            font-weight: 700;
            margin-bottom: 10px;
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
                min-height: auto;
            }

            .main-content {
                margin-left: 0;
                padding: 20px;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .search-filters {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-brand">
            <i class="bi bi-person-circle"></i> Cliente
        </div>

        <div class="sidebar-menu">
            <a href="index.php?page=dashboard" class="<?= $page === 'dashboard' ? 'active' : '' ?>">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>

            <div class="sidebar-divider"></div>

            <a href="user/reservas.php">
                <i class="bi bi-calendar-check"></i> Minhas Reservas
            </a>

            <a href="user/nova_reserva.php">
                <i class="bi bi-plus-circle"></i> Nova Reserva
            </a>

            <a href="index.php?page=restaurantes" class="<?= $page === 'restaurantes' ? 'active' : '' ?>">
                <i class="bi bi-shop"></i> Restaurantes
            </a>

            <a href="user/perfil.php">
                <i class="bi bi-person"></i> Meu Perfil
            </a>
        </div>

        <div class="sidebar-footer">
            <a href="logout.php" class="logout-btn">
                <i class="bi bi-box-arrow-right"></i> Logout
            </a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <?php if ($page === 'dashboard'): ?>
            <!-- ============ DASHBOARD ============ -->
            <div class="header-section">
                <h2>
                    <i class="bi bi-speedometer2"></i> Dashboard
                </h2>
                <p style="color: #666; margin: 0;">Bem-vindo, <?= safe_output($_SESSION['user_name'] ?? 'Cliente') ?>!</p>
            </div>

            <?php if (isset($_GET['msg']) && $_GET['msg'] == 'cancelada'): ?>
                <div class="alert-custom">
                    <i class="bi bi-check-circle"></i> Reserva cancelada com sucesso!
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['msg']) && $_GET['msg'] == 'erro'): ?>
                <div class="alert-custom" style="background: #f8d7da; border-color: #f5c6cb; color: #721c24;">
                    <i class="bi bi-exclamation-triangle"></i> Erro ao processar a ação!
                </div>
            <?php endif; ?>

            <!-- Stats -->
            <div class="stats-grid">
                <div class="stat-card pending">
                    <i class="bi bi-hourglass-split"></i>
                    <div class="stat-number"><?= $stats['pendentes'] ?? 0 ?></div>
                    <div class="stat-label">Pendentes</div>
                </div>
                <div class="stat-card confirmed">
                    <i class="bi bi-check-circle"></i>
                    <div class="stat-number"><?= $stats['confirmadas'] ?? 0 ?></div>
                    <div class="stat-label">Confirmadas</div>
                </div>
                <div class="stat-card completed">
                    <i class="bi bi-calendar-check"></i>
                    <div class="stat-number"><?= $stats['concluidas'] ?? 0 ?></div>
                    <div class="stat-label">Concluídas</div>
                </div>
                <div class="stat-card">
                    <i class="bi bi-calendar3"></i>
                    <div class="stat-number"><?= $stats['total'] ?? 0 ?></div>
                    <div class="stat-label">Total</div>
                </div>
            </div>

            <!-- Últimas Reservas -->
            <div class="header-section">
                <h2 style="font-size: 20px; margin-bottom: 20px;">
                    <i class="bi bi-clock-history" style="font-size: 24px;"></i> Últimas Reservas
                </h2>

                <?php if (empty($reservas)): ?>
                    <div class="empty-state" style="padding: 30px;">
                        <p style="color: #999; margin: 0;">Nenhuma reserva ainda.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($reservas as $r): ?>
                        <div class="reserva-card">
                            <div class="reserva-header">
                                <span class="restaurante-name">🍽️ <?= safe_output($r['restaurante_nome']) ?></span>
                                <span class="status-badge status-<?= $r['status'] ?>">
                                    <?= getStatusLabel($r['status']) ?>
                                </span>
                            </div>
                            <div class="reserva-details">
                                <div class="detail-item">
                                    <i class="bi bi-calendar3"></i>
                                    <?= date('d/m/Y', strtotime($r['data_reserva'])) ?>
                                </div>
                                <div class="detail-item">
                                    <i class="bi bi-clock"></i>
                                    <?= date('H:i', strtotime($r['data_reserva'])) ?>
                                </div>
                                <div class="detail-item">
                                    <i class="bi bi-people"></i>
                                    <?= $r['numero_pessoas'] ?> pessoa(s)
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

        <?php elseif ($page === 'restaurantes'): ?>
            <!-- ============ RESTAURANTES ============ -->
            <div class="header-section">
                <h2>
                    <i class="bi bi-shop"></i> Descobrir Restaurantes
                </h2>

                <!-- Busca e Filtros -->
                <form method="GET" class="search-filters">
                    <input type="hidden" name="page" value="restaurantes">
                    <input type="text" name="search" class="form-control-custom" 
                           placeholder="🔍 Procurar restaurante..." value="<?= safe_output($search ?? '') ?>">
                    
                    <select name="ordem" class="form-control-custom" onchange="this.form.submit()">
                        <option value="nome" <?= ($ordem ?? '') === 'nome' ? 'selected' : '' ?>>Nome (A-Z)</option>
                        <option value="preco_asc" <?= ($ordem ?? '') === 'preco_asc' ? 'selected' : '' ?>>Preço (Baixo-Alto)</option>
                        <option value="preco_desc" <?= ($ordem ?? '') === 'preco_desc' ? 'selected' : '' ?>>Preço (Alto-Baixo)</option>
                        <option value="nota" <?= ($ordem ?? '') === 'nota' ? 'selected' : '' ?>>Melhor Avaliado</option>
                    </select>

                    <button type="submit" class="btn-buscar">
                        <i class="bi bi-search"></i> Buscar
                    </button>
                </form>
            </div>

            <!-- Lista de Restaurantes -->
            <?php if (empty($restaurantes)): ?>
                <div class="empty-state">
                    <div class="empty-icon">🔍</div>
                    <h3 class="empty-title">Nenhum Restaurante Encontrado</h3>
                    <p style="color: #999;">Tente uma busca diferente</p>
                </div>
            <?php else: ?>
                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); gap: 25px;">
                    <?php foreach ($restaurantes as $r): ?>
                        <div class="restaurante-card">
                            <div class="card-header">
                                <h3 class="card-title">🍽️ <?= safe_output($r['nome']) ?></h3>
                                <div class="card-preco">€<?= number_format($r['preco_medio'], 2) ?> • 📍 <?= safe_output($r['endereco']) ?></div>
                            </div>

                            <div class="card-body">
                                <p class="card-description"><?= safe_output(substr($r['descricao'], 0, 100)) ?>...</p>
                            </div>

                            <div class="card-footer">
                                <div class="rating">
                                    <div class="stars">
                                        <?= renderStars($r['media_nota'] ?? 0) ?>
                                    </div>
                                    <span style="color: #999; font-size: 12px;">
                                        <?= $r['media_nota'] ?? '0' ?> (<?= $r['total_avaliacoes'] ?>)
                                    </span>
                                </div>

                                <a href="user/restaurante.php?id=<?= $r['id_restaurante'] ?>" class="btn-ver">
                                    Ver <i class="bi bi-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>