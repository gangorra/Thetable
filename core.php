<?php
/**
 * Cria uma ligação a uma base de dados e devolve um objeto PDO
 */
function connectDB($db) {
    try {
        $pdo = new PDO(
            'mysql:host=' . $db['host'] .
            ';port=' . $db['port'] .
            ';charset=' . $db['charset'] .
            ';dbname=' . $db['dbname'],
            $db['username'],
            $db['password']
        );
    } catch (PDOException $e) {
        die('Erro ao ligar ao servidor: ' . $e->getMessage());
    }

    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    return $pdo;
}

/**
 * Escreve mensagens no console do navegador (apenas se DEBUG activo)
 */
function debug($info = '', $type = 'log') {
    if (defined('DEBUG') && DEBUG) {
        echo "<script>console.$type(" . json_encode($info) . ");</script>";
        return true;
    }
    return false;
}

/**
 * Verifica se o utilizador autenticado é admin
 * Usa sempre a mesma variável de sessão: 'user_profile'
 */
function is_admin() {
    return (isset($_SESSION['user_profile']) && $_SESSION['user_profile'] === 'admin');
}

/**
 * Verifica se o utilizador está logado
 */
function is_user_logged_in() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Redireciona para login se não estiver autenticado
 */
function require_login($redirect_to = null) {
    if (!is_user_logged_in()) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['redirect_after_login'] = $redirect_to ?? $_SERVER['REQUEST_URI'];
        header('Location: login.php');
        exit();
    }
}

/**
 * Redireciona para login ou index se não for admin
 */
function require_admin() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!is_user_logged_in() || !is_admin()) {
        header('Location: ../index.php');
        exit();
    }
}

/**
 * Sanitiza uma string para output seguro
 */
function safe_output($string, $context = 'html') {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}