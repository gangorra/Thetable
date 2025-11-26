<?php
session_start();
require_once '../config.php';
require_once '../core.php';
require_once '../classes/Reserva.php';

require_login();

$pdo = connectDB($db);
$reserva = new Reserva($pdo);

$stmt = $reserva->get_by_cliente($_SESSION['user_cliente_id']);
$reservas = $stmt->fetchAll();

// Cancelar reserva
if (isset($_GET['cancelar'])) {
    $id = (int)$_GET['cancelar'];
    $reserva->update_status($id, 'cancelada');
    header('Location: reservas.php');
    exit();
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
            --success: #28a745;
            --warning: #ffc107;
            --danger: #dc3545;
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
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header-section h2 {
            color: var(--primary);
            margin: 0;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .header-section h2 i {
            font-size: 32px;
        }

        .btn-nova {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-nova:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.4);
            color: white;
        }

        .reserva-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            margin-bottom: 20px;
            transition: all 0.3s;
            border-left: 5px solid var(--primary);
            animation: fadeIn 0.5s ease-out;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .reserva-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.12);
        }

        .reserva-header {
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1) 0%, rgba(118, 75, 162, 0.1) 100%);
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #eee;
        }

        .reserva-title {
            font-size: 18px;
            font-weight: 700;
            color: var(--primary);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .status-badge {
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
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

        .reserva-body {
            padding: 25px;
        }

        .reserva-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .info-item {
            display: flex;
            align-items: flex-start;
            gap: 12px;
        }

        .info-icon {
            font-size: 22px;
            color: var(--primary);
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .info-content {
            flex: 1;
        }

        .info-label {
            font-size: 12px;
            color: #999;
            text-transform: uppercase;
            font-weight: 600;
            margin-bottom: 4px;
        }

        .info-value {
            font-size: 16px;
            font-weight: 600;
            color: #333;
        }

        .reserva-footer {
            display: flex;
            gap: 10px;
            border-top: 1px solid #eee;
            padding-top: 20px;
        }

        .btn-action {
            padding: 10px 16px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .btn-cancelar {
            background: #fee;
            color: #c33;
            border: 1px solid #fcc;
        }

        .btn-cancelar:hover {
            background: #fdd;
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

        .empty-text {
            color: #999;
            margin-bottom: 30px;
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

            .header-section {
                flex-direction: column;
                gap: 20px;
                text-align: center;
            }

            .reserva-info {
                grid-template-columns: 1fr;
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
            <a href="../index.php">
                <i class="bi bi-house-door"></i> Dashboard
            </a>
            <a href="reservas.php" class="active">
                <i class="bi bi-calendar-check"></i> Minhas Reservas
            </a>
            <a href="nova_reserva.php">
                <i class="bi bi-plus-circle"></i> Nova Reserva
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
        <!-- Header -->
        <div class="header-section">
            <h2>
                <i class="bi bi-calendar2-check"></i> Minhas Reservas
            </h2>
            <a href="nova_reserva.php" class="btn-nova">
                <i class="bi bi-plus-circle"></i> Nova Reserva
            </a>
        </div>

        <!-- Content -->
        <?php if (empty($reservas)): ?>
            <div class="empty-state">
                <div class="empty-icon">📅</div>
                <h3 class="empty-title">Nenhuma Reserva</h3>
                <p class="empty-text">Você ainda não tem reservas. Crie uma agora!</p>
                <a href="nova_reserva.php" class="btn-nova">
                    <i class="bi bi-plus-circle"></i> Fazer uma Reserva
                </a>
            </div>
        <?php else: ?>
            <div style="display: grid; gap: 20px;">
                <?php foreach ($reservas as $r): ?>
                    <div class="reserva-card">
                        <!-- Header do Card -->
                        <div class="reserva-header">
                            <h3 class="reserva-title">
                                🍽️ <?= safe_output($r['nome_restaurante'] ?? 'Restaurante') ?>
                            </h3>
                            <span class="status-badge status-<?= $r['status'] ?>">
                                <?= ucfirst($r['status']) ?>
                            </span>
                        </div>

                        <!-- Body do Card -->
                        <div class="reserva-body">
                            <div class="reserva-info">
                                <div class="info-item">
                                    <div class="info-icon">📅</div>
                                    <div class="info-content">
                                        <div class="info-label">Data</div>
                                        <div class="info-value"><?= date('d/m/Y', strtotime($r['data_reserva'])) ?></div>
                                    </div>
                                </div>

                                <div class="info-item">
                                    <div class="info-icon">🕐</div>
                                    <div class="info-content">
                                        <div class="info-label">Hora</div>
                                        <div class="info-value"><?= date('H:i', strtotime($r['data_reserva'])) ?></div>
                                    </div>
                                </div>

                                <div class="info-item">
                                    <div class="info-icon">👥</div>
                                    <div class="info-content">
                                        <div class="info-label">Pessoas</div>
                                        <div class="info-value"><?= $r['numero_pessoas'] ?></div>
                                    </div>
                                </div>

                                <div class="info-item">
                                    <div class="info-icon">📌</div>
                                    <div class="info-content">
                                        <div class="info-label">ID Reserva</div>
                                        <div class="info-value">#<?= $r['id_reserva'] ?></div>
                                    </div>
                                </div>
                            </div>

                            <?php if ($r['status'] != 'cancelada'): ?>
                                <div class="reserva-footer">
                                    <a href="?cancelar=<?= $r['id_reserva'] ?>" class="btn-action btn-cancelar" 
                                       onclick="return confirm('Tem a certeza que quer cancelar esta reserva?')">
                                        <i class="bi bi-x-circle"></i> Cancelar
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>