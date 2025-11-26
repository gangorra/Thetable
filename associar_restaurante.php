<?php
session_start();
require_once '../config.php';
require_once '../core.php';
require_once '../classes/Restaurante.php';
require_once '../classes/HorarioFuncionamento.php';
require_once '../classes/FotoRestaurante.php';

require_login();

// Se não é admin ou já tem restaurante, redirecionar
$pdo = connectDB($db);

$query = "SELECT restaurante_id_restaurante FROM usuario WHERE id_usuario = :id";
$stmt = $pdo->prepare($query);
$stmt->bindParam(':id', $_SESSION['user_id']);
$stmt->execute();
$user = $stmt->fetch();

if (!$user || $_SESSION['user_profile'] !== 'admin') {
    header('Location: ../index.php');
    exit();
}

if ($user['restaurante_id_restaurante'] !== NULL) {
    header('Location: index.php');
    exit();
}

$html = '';
$erro = '';
$sucesso = '';

// Processar formulário
if ($_POST['associar'] ?? false) {
    $nome = filter_input(INPUT_POST, 'nome', FILTER_SANITIZE_SPECIAL_CHARS);
    $endereco = filter_input(INPUT_POST, 'endereco', FILTER_SANITIZE_SPECIAL_CHARS);
    $telefone = filter_input(INPUT_POST, 'telefone', FILTER_SANITIZE_SPECIAL_CHARS);
    $preco_medio = (float)filter_input(INPUT_POST, 'preco_medio', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    $descricao = filter_input(INPUT_POST, 'descricao', FILTER_SANITIZE_SPECIAL_CHARS);

    $errors = [];

    if (empty($nome)) $errors[] = 'Nome do restaurante é obrigatório.';
    if (empty($endereco)) $errors[] = 'Endereço é obrigatório.';
    if (empty($telefone)) $errors[] = 'Telefone é obrigatório.';
    if ($preco_medio <= 0) $errors[] = 'Preço médio deve ser maior que 0.';
    if (empty($descricao)) $errors[] = 'Descrição é obrigatória.';

    // Validar horários
    $dias = ['segunda', 'terça', 'quarta', 'quinta', 'sexta', 'sabado', 'domingo'];
    foreach ($dias as $dia) {
        $hora_abre = $_POST["hora_abre_$dia"] ?? '';
        $hora_fecha = $_POST["hora_fecha_$dia"] ?? '';
        $fechado = isset($_POST["fechado_$dia"]) ? 1 : 0;

        if (!$fechado && (empty($hora_abre) || empty($hora_fecha))) {
            $errors[] = "Horários para $dia são obrigatórios (ou marque como fechado).";
        }
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // 1. Criar restaurante
            $query = "INSERT INTO restaurante (nome, endereco, telefone, preco_medio, descricao, criado_em)
                      VALUES (:nome, :endereco, :telefone, :preco_medio, :descricao, NOW())";
            $stmt = $pdo->prepare($query);
            $stmt->bindParam(':nome', $nome);
            $stmt->bindParam(':endereco', $endereco);
            $stmt->bindParam(':telefone', $telefone);
            $stmt->bindParam(':preco_medio', $preco_medio);
            $stmt->bindParam(':descricao', $descricao);
            $stmt->execute();

            $restaurante_id = $pdo->lastInsertId();

            // 2. Associar restaurante ao admin
            $query = "UPDATE usuario SET restaurante_id_restaurante = :restaurante_id 
                      WHERE id_usuario = :user_id";
            $stmt = $pdo->prepare($query);
            $stmt->bindParam(':restaurante_id', $restaurante_id);
            $stmt->bindParam(':user_id', $_SESSION['user_id']);
            $stmt->execute();

            // 3. Inserir horários
            foreach ($dias as $dia) {
                $hora_abre = $_POST["hora_abre_$dia"] ?? '';
                $hora_fecha = $_POST["hora_fecha_$dia"] ?? '';
                $fechado = isset($_POST["fechado_$dia"]) ? 1 : 0;

                $query = "INSERT INTO horario_funcionamento 
                          (restaurante_id_restaurante, dia_semana, hora_abre, hora_fecha, fechado)
                          VALUES (:restaurante_id, :dia_semana, :hora_abre, :hora_fecha, :fechado)";
                $stmt = $pdo->prepare($query);
                $stmt->bindParam(':restaurante_id', $restaurante_id);
                $stmt->bindParam(':dia_semana', $dia);
                $stmt->bindParam(':hora_abre', $hora_abre);
                $stmt->bindParam(':hora_fecha', $hora_fecha);
                $stmt->bindParam(':fechado', $fechado);
                $stmt->execute();
            }

            // 4. Upload de fotos (se houver)
            if (!empty($_FILES['fotos']['name'][0])) {
                $upload_dir = '../uploads/fotos_restaurante/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }

                foreach ($_FILES['fotos']['tmp_name'] as $key => $tmp_name) {
                    if (!empty($tmp_name) && is_uploaded_file($tmp_name)) {
                        $filename = uniqid() . '_' . basename($_FILES['fotos']['name'][$key]);
                        $filepath = $upload_dir . $filename;

                        if (move_uploaded_file($tmp_name, $filepath)) {
                            $url_foto = 'uploads/fotos_restaurante/' . $filename;
                            $tipo = $_FILES['fotos_tipo'][$key] ?? 'outro';

                            $query = "INSERT INTO fotos_restaurante 
                                      (restaurante_id_restaurante, url_foto, tipo, ordem, principal)
                                      VALUES (:restaurante_id, :url_foto, :tipo, :ordem, 0)";
                            $stmt = $pdo->prepare($query);
                            $stmt->bindParam(':restaurante_id', $restaurante_id);
                            $stmt->bindParam(':url_foto', $url_foto);
                            $stmt->bindParam(':tipo', $tipo);
                            $stmt->bindParam(':ordem', $key);
                            $stmt->execute();
                        }
                    }
                }
            }

            $pdo->commit();

            $sucesso = "✓ Restaurante associado com sucesso!";
            $_SESSION['user_restaurante_id'] = $restaurante_id;

            // Redirecionar após 2 segundos
            echo '<script>setTimeout(function() { window.location.href = "index.php"; }, 2000);</script>';

        } catch (PDOException $e) {
            $pdo->rollBack();
            $erro = 'Erro ao associar restaurante. Tente novamente.';
            debug('BD Error: ' . $e->getMessage(), 'error');
        }
    } else {
        foreach ($errors as $error) {
            $erro .= '<div class="alert alert-danger" style="margin-bottom: 10px;">' . safe_output($error) . '</div>';
        }
    }
}

$dias_semana = ['segunda' => 'Segunda-feira', 'terça' => 'Terça-feira', 'quarta' => 'Quarta-feira', 
                'quinta' => 'Quinta-feira', 'sexta' => 'Sexta-feira', 'sabado' => 'Sábado', 'domingo' => 'Domingo'];
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Associar Restaurante</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.9.1/font/bootstrap-icons.css">
    
    <style>
        :root {
            --primary: #667eea;
            --secondary: #764ba2;
        }

        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            padding: 40px 20px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .container-custom {
            max-width: 700px;
            margin: 0 auto;
        }

        .card-premium {
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.15);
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

        .card-header-premium h1 {
            font-size: 32px;
            font-weight: 700;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
        }

        .card-header-premium p {
            font-size: 14px;
            opacity: 0.9;
            margin: 10px 0 0 0;
        }

        .card-body-custom {
            padding: 40px 30px;
        }

        .form-group-custom {
            margin-bottom: 25px;
        }

        .form-group-custom label {
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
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

        .horarios-section {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin: 25px 0;
        }

        .horario-dia {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 10px;
            margin-bottom: 15px;
            align-items: end;
        }

        .horario-dia:last-child {
            margin-bottom: 0;
        }

        .horario-dia label {
            margin: 0;
            font-weight: 600;
        }

        .alert-custom {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 13px;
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

        .alert-danger {
            background: #fee;
            color: #c33;
            border: 1px solid #fcc;
        }

        .alert-success {
            background: #efe;
            color: #3c3;
            border: 1px solid #cfc;
        }

        .btn-associar {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 20px;
        }

        .btn-associar:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.4);
        }

        .fotos-upload {
            border: 2px dashed #e0e0e0;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            background: #f8f9fa;
        }

        .fotos-upload:hover {
            border-color: var(--primary);
            background: #f0f4ff;
        }

        .checkbox-custom {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        @media (max-width: 600px) {
            .card-body-custom {
                padding: 30px 20px;
            }

            .card-header-premium {
                padding: 30px 20px;
            }

            .card-header-premium h1 {
                font-size: 24px;
            }

            .horario-dia {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container-custom">
        <div class="card-premium">
            <!-- Header -->
            <div class="card-header-premium">
                <h1>
                    <i class="bi bi-shop"></i> Associar Restaurante
                </h1>
                <p>Preencha os dados do seu restaurante</p>
            </div>

            <!-- Body -->
            <div class="card-body-custom">
                <?php if ($erro): ?>
                    <div class="alert-custom alert-danger">
                        <?= $erro ?>
                    </div>
                <?php endif; ?>

                <?php if ($sucesso): ?>
                    <div class="alert-custom alert-success">
                        <i class="bi bi-check-circle"></i> <?= $sucesso ?>
                    </div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data">
                    <!-- Nome -->
                    <div class="form-group-custom">
                        <label for="nome">
                            <i class="bi bi-shop"></i> Nome do Restaurante
                        </label>
                        <input type="text" id="nome" name="nome" class="form-control-custom" 
                               placeholder="ex: Pizzaria Italia" required>
                    </div>

                    <!-- Endereço -->
                    <div class="form-group-custom">
                        <label for="endereco">
                            <i class="bi bi-geo-alt"></i> Endereço
                        </label>
                        <input type="text" id="endereco" name="endereco" class="form-control-custom" 
                               placeholder="ex: Rua Principal, 123" required>
                    </div>

                    <!-- Telefone -->
                    <div class="form-group-custom">
                        <label for="telefone">
                            <i class="bi bi-telephone"></i> Telefone
                        </label>
                        <input type="tel" id="telefone" name="telefone" class="form-control-custom" 
                               placeholder="ex: 912345678" required>
                    </div>

                    <!-- Preço Médio -->
                    <div class="form-group-custom">
                        <label for="preco_medio">
                            <i class="bi bi-cash-coin"></i> Preço Médio (€)
                        </label>
                        <input type="number" id="preco_medio" name="preco_medio" class="form-control-custom" 
                               placeholder="ex: 15.50" step="0.01" min="0" required>
                    </div>

                    <!-- Descrição -->
                    <div class="form-group-custom">
                        <label for="descricao">
                            <i class="bi bi-file-text"></i> Descrição
                        </label>
                        <textarea id="descricao" name="descricao" class="form-control-custom" 
                                  placeholder="Descreva seu restaurante..." rows="4" required></textarea>
                    </div>

                    <!-- Horários -->
                    <div class="horarios-section">
                        <h5 style="margin-bottom: 20px;">
                            <i class="bi bi-clock"></i> Horários de Funcionamento
                        </h5>

                        <?php foreach ($dias_semana as $dia => $nome_dia): ?>
                            <div class="horario-dia">
                                <label style="grid-column: 1;">
                                    <input type="checkbox" name="fechado_<?= $dia ?>" class="checkbox-custom">
                                    <span><?= $nome_dia ?></span>
                                </label>
                                <div>
                                    <label for="hora_abre_<?= $dia ?>" style="font-size: 12px; margin: 0 0 4px 0;">Abre</label>
                                    <input type="time" id="hora_abre_<?= $dia ?>" name="hora_abre_<?= $dia ?>" 
                                           class="form-control-custom" style="padding: 8px;">
                                </div>
                                <div>
                                    <label for="hora_fecha_<?= $dia ?>" style="font-size: 12px; margin: 0 0 4px 0;">Fecha</label>
                                    <input type="time" id="hora_fecha_<?= $dia ?>" name="hora_fecha_<?= $dia ?>" 
                                           class="form-control-custom" style="padding: 8px;">
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Fotos -->
                    <div class="form-group-custom">
                        <label for="fotos">
                            <i class="bi bi-images"></i> Fotos do Restaurante (Opcional)
                        </label>
                        <div class="fotos-upload" onclick="document.getElementById('fotos').click();">
                            <i class="bi bi-cloud-upload" style="font-size: 32px; color: #667eea; display: block; margin-bottom: 10px;"></i>
                            <p style="margin: 0; color: #667eea; font-weight: 600;">Clique ou arraste fotos aqui</p>
                            <small style="color: #999;">PNG, JPG até 5MB</small>
                        </div>
                        <input type="file" id="fotos" name="fotos[]" accept="image/*" multiple style="display: none;">
                    </div>

                    <!-- Botão -->
                    <button type="submit" name="associar" value="1" class="btn-associar">
                        <i class="bi bi-check-lg"></i> Associar Restaurante
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Mostrar nomes das fotos selecionadas
        document.getElementById('fotos').addEventListener('change', function(e) {
            const names = Array.from(e.target.files).map(f => f.name).join(', ');
            if (names) {
                document.querySelector('.fotos-upload p').textContent = '✓ ' + names;
            }
        });
    </script>
</body>
</html>