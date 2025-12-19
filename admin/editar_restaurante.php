<?php
session_start();
require_once '../config.php';
require_once '../core.php';
require_once '../classes/HorarioFuncionamento.php';
require_once '../classes/FotoRestaurante.php';
require_once '../classes/MenuRestaurante.php';

require_login();
if ($_SESSION['user_profile'] !== 'admin') {
    header('Location: ../index.php');
    exit();
}

$pdo = connectDB($db);

// === Obter restaurante do admin ===
$stmt = $pdo->prepare("SELECT restaurante_id_restaurante FROM usuario WHERE id_usuario = ?");
$stmt->execute([$_SESSION['user_id']]);
$restaurante_id = $stmt->fetchColumn();

if (!$restaurante_id) {
    header('Location: associar_restaurante.php');
    exit();
}

// === Dados do restaurante ===
$restaurante = $pdo->query("SELECT * FROM restaurante WHERE id_restaurante = $restaurante_id")->fetch();

// === Instâncias ===
$horario = new HorarioFuncionamento($pdo);
$foto = new FotoRestaurante($pdo);
$menu = new MenuRestaurante($pdo);

// === Carregar dados atuais ===
$horarios_raw = $horario->get_by_restaurante($restaurante_id)->fetchAll();
$horarios = [];
foreach ($horarios_raw as $h)
    $horarios[$h['dia_semana']] = $h;

$fotos = $foto->get_by_restaurante($restaurante_id)->fetchAll();
$menu_data = $menu->get_by_restaurante($restaurante_id);

// CORREÇÃO: Inicializar menu_data se for null
if (!$menu_data) {
    $menu_data = [
        'url_pdf' => null,
        'url_imagem' => null,
        'descricao' => ''
    ];
}

// === MENSAGENS ===
$sucesso = $erro = '';

// ==================================================================
// 1. ATUALIZAR DADOS GERAIS
// ==================================================================
if (isset($_POST['atualizar_dados'])) {
    $nome = trim($_POST['nome']);
    $endereco = trim($_POST['endereco']);
    $telefone = trim($_POST['telefone']);
    $preco = (float) str_replace(',', '.', $_POST['preco_medio']);
    $desc = trim($_POST['descricao']);
    $ativo = isset($_POST['ativo']) ? 1 : 0;

    $errors = [];
    if (empty($nome))
        $errors[] = 'Nome é obrigatório.';
    if (empty($endereco))
        $errors[] = 'Endereço é obrigatório.';
    if (empty($telefone))
        $errors[] = 'Telefone é obrigatório.';
    if ($preco < 0)
        $errors[] = 'Preço médio inválido.';

    if (empty($errors)) {
        $stmt = $pdo->prepare("UPDATE restaurante SET nome=?, endereco=?, telefone=?, preco_medio=?, descricao=?, ativo=? WHERE id_restaurante=?");
        if ($stmt->execute([$nome, $endereco, $telefone, $preco, $desc, $ativo, $restaurante_id])) {
            $sucesso = "Dados do restaurante atualizados com sucesso!";
            $restaurante = $pdo->query("SELECT * FROM restaurante WHERE id_restaurante = $restaurante_id")->fetch();
        } else {
            $erro = "Erro ao salvar dados.";
        }
    } else {
        $erro = implode('<br>', $errors);
    }
}

// ==================================================================
// 2. HORÁRIOS DE FUNCIONAMENTO
// ==================================================================
if (isset($_POST['atualizar_horario'])) {
    $dias = ['segunda', 'terca', 'quarta', 'quinta', 'sexta', 'sabado', 'domingo'];
    $pdo->beginTransaction();
    try {
        foreach ($dias as $dia) {
            $abertura = $_POST["abertura_$dia"] ?? 'Fechado';
            $fecho = $_POST["fecho_$dia"] ?? 'Fechado';
            $fechado = isset($_POST["fechado_$dia"]) ? 1 : 0;
            $horario_id = $_POST["horario_id_$dia"] ?? null;

            if ($horario_id) {
                $q = "UPDATE horario_funcionamento SET hora_abre=?, hora_fecha=?, fechado=? WHERE id_horario=?";
                $pdo->prepare($q)->execute([$abertura, $fecho, $fechado, $horario_id]);
            } else {
                $q = "INSERT INTO horario_funcionamento (restaurante_id_restaurante, dia_semana, hora_abre, hora_fecha, fechado) VALUES (?, ?, ?, ?, ?)";
                $pdo->prepare($q)->execute([$restaurante_id, $dia, $abertura, $fecho, $fechado]);
            }
        }
        $pdo->commit();
        $sucesso = "Horários atualizados com sucesso!";
        $horarios_raw = $horario->get_by_restaurante($restaurante_id)->fetchAll();
        $horarios = [];
        foreach ($horarios_raw as $h)
            $horarios[$h['dia_semana']] = $h;
    } catch (Exception $e) {
        $pdo->rollBack();
        $erro = "Erro ao salvar horários.";
    }
}

// ==================================================================
// 3. ADICIONAR FOTO
// ==================================================================
if (isset($_POST['adicionar_foto']) && isset($_FILES['foto']) && $_FILES['foto']['error'] === 0) {
    $file = $_FILES['foto'];
    $extensoes = ['jpg', 'jpeg', 'png', 'webp'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($ext, $extensoes)) {
        $erro = "Apenas imagens JPG, PNG ou WebP.";
    } elseif ($file['size'] > 8 * 1024 * 1024) {
        $erro = "Imagem muito grande (máx. 8MB).";
    } else {
        $novo_nome = 'rest_' . $restaurante_id . '_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
        $destino = '../projeto1/upload_fotos/' . $novo_nome;

        if (move_uploaded_file($file['tmp_name'], $destino)) {
            $foto->restaurante_id_restaurante = $restaurante_id;
            $foto->url_foto = 'projeto1/upload_fotos/' . $novo_nome;
            $foto->tipo = 'galeria';
            $foto->ordem = count($fotos) + 1;
            $foto->principal = empty($fotos) ? 1 : 0;

            if ($foto->create()) {
                $sucesso = "Foto adicionada com sucesso!";
                $fotos = $foto->get_by_restaurante($restaurante_id)->fetchAll();
            } else {
                unlink($destino);
                $erro = "Erro ao salvar no banco de dados.";
            }
        } else {
            $erro = "Falha no upload da imagem.";
        }
    }
}

// ==================================================================
// 4. REMOVER FOTO
// ==================================================================
if (isset($_GET['del_foto'])) {
    $id_foto = (int) $_GET['del_foto'];
    $stmt = $pdo->prepare("SELECT url_foto FROM fotos_restaurante WHERE id_foto = ? AND restaurante_id_restaurante = ?");
    $stmt->execute([$id_foto, $restaurante_id]);
    $foto_db = $stmt->fetch();

    if ($foto_db) {
        $foto->delete($id_foto);
        @unlink('../' . $foto_db['url_foto']);
        $sucesso = "Foto removida!";
        $fotos = $foto->get_by_restaurante($restaurante_id)->fetchAll();
    }
    header("Location: editar_restaurante.php");
    exit();
}

// ==================================================================
// 5. FOTO PRINCIPAL
// ==================================================================
if (isset($_GET['principal'])) {
    $id_foto = (int) $_GET['principal'];
    $pdo->beginTransaction();
    try {
        $pdo->prepare("UPDATE fotos_restaurante SET principal = 0 WHERE restaurante_id_restaurante = ?")->execute([$restaurante_id]);
        $pdo->prepare("UPDATE fotos_restaurante SET principal = 1 WHERE id_foto = ?")->execute([$id_foto]);
        $pdo->commit();
        $sucesso = "Foto principal alterada!";
        $fotos = $foto->get_by_restaurante($restaurante_id)->fetchAll();
    } catch (Exception $e) {
        $pdo->rollBack();
    }
    header("Location: editar_restaurante.php");
    exit();
}

// ==================================================================
// 6. MENU (PDF + Imagem)
// ==================================================================
if (isset($_POST['atualizar_menu'])) {
    $descricao = trim($_POST['desc_menu'] ?? '');
    $url_pdf = $menu_data['url_pdf'] ?? null;
    $url_imagem = $menu_data['url_imagem'] ?? null;

    // PDF
    if (!empty($_FILES['pdf']['name'])) {
        if (pathinfo($_FILES['pdf']['name'], PATHINFO_EXTENSION) !== 'pdf') {
            $erro = "Apenas arquivos PDF.";
        } else {
            $novo_pdf = 'menu_pdf_' . $restaurante_id . '_' . time() . '.pdf';
            if (move_uploaded_file($_FILES['pdf']['tmp_name'], '../projeto1/upload_fotos/' . $novo_pdf)) {
                if ($url_pdf) {
                    @unlink('../' . $url_pdf);
                }
                $url_pdf = 'projeto1/upload_fotos/' . $novo_pdf;
            }
        }
    }

    // Imagem do menu
    if (!empty($_FILES['img']['name'])) {
        $ext = strtolower(pathinfo($_FILES['img']['name'], PATHINFO_EXTENSION));
        $extensoes = ['jpg', 'jpeg', 'png', 'webp'];
        if (in_array($ext, $extensoes)) {
            $nova_img = 'menu_img_' . $restaurante_id . '_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['img']['tmp_name'], '../projeto1/upload_fotos/' . $nova_img)) {
                if ($url_imagem) {
                    @unlink('../' . $url_imagem);
                }
                $url_imagem = 'projeto1/upload_fotos/' . $nova_img;
            }
        }
    }

    $menu->restaurante_id_restaurante = $restaurante_id;
    $menu->url_pdf = $url_pdf;
    $menu->url_imagem = $url_imagem;
    $menu->descricao = $descricao;

    if (!empty($menu_data['url_pdf']) || !empty($menu_data['url_imagem']) || !empty($menu_data['descricao'])) {
        $menu->update();
    } else {
        $menu->create();
    }

    $sucesso = "Menu atualizado com sucesso!";
    $menu_data = $menu->get_by_restaurante($restaurante_id);
    
    // Reinicializar se for null
    if (!$menu_data) {
        $menu_data = [
            'url_pdf' => $url_pdf,
            'url_imagem' => $url_imagem,
            'descricao' => $descricao
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Editar Restaurante - <?= safe_output($restaurante['nome']) ?></title>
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
                padding: 0;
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
            .header {
                background: white;
                padding: 20px;
                border-radius: 10px;
                box-shadow: 0 2px 10px rgba(0,0,0,0.05);
                margin-bottom: 30px;
            }
            .header h1 {
                margin: 0;
                font-size: 24px;
                color: #333;
            }
            .section {
                background: white;
                padding: 20px;
                border-radius: 10px;
                box-shadow: 0 2px 10px rgba(0,0,0,0.05);
                margin-bottom: 30px;
            }
            .section h2 {
                margin-top: 0;
                margin-bottom: 20px;
                color: #333;
            }
            .form-control {
                margin-bottom: 15px;
            }
            .btn-primary {
                background: var(--primary);
                border: none;
            }
            .fotos-grid {
                display: grid;
                grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
                gap: 15px;
            }
            .foto-item {
                position: relative;
            }
            .foto-item img {
                width: 100%;
                height: 150px;
                object-fit: cover;
                border-radius: 5px;
            }
            .foto-actions {
                position: absolute;
                top: 10px;
                right: 10px;
                display: flex;
                gap: 5px;
            }
            .btn-sm {
                padding: 5px 10px;
            }
            .alert-success {
                color: #155724;
                background-color: #d4edda;
                border-color: #c3e6cb;
                padding: 15px;
                margin-bottom: 20px;
                border-radius: 5px;
            }
            .alert-danger {
                color: #721c24;
                background-color: #f8d7da;
                border-color: #f5c6cb;
                padding: 15px;
                margin-bottom: 20px;
                border-radius: 5px;
            }
            @media (max-width: 768px) {
                .sidebar {
                    width: 100%;
                    min-height: auto;
                    position: relative;
                }
                .main-content {
                    margin-left: 0;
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

                <a href="editar_restaurante.php" class="active">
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
            <div class="header">
                <h1>Editar Restaurante</h1>
            </div>

            <?php if ($sucesso): ?>
                <div class="alert alert-success"><?= $sucesso ?></div>
            <?php endif; ?>

            <?php if ($erro): ?>
                <div class="alert alert-danger"><?= $erro ?></div>
            <?php endif; ?>

            <div class="section">
                <h2>Dados Gerais</h2>
                <form method="POST">
                    <div class="mb-3">
                        <label for="nome" class="form-label">Nome</label>
                        <input type="text" class="form-control" id="nome" name="nome" value="<?= safe_output($restaurante['nome']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="endereco" class="form-label">Endereço</label>
                        <input type="text" class="form-control" id="endereco" name="endereco" value="<?= safe_output($restaurante['endereco']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="telefone" class="form-label">Telefone</label>
                        <input type="text" class="form-control" id="telefone" name="telefone" value="<?= safe_output($restaurante['telefone']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="preco_medio" class="form-label">Preço Médio (€)</label>
                        <input type="number" step="0.01" class="form-control" id="preco_medio" name="preco_medio" value="<?= $restaurante['preco_medio'] ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="descricao" class="form-label">Descrição</label>
                        <textarea class="form-control" id="descricao" name="descricao" rows="3"><?= safe_output($restaurante['descricao']) ?></textarea>
                    </div>
                    <div class="form-check mb-3">
                        <input type="checkbox" class="form-check-input" id="ativo" name="ativo" <?= $restaurante['ativo'] ? 'checked' : '' ?>>
                        <label class="form-check-label" for="ativo">Ativo</label>
                    </div>
                    <button type="submit" name="atualizar_dados" class="btn btn-primary">Salvar Dados</button>
                </form>
            </div>

            <div class="section" id="horarios">
                <h2>Horários de Funcionamento</h2>
                <form method="POST">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Dia</th>
                                <th>Abertura</th>
                                <th>Fecho</th>
                                <th>Fechado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $dias = ['segunda', 'terca', 'quarta', 'quinta', 'sexta', 'sabado', 'domingo'];
                            foreach ($dias as $dia):
                                $h = $horarios[$dia] ?? [];
                                ?>
                                <tr>
                                    <td><?= ucfirst($dia) ?></td>
                                    <td>
                                        <input type="time" name="abertura_<?= $dia ?>" value="<?= $h['hora_abre'] ?? '' ?>" class="form-control">
                                    </td>
                                    <td>
                                        <input type="time" name="fecho_<?= $dia ?>" value="<?= $h['hora_fecha'] ?? '' ?>" class="form-control">
                                    </td>
                                    <td>
                                        <input type="checkbox" name="fechado_<?= $dia ?>" 
                                               <?= isset($h['fechado']) && $h['fechado'] == 1 ? 'checked' : '' ?>>
                                        <input type="hidden" name="horario_id_<?= $dia ?>" value="<?= $h['id_horario'] ?? '' ?>">
                                    </td>

                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <button type="submit" name="atualizar_horario" class="btn btn-primary">Salvar Horários</button>
                </form>
            </div>

            <div class="section">
                <h2>Fotos</h2>
                <div class="fotos-grid">
                    <?php foreach ($fotos as $f): ?>
                        <div class="foto-item">
                            <img src="../<?= safe_output($f['url_foto']) ?>" alt="Foto">
                            <div class="foto-actions">
                                <?php if (!$f['principal']): ?>
                                    <a href="?principal=<?= $f['id_foto'] ?>" class="btn btn-sm btn-success"><i class="bi bi-star"></i></a>
                                <?php else: ?>
                                    <button class="btn btn-sm btn-success disabled"><i class="bi bi-star-fill"></i></button>
                                <?php endif; ?>
                                <a href="?del_foto=<?= $f['id_foto'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Confirmar remoção?')"><i class="bi bi-trash"></i></a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <form method="POST" enctype="multipart/form-data" class="mt-3">
                    <div class="mb-3">
                        <label for="foto" class="form-label">Adicionar Nova Foto</label>
                        <input type="file" class="form-control" id="foto" name="foto" accept="image/*">
                    </div>
                    <button type="submit" name="adicionar_foto" class="btn btn-primary">Upload Foto</button>
                </form>
            </div>

            <div class="section">
                <h2>Menu</h2>
                <form method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label for="desc_menu" class="form-label">Descrição do Menu</label>
                        <textarea class="form-control" id="desc_menu" name="desc_menu" rows="3"><?= safe_output($menu_data['descricao'] ?? '') ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="pdf" class="form-label">Upload PDF do Menu</label>
                        <input type="file" class="form-control" id="pdf" name="pdf" accept=".pdf">
                        <?php if (!empty($menu_data['url_pdf'])): ?>
                            <a href="../<?= safe_output($menu_data['url_pdf']) ?>" target="_blank">Ver PDF Atual</a>
                        <?php endif; ?>
                    </div>
                    <div class="mb-3">
                        <label for="img" class="form-label">Upload Imagem do Menu</label>
                        <input type="file" class="form-control" id="img" name="img" accept="image/*">
                        <?php if (!empty($menu_data['url_imagem'])): ?>
                            <img src="../<?= safe_output($menu_data['url_imagem']) ?>" alt="Menu Imagem" style="max-width: 200px; margin-top: 10px;">
                        <?php endif; ?>
                    </div>
                    <button type="submit" name="atualizar_menu" class="btn btn-primary">Salvar Menu</button>
                </form>
            </div>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.2/dist/js/bootstrap.bundle.min.js"></script>
    </body>
</html>
