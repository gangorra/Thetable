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
foreach ($horarios_raw as $h) $horarios[$h['dia_semana']] = $h;

$fotos = $foto->get_by_restaurante($restaurante_id)->fetchAll();
$menu_data = $menu->get_by_restaurante($restaurante_id);

// === MENSAGENS ===
$sucesso = $erro = '';

// ==================================================================
// 1. ATUALIZAR DADOS GERAIS
// ==================================================================
if (isset($_POST['atualizar_dados'])) {
    $nome = trim($_POST['nome']);
    $endereco = trim($_POST['endereco']);
    $telefone = trim($_POST['telefone']);
    $preco = (float)str_replace(',', '.', $_POST['preco_medio']);
    $desc = trim($_POST['descricao']);
    $ativo = isset($_POST['ativo']) ? 1 : 0;

    $errors = [];
    if (empty($nome)) $errors[] = 'Nome é obrigatório.';
    if (empty($endereco)) $errors[] = 'Endereço é obrigatório.';
    if (empty($telefone)) $errors[] = 'Telefone é obrigatório.';
    if ($preco < 0) $errors[] = 'Preço médio inválido.';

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
                $q = "UPDATE horario_funcionamento SET hora_abertura=?, hora_fecho=?, fechado=? WHERE id_horario=?";
                $pdo->prepare($q)->execute([$abertura, $fecho, $fechado, $horario_id]);
            } else {
                $q = "INSERT INTO horario_funcionamento (restaurante_id_restaurante, dia_semana, hora_abertura, hora_fecho, fechado) VALUES (?, ?, ?, ?, ?)";
                $pdo->prepare($q)->execute([$restaurante_id, $dia, $abertura, $fecho, $fechado]);
            }
        }
        $pdo->commit();
        $sucesso = "Horários atualizados com sucesso!";
        $horarios_raw = $horario->get_by_restaurante($restaurante_id)->fetchAll();
        $horarios = [];
        foreach ($horarios_raw as $h) $horarios[$h['dia_semana']] = $h;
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
        $novo_nome = 'rest_' . $restaurante_id . '_' . time() . '_' . rand(1000,9999) . '.' . $ext;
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
    $id_foto = (int)$_GET['del_foto'];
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
    $id_foto = (int)$_GET['principal'];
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
                @unlink('../' . $url_pdf);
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
                @unlink('../' . $url_imagem);
                $url_imagem = 'projeto1/upload_fotos/' . $nova_img;
            }
        }
    }

    $menu->restaurante_id_restaurante = $restaurante_id;
    $menu->url_pdf = $url_pdf;
    $menu->url_imagem = $url_imagem;
    $menu->descricao = $descricao;

    if ($menu_data) {
        $menu->update();
    } else {
        $menu->create();
    }

    $sucesso = "Menu atualizado com sucesso!";
    $menu_data = $menu->get_by_restaurante($restaurante_id);
}