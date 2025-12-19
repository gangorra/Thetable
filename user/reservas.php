<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once '../config.php';
require_once '../core.php';
require_once '../classes/Reserva.php';

require_login();

if ($_SESSION['user_profile'] !== 'cliente') {
    header('Location: ../admin/index.php');
    exit();
}

$pdo = connectDB($db);

// Obter cliente_id
$query = "SELECT id_cliente FROM cliente WHERE usuario_id_usuario = :id";
$stmt = $pdo->prepare($query);
$stmt->bindParam(':id', $_SESSION['user_id'], PDO::PARAM_INT);
$stmt->execute();
$cliente = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$cliente) {
    die("Erro: Cliente não encontrado.");
}

$cliente_id = $cliente['id_cliente'];

// Filtros
$status_filter = isset($_GET['status']) ? htmlspecialchars($_GET['status'], ENT_QUOTES, 'UTF-8') : 'todas';
$ordem = isset($_GET['ordem']) ? htmlspecialchars($_GET['ordem'], ENT_QUOTES, 'UTF-8') : 'data_desc';

// Buscar reservas
$query = "SELECT r.*, 
          res.nome as restaurante_nome,
          res.endereco as restaurante_endereco,
          res.telefone as restaurante_telefone
          FROM reserva r 
          LEFT JOIN restaurante res ON r.restaurante_id_restaurante = res.id_restaurante
          WHERE r.cliente_id_cliente = :cliente_id";

$params = [':cliente_id' => $cliente_id];

if ($status_filter !== 'todas') {
    $query .= " AND r.status = :status";
    $params[':status'] = $status_filter;
}

// Ordenação
switch ($ordem) {
    case 'data_asc':
        $query .= " ORDER BY r.data_reserva ASC";
        break;
    case 'data_desc':
        $query .= " ORDER BY r.data_reserva DESC";
        break;
    case 'restaurante':
        $query .= " ORDER BY res.nome ASC";
        break;
    default:
        $query .= " ORDER BY r.data_reserva DESC";
}

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$reservas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Processar cancelamento
if (isset($_GET['cancelar'])) {
    $reserva_id = filter_input(INPUT_GET, 'cancelar', FILTER_VALIDATE_INT);
    
    if ($reserva_id) {
        $verify_query = "SELECT id_reserva FROM reserva 
                         WHERE id_reserva = :reserva_id AND cliente_id_cliente = :cliente_id";
        $verify_stmt = $pdo->prepare($verify_query);
        $verify_stmt->execute([
            ':reserva_id' => $reserva_id,
            ':cliente_id' => $cliente_id
        ]);
        
        if ($verify_stmt->fetch()) {
            $reserva = new Reserva($pdo);
            $reserva->update_status($reserva_id, 'cancelada');
            header('Location: reservas.php?msg=cancelada');
            exit();
        }
    }
    
    header('Location: reservas.php?msg=erro');
    exit();
}

function getStatusLabel($status) {
    $labels = [
        'pendente' => '⏳ Pendente',
        'confirmada' => '✅ Confirmada',
        'cancelada' => '❌ Cancelada',
        'concluida' => '✔️ Concluída'
    ];
    return $labels[$status] ?? htmlspecialchars($status);
}

function getStatusColor($status) {
    $colors = [
        'pendente' => '#ffc107',
        'confirmada' => '#28a745',
        'cancelada' => '#dc3545',
        'concluida' => '#17a2b8'
    ];
    return $colors[$status] ?? '#6c757d';
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Minhas Reservas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.9.1/font/bootstrap-icons.css">

    <style>
        :root {
            --primary: #667eea;
            --secondary: #764ba2;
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

        .filters-section {
            background: white;
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .filter-group {
            flex: 1;
            min-width: 200px;
        }

        .filter-label {
            display: block;
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .filter-select {
            width: 100%;
            padding: 10px 14px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
        }

        .filter-select:focus {
            outline: none;
            border-color: var(--primary);
        }

        .reserva-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            border-left: 5px solid var(--primary);
            transition: all 0.3s;
        }

        .reserva-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.12);
        }

        .reserva-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 20px;
        }

        .restaurante-info h3 {
            color: var(--primary);
            font-size: 22px;
            font-weight: 700;
            margin: 0 0 5px 0;
        }

        .restaurante-endereco {
            color: #666;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .status-badge {
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 12px;
            text-transform: uppercase;
            display: inline-block;
        }

        .reserva-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 10px;
        }

        .detail-item {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .detail-item i {
            font-size: 20px;
            color: var(--primary);
        }

        .detail-content {
            display: flex;
            flex-direction: column;
        }

        .detail-label {
            font-size: 11px;
            color: #999;
            text-transform: uppercase;
            font-weight: 600;
        }

        .detail-value {
            font-size: 15px;
            color: #333;
            font-weight: 600;
        }

        .reserva-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            padding-top: 15px;
            border-top: 1px solid #eee;
        }

        .btn {
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
        }

        .btn-danger {
            background: #dc3545;
            color: white;
        }

        .btn-danger:hover {
            background: #c82333;
            color: white;
            transform: translateY(-2px);
        }

        .btn-info {
            background: var(--primary);
            color: white;
        }

        .btn-info:hover {
            background: var(--secondary);
            color: white;
            transform: translateY(-2px);
        }

        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-success {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
        }

        .alert-danger {
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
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

            .reserva-details {
                grid-template-columns: 1fr;
            }

            .filters-section {
                flex-direction: column;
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
            <a href="../index.php?page=dashboard">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>

            <div class="sidebar-divider"></div>

            <a href="reservas.php" class="active">
                <i class="bi bi-calendar-check"></i> Minhas Reservas
            </a>

            <a href="nova_reserva.php">
                <i class="bi bi-plus-circle"></i> Nova Reserva
            </a>

            <a href="../index.php?page=restaurantes">
                <i class="bi bi-shop"></i> Restaurantes
            </a>

            <a href="perfil.php">
                <i class="bi bi-person"></i> Meu Perfil
            </a>
        </div>

        <div class="sidebar-footer">
            <a href="../logout.php" class="logout-btn">
                <i class="bi bi-box-arrow-right"></i> Logout
            </a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="header-section">
            <h2>
                <i class="bi bi-calendar-check"></i> Minhas Reservas
            </h2>
            <p style="color: #666; margin: 0;">Gerencie todas as suas reservas</p>
        </div>

        <?php if (isset($_GET['msg']) && $_GET['msg'] == 'cancelada'): ?>
            <div class="alert alert-success">
                <i class="bi bi-check-circle"></i> Reserva cancelada com sucesso!
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['msg']) && $_GET['msg'] == 'erro'): ?>
            <div class="alert alert-danger">
                <i class="bi bi-exclamation-triangle"></i> Erro ao processar a ação!
            </div>
        <?php endif; ?>

        <!-- Filtros -->
        <div class="filters-section">
            <div class="filter-group">
                <label class="filter-label">Filtrar por Status</label>
                <select class="filter-select" onchange="window.location.href='reservas.php?status=' + this.value + '&ordem=<?= $ordem ?>'">
                    <option value="todas" <?= $status_filter === 'todas' ? 'selected' : '' ?>>Todas</option>
                    <option value="pendente" <?= $status_filter === 'pendente' ? 'selected' : '' ?>>Pendentes</option>
                    <option value="confirmada" <?= $status_filter === 'confirmada' ? 'selected' : '' ?>>Confirmadas</option>
                    <option value="concluida" <?= $status_filter === 'concluida' ? 'selected' : '' ?>>Concluídas</option>
                    <option value="cancelada" <?= $status_filter === 'cancelada' ? 'selected' : '' ?>>Canceladas</option>
                </select>
            </div>

            <div class="filter-group">
                <label class="filter-label">Ordenar por</label>
                <select class="filter-select" onchange="window.location.href='reservas.php?status=<?= $status_filter ?>&ordem=' + this.value">
                    <option value="data_desc" <?= $ordem === 'data_desc' ? 'selected' : '' ?>>Data (Mais Recente)</option>
                    <option value="data_asc" <?= $ordem === 'data_asc' ? 'selected' : '' ?>>Data (Mais Antiga)</option>
                    <option value="restaurante" <?= $ordem === 'restaurante' ? 'selected' : '' ?>>Restaurante (A-Z)</option>
                </select>
            </div>
        </div>

        <!-- Lista de Reservas -->
        <?php if (empty($reservas)): ?>
            <div class="empty-state">
                <div class="empty-icon">📅</div>
                <h3 class="empty-title">Nenhuma Reserva Encontrada</h3>
                <p style="color: #999; margin-bottom: 20px;">Você ainda não tem reservas com esse filtro.</p>
                <a href="nova_reserva.php" class="btn btn-info">
                    <i class="bi bi-plus-circle"></i> Fazer Nova Reserva
                </a>
            </div>
        <?php else: ?>
            <?php foreach ($reservas as $r): ?>
                <div class="reserva-card" style="border-left-color: <?= getStatusColor($r['status']) ?>;">
                    <div class="reserva-header">
                        <div class="restaurante-info">
                            <h3>🍽️ <?= safe_output($r['restaurante_nome']) ?></h3>
                            <div class="restaurante-endereco">
                                <i class="bi bi-geo-alt"></i>
                                <?= safe_output($r['restaurante_endereco']) ?>
                            </div>
                        </div>
                        <span class="status-badge" style="background-color: <?= getStatusColor($r['status']) ?>; color: white;">
                            <?= getStatusLabel($r['status']) ?>
                        </span>
                    </div>

                    <div class="reserva-details">
                        <div class="detail-item">
                            <i class="bi bi-calendar3"></i>
                            <div class="detail-content">
                                <span class="detail-label">Data</span>
                                <span class="detail-value"><?= date('d/m/Y', strtotime($r['data_reserva'])) ?></span>
                            </div>
                        </div>

                        <div class="detail-item">
                            <i class="bi bi-clock"></i>
                            <div class="detail-content">
                                <span class="detail-label">Horário</span>
                                <span class="detail-value"><?= date('H:i', strtotime($r['data_reserva'])) ?></span>
                            </div>
                        </div>

                        <div class="detail-item">
                            <i class="bi bi-people"></i>
                            <div class="detail-content">
                                <span class="detail-label">Pessoas</span>
                                <span class="detail-value"><?= $r['numero_pessoas'] ?> pessoa(s)</span>
                            </div>
                        </div>

                        <div class="detail-item">
                            <i class="bi bi-telephone"></i>
                            <div class="detail-content">
                                <span class="detail-label">Telefone</span>
                                <span class="detail-value"><?= safe_output($r['restaurante_telefone']) ?></span>
                            </div>
                        </div>
                    </div>

                    <?php if (!empty($r['observacoes'])): ?>
                        <div style="padding: 15px; background: #f8f9fa; border-radius: 8px; margin-bottom: 15px;">
                            <strong style="color: #666; font-size: 12px; text-transform: uppercase;">Observações:</strong>
                            <p style="margin: 5px 0 0 0; color: #333;"><?= safe_output($r['observacoes']) ?></p>
                        </div>
                    <?php endif; ?>

                    <div class="reserva-actions">
                        <?php if ($r['status'] === 'pendente' || $r['status'] === 'confirmada'): ?>
                            <a href="reservas.php?cancelar=<?= $r['id_reserva'] ?>" 
                               class="btn btn-danger" 
                               onclick="return confirm('Tem certeza que deseja cancelar esta reserva?')">
                                <i class="bi bi-x-circle"></i> Cancelar Reserva
                            </a>
                        <?php endif; ?>
                        
                        <a href="restaurante.php?id=<?= $r['restaurante_id_restaurante'] ?>" class="btn btn-info">
                            <i class="bi bi-shop"></i> Ver Restaurante
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>