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

// Obter dados do restaurante
$stmt = $pdo->prepare("SELECT * FROM restaurante WHERE id_restaurante = ?");
$stmt->execute([$restaurante_id]);
$restaurante = $stmt->fetch();

// Obter dados do usuário
$stmt = $pdo->prepare("SELECT u.*, 
    CASE 
        WHEN u.nivel_acesso = 'admin' THEN u.username
        ELSE c.nome
    END as nome,
    CASE 
        WHEN u.nivel_acesso = 'admin' THEN CONCAT(u.username, '@restaurante.com')
        ELSE c.email
    END as email,
    u.senha_hash as senha
    FROM usuario u
    LEFT JOIN cliente c ON u.id_usuario = c.usuario_id_usuario
    WHERE u.id_usuario = ?");
$stmt->execute([$_SESSION['user_id']]);
$usuario = $stmt->fetch();

$sucesso = $erro = '';

// ========== 1. ATUALIZAR PERFIL DO ADMIN ==========
if (isset($_POST['atualizar_perfil'])) {
    $nome = trim($_POST['nome']);
    $email = trim($_POST['email']);
    
    $errors = [];
    if (empty($nome)) $errors[] = 'Nome é obrigatório';
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email inválido';
    }
    
    if (empty($errors)) {
        // Atualizar username na tabela usuario
        $stmt = $pdo->prepare("UPDATE usuario SET username = ? WHERE id_usuario = ?");
        if ($stmt->execute([$nome, $_SESSION['user_id']])) {
            $sucesso = '✓ Perfil atualizado com sucesso!';
            // Recarregar dados
            $stmt = $pdo->prepare("SELECT u.*, 
                CASE 
                    WHEN u.nivel_acesso = 'admin' THEN u.username
                    ELSE c.nome
                END as nome,
                CASE 
                    WHEN u.nivel_acesso = 'admin' THEN CONCAT(u.username, '@restaurante.com')
                    ELSE c.email
                END as email,
                u.senha_hash as senha
                FROM usuario u
                LEFT JOIN cliente c ON u.id_usuario = c.usuario_id_usuario
                WHERE u.id_usuario = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $usuario = $stmt->fetch();
        } else {
            $erro = 'Erro ao atualizar perfil';
        }
    } else {
        $erro = implode('<br>', $errors);
    }
}

// ========== 2. ALTERAR SENHA ==========
if (isset($_POST['alterar_senha'])) {
    $senha_atual = $_POST['senha_atual'];
    $senha_nova = $_POST['senha_nova'];
    $senha_confirma = $_POST['senha_confirma'];
    
    $errors = [];
    
    // Verificar senha atual
    if (!password_verify($senha_atual, $usuario['senha'])) {
        $errors[] = 'Senha atual incorreta';
    }
    
    if (strlen($senha_nova) < 6) {
        $errors[] = 'Nova senha deve ter no mínimo 6 caracteres';
    }
    
    if ($senha_nova !== $senha_confirma) {
        $errors[] = 'Senhas não coincidem';
    }
    
    if (empty($errors)) {
        $hash = password_hash($senha_nova, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("UPDATE usuario SET senha_hash = ? WHERE id_usuario = ?");
        if ($stmt->execute([$hash, $_SESSION['user_id']])) {
            $sucesso = '✓ Senha alterada com sucesso!';
        } else {
            $erro = 'Erro ao alterar senha';
        }
    } else {
        $erro = implode('<br>', $errors);
    }
}

// ========== 3. CONFIGURAÇÕES DE NOTIFICAÇÕES ==========
// Criar tabela de configurações se não existir
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS config_notificacoes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        restaurante_id INT NOT NULL,
        email_nova_reserva TINYINT(1) DEFAULT 1,
        email_cancelamento TINYINT(1) DEFAULT 1,
        email_avaliacao TINYINT(1) DEFAULT 1,
        notif_antecedencia_horas INT DEFAULT 2,
        auto_confirmar TINYINT(1) DEFAULT 0,
        UNIQUE KEY unique_restaurante (restaurante_id),
        FOREIGN KEY (restaurante_id) REFERENCES restaurante(id_restaurante) ON DELETE CASCADE
    )");
} catch (PDOException $e) {
    // Tabela já existe
}

// Buscar ou criar configurações
$stmt = $pdo->prepare("SELECT * FROM config_notificacoes WHERE restaurante_id = ?");
$stmt->execute([$restaurante_id]);
$config = $stmt->fetch();

if (!$config) {
    $pdo->prepare("INSERT INTO config_notificacoes (restaurante_id) VALUES (?)")->execute([$restaurante_id]);
    $stmt = $pdo->prepare("SELECT * FROM config_notificacoes WHERE restaurante_id = ?");
    $stmt->execute([$restaurante_id]);
    $config = $stmt->fetch();
}

if (isset($_POST['atualizar_notificacoes'])) {
    $email_nova = isset($_POST['email_nova_reserva']) ? 1 : 0;
    $email_cancel = isset($_POST['email_cancelamento']) ? 1 : 0;
    $email_aval = isset($_POST['email_avaliacao']) ? 1 : 0;
    $antecedencia = (int)$_POST['notif_antecedencia_horas'];
    $auto_confirmar = isset($_POST['auto_confirmar']) ? 1 : 0;
    
    $stmt = $pdo->prepare("
        UPDATE config_notificacoes 
        SET email_nova_reserva = ?, 
            email_cancelamento = ?,
            email_avaliacao = ?,
            notif_antecedencia_horas = ?,
            auto_confirmar = ?
        WHERE restaurante_id = ?
    ");
    
    if ($stmt->execute([$email_nova, $email_cancel, $email_aval, $antecedencia, $auto_confirmar, $restaurante_id])) {
        $sucesso = '✓ Notificações atualizadas!';
        $stmt = $pdo->prepare("SELECT * FROM config_notificacoes WHERE restaurante_id = ?");
        $stmt->execute([$restaurante_id]);
        $config = $stmt->fetch();
    }
}

// ========== 4. ESTATÍSTICAS DO SISTEMA ==========
$stats = [];

// Total de reservas
$stmt = $pdo->prepare("SELECT COUNT(*) FROM reserva WHERE restaurante_id_restaurante = ?");
$stmt->execute([$restaurante_id]);
$stats['total_reservas'] = $stmt->fetchColumn() ?? 0;

// Avaliações
$stmt = $pdo->prepare("SELECT COUNT(*), AVG(nota) FROM avaliacoes WHERE restaurante_id_restaurante = ?");
$stmt->execute([$restaurante_id]);
$row = $stmt->fetch(PDO::FETCH_NUM);

if ($row && is_array($row)) {
    $stats['total_avaliacoes'] = $row[0] ?? 0;
    $stats['media_nota'] = $row[1] !== null ? round($row[1], 1) : 0;
} else {
    $stats['total_avaliacoes'] = 0;
    $stats['media_nota'] = 0;
}

// Clientes únicos
$stmt = $pdo->prepare("SELECT COUNT(DISTINCT cliente_id_cliente) FROM reserva WHERE restaurante_id_restaurante = ?");
$stmt->execute([$restaurante_id]);
$stats['clientes_unicos'] = $stmt->fetchColumn() ?? 0;

// Data de cadastro
$stats['membro_desde'] = date('d/m/Y', strtotime($restaurante['criado_em'] ?? 'now'));
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Configurações - Admin</title>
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

        * { margin: 0; padding: 0; box-sizing: border-box; }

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

        .sidebar-menu i { font-size: 18px; width: 24px; }
        .sidebar-divider { height: 1px; background: rgba(255,255,255,0.2); margin: 20px 0; }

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

        .logout-btn:hover { background: rgba(255,255,255,0.3); color: white; }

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
            margin: 0;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .config-section {
            background: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }

        .config-section h3 {
            color: var(--primary);
            margin: 0 0 20px 0;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
        }

        .form-control {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .form-check {
            display: flex;
            align-items: center;
            padding: 12px;
            background: #f8f9fa;
            border-radius: 8px;
            margin-bottom: 10px;
            transition: all 0.3s;
        }

        .form-check:hover {
            background: #e9ecef;
        }

        .form-check-input {
            width: 20px;
            height: 20px;
            margin-right: 12px;
            cursor: pointer;
        }

        .form-check-label {
            cursor: pointer;
            font-weight: 500;
            color: #333;
            margin: 0;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(102, 126, 234, 0.4);
        }

        .btn-danger {
            background: var(--danger);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-danger:hover {
            background: #c82333;
            transform: translateY(-2px);
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .stat-card {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            border-left: 4px solid var(--primary);
        }

        .stat-card.success { border-left-color: var(--success); }
        .stat-card.warning { border-left-color: var(--warning); }
        .stat-card.info { border-left-color: #17a2b8; }

        .stat-label {
            font-size: 12px;
            color: #666;
            text-transform: uppercase;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .stat-value {
            font-size: 28px;
            font-weight: 700;
            color: #333;
        }

        .info-box {
            background: #e7f3ff;
            border-left: 4px solid #2196F3;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
        }

        .info-box i {
            color: #2196F3;
            margin-right: 8px;
        }

        .warning-box {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
        }

        .warning-box i {
            color: #ffc107;
            margin-right: 8px;
        }

        .danger-zone {
            background: #fff5f5;
            border: 2px solid #fee;
            padding: 20px;
            border-radius: 10px;
            margin-top: 30px;
        }

        .danger-zone h4 {
            color: var(--danger);
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
                min-height: auto;
            }
            .main-content { margin-left: 0; padding: 20px; }
            .stats-grid { grid-template-columns: 1fr; }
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
            <a href="configuracoes.php" class="active">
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
                <i class="bi bi-gear"></i> Configurações do Sistema
            </h2>
        </div>

        <?php if ($sucesso): ?>
            <div class="alert-success">
                <i class="bi bi-check-circle-fill"></i> <?= $sucesso ?>
            </div>
        <?php endif; ?>

        <?php if ($erro): ?>
            <div class="alert-danger">
                <i class="bi bi-exclamation-triangle-fill"></i> <?= $erro ?>
            </div>
        <?php endif; ?>

        <!-- Estatísticas -->
        <div class="config-section">
            <h3>
                <i class="bi bi-bar-chart"></i> Estatísticas da Conta
            </h3>
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-label">Total de Reservas</div>
                    <div class="stat-value"><?= number_format($stats['total_reservas']) ?></div>
                </div>
                <div class="stat-card success">
                    <div class="stat-label">Avaliações Recebidas</div>
                    <div class="stat-value"><?= number_format($stats['total_avaliacoes']) ?></div>
                </div>
                <div class="stat-card warning">
                    <div class="stat-label">Média de Avaliação</div>
                    <div class="stat-value"><?= $stats['media_nota'] ?> ★</div>
                </div>
                <div class="stat-card info">
                    <div class="stat-label">Clientes Únicos</div>
                    <div class="stat-value"><?= number_format($stats['clientes_unicos']) ?></div>
                </div>
            </div>
            <div class="info-box" style="margin-top: 20px;">
                <i class="bi bi-calendar-check"></i>
                <strong>Membro desde:</strong> <?= $stats['membro_desde'] ?>
            </div>
        </div>

        <!-- Perfil do Admin -->
        <div class="config-section">
            <h3>
                <i class="bi bi-person-circle"></i> Perfil do Administrador
            </h3>
            <form method="POST">
                <div class="form-group">
                    <label for="nome">Nome/Username *</label>
                    <input type="text" class="form-control" id="nome" name="nome" 
                           value="<?= htmlspecialchars($usuario['nome'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                </div>

                <div class="form-group">
                    <label for="email">Email *</label>
                    <input type="email" class="form-control" id="email" name="email" 
                           value="<?= htmlspecialchars($usuario['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                    <small style="color: #666; display: block; margin-top: 5px;">
                        Informativo apenas - atualização de email não está disponível no momento
                    </small>
                </div>

                <button type="submit" name="atualizar_perfil" class="btn-primary">
                    <i class="bi bi-save"></i> Salvar Perfil
                </button>
            </form>
        </div>

        <!-- Alterar Senha -->
        <div class="config-section">
            <h3>
                <i class="bi bi-shield-lock"></i> Segurança - Alterar Senha
            </h3>
            
            <div class="info-box">
                <i class="bi bi-info-circle"></i>
                <strong>Dica:</strong> Use uma senha forte com pelo menos 8 caracteres, incluindo letras maiúsculas, minúsculas e números.
            </div>

            <form method="POST">
                <div class="form-group">
                    <label for="senha_atual">Senha Atual *</label>
                    <input type="password" class="form-control" id="senha_atual" 
                           name="senha_atual" required>
                </div>

                <div class="form-group">
                    <label for="senha_nova">Nova Senha * (mínimo 6 caracteres)</label>
                    <input type="password" class="form-control" id="senha_nova" 
                           name="senha_nova" minlength="6" required>
                </div>

                <div class="form-group">
                    <label for="senha_confirma">Confirmar Nova Senha *</label>
                    <input type="password" class="form-control" id="senha_confirma" 
                           name="senha_confirma" minlength="6" required>
                </div>

                <button type="submit" name="alterar_senha" class="btn-primary">
                    <i class="bi bi-key"></i> Alterar Senha
                </button>
            </form>
        </div>

        <!-- Notificações -->
        <div class="config-section">
            <h3>
                <i class="bi bi-bell"></i> Configurações de Notificações
            </h3>

            <form method="POST">
                <div class="form-check">
                    <input type="checkbox" class="form-check-input" id="email_nova_reserva" 
                           name="email_nova_reserva" <?= ($config['email_nova_reserva'] ?? 0) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="email_nova_reserva">
                        <strong>Nova Reserva</strong> - Receber email quando houver nova reserva
                    </label>
                </div>

                <div class="form-check">
                    <input type="checkbox" class="form-check-input" id="email_cancelamento" 
                           name="email_cancelamento" <?= ($config['email_cancelamento'] ?? 0) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="email_cancelamento">
                        <strong>Cancelamento</strong> - Receber email quando reserva for cancelada
                    </label>
                </div>

                <div class="form-check">
                    <input type="checkbox" class="form-check-input" id="email_avaliacao" 
                           name="email_avaliacao" <?= ($config['email_avaliacao'] ?? 0) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="email_avaliacao">
                        <strong>Nova Avaliação</strong> - Receber email quando houver nova avaliação
                    </label>
                </div>

                <div class="form-group" style="margin-top: 20px;">
                    <label for="notif_antecedencia_horas">Lembrete de Reserva (horas de antecedência)</label>
                    <input type="number" class="form-control" id="notif_antecedencia_horas" 
                           name="notif_antecedencia_horas" value="<?= $config['notif_antecedencia_horas'] ?? 2 ?>" 
                           min="0" max="48">
                    <small style="color: #666; display: block; margin-top: 5px;">
                        Você receberá um lembrete X horas antes de cada reserva confirmada
                    </small>
                </div>

                <div class="warning-box" style="margin-top: 20px;">
                    <i class="bi bi-exclamation-triangle"></i>
                    <strong>Confirmação Automática</strong>
                    <div class="form-check" style="background: transparent; padding-left: 0; margin-top: 10px;">
                        <input type="checkbox" class="form-check-input" id="auto_confirmar" 
                               name="auto_confirmar" <?= ($config['auto_confirmar'] ?? 0) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="auto_confirmar">
                            Confirmar automaticamente todas as novas reservas (não recomendado)
                        </label>
                    </div>
                </div>

                <button type="submit" name="atualizar_notificacoes" class="btn-primary" style="margin-top: 20px;">
                    <i class="bi bi-bell"></i> Salvar Notificações
                </button>
            </form>
        </div>

        <!-- Zona de Perigo -->
        <div class="config-section">
            <h3>
                <i class="bi bi-exclamation-octagon"></i> Zona de Perigo
            </h3>

            <div class="danger-zone">
                <h4>
                    <i class="bi bi-exclamation-triangle-fill"></i> Excluir Conta
                </h4>
                <p style="color: #666; margin-bottom: 15px;">
                    Ao excluir sua conta, todos os dados do restaurante, reservas, avaliações e configurações serão permanentemente removidos. Esta ação não pode ser desfeita.
                </p>
                <button class="btn-danger" onclick="alert('Funcionalidade desativada por segurança')">
                    <i class="bi bi-trash"></i> Excluir Minha Conta
                </button>
            </div>
        </div>
    </div>

    <script>
        // Validar senhas ao submeter
        const formSenha = document.querySelector('form button[name="alterar_senha"]');
        if (formSenha) {
            formSenha.closest('form').addEventListener('submit', function(e) {
                const nova = document.getElementById('senha_nova').value;
                const confirma = document.getElementById('senha_confirma').value;
                
                if (nova !== confirma) {
                    e.preventDefault();
                    alert('As senhas não coincidem!');
                }
            });
        }
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>