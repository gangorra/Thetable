<<?php
// includes/navbar.php - usa helpers centrais em core.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Tentar carregar core (caminho relativo a partir de includes/)
if (file_exists(__DIR__ . '/../core.php')) {
    require_once __DIR__ . '/../core.php';
}

/**
 * NOTE: usar is_admin() do core.php. Se core.php não estiver disponível,
 * faz fallback para verificação básica em $_SESSION['user_profile'].
 */
function _is_admin_fallback() {
    if (function_exists('is_admin')) {
        return is_admin();
    }
    return isset($_SESSION['user_profile']) && $_SESSION['user_profile'] === 'admin';
}
?>
<nav class="col-md-2 sidebar bg-gradient-to-b from-indigo-700 to-purple-800 text-white min-vh-100 p-4">
    <h4 class="mb-5 text-xl font-bold flex items-center">
        <i class="fas fa-calendar-check mr-2"></i> Reservas
    </h4>

    <a href="../index.php" class="d-block text-white hover:bg-white hover:bg-opacity-20 rounded-lg px-3 py-2 mb-2 transition">
        <i class="fas fa-home mr-2"></i> Dashboard
    </a>

    <a href="user/reservas.php" class="d-block text-white hover:bg-white hover:bg-opacity-20 rounded-lg px-3 py-2 mb-2 transition">
        <i class="fas fa-calendar-alt mr-2"></i> Minhas Reservas
    </a>

    <a href="user/nova_reserva.php" class="d-block text-white hover:bg-white hover:bg-opacity-20 rounded-lg px-3 py-2 mb-2 transition">
        <i class="fas fa-plus-circle mr-2"></i> Nova Reserva
    </a>

    <?php if (_is_admin_fallback()): ?>
        <hr class="border-gray-500 my-4">
        <a href="../admin/index.php" class="d-block text-white hover:bg-white hover:bg-opacity-20 rounded-lg px-3 py-2 mb-2 transition font-semibold">
            <i class="fas fa-user-shield mr-2"></i> Painel Admin
        </a>
    <?php endif; ?>

    <hr class="border-gray-500 my-4">
    <a href="../logout.php" class="btn btn-outline-light w-100 d-flex align-items-center justify-content-center">
        <i class="fas fa-sign-out-alt mr-2"></i> Logout
    </a>
</nav>

<!-- Font Awesome (ícones) -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/js/all.min.js"></script>