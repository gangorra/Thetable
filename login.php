<?php
session_start();
require_once './config.php';
require_once './core.php';

// Se já está logado, redirecionar
if (is_user_logged_in()) {
    header('Location: index.php');
    exit();
}

$html = '';
$username_email = '';

$login = filter_input(INPUT_POST, 'login');
if ($login) {
    $username_email = filter_input(INPUT_POST, 'username_email', FILTER_SANITIZE_SPECIAL_CHARS);
    $password = filter_input(INPUT_POST, 'password');

    if ($username_email && $password) {
        try {
            $pdo = connectDB($db);

            // 🔹 Procurar por username
            $query = "SELECT 
                        u.id_usuario, 
                        u.username, 
                        u.senha_hash, 
                        u.nivel_acesso, 
                        c.id_cliente
                      FROM usuario u
                      LEFT JOIN cliente c 
                        ON c.usuario_id_usuario = u.id_usuario
                      WHERE u.username = :username
                      LIMIT 1";
            $stmt = $pdo->prepare($query);
            $stmt->bindParam(':username', $username_email);
            $stmt->execute();

            // 🔹 Se não encontrou, procurar por email
            if ($stmt->rowCount() === 0) {
                $query = "SELECT 
                            u.id_usuario, 
                            u.username, 
                            u.senha_hash, 
                            u.nivel_acesso, 
                            c.id_cliente
                          FROM usuario u
                          LEFT JOIN cliente c 
                            ON c.usuario_id_usuario = u.id_usuario
                          WHERE c.email = :email
                          LIMIT 1";
                $stmt = $pdo->prepare($query);
                $stmt->bindParam(':email', $username_email);
                $stmt->execute();
            }

            // 🔹 Verificações
            if ($stmt->rowCount() === 0) {
                $html = '<div class="alert alert-danger">Utilizador não encontrado.</div>';
            } else {
                $row = $stmt->fetch(PDO::FETCH_ASSOC);

                if (password_verify($password, $row['senha_hash'])) {
                    $_SESSION['user_id'] = $row['id_usuario'];
                    $_SESSION['user_username'] = $row['username'];
                    $_SESSION['user_profile'] = $row['nivel_acesso'];
                    $_SESSION['user_cliente_id'] = $row['id_cliente'];

                    header('Location: index.php');
                    exit();
                } else {
                    $html = '<div class="alert alert-danger">Palavra-passe incorreta.</div>';
                }
            }
        } catch (PDOException $e) {
            $html = '<div class="alert alert-danger">Erro na base de dados.</div>';
            debug('BD Error: ' . $e->getMessage(), 'error');
        }
    } else {
        $html = '<div class="alert alert-warning">Preencha todos os campos.</div>';
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - The Table</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.9.1/font/bootstrap-icons.css">
    
    <style>
        body {
            background: linear-gradient(135deg, #f7f7fa 0%, #d6e4ff 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-box {
            background: white;
            padding: 44px 36px 36px 36px;
            border-radius: 18px;
            box-shadow: 0 12px 40px rgba(102, 126, 234, 0.15);
            width: 100%;
            max-width: 400px;
            text-align: center;
        }
        .logo-table {
            width: 150px;
            margin-bottom: 12px;
        }
        .sys-title {
            font-size: 2.1rem;
            font-weight: 800;
            color: #764ba2;
            margin-bottom: 10px;
        }
        .welcome-text {
            color: #222668;
            font-size: 1.05rem;
            font-weight: 500;
            margin-bottom: 1.6rem;
            opacity: 0.87;
        }
        .helper-info {
            background: linear-gradient(135deg, #eee 0%, #e9e3ff 100%);
            padding: 12px 15px;
            border-radius: 10px;
            font-size: 0.99rem;
            color: #765ba4;
            margin-bottom: 20px;
            text-align: left;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #764ba2 0%, #667eea 100%);
        }
        .form-floating > .form-control:focus {
            border-color: #764ba2 !important;
        }
        .register-link {
            margin-top: 24px;
            font-size: 0.98em;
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
    </style>
</head>
<body>
    <div class="login-box">
        <!-- LOGO -->
        <img src="media/logo-table.png" class="logo-table" alt="Logo The Table">
        
      
        <!-- Mensagem de boas vindas -->
        <div class="welcome-text">
            Bem-vindo! Faça login para ter acesso à melhor experiência de reservas de restaurantes.<br>
            <span style="color: #764ba288; font-size:0.93em;">Seu lugar à mesa, garantido e sem complicações.</span>
        </div>
        
        <?php echo $html; ?>
        
        <form method="POST" action="">
            <div class="form-floating mb-3">
                <input type="text" name="username_email" class="form-control" id="username_email" 
                       placeholder="Username ou Email" value="<?= safe_output($username_email) ?>" required>
                <label for="username_email">Username ou Email</label>
            </div>
            <div class="form-floating mb-3">
                <input type="password" name="password" class="form-control" id="password" 
                       placeholder="Palavra-passe" required>
                <label for="password">Palavra-passe</label>
            </div>
            <!-- Dicas/informação adicional -->
        <div class="helper-info">
            <i class="bi bi-info-circle"></i>
            <b>Dica:</b> Pode entrar com seu <b>username</b> ou <b>email</b>.<br>
            Ainda não tem conta? <a href="register.php">Registre-se agora</a>!
        </div>
            <button class="w-100 btn btn-lg btn-primary text-white fw-bold" type="submit" name="login" value="1">
                Entrar
            </button>
        </form>
        
        <div class="register-link">
            Já tem conta? <a href="register.php">Crie sua conta</a>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>