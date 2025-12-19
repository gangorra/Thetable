<?php
session_start();
require_once '../config.php';
require_once '../core.php';

require_login();
if ($_SESSION['user_profile'] !== 'admin') {
    header('Location: ../index.php');
    exit();
}

$pdo = connectDB($db);

// Obter restaurante do admin
$stmt = $pdo->prepare("SELECT restaurante_id_restaurante FROM usuario WHERE id_usuario = ?");
$stmt->execute([$_SESSION['user_id']]);
$restaurante_id = $stmt->fetchColumn();

if (!$restaurante_id) {
    header('Location: associar_restaurante.php');
    exit();
}

// Obter info do restaurante
$stmt = $pdo->prepare("SELECT * FROM restaurante WHERE id_restaurante = ?");
$stmt->execute([$restaurante_id]);
$restaurante = $stmt->fetch();

$sucesso = $erro = '';

// ========== CRIAR TABELA SE NÃO EXISTIR ==========
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS capacidade_horarios (
        id INT AUTO_INCREMENT PRIMARY KEY,
        restaurante_id INT NOT NULL,
        dia_semana VARCHAR(20) NOT NULL,
        hora_inicio TIME NOT NULL,
        hora_fim TIME NOT NULL,
        capacidade_pessoas INT NOT NULL,
        ativo TINYINT(1) DEFAULT 1,
        FOREIGN KEY (restaurante_id) REFERENCES restaurante(id_restaurante) ON DELETE CASCADE
    )");
} catch (PDOException $e) {
    // Tabela já existe
}

// ========== ATUALIZAR CONFIGURAÇÕES GERAIS ==========
if ($_POST['atualizar_config'] ?? false) {
    $capacidade_total = (int)$_POST['capacidade_total'];
    $tempo_refeicao = (int)$_POST['tempo_refeicao'];
    $antecedencia_min = (int)$_POST['antecedencia_min'];
    $antecedencia_max = (int)$_POST['antecedencia_max'];
    
    $errors = [];
    if ($capacidade_total < 1 || $capacidade_total > 1000) {
        $errors[] = 'Capacidade inválida (1-1000)';
    }
    if ($tempo_refeicao < 30 || $tempo_refeicao > 300) {
        $errors[] = 'Tempo de refeição inválido (30-300 min)';
    }
    if ($antecedencia_min < 0 || $antecedencia_min > 72) {
        $errors[] = 'Antecedência mínima inválida (0-72h)';
    }
    if ($antecedencia_max < 1 || $antecedencia_max > 365) {
        $errors[] = 'Antecedência máxima inválida (1-365 dias)';
    }
    
    if (empty($errors)) {
        try {
            try {
                $pdo->exec("ALTER TABLE restaurante 
                           ADD COLUMN capacidade_total INT DEFAULT 50,
                           ADD COLUMN tempo_medio_refeicao INT DEFAULT 120,
                           ADD COLUMN antecedencia_minima INT DEFAULT 2,
                           ADD COLUMN antecedencia_maxima INT DEFAULT 30");
            } catch (PDOException $e) {
                // Colunas já existem
            }
            
            $stmt = $pdo->prepare("UPDATE restaurante 
                                  SET capacidade_total = ?,
                                      tempo_medio_refeicao = ?,
                                      antecedencia_minima = ?,
                                      antecedencia_maxima = ?
                                  WHERE id_restaurante = ?");
            
            if ($stmt->execute([$capacidade_total, $tempo_refeicao, $antecedencia_min, $antecedencia_max, $restaurante_id])) {
                $sucesso = '✓ Configurações atualizadas com sucesso!';
                $stmt = $pdo->prepare("SELECT * FROM restaurante WHERE id_restaurante = ?");
                $stmt->execute([$restaurante_id]);
                $restaurante = $stmt->fetch();
            }
        } catch (PDOException $e) {
            $erro = 'Erro ao atualizar: ' . $e->getMessage();
        }
    } else {
        $erro = implode('<br>', $errors);
    }
}

// ========== CRIAR SLOT DE HORÁRIO ==========
if ($_POST['criar_slot'] ?? false) {
    $dia_semana = $_POST['dia_semana'];
    $hora_inicio = $_POST['hora_inicio'];
    $hora_fim = $_POST['hora_fim'];
    $capacidade = (int)$_POST['capacidade_slot'];
    
    $errors = [];
    if (empty($dia_semana)) $errors[] = 'Dia da semana obrigatório';
    if (empty($hora_inicio) || empty($hora_fim)) $errors[] = 'Horários obrigatórios';
    if ($hora_inicio >= $hora_fim) $errors[] = 'Hora fim deve ser maior que hora início';
    if ($capacidade < 1 || $capacidade > 500) $errors[] = 'Capacidade inválida (1-500)';
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO capacidade_horarios 
                                  (restaurante_id, dia_semana, hora_inicio, hora_fim, capacidade_pessoas) 
                                  VALUES (?, ?, ?, ?, ?)");
            if ($stmt->execute([$restaurante_id, $dia_semana, $hora_inicio, $hora_fim, $capacidade])) {
                $sucesso = '✓ Slot criado com sucesso!';
            }
        } catch (PDOException $e) {
            $erro = 'Erro ao criar slot: ' . $e->getMessage();
        }
    } else {
        $erro = implode('<br>', $errors);
    }
}

// ========== DELETAR SLOT ==========
if ($_GET['deletar_slot'] ?? false) {
    $id = (int)$_GET['deletar_slot'];
    try {
        $stmt = $pdo->prepare("DELETE FROM capacidade_horarios WHERE id = ? AND restaurante_id = ?");
        if ($stmt->execute([$id, $restaurante_id])) {
            $sucesso = '✓ Slot deletado!';
            header('Location: gestao_capacidade.php?sucesso=deletado');
            exit();
        }
    } catch (PDOException $e) {
        $erro = 'Erro ao deletar: ' . $e->getMessage();
    }
}

// ========== TOGGLE ATIVO ==========
if ($_GET['toggle'] ?? false) {
    $id = (int)$_GET['toggle'];
    try {
        $stmt = $pdo->prepare("UPDATE capacidade_horarios SET ativo = NOT ativo WHERE id = ? AND restaurante_id = ?");
        if ($stmt->execute([$id, $restaurante_id])) {
            header('Location: gestao_capacidade.php');
            exit();
        }
    } catch (PDOException $e) {
        $erro = 'Erro ao atualizar: ' . $e->getMessage();
    }
}

// ========== LISTAR SLOTS ==========
$stmt = $pdo->prepare("SELECT * FROM capacidade_horarios 
                      WHERE restaurante_id = ? 
                      ORDER BY FIELD(dia_semana, 'segunda', 'terca', 'quarta', 'quinta', 'sexta', 'sabado', 'domingo'), hora_inicio");
$stmt->execute([$restaurante_id]);
$slots = $stmt->fetchAll();

// ========== ESTATÍSTICAS DE OCUPAÇÃO HOJE ==========
$hoje = date('Y-m-d');
$stmt = $pdo->prepare("SELECT SUM(numero_pessoas) as total 
                      FROM reserva 
                      WHERE restaurante_id_restaurante = ? 
                      AND DATE(data_reserva) = ? 
                      AND status IN ('pendente', 'confirmada')");
$stmt->execute([$restaurante_id, $hoje]);
$ocupacao_hoje = (int)$stmt->fetchColumn();

$capacidade_total = $restaurante['capacidade_total'] ?? 50;
$percentual_ocupacao = $capacidade_total > 0 ? round(($ocupacao_hoje / $capacidade_total) * 100) : 0;

if ($_GET['sucesso'] ?? false) {
    $sucesso = '✓ Operação realizada com sucesso!';
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Gestão de Capacidade - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.9.1/font/bootstrap-icons.css">
    
    <style>
        :root { --primary: #667eea; --secondary: #764ba2; --success: #28a745; --danger: #dc3545; --warning: #ffc107; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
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
        .stat-card.success {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        }
        .stat-card.info {
            background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
        }
        .stat-card.warning {
            background: linear-gradient(135deg, #ffc107 0%, #ff9800 100%);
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
        .form-section {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            margin-bottom: 30px;
        }
        .form-section h3 {
            color: var(--primary);
            margin-bottom: 20px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .form-group-custom {
            margin-bottom: 20px;
        }
        .form-group-custom label {
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
            display: block;
        }
        .form-control-custom {
            width: 100%;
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
        .btn-custom {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(102, 126, 234, 0.4);
        }
        .slots-table {
            width: 100%;
            margin-top: 20px;
        }
        .slots-table th {
            background: #f8f9fa;
            padding: 15px;
            text-align: left;
            font-weight: 700;
            color: #666;
            border-bottom: 2px solid #e0e0e0;
        }
        .slots-table td {
            padding: 15px;
            border-bottom: 1px solid #e0e0e0;
        }
        .slots-table tr:hover {
            background: #f8f9fa;
        }
        .btn-delete {
            background: #dc3545;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
        }
        .btn-delete:hover {
            background: #c82333;
        }
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 10px;
        }
        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 10px;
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
            
            <a href="gestao_capacidade.php" class="active">
                <i class="bi bi-door-open"></i> Gestão de Lugares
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

    <div class="main-content">
        <div class="header-section">
            <h2>
                <i class="bi bi-door-open"></i> Gestão de Lugares & Horários
            </h2>
            <p style="color: #666; margin: 10px 0 0 0;">
                🍽️ Restaurante: <strong><?= safe_output($restaurante['nome']) ?></strong>
            </p>

            <div class="stats-grid">
                <div class="stat-card">
                    <i class="bi bi-people"></i>
                    <div class="stat-number"><?= $capacidade_total ?></div>
                    <div class="stat-label">Capacidade Total</div>
                </div>
                <div class="stat-card success">
                    <i class="bi bi-calendar-check"></i>
                    <div class="stat-number"><?= $ocupacao_hoje ?></div>
                    <div class="stat-label">Reservas Hoje</div>
                </div>
                <div class="stat-card info">
                    <i class="bi bi-clock"></i>
                    <div class="stat-number"><?= $restaurante['tempo_medio_refeicao'] ?? 120 ?> min</div>
                    <div class="stat-label">Tempo Médio</div>
                </div>
                <div class="stat-card warning">
                    <i class="bi bi-grid-3x3"></i>
                    <div class="stat-number"><?= count($slots) ?></div>
                    <div class="stat-label">Slots Configurados</div>
                </div>
            </div>
        </div>

        <?php if ($sucesso): ?>
            <div class="alert-success"><?= $sucesso ?></div>
        <?php endif; ?>

        <?php if ($erro): ?>
            <div class="alert-danger"><?= $erro ?></div>
        <?php endif; ?>

        <div class="form-section">
            <h3>
                <i class="bi bi-gear"></i> Configurações Gerais
            </h3>

            <form method="POST">
                <div class="row">
                    <div class="col-md-3">
                        <div class="form-group-custom">
                            <label>Capacidade Total (pessoas) *</label>
                            <input type="number" name="capacidade_total" class="form-control-custom" 
                                   value="<?= $restaurante['capacidade_total'] ?? 50 ?>" min="1" max="1000" required>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group-custom">
                            <label>Tempo Médio de Refeição (min) *</label>
                            <input type="number" name="tempo_refeicao" class="form-control-custom" 
                                   value="<?= $restaurante['tempo_medio_refeicao'] ?? 120 ?>" min="30" max="300" required>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group-custom">
                            <label>Antecedência Mínima (horas) *</label>
                            <input type="number" name="antecedencia_min" class="form-control-custom" 
                                   value="<?= $restaurante['antecedencia_minima'] ?? 2 ?>" min="0" max="72" required>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group-custom">
                            <label>Antecedência Máxima (dias) *</label>
                            <input type="number" name="antecedencia_max" class="form-control-custom" 
                                   value="<?= $restaurante['antecedencia_maxima'] ?? 30 ?>" min="1" max="365" required>
                        </div>
                    </div>
                </div>
                <button type="submit" name="atualizar_config" value="1" class="btn-custom">
                    <i class="bi bi-check-lg"></i> Salvar Configurações
                </button>
            </form>
        </div>

        <div class="form-section">
            <h3>
                <i class="bi bi-plus-circle"></i> Adicionar Slot de Horário
            </h3>

            <form method="POST">
                <div class="row">
                    <div class="col-md-3">
                        <div class="form-group-custom">
                            <label>Dia da Semana *</label>
                            <select name="dia_semana" class="form-control-custom" required>
                                <option value="">-- Selecione --</option>
                                <option value="segunda">Segunda-feira</option>
                                <option value="terca">Terça-feira</option>
                                <option value="quarta">Quarta-feira</option>
                                <option value="quinta">Quinta-feira</option>
                                <option value="sexta">Sexta-feira</option>
                                <option value="sabado">Sábado</option>
                                <option value="domingo">Domingo</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group-custom">
                            <label>Hora Início *</label>
                            <input type="time" name="hora_inicio" class="form-control-custom" required>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group-custom">
                            <label>Hora Fim *</label>
                            <input type="time" name="hora_fim" class="form-control-custom" required>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group-custom">
                            <label>Capacidade (pessoas) *</label>
                            <input type="number" name="capacidade_slot" class="form-control-custom" min="1" max="500" value="50" required>
                        </div>
                    </div>
                </div>
                <button type="submit" name="criar_slot" value="1" class="btn-custom">
                    <i class="bi bi-plus-lg"></i> Criar Slot
                </button>
            </form>
        </div>

        <div class="form-section">
            <h3>
                <i class="bi bi-list-ul"></i> Slots Configurados (<?= count($slots) ?>)
            </h3>

            <?php if (empty($slots)): ?>
                <div style="text-align: center; padding: 40px; color: #999;">
                    <i class="bi bi-calendar-x" style="font-size: 48px; margin-bottom: 10px; display: block;"></i>
                    <p>Nenhum slot configurado. Adicione slots para definir horários de disponibilidade.</p>
                </div>
            <?php else: ?>
                <table class="slots-table">
                    <thead>
                        <tr>
                            <th>Dia</th>
                            <th>Horário</th>
                            <th>Capacidade</th>
                            <th>Status</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($slots as $slot): ?>
                            <tr>
                                <td><strong><?= ucfirst($slot['dia_semana']) ?></strong></td>
                                <td><i class="bi bi-clock"></i> <?= substr($slot['hora_inicio'], 0, 5) ?> - <?= substr($slot['hora_fim'], 0, 5) ?></td>
                                <td><i class="bi bi-people"></i> <?= $slot['capacidade_pessoas'] ?> pessoas</td>
                                <td><span style="color: <?= $slot['ativo'] ? '#28a745' : '#999' ?>"><?= $slot['ativo'] ? 'Ativo' : 'Inativo' ?></span></td>
                                <td>
                                    <button onclick="if(confirm('Deletar este slot?')) window.location.href='?deletar_slot=<?= $slot['id'] ?>'" class="btn-delete">
                                        <i class="bi bi-trash"></i> Deletar
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>