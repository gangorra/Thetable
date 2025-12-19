<?php
session_start(); require_once '../config.php'; require_once '../core.php'; require_once '../classes/DenunciaAvaliacao.php';
require_login(); $pdo = connectDB($db); $id = (int)$_GET['id']; $rest = $_GET['restaurante'];
if ($_POST['denunciar']) {
    $d = new DenunciaAvaliacao($pdo);
    $d->avaliacao_id_avaliacao = $id;
    $d->cliente_id_cliente = $_SESSION['user_cliente_id'];
    $d->motivo = $_POST['motivo'];
    $d->descricao = $_POST['descricao'];
    $d->create();
    header("Location: restaurante.php?id=$rest"); exit();
}
?>
<form method="POST" class="container">
    <select name="motivo" required><option>Spam</option><option>Ofensivo</option></select>
    <textarea name="descricao" required></textarea>
    <button name="denunciar" class="btn btn-danger">Denunciar</button>
</form>