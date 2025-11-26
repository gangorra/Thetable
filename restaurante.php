<?php
session_start();
require_once '../config.php';
require_once '../core.php';

require_login();

$pdo = connectDB($db);
$id = (int)($_GET['id'] ?? 0);

if ($id === 0) {
    header('Location: restaurantes.php');
    exit();
}

// Buscar restaurante diretamente
$query = "SELECT * FROM restaurante WHERE id_restaurante = :id AND ativo = 1 LIMIT 1";
$stmt = $pdo->prepare($query);
$stmt->bindParam(':id', $id);
$stmt->execute();

if ($stmt->rowCount() === 0) {
    header('Location: restaurantes.php');
    exit();
}

$rest = $stmt->fetch(PDO::FETCH_ASSOC);

// Buscar fotos
$query_fotos = "SELECT * FROM fotos_restaurante WHERE restaurante_id_restaurante = :id ORDER BY ordem ASC";
$stmt_fotos = $pdo->prepare($query_fotos);
$stmt_fotos->bindParam(':id', $id);
$stmt_fotos->execute();
$fotos = $stmt_fotos->fetchAll(PDO::FETCH_ASSOC);

// Buscar horários
$query_horarios = "SELECT * FROM horario_funcionamento WHERE restaurante_id_restaurante = :id ORDER BY FIELD(dia_semana, 'segunda', 'terca', 'quarta', 'quinta', 'sexta', 'sabado', 'domingo')";
$stmt_horarios = $pdo->prepare($query_horarios);
$stmt_horarios->bindParam(':id', $id);
$stmt_horarios->execute();
$horarios = $stmt_horarios->fetchAll(PDO::FETCH_ASSOC);

// Buscar avaliações
$query_av = "SELECT a.*, c.nome as cliente_nome FROM avaliacoes a LEFT JOIN cliente c ON a.cliente_id_cliente = c.id_cliente WHERE a.restaurante_id_restaurante = :id AND a.verificado = 1 ORDER BY a.criado_em DESC";
$stmt_av = $pdo->prepare($query_av);
$stmt_av->bindParam(':id', $id);
$stmt_av->execute();
$avaliacoes = $stmt_av->fetchAll(PDO::FETCH_ASSOC);

// Calcular média
$media = 0;
if (!empty($avaliacoes)) {
    $soma = array_sum(array_column($avaliacoes, 'nota'));
    $media = $soma / count($avaliacoes);
}

// Buscar menu
$query_menu = "SELECT * FROM menu_restaurante WHERE restaurante_id_restaurante = :id LIMIT 1";
$stmt_menu = $pdo->prepare($query_menu);
$stmt_menu->bindParam(':id', $id);
$stmt_menu->execute();
$menu_data = $stmt_menu->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= safe_output($rest['nome']) ?> - The Table</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.9.1/font/bootstrap-icons.css" rel="stylesheet">
    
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

        .header-section h1 {
            color: var(--primary);
            margin: 0 0 15px 0;
            font-weight: 700;
            font-size: 32px;
        }

        .header-info {
            display: flex;
            gap: 30px;
            margin: 15px 0;
            flex-wrap: wrap;
        }

        .info-item {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #666;
        }

        .info-item i {
            color: var(--primary);
            font-size: 18px;
        }

        .descricao {
            color: #666;
            line-height: 1.6;
            margin: 20px 0;
        }

        .fotos-section {
    background: white;
    padding: 30px;
    border-radius: 15px;
    margin-bottom: 30px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.08);
}

.fotos-section h3 {
    color: var(--primary);
    margin-bottom: 20px;
    font-weight: 700;
}

.fotos-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
}

.foto-card {
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    transition: box-shadow 0.3s, transform 0.3s;
}

.foto-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 5px 20px rgba(0,0,0,0.15);
}

.foto-card img {
    width: 100%;
    height: 200px;
    object-fit: cover;
    display: block;
    transition: transform 0.5s cubic-bezier(.23,1.1,.32,1);
}

/* Efeito zoom só na imagem ao passar mouse no card */
.foto-card:hover img {
    transform: scale(1.08);
}

        .horarios-section {
            background: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }

        .horarios-section h3 {
            color: var(--primary);
            margin-bottom: 20px;
            font-weight: 700;
        }

        .horario-item {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #eee;
        }

        .horario-item:last-child {
            border-bottom: none;
        }

        .horario-dia {
            font-weight: 600;
            color: #333;
            min-width: 120px;
        }

        .horario-tempo {
            color: #666;
        }

        .horario-fechado {
            color: #dc3545;
            font-weight: 600;
        }

        .avaliacoes-section {
            background: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }

        .avaliacoes-section h3 {
            color: var(--primary);
            margin-bottom: 20px;
            font-weight: 700;
        }

        .media-nota {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 2px solid #eee;
        }

        .media-numero {
            font-size: 36px;
            font-weight: 700;
            color: var(--primary);
        }

        .media-stars {
            color: #ffc107;
            font-size: 18px;
        }

        .media-texto {
            color: #666;
            font-size: 14px;
        }

        .avaliacao-item {
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
            margin-bottom: 12px;
        }

        .avaliacao-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .avaliacao-nome {
            font-weight: 600;
            color: #333;
        }

        .avaliacao-stars {
            color: #ffc107;
            font-size: 14px;
        }

        .avaliacao-texto {
            color: #666;
            font-size: 14px;
            line-height: 1.5;
            margin: 10px 0;
        }

        .empty-state {
            text-align: center;
            padding: 30px;
            color: #999;
        }

        .btn-custom {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(102, 126, 234, 0.4);
            color: white;
        }

        .btn-group {
            display: flex;
            gap: 10px;
            margin-top: 20px;
            flex-wrap: wrap;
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

            .header-info {
                flex-direction: column;
                gap: 10px;
            }

            .fotos-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-brand">
            <i class="bi bi-shop"></i> The Table
        </div>

        <div class="sidebar-menu">
            <a href="../index.php">
                <i class="bi bi-house-door"></i> Dashboard
            </a>
            <a href="restaurantes.php" class="active">
                <i class="bi bi-shop"></i> Restaurantes
            </a>
            <a href="reservas.php">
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
            <h1>🍽️ <?= safe_output($rest['nome']) ?></h1>
            
            <div class="header-info">
                <div class="info-item">
                    <i class="bi bi-cash-coin"></i>
                    <span>€<?= number_format($rest['preco_medio'], 2) ?> (preço médio)</span>
                </div>
                <div class="info-item">
                    <i class="bi bi-geo-alt"></i>
                    <span><?= safe_output($rest['endereco']) ?></span>
                </div>
                <div class="info-item">
                    <i class="bi bi-telephone"></i>
                    <span><?= safe_output($rest['telefone']) ?></span>
                </div>
            </div>

            <p class="descricao"><?= nl2br(safe_output($rest['descricao'])) ?></p>
        </div>

        <!-- Fotos -->
        <?php if (!empty($fotos)): ?>
        <div class="fotos-section">
            <h3>📸 Fotos</h3>
            <div class="fotos-grid">
                <?php foreach ($fotos as $f): ?>
                    <div class="foto-card">
                        <p>  </p>
                        <img src ="../<?= safe_output($f['url_foto']) ?>"
                             alt ="Foto do Restaurante"
                             onerror="this.src='https://via.placeholder.com/250x200?text=Foto'"
                             style = >
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Horários -->
        <?php if (!empty($horarios)): ?>
        <div class="horarios-section">
            <h3>🕐 Horários de Funcionamento</h3>
            <?php foreach ($horarios as $h): ?>
                <div class="horario-item">
                    <span class="horario-dia"><?= ucfirst($h['dia_semana']) ?></span>
                    <span class="<?= $h['fechado'] ? 'horario-fechado' : 'horario-tempo' ?>">
                        <?= $h['fechado'] ? 'Fechado' : $h['hora_abre'] . ' - ' . $h['hora_fecha'] ?>
                    </span>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Avaliações -->
        <div class="avaliacoes-section">
            <h3>⭐ Avaliações</h3>
            
            <?php if (!empty($avaliacoes)): ?>
                <div class="media-nota">
                    <div class="media-numero"><?= number_format($media, 1) ?></div>
                    <div>
                        <div class="media-stars">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <?= $i <= round($media) ? '★' : '☆' ?>
                            <?php endfor; ?>
                        </div>
                        <div class="media-texto"><?= count($avaliacoes) ?> avaliações</div>
                    </div>
                </div>

                <?php foreach ($avaliacoes as $av): ?>
                    <div class="avaliacao-item">
                        <div class="avaliacao-header">
                            <span class="avaliacao-nome"><?= safe_output($av['cliente_nome'] ?? 'Anónimo') ?></span>
                            <span class="avaliacao-stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <?= $i <= $av['nota'] ? '★' : '☆' ?>
                                <?php endfor; ?>
                            </span>
                        </div>
                        <p class="avaliacao-texto"><?= nl2br(safe_output($av['comentario'])) ?></p>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <p>Nenhuma avaliação ainda</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Menu -->
        <?php if ($menu_data): ?>
        <div class="fotos-section">
            <h3>📋 Menu</h3>
            <?php if ($menu_data['url_pdf']): ?>
                <a href="<?= '../' . safe_output($menu_data['url_pdf']) ?>" target="_blank" class="btn btn-info mb-3">
                    <i class="bi bi-file-pdf"></i> Descarregar PDF
                </a>
            <?php endif; ?>
            <?php if ($menu_data['url_imagem']): ?>
                <div>
                    <img src="<?= '../' . safe_output($menu_data['url_imagem']) ?>" class="img-fluid rounded" style="max-height: 400px;" onerror="this.style.display='none'">
                </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Ações -->
        <div class="fotos-section">
            <div class="btn-group">
                <a href="nova_avaliacao.php?restaurante=<?= $id ?>" class="btn-custom">
                    <i class="bi bi-star"></i> Avaliar
                </a>
                <a href="nova_reserva.php?restaurante=<?= $id ?>" class="btn-custom">
                    <i class="bi bi-calendar-check"></i> Fazer Reserva
                </a>
                <a href="restaurantes.php" class="btn-custom" style="background: linear-gradient(135deg, #6c757d 0%, #495057 100%);">
                    <i class="bi bi-arrow-left"></i> Voltar
                </a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>