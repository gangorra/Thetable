<?php
session_start();
require_once '../config.php';
require_once '../core.php';
require_once '../classes/Reserva.php';

require_login();
if ($_SESSION['user_profile'] !== 'admin') {
    header('Location: ../index.php');
    exit();
}

$pdo = connectDB($db);

// Obter restaurante_id do admin
$query = "SELECT restaurante_id_restaurante FROM usuario WHERE id_usuario = :id";
$stmt = $pdo->prepare($query);
$stmt->bindParam(':id', $_SESSION['user_id']);
$stmt->execute();
$user = $stmt->fetch();

$restaurante_id = $user['restaurante_id_restaurante'];

// Se admin sem restaurante, redirecionar
if ($restaurante_id === NULL) {
    header('Location: associar_restaurante.php');
    exit();
}

// Obter info do restaurante
$query = "SELECT * FROM restaurante WHERE id_restaurante = :id";
$stmt = $pdo->prepare($query);
$stmt->bindParam(':id', $restaurante_id);
$stmt->execute();
$restaurante = $stmt->fetch();

// Buscar reservas deste restaurante (com prepared statement)
$query = "SELECT r.*, 
          c.nome as cliente_nome, 
          c.telefone as cliente_telefone,
          c.email as cliente_email,
          res.nome as restaurante_nome
          FROM reserva r 
          LEFT JOIN cliente c ON r.cliente_id_cliente = c.id_cliente
          LEFT JOIN restaurante res ON r.restaurante_id_restaurante = res.id_restaurante
          WHERE r.restaurante_id_restaurante = ?
          ORDER BY r.data_reserva DESC";
$stmt = $pdo->prepare($query);
$stmt->execute([$restaurante_id]);
$reservas = $stmt->fetchAll();

// Estatísticas
$pendentes = count(array_filter($reservas, fn($r) => $r['status'] == 'pendente'));
$confirmadas = count(array_filter($reservas, fn($r) => $r['status'] == 'confirmada'));
$canceladas = count(array_filter($reservas, fn($r) => $r['status'] == 'cancelada'));

// Processar mudança de status
if ($_POST['status'] ?? false) {
    $reserva = new Reserva($pdo);
    $reserva->update_status($_POST['id'], $_POST['status']);
    header('Location: index.php');
    exit();
}

// Processar eliminação
if ($_GET['delete'] ?? false) {
    $reserva = new Reserva($pdo);
    $reserva->delete($_GET['delete']);
    header('Location: index.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin - Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.9.1/font/bootstrap-icons.css">
    
    <style>
        :root {
            --primary: #667eea;
            --secondary: #764ba2;
            --danger: #dc3545;
            --warning: #ffc107;
            --success: #28a745;
            --info: #17a2b8;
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

        .restaurante-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid var(--primary);
        }

        .restaurante-info p {
            margin: 5px 0;
            color: #666;
            font-size: 14px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 20px;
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

        .stat-card.cancelled {
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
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

        .table-section {
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            overflow: hidden;
        }

        .table-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            padding: 25px;
            font-weight: 700;
            font-size: 18px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .table-header i {
            font-size: 24px;
        }

        .table-custom {
            margin: 0;
            width: 100%;
        }

        .table-custom thead {
            background: #f8f9fa;
            border-bottom: 2px solid #e9ecef;
        }

        .table-custom thead th {
            color: #666;
            font-weight: 700;
            padding: 20px;
            border: none;
            font-size: 14px;
            text-transform: uppercase;
        }

        .table-custom tbody tr {
            border-bottom: 1px solid #e9ecef;
            transition: all 0.3s;
        }

        .table-custom tbody tr:hover {
            background: #f8f9fa;
        }

        .table-custom tbody td {
            padding: 20px;
            vertical-align: middle;
        }

        .cliente-name {
            font-weight: 600;
            color: var(--primary);
        }

        .status-select {
            padding: 8px 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            background: white;
            color: #333;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .status-select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .btn-delete {
            background: #fee;
            color: #c33;
            border: 1px solid #fcc;
            padding: 8px 12px;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-delete:hover {
            background: #fdd;
        }

        .empty-state {
            text-align: center;
            padding: 60px 30px;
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

            .table-custom {
                font-size: 12px;
            }

            .table-custom thead th,
            .table-custom tbody td {
                padding: 10px;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-brand">
            <i class="bi bi-speedometer2"></i> Admin
        </div>

        <div class="sidebar-menu">
            <a href="../index.php">
                <i class="bi bi-house-door"></i> Voltar ao Site
            </a>
            
            <div class="sidebar-divider"></div>
            
            <a href="index.php" class="active">
                <i class="bi bi-list-check"></i> Gerenciar Reservas
            </a>
            
            <a href="editar_restaurante.php">
                <i class="bi bi-shop"></i> Editar Restaurante
            </a>
            
            <a href="gestao_mesas.php">
                <i class="bi bi-grid-3x3"></i> Gestão de Mesas
            </a>
            
            <a href="gestao_avaliacoes.php">
                <i class="bi bi-star"></i> Avaliações
            </a>
            
            <a href="calendario.php">
                <i class="bi bi-calendar-week"></i> Calendário
            </a>
            
            <div class="sidebar-divider"></div>
            
            <a href="relatorios.php">
                <i class="bi bi-graph-up"></i> Relatórios
            </a>
            
            <a href="configuracoes.php">
                <i class="bi bi-gear"></i> Configurações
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
                <i class="bi bi-list-check"></i> Gerenciar Reservas
            </h2>

            <div class="restaurante-info">
                <p><strong>🍽️ Restaurante:</strong> <?= safe_output($restaurante['nome']) ?></p>
                <p><strong>📍 Endereço:</strong> <?= safe_output($restaurante['endereco']) ?></p>
                <p><strong>📞 Telefone:</strong> <?= safe_output($restaurante['telefone']) ?></p>
            </div>

            <div class="stats-grid">
                <div class="stat-card pending">
                    <i class="bi bi-hourglass-split"></i>
                    <div class="stat-number"><?= $pendentes ?></div>
                    <div class="stat-label">Pendentes</div>
                </div>
                <div class="stat-card confirmed">
                    <i class="bi bi-check-circle"></i>
                    <div class="stat-number"><?= $confirmadas ?></div>
                    <div class="stat-label">Confirmadas</div>
                </div>
                <div class="stat-card cancelled">
                    <i class="bi bi-x-circle"></i>
                    <div class="stat-number"><?= $canceladas ?></div>
                    <div class="stat-label">Canceladas</div>
                </div>
                <div class="stat-card" style="background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);">
                    <i class="bi bi-calendar"></i>
                    <div class="stat-number"><?= count($reservas) ?></div>
                    <div class="stat-label">Total</div>
                </div>
            </div>
        </div>

        <!-- Table -->
        <div class="table-section">
            <div class="table-header">
                <i class="bi bi-table"></i> Reservas do Seu Restaurante
            </div>

            <?php if (empty($reservas)): ?>
                <div class="empty-state">
                    <div class="empty-icon">🔭</div>
                    <h3 class="empty-title">Nenhuma Reserva</h3>
                    <p style="color: #999;">As reservas aparecerão aqui quando os clientes fizerem pedidos.</p>
                </div>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table class="table-custom">
                        <thead>
                            <tr>
                                <th>Cliente</th>
                                <th>Email</th>
                                <th>Telefone</th>
                                <th>Data/Hora</th>
                                <th>Pessoas</th>
                                <th>Status</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reservas as $r): ?>
                                <tr>
                                    <td>
                                        <span class="cliente-name">
                                            👤 <?= safe_output($r['cliente_nome'] ?? 'N/A') ?>
                                        </span>
                                    </td>
                                    <td><?= safe_output($r['cliente_email'] ?? 'N/A') ?></td>
                                    <td><?= safe_output($r['cliente_telefone'] ?? 'N/A') ?></td>
                                    <td>
                                        <span>📅 <?= date('d/m/Y H:i', strtotime($r['data_reserva'])) ?></span>
                                    </td>
                                    <td>
                                        <span>👥 <?= $r['numero_pessoas'] ?></span>
                                    </td>
                                    <td>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="id" value="<?= $r['id_reserva'] ?>">
                                            <select name="status" onchange="this.form.submit()" class="status-select">
                                                <option value="pendente" <?= $r['status'] == 'pendente' ? 'selected' : '' ?>>⏳ Pendente</option>
                                                <option value="confirmada" <?= $r['status'] == 'confirmada' ? 'selected' : '' ?>>✅ Confirmada</option>
                                                <option value="cancelada" <?= $r['status'] == 'cancelada' ? 'selected' : '' ?>>❌ Cancelada</option>
                                                <option value="concluida" <?= $r['status'] == 'concluida' ? 'selected' : '' ?>>✔️ Concluída</option>
                                            </select>
                                        </form>
                                    </td>
                                    <td>
                                        <a href="?delete=<?= $r['id_reserva'] ?>" class="btn-delete" 
                                           onclick="return confirm('Tem a certeza que quer eliminar esta reserva?')">
                                            <i class="bi bi-trash"></i> Apagar
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>