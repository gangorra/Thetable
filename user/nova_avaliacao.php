<?php
session_start(); require_once '../config.php'; require_once '../core.php'; require_once '../classes/Avaliacao.php';
require_login(); $pdo = connectDB($db); $id = (int)$_GET['restaurante'];
if ($_POST['enviar']) {
    $av = new Avaliacao($pdo);
    $av->restaurante_id_restaurante = $id;
    $av->cliente_id_cliente = $_SESSION['user_cliente_id'];
    $av->nota = (int)$_POST['nota'];
    $av->comentario = trim($_POST['comentario']);
    if ($av->nota >=1 && $av->nota <=5 && $av->comentario) {
        $av->create();
        header("Location: restaurante.php?id=$id"); exit();
    }
}
?>
<form method="POST" class="container">
    <select name="nota" required><?php for($i=1;$i<=5;$i++) echo "<option>$i</option>"; ?></select>
    <textarea name="comentario" required></textarea>
    <button name="enviar" class="btn btn-success">Enviar</button>
</form>