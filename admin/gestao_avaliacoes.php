<?php
session_start();
require_once '../config.php';
require_once '../core.php';
require_once '../classes/Avaliacao.php';
require_once '../classes/DenunciaAvaliacao.php';

require_login();
if ($_SESSION['user_profile'] !== 'admin') {
    header('Location: ../index.php');
    exit();
}

$pdo = connectDB($db);

$query = "SELECT restaurante_id_restaurante FROM usuario WHERE id_usuario = :id";
$stmt = $pdo->prepare($query);
$stmt->bindParam(':id', $_SESSION['user_id']);
$stmt->execute();
$user = $stmt->fetch();

$restaurante_id = $user['restaurante_id_restaurante'];

if ($restaurante_id === NULL) {
    header('Location: associar_restaurante.php');
    exit();
}

$avaliacao = new Avaliacao($pdo);
$denuncia = new DenunciaAvaliacao($pdo);

$query_av = "SELECT a.*, c.nome as cliente_nome 
             FROM avaliacoes a 
             LEFT JOIN cliente c ON a.cliente_id_cliente = c.id_cliente 
             WHERE a.restaurante_id_restaurante = :id 
             ORDER BY a.criado_em DESC";
$stmt_av = $pdo->prepare($query_av);
$stmt_av->bindParam(':id', $restaurante_id);
$stmt_av->execute();
$avaliacoes = $stmt_av->fetchAll();

$query_den = "SELECT d.*, a.comentario, c.nome as cliente_nome, cd.nome as denunciante_nome 
              FROM denuncias_avaliacao d 
              LEFT JOIN avaliacoes a ON d.avaliacao_id_avaliacao = a.id_avaliacao
              LEFT JOIN cliente c ON a.cliente_id_cliente = c.id_cliente
              LEFT JOIN cliente cd ON d.cliente_id_cliente = cd.id_cliente
              WHERE a.restaurante_id_restaurante = :id 
              ORDER BY d.criado_em DESC";
$stmt_den = $pdo->prepare($query_den);
$stmt_den->bindParam(':id', $restaurante_id);
$stmt_den->execute();
$denuncias = $stmt_den->fetchAll();

$sucesso = $erro = '';

if ($_POST['verificar'] ?? false) {
    $id = (int) $_POST['id'];
    $stmt = $pdo->prepare("UPDATE avaliacoes SET verificado = 1 WHERE id_avaliacao = ? AND restaurante_id_restaurante = ?");
    if ($stmt->execute([$id, $restaurante_id])) {
        $sucesso = "Avaliação verificada com sucesso!";
    } else {
        $erro = "Erro ao verificar.";
    }
    header('Location: gestao_avaliacoes.php');
    exit();
}

if ($_GET['delete_av'] ?? false) {
    $id = (int) $_GET['delete_av'];
    $stmt = $pdo->prepare("DELETE FROM avaliacoes WHERE id_avaliacao = ? AND restaurante_id_restaurante = ?");
    if ($stmt->execute([$id, $restaurante_id])) {
        $sucesso = "Avaliação deletada com sucesso!";
    } else {
        $erro = "Erro ao deletar.";
    }
    header('Location: gestao_avaliacoes.php');
    exit();
}

if ($_GET['delete_den'] ?? false) {
    $id = (int) $_GET['delete_den'];
    $stmt = $pdo->prepare("DELETE FROM denuncias_avaliacao WHERE id_denuncia = ?");
    if ($stmt->execute([$id])) {
        $sucesso = "Denúncia deletada com sucesso!";
    } else {
        $erro = "Erro ao deletar denúncia.";
    }
    header('Location: gestao_avaliacoes.php');
    exit();
}

$media_nota = $pdo->prepare("SELECT AVG(nota) as media, COUNT(*) as total FROM avaliacoes WHERE restaurante_id_restaurante = ?");
$media_nota->execute([$restaurante_id]);
$stats = $media_nota->fetch();
$media = round($stats['media'] ?? 0, 1);
$total_av = $stats['total'] ?? 0;

// Obter restaurante para exibir nome na sidebar
$stmt = $pdo->prepare("SELECT * FROM restaurante WHERE id_restaurante = ?");
$stmt->execute([$restaurante_id]);
$restaurante = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="pt">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Gestão de Avaliações</title>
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
                padding: 0;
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
            .sidebar-menu a:hover, .sidebar-menu a.active {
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
            .header {
                background: white;
                padding: 20px;
                border-radius: 10px;
                box-shadow: 0 2px 10px rgba(0,0,0,0.05);
                margin-bottom: 30px;
            }
            .header h1 {
                margin: 0;
                font-size: 24px;
                color: #333;
            }
            .stats-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                gap: 20px;
                margin-bottom: 30px;
            }
            .stat-card {
                background: white;
                padding: 20px;
                border-radius: 10px;
                box-shadow: 0 2px 10px rgba(0,0,0,0.05);
                text-align: center;
            }
            .stat-number {
                font-size: 32px;
                font-weight: bold;
                color: var(--primary);
                margin-bottom: 5px;
            }
            .stat-label {
                color: #666;
                font-size: 14px;
            }
            .table-container {
                background: white;
                border-radius: 10px;
                box-shadow: 0 2px 10px rgba(0,0,0,0.05);
                overflow: hidden;
                margin-bottom: 30px;
            }
            .table {
                width: 100%;
                border-collapse: collapse;
            }
            .table thead th {
                background: #f8f9fa;
                padding: 15px;
                text-align: left;
                font-weight: 600;
                color: #333;
                border-bottom: 2px solid #eee;
            }
            .table tbody td {
                padding: 15px;
                border-bottom: 1px solid #eee;
                color: #666;
            }
            .btn-verificar {
                background: #28a745;
                color: white;
                padding: 8px 12px;
                border-radius: 5px;
                text-decoration: none;
                display: inline-flex;
                align-items: center;
                gap: 5px;
                transition: opacity 0.3s;
            }
            .btn-delete {
                background: #dc3545;
                color: white;
                padding: 8px 12px;
                border-radius: 5px;
                text-decoration: none;
                display: inline-flex;
                align-items: center;
                gap: 5px;
                transition: opacity 0.3s;
            }
            .btn-verificar:hover, .btn-delete:hover {
                opacity: 0.9;
            }
            .alert-success {
                color: #155724;
                background-color: #d4edda;
                border-color: #c3e6cb;
                padding: 15px;
                margin-bottom: 20px;
                border-radius: 5px;
            }
            .alert-danger {
                color: #721c24;
                background-color: #f8d7da;
                border-color: #f5c6cb;
                padding: 15px;
                margin-bottom: 20px;
                border-radius: 5px;
            }
            @media (max-width: 768px) {
                .sidebar {
                    width: 100%;
                    min-height: auto;
                    position: relative;
                }
                .main-content {
                    margin-left: 0;
                }
            }
        </style>
    </head>
    <body>
        <div class="sidebar">
            <div class="sidebar-brand">
                <i class="bi bi-speedometer2"></i> Admin
            </div>
            <div class="sidebar-menu">
                <a href="index.php">
                    <i class="bi bi-list-check"></i> Gerenciar Reservas
                </a>

                <a href="editar_restaurante.php">
                    <i class="bi bi-shop"></i> Editar Restaurante
                </a>

                <a href="gestao_capacidade.php">
                    <i class="bi bi-door-open"></i> Gestão de Lugares
                </a>

                <a href="gestao_avaliacoes.php" class="active">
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

        <div class="main-content">
            <div class="header">
                <h1>Gestão de Avaliações</h1>
            </div>

            <?php if ($sucesso): ?>
                <div class="alert alert-success"><?= $sucesso ?></div>
            <?php endif; ?>

            <?php if ($erro): ?>
                <div class="alert alert-danger"><?= $erro ?></div>
            <?php endif; ?>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?= $total_av ?></div>
                    <div class="stat-label">Total Avaliações</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?= $media ?> ★</div>
                    <div class="stat-label">Média de Notas</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?= count($denuncias) ?></div>
                    <div class="stat-label">Denúncias</div>
                </div>
            </div>

            <div class="table-container">
                <h2 style="padding: 20px; border-bottom: 1px solid #eee; margin: 0;">Avaliações</h2>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Data</th>
                            <th>Cliente</th>
                            <th>Nota</th>
                            <th>Comentário</th>
                            <th>Verificado</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($avaliacoes as $av): ?>
                            <tr>
                                <td><?= date('d/m/Y H:i', strtotime($av['criado_em'])) ?></td>
                                <td><?= safe_output($av['cliente_nome']) ?></td>
                                <td><?= $av['nota'] ?> ★</td>
                                <td><?= nl2br(safe_output($av['comentario'])) ?></td>
                                <td><?= $av['verificado'] ? 'Sim' : 'Não' ?></td>
                                <td>
                                    <?php if (!$av['verificado']): ?>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="id" value="<?= $av['id_avaliacao'] ?>">
                                            <button type="submit" name="verificar" class="btn-verificar">
                                                <i class="bi bi-check"></i> Verificar
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    <a href="?delete_av=<?= $av['id_avaliacao'] ?>" class="btn-delete" onclick="return confirm('Confirmar deleção?')">
                                        <i class="bi bi-trash"></i> Deletar
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.2/dist/js/bootstrap.bundle.min.js"></script>
    </body>
</html>