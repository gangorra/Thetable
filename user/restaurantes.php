<?php
session_start();
require_once '../config.php';
require_once '../core.php';
require_once '../classes/Restaurante.php';
require_once '../classes/Avaliacao.php';

require_login();

$pdo = connectDB($db);
$restaurante = new Restaurante($pdo);
$avaliacao = new Avaliacao($pdo);

// Busca e filtros
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$ordem = isset($_GET['ordem']) ? $_GET['ordem'] : 'nome';

// Query base
$query = "SELECT r.*, 
          ROUND(AVG(a.nota), 1) as media_nota,
          COUNT(a.id_avaliacao) as total_avaliacoes
          FROM restaurante r
          LEFT JOIN avaliacoes a ON a.restaurante_id_restaurante = r.id_restaurante AND a.verificado = 1
          WHERE r.ativo = 1";

$params = [];

// Busca
if (!empty($search)) {
    $query .= " AND (r.nome LIKE :search OR r.descricao LIKE :search)";
    $params[':search'] = "%$search%";
}

$query .= " GROUP BY r.id_restaurante";

// Ordenação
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
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Restaurantes - The Table</title>
    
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

        .header-section {
            background: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }

        .header-section h2 {
            color: var(--primary);
            margin: 0 0 20px 0;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .header-section h2 i {
            font-size: 32px;
        }

        .search-filters {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 15px;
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
            cursor: pointer;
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
            <i class="bi bi-shop"></i> Restaurantes
        </div>

        <div class="sidebar-menu">
            <a href="../index.php">
                <i class="bi bi-house-door"></i> Dashboard
            </a>
            <a href="reservas.php">
                <i class="bi bi-calendar-check"></i> Minhas Reservas
            </a>
            <a href="nova_reserva.php">
                <i class="bi bi-plus-circle"></i> Nova Reserva
            </a>
            <a href="restaurantes.php" class="active">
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
        <!-- Header -->
        <div class="header-section">
            <h2>
                <i class="bi bi-shop"></i> Descobrir Restaurantes
            </h2>

            <!-- Busca e Filtros -->
            <form method="GET" class="search-filters">
                <input type="text" name="search" class="form-control-custom" 
                       placeholder="🔍 Procurar restaurante..." value="<?= safe_output($search) ?>">
                
                <select name="ordem" class="form-control-custom" onchange="this.form.submit()">
                    <option value="nome" <?= $ordem === 'nome' ? 'selected' : '' ?>>Nome (A-Z)</option>
                    <option value="preco_asc" <?= $ordem === 'preco_asc' ? 'selected' : '' ?>>Preço (Baixo-Alto)</option>
                    <option value="preco_desc" <?= $ordem === 'preco_desc' ? 'selected' : '' ?>>Preço (Alto-Baixo)</option>
                    <option value="nota" <?= $ordem === 'nota' ? 'selected' : '' ?>>Melhor Avaliado</option>
                </select>

                <button type="submit" class="btn-buscar">
                    <i class="bi bi-search"></i> Buscar
                </button>
            </form>
        </div>

        <!-- Restaurantes -->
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
                        <!-- Header -->
                        <div class="card-header">
                            <h3 class="card-title">🍽️ <?= safe_output($r['nome']) ?></h3>
                            <div class="card-preco">€<?= number_format($r['preco_medio'], 2) ?> • 📍 <?= safe_output($r['endereco']) ?></div>
                        </div>

                        <!-- Body -->
                        <div class="card-body">
                            <p class="card-description"><?= safe_output(substr($r['descricao'], 0, 100)) ?>...</p>
                        </div>

                        <!-- Footer -->
                        <div class="card-footer">
                            <div class="rating">
                                <div class="stars">
                                    <?php
                                    $nota = round($r['media_nota'] ?? 0);
                                    for ($i = 1; $i <= 5; $i++) {
                                        echo $i <= $nota ? '★' : '☆';
                                    }
                                    ?>
                                </div>
                                <span style="color: #999; font-size: 12px;">
                                    <?= $r['media_nota'] ?? '0' ?> (<?= $r['total_avaliacoes'] ?>)
                                </span>
                            </div>

                            <a href="restaurante.php?id=<?= $r['id_restaurante'] ?>" class="btn-ver">
                                Ver <i class="bi bi-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>