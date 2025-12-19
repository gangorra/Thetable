<?php
session_start();
require_once '../config.php';
require_once '../core.php';

// Só admin pode confirmar
require_login();
if ($_SESSION['user_profile'] !== 'admin') {
    header('Location: ../index.php');
    exit();
}

try {
    $pdo = connectDB($db);

    if (isset($_GET['id'])) {
        $id = (int)$_GET['id'];
        $stmt = $pdo->prepare("UPDATE reserva SET status = 'confirmada' WHERE id_reserva = :id");
        $stmt->execute([':id' => $id]);
    }
} catch (Exception $e) {
    debug('Erro confirmar reserva: ' . $e->getMessage(), 'error');
}

header("Location: index.php");
exit;