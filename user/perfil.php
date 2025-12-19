<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once '../config.php';
require_once '../core.php';
require_once '../classes/Cliente.php';

require_login();

if ($_SESSION['user_profile'] !== 'cliente') {
    header('Location: ../admin/index.php');
    exit();
}

$pdo = connectDB($db);

// Obter dados do cliente e usuário
$query = "SELECT c.*, u.username 
          FROM cliente c 
          INNER JOIN usuario u ON c.usuario_id_usuario = u.id_usuario
          WHERE u.id_usuario = :id";
$stmt = $pdo->prepare($query);
$stmt->bindParam(':id', $_SESSION['user_id'], PDO::PARAM_INT);
$stmt->execute();
$cliente = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$cliente) {
    die("Erro: Cliente não encontrado.");
}

$success_msg = '';
$error_msg = '';

// Processar atualização do perfil
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome_cliente = isset($_POST['nome']) ? htmlspecialchars(trim($_POST['nome']), ENT_QUOTES, 'UTF-8') : '';
    $email_cliente = isset($_POST['email']) ? filter_var($_POST['email'], FILTER_SANITIZE_EMAIL) : '';
    $telefone_cliente = isset($_POST['telefone']) ? htmlspecialchars(trim($_POST['telefone']), ENT_QUOTES, 'UTF-8') : '';
    $data_nascimento = isset($_POST['data_nascimento']) ? htmlspecialchars($_POST['data_nascimento'], ENT_QUOTES, 'UTF-8') : '';
    $senha_atual = $_POST['senha_atual'] ?? '';
    $senha_nova = $_POST['senha_nova'] ?? '';
    $senha_confirmar = $_POST['senha_confirmar'] ?? '';
    
    try {
        $pdo->beginTransaction();
        
        // Atualizar dados do cliente
        $query = "UPDATE cliente SET nome = :nome, email = :email, telefone = :telefone 
                  WHERE usuario_id_usuario = :id";
        $stmt = $pdo->prepare($query);
        $stmt->execute([
            ':nome' => $nome_cliente,
            ':email' => $email_cliente,
            ':telefone' => $telefone_cliente,
            ':id' => $_SESSION['user_id']
        ]);
        
        // Atualizar data de nascimento do cliente
        if (!empty($data_nascimento)) {
            $query = "UPDATE cliente SET data_cadastro = :data WHERE usuario_id_usuario = :id";
            $stmt = $pdo->prepare($query);
            $stmt->execute([
                ':data' => $data_nascimento,
                ':id' => $_SESSION['user_id']
            ]);
        }
        
        // Alterar senha se fornecida
        if (!empty($senha_nova)) {
            if ($senha_nova !== $senha_confirmar) {
                throw new Exception("As senhas não coincidem.");
            }
            
            // Verificar senha atual
            $query = "SELECT senha_hash FROM usuario WHERE id_usuario = :id";
            $stmt = $pdo->prepare($query);
            $stmt->execute([':id' => $_SESSION['user_id']]);
            $user = $stmt->fetch();
            
            if (!password_verify($senha_atual, $user['senha_hash'])) {
                throw new Exception("Senha atual incorreta.");
            }
            
            // Atualizar senha
            $senha_hash = password_hash($senha_nova, PASSWORD_DEFAULT);
            $query = "UPDATE usuario SET senha_hash = :senha WHERE id_usuario = :id";
            $stmt = $pdo->prepare($query);
            $stmt->execute([
                ':senha' => $senha_hash,
                ':id' => $_SESSION['user_id']
            ]);
        }
        
        $pdo->commit();
        $success_msg = "Perfil atualizado com sucesso!";
        
        // Atualizar dados na sessão
        $_SESSION['user_name'] = $nome_cliente;
        
        // Recarregar dados
        $stmt = $pdo->prepare("SELECT c.*, u.username 
                               FROM cliente c 
                               INNER JOIN usuario u ON c.usuario_id_usuario = u.id_usuario
                               WHERE u.id_usuario = :id");
        $stmt->execute([':id' => $_SESSION['user_id']]);
        $cliente = $stmt->fetch(PDO::FETCH_ASSOC);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $error_msg = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Meu Perfil</title>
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

        .form-card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            margin-bottom: 30px;
        }

        .form-section-title {
            font-size: 18px;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f0f0f0;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .form-control {
            width: 100%;
            padding: 12px 14px;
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

        .btn-primary {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(102, 126, 234, 0.4);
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

            <a href="reservas.php">
                <i class="bi bi-calendar-check"></i> Minhas Reservas
            </a>

            <a href="nova_reserva.php">
                <i class="bi bi-plus-circle"></i> Nova Reserva
            </a>

            <a href="../index.php?page=restaurantes">
                <i class="bi bi-shop"></i> Restaurantes
            </a>

            <a href="perfil.php" class="active">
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
                <i class="bi bi-person"></i> Meu Perfil
            </h2>
            <p style="color: #666; margin: 0;">Gerencie suas informações pessoais</p>
        </div>

        <?php if ($success_msg): ?>
            <div class="alert alert-success">
                <i class="bi bi-check-circle"></i> <?= $success_msg ?>
            </div>
        <?php endif; ?>

        <?php if ($error_msg): ?>
            <div class="alert alert-danger">
                <i class="bi bi-exclamation-triangle"></i> <?= $error_msg ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <!-- Dados Pessoais -->
            <div class="form-card">
                <div class="form-section-title">
                    <i class="bi bi-person-badge"></i> Dados Pessoais
                </div>

                <div class="form-group">
                    <label class="form-label">Nome Completo</label>
                    <input type="text" name="nome" class="form-control" 
                           value="<?= safe_output($cliente['nome']) ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Username</label>
                    <input type="text" class="form-control" 
                           value="<?= safe_output($cliente['username']) ?>" disabled>
                    <small style="color: #999;">O username não pode ser alterado</small>
                </div>

                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" 
                           value="<?= safe_output($cliente['email']) ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Telefone</label>
                    <input type="tel" name="telefone" class="form-control" 
                           value="<?= safe_output($cliente['telefone']) ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">Data de Cadastro</label>
                    <input type="date" name="data_nascimento" class="form-control" 
                           value="<?= $cliente['data_cadastro'] ?>">
                </div>
            </div>

            <!-- Alterar Senha -->
            <div class="form-card">
                <div class="form-section-title">
                    <i class="bi bi-lock"></i> Alterar Senha
                </div>

                <div class="form-group">
                    <label class="form-label">Senha Atual</label>
                    <input type="password" name="senha_atual" class="form-control" 
                           placeholder="Digite sua senha atual">
                </div>

                <div class="form-group">
                    <label class="form-label">Nova Senha</label>
                    <input type="password" name="senha_nova" class="form-control" 
                           placeholder="Digite a nova senha">
                </div>

                <div class="form-group">
                    <label class="form-label">Confirmar Nova Senha</label>
                    <input type="password" name="senha_confirmar" class="form-control" 
                           placeholder="Confirme a nova senha">
                </div>

                <small style="color: #999; display: block; margin-top: -10px;">
                    * Deixe em branco se não deseja alterar a senha
                </small>
            </div>

            <button type="submit" class="btn-primary">
                <i class="bi bi-save"></i> Salvar Alterações
            </button>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>