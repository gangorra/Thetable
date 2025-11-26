<?php
session_start();
require_once './config.php';
require_once './core.php';
require_once './classes/Reserva.php';
require_once './classes/Cliente.php';

require_login();

// ✅ NOVO: Verificar se admin sem restaurante
if ($_SESSION['user_profile'] === 'admin') {
    $pdo = connectDB($db);
    $query = "SELECT restaurante_id_restaurante FROM usuario WHERE id_usuario = :id";
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':id', $_SESSION['user_id']);
    $stmt->execute();
    $user = $stmt->fetch();
    
    // Se admin sem restaurante, redirecionar para associar
    if ($user['restaurante_id_restaurante'] === NULL) {
        header('Location: admin/associar_restaurante.php');
        exit();
    }
    
    // Se admin com restaurante, ir para dashboard admin
    header('Location: admin/index.php');
    exit();
}

// Cliente - continuar normalmente
$pdo = connectDB($db);
$cliente = new Cliente($pdo);
$reserva = new Reserva($pdo);

// Obter info do cliente
$cliente_info = null;
if ($_SESSION['user_cliente_id']) {
    $cliente->get_by_id($_SESSION['user_cliente_id']);
    $cliente_info = $cliente;
}

// Obter próximas reservas
$stmt = $reserva->get_by_cliente($_SESSION['user_cliente_id']);
$todas_reservas = $stmt->fetchAll();

$proximas_reservas = [];
$total_reservas = count($todas_reservas);

foreach ($todas_reservas as $res) {
    if (strtotime($res['data_reserva']) >= time() && $res['status'] != 'cancelada') {
        $proximas_reservas[] = $res;
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard - Sistema de Reservas</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.9.1/font/bootstrap-icons.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" rel="stylesheet"/>
    
    <style>
        :root {
            --primary: #667eea;
            --secondary: #764ba2;
            --success: #28a745;
            --warning: #ffc107;
            --danger: #dc3545;
            --light-bg: #f8f9fa;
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
        }

        .sidebar-brand {
            color: white;
            font-size: 24px;
            font-weight: bold;
            padding: 20px 20px;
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
            font-size: 15px;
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
        }

        .logout-btn:hover {
            background: rgba(255,255,255,0.3);
            color: white;
        }

        .main-content {
            margin-left: 250px;
            padding: 30px;
        }

        .navbar-top {
            background: white;
            padding: 20px 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            border-radius: 10px;
        }

        .navbar-top h2 {
            margin: 0;
            color: var(--primary);
            font-weight: 600;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 18px;
        }

        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            margin-bottom: 20px;
            transition: all 0.3s;
            border-left: 5px solid var(--primary);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.12);
        }

        .stat-icon {
            font-size: 32px;
            color: var(--primary);
            margin-bottom: 10px;
        }

        .stat-number {
            font-size: 28px;
            font-weight: bold;
            color: var(--primary);
        }

        .stat-label {
            font-size: 14px;
            color: #999;
            margin-top: 5px;
        }

        .card-custom {
            background: white;
            border: none;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            overflow: hidden;
            transition: all 0.3s;
        }

        .card-custom:hover {
            box-shadow: 0 8px 25px rgba(0,0,0,0.12);
        }

        .card-header-custom {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            padding: 20px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card-header-custom i {
            font-size: 20px;
        }

        .reserva-item {
            padding: 15px;
            border-bottom: 1px solid #eee;
            transition: all 0.3s;
        }

        .reserva-item:last-child {
            border-bottom: none;
        }

        .reserva-item:hover {
            background: #f8f9fa;
        }

        .reserva-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .reserva-name {
            font-weight: 600;
            color: var(--primary);
            font-size: 16px;
        }

        .reserva-status {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .reserva-info {
            display: flex;
            gap: 20px;
            font-size: 14px;
            color: #666;
            margin-top: 8px;
        }

        .reserva-info i {
            color: var(--primary);
            width: 16px;
        }

        .btn-custom {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            border: none;
            color: white;
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s;
            cursor: pointer;
        }

        .btn-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(102, 126, 234, 0.4);
            color: white;
            text-decoration: none;
        }

        .empty-state {
            text-align: center;
            padding: 40px;
            color: #999;
        }

        .empty-state i {
            font-size: 48px;
            color: #ddd;
            margin-bottom: 15px;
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

            .navbar-top {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-brand">
            <i class="bi bi-calendar-check"></i> Reservas
        </div>

        <div class="sidebar-menu">
            <a href="index.php" class="active">
                <i class="bi bi-house-door"></i> Dashboard
            </a>
            <a href="user/restaurantes.php">
                <i class="bi bi-shop"></i> Restaurantes
            </a>
            <a href="user/reservas.php">
                <i class="bi bi-calendar-check"></i> Minhas Reservas
            </a>
            <a href="user/nova_reserva.php">
                <i class="bi bi-plus-circle"></i> Nova Reserva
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
        <!-- Navbar Top -->
        <div class="navbar-top">
            <h2>
                <i class="bi bi-house-door"></i> Dashboard
            </h2>
            <div class="user-info">
                <div>
                    <div style="font-weight: 600; color: var(--primary);">
                        <?= safe_output($_SESSION['user_username']) ?>
                    </div>
                    <small style="color: #999;">👤 Cliente</small>
                </div>
                <div class="user-avatar">
                    <?= strtoupper(substr($_SESSION['user_username'], 0, 1)) ?>
                </div>
            </div>
        </div>

        <!-- Stats Row -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-icon">📅</div>
                    <div class="stat-number"><?= count($proximas_reservas) ?></div>
                    <div class="stat-label">Próximas Reservas</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-icon">📊</div>
                    <div class="stat-number"><?= $total_reservas ?></div>
                    <div class="stat-label">Total de Reservas</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-icon">✉️</div>
                    <div class="stat-number"><?= safe_output($cliente_info->email ?? 'N/A') ?></div>
                    <div class="stat-label">Email</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-icon">📞</div>
                    <div class="stat-number"><?= safe_output($cliente_info->telefone ?? 'N/A') ?></div>
                    <div class="stat-label">Telefone</div>
                </div>
            </div>
        </div>

        <!-- Próximas Reservas -->
        <div class="row">
            <div class="col-md-8">
                <div class="card-custom">
                    <div class="card-header-custom">
                        <i class="bi bi-calendar-event"></i> Próximas Reservas
                    </div>
                    <div class="card-body" style="padding: 0;">
                        <?php if (count($proximas_reservas) > 0): ?>
                            <?php foreach (array_slice($proximas_reservas, 0, 5) as $res): ?>
                                <div class="reserva-item">
                                    <div class="reserva-header">
                                        <span class="reserva-name">
                                            🍽️ <?= safe_output($res['nome_restaurante'] ?? 'Restaurante') ?>
                                        </span>
                                        <span class="reserva-status bg-<?= $res['status'] === 'confirmada' ? 'success' : 'warning' ?>" style="color: white;">
                                            <?= ucfirst($res['status']) ?>
                                        </span>
                                    </div>
                                    <div class="reserva-info">
                                        <div>
                                            <i class="bi bi-calendar"></i>
                                            <?= date('d/m/Y H:i', strtotime($res['data_reserva'])) ?>
                                        </div>
                                        <div>
                                            <i class="bi bi-people"></i>
                                            <?= $res['numero_pessoas'] ?> pessoa(s)
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            <?php if (count($proximas_reservas) > 5): ?>
                                <div style="padding: 15px; text-align: center; border-top: 1px solid #eee;">
                                    <a href="user/reservas.php" class="btn-custom" style="display: inline-block;">
                                        Ver todas (<?= count($proximas_reservas) ?>)
                                    </a>
                                </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="empty-state">
                                <div><i class="bi bi-calendar-x"></i></div>
                                <p>Nenhuma reserva agendada</p>
                                <a href="user/nova_reserva.php" class="btn-custom" style="display: inline-block; margin-top: 10px;">
                                    Fazer uma Reserva
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="col-md-4">
                <div class="card-custom">
                    <div class="card-header-custom">
                        <i class="bi bi-lightning"></i> Ações Rápidas
                    </div>
                    <div class="card-body">
                        <a href="user/restaurantes.php" class="btn-custom" style="display: block; width: 100%; text-align: center; margin-bottom: 10px;">
                            <i class="bi bi-shop"></i> Ver Restaurantes
                        </a>
                        <a href="user/nova_reserva.php" class="btn-custom" style="display: block; width: 100%; text-align: center; margin-bottom: 10px;">
                            <i class="bi bi-plus-circle"></i> Nova Reserva
                        </a>
                        <a href="user/reservas.php" class="btn-custom" style="display: block; width: 100%; text-align: center; background: linear-gradient(135deg, #6c757d 0%, #495057 100%); margin-bottom: 10px;">
                            <i class="bi bi-list"></i> Ver Todas
                        </a>
                        <a href="user/perfil.php" class="btn-custom" style="display: block; width: 100%; text-align: center; background: linear-gradient(135deg, #28a745 0%, #20c997 100%);">
                            <i class="bi bi-person"></i> Meu Perfil
                        </a>
                    </div>
                </div>

                <div class="card-custom" style="margin-top: 20px;">
                    <div class="card-header-custom">
                        <i class="bi bi-info-circle"></i> Dicas
                    </div>
                    <div class="card-body">
                        <ul style="padding-left: 20px; color: #666; font-size: 14px;">
                            <li>Reserve com antecedência</li>
                            <li>Confirme a localização</li>
                            <li>Verifique horários</li>
                            <li>Cancele com aviso prévio</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>