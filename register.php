<?php
session_start();
require_once './config.php';
require_once './core.php';

define('DESC', 'Registo - Sistema de Reservas');

// Se já está logado
if (is_user_logged_in()) {
    header('Location: index.php');
    exit();
}

$html = '';
$form_data = [];

$register = filter_input(INPUT_POST, 'register');
if ($register) {
    $pdo = connectDB($GLOBALS['db']);
    
    $username = filter_input(INPUT_POST, 'username', FILTER_SANITIZE_SPECIAL_CHARS);
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $telefone = filter_input(INPUT_POST, 'telefone', FILTER_SANITIZE_SPECIAL_CHARS);
    $password = filter_input(INPUT_POST, 'password');
    $password_confirmar = filter_input(INPUT_POST, 'password_confirmar');
    $tipo_conta = filter_input(INPUT_POST, 'tipo_conta', FILTER_SANITIZE_SPECIAL_CHARS);
    $concordo = isset($_POST['concordo']);

    $form_data = [
        'username' => $username,
        'email' => $email,
        'telefone' => $telefone,
        'tipo_conta' => $tipo_conta
    ];

    $errors = [];

    // Validações
    if (empty($username) || strlen($username) < 3) {
        $errors[] = 'Username deve ter pelo menos 3 caracteres.';
    }
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email inválido.';
    }
    if (empty($telefone)) {
        $errors[] = 'Telefone é obrigatório.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Palavra-passe deve ter pelo menos 8 caracteres.';
    }
    if ($password !== $password_confirmar) {
        $errors[] = 'Palavras-passe não coincidem.';
    }
    if (!$concordo) {
        $errors[] = 'Deve concordar com os termos.';
    }
    if (empty($tipo_conta) || !in_array($tipo_conta, ['cliente', 'admin'])) {
        $errors[] = 'Tipo de conta inválido.';
    }

    // Verificar se username existe
    if (empty($errors)) {
        try {
            $query = "SELECT id_usuario FROM usuario WHERE username = :username";
            $stmt = $pdo->prepare($query);
            $stmt->bindParam(':username', $username);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $errors[] = 'Username já está registado.';
            }
        } catch (PDOException $e) {
            debug('BD Error (username check): ' . $e->getMessage(), 'error');
            $errors[] = 'Erro ao verificar username.';
        }
    }

    // Verificar se email existe
    if (empty($errors)) {
        try {
            $query = "SELECT id_cliente FROM cliente WHERE email = :email";
            $stmt = $pdo->prepare($query);
            $stmt->bindParam(':email', $email);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $errors[] = 'Email já está registado.';
            }
        } catch (PDOException $e) {
            debug('BD Error (email check): ' . $e->getMessage(), 'error');
            $errors[] = 'Erro ao verificar email.';
        }
    }

    // Criar conta (VERSÃO SEGURA)
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            // ========== PASSO 1: Criar Utilizador PRIMEIRO ==========
            $query = "INSERT INTO usuario (username, senha_hash, nivel_acesso, restaurante_id_restaurante) 
                      VALUES (:username, :senha_hash, :nivel_acesso, NULL)";
            $stmt = $pdo->prepare($query);
            
            $senha_hash = password_hash($password, PASSWORD_ARGON2ID);
            $stmt->bindParam(':username', $username);
            $stmt->bindParam(':senha_hash', $senha_hash);
            $stmt->bindParam(':nivel_acesso', $tipo_conta);
            $stmt->execute();
            
            $id_usuario = $pdo->lastInsertId();
            
            if (!$id_usuario) {
                throw new Exception('Erro ao criar utilizador - lastInsertId falhou');
            }
            
            debug('✓ Utilizador criado com ID: ' . $id_usuario, 'log');
            
            // ========== PASSO 2: Criar Cliente com usuario_id_usuario ==========
            $query = "INSERT INTO cliente (nome, email, telefone, usuario_id_usuario) 
                      VALUES (:nome, :email, :telefone, :usuario_id_usuario)";
            $stmt = $pdo->prepare($query);
            $stmt->bindParam(':nome', $username);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':telefone', $telefone);
            $stmt->bindParam(':usuario_id_usuario', $id_usuario);
            $stmt->execute();
            
            $id_cliente = $pdo->lastInsertId();
            
            if (!$id_cliente) {
                throw new Exception('Erro ao criar cliente - lastInsertId falhou');
            }
            
            debug('✓ Cliente criado com ID: ' . $id_cliente, 'log');
            
            $pdo->commit();
            
            $html = '<div class="alert alert-success">
                        ✓ Conta criada com sucesso! 
                        <br><a href="login.php" style="color: #3c3; text-decoration: none; font-weight: 600;">Faça login</a>
                     </div>';
            $form_data = [];
            
        } catch (PDOException $e) {
            $pdo->rollBack();
            $html = '<div class="alert alert-danger">❌ Erro ao criar conta (BD). Detalhes: ' . safe_output($e->getMessage()) . '</div>';
            debug('BD Error (create): ' . $e->getMessage(), 'error');
        } catch (Exception $e) {
            $pdo->rollBack();
            $html = '<div class="alert alert-danger">❌ Erro: ' . safe_output($e->getMessage()) . '</div>';
            debug('Error: ' . $e->getMessage(), 'error');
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
    <title>Registo - The Table</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.9.1/font/bootstrap-icons.css">
    <style>
        body {
            background: linear-gradient(135deg, #f7f7fa 0%, #d6e4ff 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 10px 0;
        }
        .register-box {
            background: white;
            padding: 30px 18px 24px 18px;
            border-radius: 15px;
            box-shadow: 0 8px 32px rgba(102, 126, 234, 0.15);
            width: 100%;
            max-width: 370px;
            text-align: center;
        }
        .logo-table {
            width: 130px;
            margin-bottom: 8px;
        }
        .sys-title {
            font-size: 1.44rem;
            font-weight: 800;
            color: #764ba2;
            margin-bottom: 8px;
        }
        .welcome-text {
            color: #222668;
            font-size: 0.99rem;
            font-weight: 500;
            margin-bottom: 1rem;
            opacity: 0.91;
        }
        .helper-info {
            background: linear-gradient(135deg, #eee 0%, #e9e3ff 100%);
            padding: 9px 10px;
            border-radius: 8px;
            font-size: 0.90rem;
            color: #765ba4;
            margin-bottom: 13px;
            text-align: left;
        }
        .form-check {
             text-align: left;
             margin-bottom: 1rem; /* Adiciona espaço entre o checkbox e o botão */
             margin-top: 0.4rem;
             min-height: 28px; /* Garante altura mínima */
             display: flex;
             align-items: center;
        }
        .form-check-input {
             margin-right: 7px;
             margin-top: 0;
             accent-color: #764ba2;
             width: 18px;
             height: 18px;
        }
        .form-check-label {
            font-size: 0.96em;
            user-select: none;
        }
        .tipo-conta-group {
            display: flex;
            gap: 8px;
            justify-content: center;
            margin-bottom: 14px;
        }
        .tipo-conta-option input[type="radio"] {
            display: none;
        }
        .tipo-conta-label {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 10px 14px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            cursor: pointer;
            background: #f8f9fa;
            font-weight: 600;
            color: #333;
            transition: all 0.3s;
        }
        .tipo-conta-option input[type="radio"]:checked + .tipo-conta-label {
            border-color: #764ba2;
            background: #f0f4ff;
            color: #764ba2;
        }
        .btn-primary {
            font-size: 1em;
            padding: 10px 0;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #764ba2 0%, #667eea 100%);
        }
        .register-link {
            margin-top: 16px;
            font-size: 0.92em;
        }
        .register-link a {
            text-decoration: none;
            color: #764ba2;
            font-weight: 600;
        }
        .register-link a:hover {
            color: #667eea;
            text-decoration: underline;
        }
        @media (max-width: 600px) {
            .register-box {
                padding: 12px 4px 13px 4px;
                max-width: 98vw;
            }
            .logo-table {
                width: 48px;
            }
        }
    </style>
</head>
<body>
    <div class="register-box">
        <!-- LOGO -->
        <img src="media/logo-table.png" class="logo-table" alt="Logo The Table">
        <div class="welcome-text">
            Junte-se ao sistema The Table! Cadastre-se para reservar, avaliar restaurantes e viver a melhor experiência gastronômica digital.
        </div>
        
        <?= $html ?>
        <form method="POST" action="">
            <!-- Username -->
            <div class="form-floating mb-2">
                <input type="text" id="username" name="username" class="form-control"
                       placeholder="ex: joao.silva" value="<?= safe_output($form_data['username'] ?? '') ?>" required>
                <label for="username"><i class="bi bi-person"></i> Username *</label>
            </div>
            <!-- Email -->
            <div class="form-floating mb-2">
                <input type="email" id="email" name="email" class="form-control"
                       placeholder="ex: joao@email.com" value="<?= safe_output($form_data['email'] ?? '') ?>" required>
                <label for="email"><i class="bi bi-envelope"></i> Email *</label>
            </div>
            <!-- Telefone -->
            <div class="form-floating mb-2">
                <input type="tel" id="telefone" name="telefone" class="form-control"
                       placeholder="ex: 912345678" value="<?= safe_output($form_data['telefone'] ?? '') ?>" required>
                <label for="telefone"><i class="bi bi-telephone"></i> Telefone *</label>
            </div>
            <!-- Tipo de Conta -->
            <div class="tipo-conta-group mb-2">
                <div class="tipo-conta-option">
                    <input type="radio" id="cliente" name="tipo_conta" value="cliente"
                        <?= (isset($form_data['tipo_conta']) && $form_data['tipo_conta'] == 'cliente') ? 'checked' : '' ?> required>
                    <label for="cliente" class="tipo-conta-label">
                        <i class="bi bi-person-fill"></i> Cliente
                    </label>
                </div>
                <div class="tipo-conta-option">
                    <input type="radio" id="admin" name="tipo_conta" value="admin"
                        <?= (isset($form_data['tipo_conta']) && $form_data['tipo_conta'] == 'admin') ? 'checked' : '' ?> required>
                    <label for="admin" class="tipo-conta-label">
                        <i class="bi bi-shop"></i> Admin
                    </label>
                </div>
            </div>
            <!-- Senha -->
            <div class="form-floating mb-2">
                <input type="password" id="password" name="password" class="form-control"
                       placeholder="Min. 8 caracteres" required>
                <label for="password"><i class="bi bi-lock"></i> Palavra-passe *</label>
            </div>
            <!-- Confirmar Senha -->
            <div class="form-floating mb-2">
                <input type="password" id="password_confirmar" name="password_confirmar" class="form-control"
                       placeholder="Confirme a palavra-passe" required>
                <label for="password_confirmar"><i class="bi bi-lock-fill"></i> Confirmar Palavra-passe *</label>
            </div>
            <!-- Termos -->
            <div class="form-check text-start mb-2">
                <input type="checkbox" id="concordo" name="concordo" class="form-check-input" required>
                <label for="concordo" class="form-check-label">
                    Concordo com os <a href="#" tabindex="-1">termos de utilização</a>
                </label>
            </div>
            <button type="submit" name="register" value="1" class="w-100 btn btn-lg btn-primary">
                <i class="bi bi-check-lg"></i> Criar Conta
            </button>
        </form>
        <div class="register-link">
            Já possui conta? <a href="login.php">Entrar no sistema</a>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>