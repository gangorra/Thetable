<?php
session_start();
require_once '../config.php';
require_once '../core.php';
require_once '../classes/Avaliacao.php';
require_once '../classes/Reserva.php';

require_login();

$pdo = connectDB($db);
$id = (int)($_GET['id'] ?? 0);

if ($id === 0) {
    header('Location: restaurantes.php');
    exit();
}
    // Processar envio de reserva
if (isset($_POST['criar_reserva'])) {
    $reserva = new Reserva($pdo);
    $data = $_POST['data'];
    $hora = $_POST['hora'];
    $pessoas = (int)$_POST['pessoas'];
    $data_reserva = "$data $hora:00";

    if ($pessoas < 1 || $pessoas > 20) {
        $erro_reserva = "Número de pessoas inválido.";
    } elseif (strtotime($data_reserva) < time()) {
        $erro_reserva = "Data/hora deve ser no futuro.";
    } else {
        $reserva->cliente_id_cliente = $_SESSION['user_cliente_id'];
        $reserva->restaurante_id_restaurante = $id;
        $reserva->data_reserva = $data_reserva;
        $reserva->numero_pessoas = $pessoas;
        
        // ✅ VERIFICAR CONFIGURAÇÃO DE AUTO-CONFIRMAÇÃO
        $stmt_config = $pdo->prepare("SELECT auto_confirmar FROM config_notificacoes WHERE restaurante_id = ?");
        $stmt_config->execute([$id]);
        $config_rest = $stmt_config->fetch();
        
        // Definir status baseado na configuração
        if ($config_rest && $config_rest['auto_confirmar'] == 1) {
            $reserva->status = 'confirmado';
        } else {
            $reserva->status = 'pendente';
        }

        if ($reserva->create()) {
            header("Location: restaurante.php?id=$id&reserva=sucesso");
            exit();
        } else {
            $erro_reserva = "Erro ao criar reserva.";
        }
    }
}
// Processar envio de avaliação
$msg_avaliacao = '';
if (isset($_POST['enviar_avaliacao'])) {
    $av = new Avaliacao($pdo);
    $av->restaurante_id_restaurante = $id;
    $av->cliente_id_cliente = $_SESSION['user_cliente_id'];
    $av->nota = (int)$_POST['nota'];
    $av->comentario = trim($_POST['comentario']);
    
    if ($av->nota >= 1 && $av->nota <= 5 && !empty($av->comentario)) {
        $av->create();
        header("Location: restaurante.php?id=$id&avaliacao=sucesso");
        exit();
    } else {
        $msg_avaliacao = '<div class="alert alert-danger">Por favor, preencha todos os campos corretamente.</div>';
    }
}

if (isset($_GET['avaliacao']) && $_GET['avaliacao'] === 'sucesso') {
    $msg_avaliacao = '<div class="alert alert-success">Avaliação enviada com sucesso! Aguarde aprovação.</div>';
}

if (isset($_GET['reserva']) && $_GET['reserva'] === 'sucesso') {
    $msg_reserva = '<div class="alert alert-success">Reserva criada com sucesso!</div>';
}

// Buscar restaurante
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

// Buscar avaliações verificadas
$query_av = "SELECT a.*, c.nome as cliente_nome FROM avaliacoes a LEFT JOIN cliente c ON a.cliente_id_cliente = c.id_cliente WHERE a.restaurante_id_restaurante = :id AND a.verificado = 1 ORDER BY a.criado_em DESC";
$stmt_av = $pdo->prepare($query_av);
$stmt_av->bindParam(':id', $id);
$stmt_av->execute();
$avaliacoes = $stmt_av->fetchAll(PDO::FETCH_ASSOC);

// Buscar avaliações pendentes do usuário atual
$query_pend = "SELECT a.*, c.nome as cliente_nome FROM avaliacoes a LEFT JOIN cliente c ON a.cliente_id_cliente = c.id_cliente WHERE a.restaurante_id_restaurante = :id AND a.cliente_id_cliente = :cliente_id AND a.verificado = 0 ORDER BY a.criado_em DESC";
$stmt_pend = $pdo->prepare($query_pend);
$stmt_pend->bindParam(':id', $id);
$stmt_pend->bindParam(':cliente_id', $_SESSION['user_cliente_id']);
$stmt_pend->execute();
$avaliacoes_pendentes = $stmt_pend->fetchAll(PDO::FETCH_ASSOC);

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
            text-align: center;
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

<style>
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

@media (max-width: 768px) {
    .fotos-grid {
        grid-template-columns: 1fr;
    }
}
</style>

        <!-- Fotos -->
        <?php if (!empty($fotos)): ?>
        <div class="fotos-section">
            <h3>📸 Fotos</h3>
            <div class="fotos-grid">
                <?php foreach ($fotos as $f): ?>
                    <div class="foto-card">
                        <img src="../<?= safe_output($f['url_foto']) ?>"
                             alt="Foto do Restaurante"
                             onerror="this.src='https://via.placeholder.com/250x200?text=Foto'">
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

<style>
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

.avaliacao-item.pendente {
    background: #fff3cd;
    border-left: 4px solid #ffc107;
}

.badge-pendente {
    background: #ffc107;
    color: #000;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 11px;
    font-weight: 600;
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

.form-avaliacao {
    background: #f8f9fa;
    padding: 25px;
    border-radius: 10px;
    margin-top: 25px;
    border: 2px solid #e9ecef;
}

.form-avaliacao h4 {
    color: var(--primary);
    margin-bottom: 20px;
    font-weight: 600;
}

.rating-input {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
    flex-direction: row-reverse;
    justify-content: flex-end;
}

.rating-input input[type="radio"] {
    display: none;
}

.rating-input label {
    font-size: 32px;
    color: #ddd;
    cursor: pointer;
    transition: color 0.2s;
}

.rating-input input[type="radio"]:checked ~ label,
.rating-input label:hover,
.rating-input label:hover ~ label {
    color: #ffc107;
}

.form-control:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
}
</style>

        <!-- Avaliações -->
        <div class="avaliacoes-section">
            <h3>⭐ Avaliações</h3>
            
            <?php if ($msg_avaliacao): ?>
                <?= $msg_avaliacao ?>
            <?php endif; ?>

            <!-- Avaliações Pendentes do Usuário -->
            <?php if (!empty($avaliacoes_pendentes)): ?>
                <div class="mb-4">
                    <h5 class="text-warning mb-3"><i class="bi bi-clock-history"></i> Suas avaliações pendentes</h5>
                    <?php foreach ($avaliacoes_pendentes as $av): ?>
                        <div class="avaliacao-item pendente">
                            <div class="avaliacao-header">
                                <span class="avaliacao-nome">
                                    <?= safe_output($av['cliente_nome'] ?? 'Você') ?>
                                    <span class="badge-pendente">Aguardando aprovação</span>
                                </span>
                                <span class="avaliacao-stars">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <?= $i <= $av['nota'] ? '★' : '☆' ?>
                                    <?php endfor; ?>
                                </span>
                            </div>
                            <p class="avaliacao-texto"><?= nl2br(safe_output($av['comentario'])) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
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
                    <p>Nenhuma avaliação ainda. Seja o primeiro a avaliar!</p>
                </div>
            <?php endif; ?>

            <!-- Formulário de Nova Avaliação -->
            <div class="form-avaliacao">
                <h4><i class="bi bi-star-fill"></i> Deixe sua avaliação</h4>
                <form method="POST" action="">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Sua nota:</label>
                        <div class="rating-input">
                            <input type="radio" name="nota" value="5" id="star5" required>
                            <label for="star5">★</label>
                            <input type="radio" name="nota" value="4" id="star4">
                            <label for="star4">★</label>
                            <input type="radio" name="nota" value="3" id="star3">
                            <label for="star3">★</label>
                            <input type="radio" name="nota" value="2" id="star2">
                            <label for="star2">★</label>
                            <input type="radio" name="nota" value="1" id="star1">
                            <label for="star1">★</label>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="comentario" class="form-label fw-bold">Seu comentário:</label>
                        <textarea class="form-control" id="comentario" name="comentario" rows="4" 
                                  placeholder="Conte-nos sobre sua experiência..." required></textarea>
                    </div>
                    
                    <button type="submit" name="enviar_avaliacao" class="btn-custom">
                        <i class="bi bi-send"></i> Enviar Avaliação
                    </button>
                </form>
            </div>
        </div>

<style>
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

.modal-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.6);
    backdrop-filter: blur(4px);
    z-index: 9999;
    animation: fadeIn 0.3s ease;
}

.modal-overlay.active {
    display: flex;
    align-items: center;
    justify-content: center;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

.modal-container {
    background: white;
    border-radius: 20px;
    width: 90%;
    max-width: 500px;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
    animation: slideUp 0.3s ease;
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

.modal-header-custom {
    background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
    color: white;
    padding: 30px;
    border-radius: 20px 20px 0 0;
    position: relative;
}

.modal-header-custom h2 {
    font-size: 24px;
    font-weight: 700;
    margin: 0 0 8px 0;
}

.modal-header-custom p {
    font-size: 14px;
    opacity: 0.9;
    margin: 0;
}

.modal-close {
    position: absolute;
    top: 20px;
    right: 20px;
    background: rgba(255, 255, 255, 0.2);
    border: none;
    color: white;
    width: 35px;
    height: 35px;
    border-radius: 50%;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    transition: all 0.3s;
}

.modal-close:hover {
    background: rgba(255, 255, 255, 0.3);
    transform: rotate(90deg);
}

.modal-body-custom {
    padding: 30px;
}

.form-group-modal {
    margin-bottom: 20px;
}

.form-group-modal label {
    font-weight: 600;
    color: #333;
    margin-bottom: 8px;
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 14px;
}

.form-group-modal label i {
    color: var(--primary);
    font-size: 16px;
}

.form-control-modal {
    width: 100%;
    padding: 12px 14px;
    border: 2px solid #e0e0e0;
    border-radius: 8px;
    font-size: 14px;
    transition: all 0.3s;
    background: #f8f9fa;
}

.form-control-modal:focus {
    outline: none;
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
    background: white;
}

.btn-reservar-modal {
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
    gap: 8px;
}

.btn-reservar-modal:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(102, 126, 234, 0.4);
}

/* Popup de Sucesso */
.success-popup {
    position: fixed;
    top: 20px;
    right: 20px;
    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    color: white;
    padding: 20px 30px;
    border-radius: 12px;
    box-shadow: 0 10px 30px rgba(16, 185, 129, 0.3);
    z-index: 10000;
    display: flex;
    align-items: center;
    gap: 15px;
    animation: slideInRight 0.5s ease, fadeOut 0.5s ease 3.5s forwards;
    max-width: 400px;
}

.success-popup i {
    font-size: 24px;
    animation: scaleIn 0.5s ease;
}

.success-popup-content {
    flex: 1;
}

.success-popup-title {
    font-weight: 700;
    font-size: 16px;
    margin-bottom: 4px;
}

.success-popup-text {
    font-size: 14px;
    opacity: 0.95;
}

.success-popup-close {
    background: rgba(255, 255, 255, 0.2);
    border: none;
    color: white;
    width: 28px;
    height: 28px;
    border-radius: 50%;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    transition: all 0.3s;
}

.success-popup-close:hover {
    background: rgba(255, 255, 255, 0.3);
    transform: rotate(90deg);
}

@keyframes slideInRight {
    from {
        transform: translateX(400px);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}

@keyframes scaleIn {
    0% {
        transform: scale(0);
    }
    50% {
        transform: scale(1.2);
    }
    100% {
        transform: scale(1);
    }
}

@keyframes fadeOut {
    to {
        opacity: 0;
        transform: translateX(400px);
    }
}

@media (max-width: 768px) {
    .modal-container {
        width: 95%;
        margin: 10px;
    }
    
    .success-popup {
        right: 10px;
        left: 10px;
        max-width: none;
    }
}
</style>

        <!-- Botões de Ação -->
        <div class="btn-group">
            <button type="button" class="btn-custom" onclick="openReservaModal()">
                <i class="bi bi-calendar-plus"></i> Fazer Reserva
            </button>
            
            <?php if ($menu_data): ?>
                <a href="../<?= safe_output($menu_data['url_menu']) ?>" 
                   class="btn-custom" target="_blank">
                    <i class="bi bi-file-text"></i> Ver Menu
                </a>
            <?php endif; ?>
            
            <a href="restaurantes.php" class="btn-custom" 
               style="background: linear-gradient(135deg, #6c757d 0%, #495057 100%);">
                <i class="bi bi-arrow-left"></i> Voltar
            </a>
        </div>

        <!-- Modal de Reserva -->
        <div class="modal-overlay" id="reservaModal">
            <div class="modal-container">
                <div class="modal-header-custom">
                    <h2>📅 Fazer Reserva</h2>
                    <p>Reserve sua mesa em <?= safe_output($rest['nome']) ?></p>
                    <button class="modal-close" onclick="closeReservaModal()">×</button>
                </div>
                
                <div class="modal-body-custom">
                    <?php if (isset($erro_reserva)): ?>
                        <div class="alert alert-danger"><?= $erro_reserva ?></div>
                    <?php endif; ?>
                    
                    <?php if (isset($msg_reserva)): ?>
                        <?= $msg_reserva ?>
                    <?php endif; ?>
                    
                    <form method="POST" action="">
                        <div class="form-group-modal">
                            <label for="data">
                                <i class="bi bi-calendar"></i> Data da Reserva
                            </label>
                            <input type="date" 
                                   class="form-control-modal" 
                                   id="data" 
                                   name="data" 
                                   min="<?= date('Y-m-d') ?>"
                                   required>
                        </div>
                        
                        <div class="form-group-modal">
                            <label for="hora">
                                <i class="bi bi-clock"></i> Horário
                            </label>
                            <input type="time" 
                                   class="form-control-modal" 
                                   id="hora" 
                                   name="hora" 
                                   required>
                        </div>
                        
                        <div class="form-group-modal">
                            <label for="pessoas">
                                <i class="bi bi-people"></i> Número de Pessoas
                            </label>
                            <input type="number" 
                                   class="form-control-modal" 
                                   id="pessoas" 
                                   name="pessoas" 
                                   min="1" 
                                   max="20" 
                                   value="2"
                                   required>
                        </div>
                        
                        <button type="submit" name="criar_reserva" class="btn-reservar-modal">
                            <i class="bi bi-check-circle"></i> Confirmar Reserva
                        </button>
                    </form>
                </div>
            </div>
        </div>

    </div>

    <!-- Popup de Sucesso -->
    <?php if (isset($msg_reserva)): ?>
    <div class="success-popup" id="successPopup">
        <i class="bi bi-check-circle-fill"></i>
        <div class="success-popup-content">
            <div class="success-popup-title">Sucesso!</div>
            <div class="success-popup-text">Reserva criada com sucesso!</div>
        </div>
        <button class="success-popup-close" onclick="closeSuccessPopup()">×</button>
    </div>
    <?php endif; ?>

    <script>
        function closeSuccessPopup() {
            const popup = document.getElementById('successPopup');
            if (popup) {
                popup.style.animation = 'fadeOut 0.3s ease forwards';
                setTimeout(() => popup.remove(), 300);
            }
        }
        
        // Auto-fechar popup após 4 segundos
        <?php if (isset($msg_reserva)): ?>
        setTimeout(() => {
            closeSuccessPopup();
        }, 4000);
        <?php endif; ?>
        
        function openReservaModal() {
            document.getElementById('reservaModal').classList.add('active');
            document.body.style.overflow = 'hidden';
        }
        
        function closeReservaModal() {
            document.getElementById('reservaModal').classList.remove('active');
            document.body.style.overflow = 'auto';
        }
        
        // Fechar modal ao clicar fora
        document.getElementById('reservaModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeReservaModal();
            }
        });
        
        // Fechar modal com tecla ESC
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeReservaModal();
            }
        });
        
        // Se houver erro de reserva, abrir o modal automaticamente
        <?php if (isset($erro_reserva)): ?>
            openReservaModal();
        <?php endif; ?>
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>