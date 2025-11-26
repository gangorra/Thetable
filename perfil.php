<?php
session_start();
require_once '../config.php';
require_once '../core.php';
require_once '../classes/Cliente.php';

require_login();

$pdo = connectDB($db);
$cliente = new Cliente($pdo);

// Obter dados do cliente
$cliente->get_by_id($_SESSION['user_cliente_id']);

$html = '';
$sucesso = '';

// Atualizar perfil
if ($_POST['atualizar'] ?? false) {
    $nome = trim(filter_input(INPUT_POST, 'nome', FILTER_SANITIZE_SPECIAL_CHARS));
    $email = trim(filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL));
    $telefone = trim(filter_input(INPUT_POST, 'telefone', FILTER_SANITIZE_SPECIAL_CHARS));
    
    $errors = [];
    
    if (empty($nome)) {
        $errors[] = 'Nome é obrigatório.';
    }
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email inválido.';
    }
    
    if (empty($telefone)) {
        $errors[] = 'Telefone é obrigatório.';
    }
    
    // Verificar se email já existe para outro cliente
    if (!empty($email) && $email !== $cliente->email) {
        $stmt = $pdo->prepare("SELECT id_cliente FROM cliente WHERE email = :email AND id_cliente != :id");
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':id', $_SESSION['user_cliente_id']);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $errors[] = 'Email já está em uso.';
        }
    }
    
    if (empty($errors)) {
        $cliente->nome = $nome;
        $cliente->email = $email;
        $cliente->telefone = $telefone;
        
        if ($cliente->update()) {
            $sucesso = '✓ Perfil atualizado com sucesso!';
        } else {
            $html = '<div class="alert alert-danger">Erro ao atualizar perfil.</div>';
        }
    } else {
        foreach ($errors as $error) {
            $html .= '<div class="alert alert-danger">' . safe_output($error) . '</div>';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Meu Perfil - The Table</title>
    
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
            margin: 0;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .header-section h2 i {
            font-size: 32px;
        }

        .card-custom {
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            overflow: hidden;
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

        .card-body-custom {
            padding: 30px;
        }

        .form-group-custom {
            margin-bottom: 25px;
        }

        .form-group-custom label {
            font-weight: 600;
            color: #333;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .form-group-custom label i {
            color: var(--primary);
            font-size: 16px;
        }

        .form-control-custom {
            width: 100%;
            padding: 12px 14px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
            background: #f8f9fa;
        }

        .form-control-custom:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
            background: white;
        }

        .profile-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 40px;
            margin: 0 auto 20px;
        }

        .profile-info {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 30px;
            border-bottom: 1px solid #eee;
        }

        .profile-name {
            font-size: 24px;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 5px;
        }

        .profile-role {
            color: #999;
            font-size: 14px;
        }

        .info-item {
            display: flex;
            justify-content: space-between;
            padding: 15px 0;
            border-bottom: 1px solid #eee;
        }

        .info-label {
            font-weight: 600;
            color: #666;
        }

        .info-value {
            color: var(--primary);
        }

        .btn-salvar {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-salvar:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(102, 126, 234, 0.4);
        }

        .alert-custom {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 500;
        }

        .alert-success {
            background: #efe;
            color: #3c3;
            border: 1px solid #cfc;
        }

        .alert-danger {
            background: #fee;
            color: #c33;
            border: 1px solid #fcc;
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

            .info-item {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-brand">
            <i class="bi bi-person"></i> Perfil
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
        <!-- Header -->
        <div class="header-section">
            <h2>
                <i class="bi bi-person-circle"></i> Meu Perfil
            </h2>
        </div>

        <!-- Alertas -->
        <?php if ($sucesso): ?>
            <div class="alert-custom alert-success">
                <i class="bi bi-check-circle"></i> <?= $sucesso ?>
            </div>
        <?php endif; ?>
        
        <?= $html ?>

        <!-- Card Perfil -->
        <div class="card-custom" style="max-width: 600px; margin: 0 auto;">
            <div class="card-header-custom">
                <i class="bi bi-pencil-square"></i> Editar Perfil
            </div>

            <div class="card-body-custom">
                <!-- Avatar -->
                <div class="profile-avatar">
                    <?= strtoupper(substr($cliente->nome, 0, 1)) ?>
                </div>

                <!-- Info Básica -->
                <div class="profile-info">
                    <div class="profile-name"><?= safe_output($cliente->nome) ?></div>
                    <div class="profile-role">👤 Cliente</div>
                </div>

                <!-- Formulário -->
                <form method="POST">
                    <!-- Nome -->
                    <div class="form-group-custom">
                        <label for="nome">
                            <i class="bi bi-person"></i> Nome Completo
                        </label>
                        <input type="text" id="nome" name="nome" class="form-control-custom" 
                               value="<?= safe_output($cliente->nome) ?>" required>
                    </div>

                    <!-- Email -->
                    <div class="form-group-custom">
                        <label for="email">
                            <i class="bi bi-envelope"></i> Email
                        </label>
                        <input type="email" id="email" name="email" class="form-control-custom" 
                               value="<?= safe_output($cliente->email) ?>" required>
                    </div>

                    <!-- Telefone -->
                    <div class="form-group-custom">
                        <label for="telefone">
                            <i class="bi bi-telephone"></i> Telefone
                        </label>
                        <input type="tel" id="telefone" name="telefone" class="form-control-custom" 
                               value="<?= safe_output($cliente->telefone) ?>" required>
                    </div>

                    <!-- Data de Cadastro -->
                    <div class="info-item" style="border: none; padding: 0 0 15px 0;">
                        <div class="info-label">📅 Membro desde</div>
                        <div class="info-value"><?= date('d/m/Y', strtotime($cliente->data_cadastro)) ?></div>
                    </div>

                    <!-- Botão -->
                    <button type="submit" name="atualizar" value="1" class="btn-salvar" style="width: 100%; margin-top: 20px;">
                        <i class="bi bi-check-lg"></i> Salvar Alterações
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

