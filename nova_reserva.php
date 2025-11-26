<?php
session_start();
require_once '../config.php';
require_once '../core.php';
require_once '../classes/Restaurante.php';
require_once '../classes/Reserva.php';

require_login();

$pdo = connectDB($db);
$restaurante = new Restaurante($pdo);
$reserva = new Reserva($pdo);

$html = '';
$erro = '';
$sucesso = '';

// Processar formulário
if ($_POST['criar_reserva'] ?? false) {
    $id_restaurante = (int)$_POST['restaurante'];
    $data = $_POST['data'];
    $hora = $_POST['hora'];
    $pessoas = (int)$_POST['pessoas'];
    $data_reserva = "$data $hora:00";

    if ($pessoas < 1 || $pessoas > 20) {
        $erro = "Número de pessoas inválido.";
    } elseif (strtotime($data_reserva) < time()) {
        $erro = "Data/hora deve ser no futuro.";
    } else {
        $reserva->cliente_id_cliente = $_SESSION['user_cliente_id'];
        $reserva->restaurante_id_restaurante = $id_restaurante;
        $reserva->data_reserva = $data_reserva;
        $reserva->numero_pessoas = $pessoas;

        if ($reserva->create()) {
            $sucesso = "✓ Reserva criada com sucesso!";
        } else {
            $erro = "Erro ao criar reserva.";
        }
    }
}

$restaurantes = $restaurante->getAll()->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nova Reserva</title>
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
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding: 20px;
        }

        .container-custom {
            width: 100%;
            max-width: 500px;
        }

        .card-premium {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            animation: slideUp 0.5s ease-out;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .card-header-premium {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            padding: 40px 30px;
            text-align: center;
        }

        .header-icon {
            font-size: 50px;
            margin-bottom: 15px;
            display: block;
        }

        .card-header-premium h1 {
            font-size: 28px;
            font-weight: 700;
            margin: 0 0 8px 0;
        }

        .card-header-premium p {
            font-size: 14px;
            opacity: 0.9;
            margin: 0;
        }

        .card-body-premium {
            padding: 40px 30px;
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
            font-size: 15px;
        }

        .form-group-custom label i {
            font-size: 18px;
            color: var(--primary);
        }

        .form-control-custom {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 15px;
            transition: all 0.3s;
            background: #f8f9fa;
        }

        .form-control-custom:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
            background: white;
        }

        .form-control-custom option {
            padding: 10px;
        }

        .alert-custom {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 500;
            animation: slideIn 0.3s ease-out;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateX(-20px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .alert-error {
            background: #fee;
            color: #c33;
            border: 1px solid #fcc;
        }

        .alert-error i {
            font-size: 18px;
        }

        .alert-success {
            background: #efe;
            color: #3c3;
            border: 1px solid #cfc;
        }

        .alert-success i {
            font-size: 18px;
        }

        .btn-reservar {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .btn-reservar:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4);
        }

        .btn-reservar:active {
            transform: translateY(0);
        }

        .link-section {
            margin-top: 25px;
            padding-top: 25px;
            border-top: 1px solid #eee;
            text-align: center;
        }

        .link-section a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .link-section a:hover {
            color: var(--secondary);
            transform: translateX(-5px);
        }

        .info-box {
            background: #f0f4ff;
            border-left: 4px solid var(--primary);
            padding: 15px;
            border-radius: 8px;
            margin-top: 25px;
            font-size: 13px;
            color: #555;
        }

        .info-box strong {
            display: block;
            color: var(--primary);
            margin-bottom: 8px;
        }

        .input-icon {
            position: relative;
        }

        @media (max-width: 600px) {
            .card-header-premium {
                padding: 30px 20px;
            }

            .card-body-premium {
                padding: 30px 20px;
            }

            .card-header-premium h1 {
                font-size: 24px;
            }

            .header-icon {
                font-size: 40px;
            }
        }
    </style>
</head>
<body>
    <div class="container-custom">
        <div class="card-premium">
            <!-- Header -->
            <div class="card-header-premium">
                <i class="bi bi-calendar-check header-icon"></i>
                <h1>Nova Reserva</h1>
                <p>Escolha o seu restaurante favorito</p>
            </div>

            <!-- Body -->
            <div class="card-body-premium">
                <?php if ($erro): ?>
                    <div class="alert-custom alert-error">
                        <i class="bi bi-exclamation-circle"></i>
                        <?= $erro ?>
                    </div>
                <?php endif; ?>

                <?php if ($sucesso): ?>
                    <div class="alert-custom alert-success">
                        <i class="bi bi-check-circle"></i>
                        <?= $sucesso ?>
                        <a href="reservas.php" style="margin-left: auto; color: #3c3; text-decoration: none; font-weight: 600;">
                            Ver reservas <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <!-- Restaurante -->
                    <div class="form-group-custom">
                        <label for="restaurante">
                            <i class="bi bi-shop"></i> Restaurante
                        </label>
                        <select id="restaurante" name="restaurante" class="form-control-custom" required>
                            <option value="">-- Selecione um restaurante --</option>
                            <?php foreach ($restaurantes as $r): ?>
                                <option value="<?= $r['id_restaurante'] ?>" 
                                        <?= (isset($_POST['restaurante']) && $_POST['restaurante'] == $r['id_restaurante']) ? 'selected' : '' ?>>
                                    🍽️ <?= htmlspecialchars($r['nome']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Data -->
                    <div class="form-group-custom">
                        <label for="data">
                            <i class="bi bi-calendar-event"></i> Data
                        </label>
                        <input type="date" id="data" name="data" class="form-control-custom" 
                               min="<?= date('Y-m-d') ?>" value="<?= $_POST['data'] ?? '' ?>" required>
                    </div>

                    <!-- Hora -->
                    <div class="form-group-custom">
                        <label for="hora">
                            <i class="bi bi-clock"></i> Hora
                        </label>
                        <input type="time" id="hora" name="hora" class="form-control-custom" 
                               value="<?= $_POST['hora'] ?? '' ?>" required>
                    </div>

                    <!-- Pessoas -->
                    <div class="form-group-custom">
                        <label for="pessoas">
                            <i class="bi bi-people"></i> Número de Pessoas
                        </label>
                        <select id="pessoas" name="pessoas" class="form-control-custom" required>
                            <?php for ($i = 1; $i <= 12; $i++): ?>
                                <option value="<?= $i ?>" <?= (isset($_POST['pessoas']) && $_POST['pessoas'] == $i) ? 'selected' : '' ?>>
                                    <?= $i ?> <?= $i == 1 ? 'pessoa' : 'pessoas' ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>

                    <!-- Botão -->
                    <button type="submit" name="criar_reserva" value="1" class="btn-reservar">
                        <i class="bi bi-check-lg"></i> Reservar Agora
                    </button>
                </form>

                <!-- Info Box -->
                <div class="info-box">
                    <strong>💡 Dica</strong>
                    Reserve com antecedência para melhores horários. Você receberá uma confirmação no seu email!
                </div>

                <!-- Link -->
                <div class="link-section">
                    <a href="reservas.php">
                        <i class="bi bi-arrow-left"></i> Ver minhas reservas
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>