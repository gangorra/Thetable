<?php
session_start();
require_once '../config.php';
require_once '../core.php';

require_login();
if ($_SESSION['user_profile'] !== 'admin') {
    header('Location: ../index.php');
    exit();
}

$pdo = connectDB($db);

// Obter restaurante do admin
$stmt = $pdo->prepare("SELECT restaurante_id_restaurante FROM usuario WHERE id_usuario = ?");
$stmt->execute([$_SESSION['user_id']]);
$restaurante_id = $stmt->fetchColumn();

if (!$restaurante_id) {
    header('Location: associar_restaurante.php');
    exit();
}

// Obter info do restaurante
$stmt = $pdo->prepare("SELECT * FROM restaurante WHERE id_restaurante = ?");
$stmt->execute([$restaurante_id]);
$restaurante = $stmt->fetch();

// Mês/Ano atual ou selecionado
$mes = isset($_GET['mes']) ? (int)$_GET['mes'] : date('n');
$ano = isset($_GET['ano']) ? (int)$_GET['ano'] : date('Y');
$mes = max(1, min(12, $mes));
$ano = max(2020, min(2030, $ano));

// Buscar todas as reservas do mês
$primeiro_dia = "$ano-" . str_pad($mes, 2, '0', STR_PAD_LEFT) . "-01";
$ultimo_dia = date('Y-m-t', strtotime($primeiro_dia));

$stmt = $pdo->prepare("
    SELECT r.*, c.nome as cliente_nome 
    FROM reserva r
    LEFT JOIN cliente c ON r.cliente_id_cliente = c.id_cliente
    WHERE r.restaurante_id_restaurante = ?
    AND DATE(r.data_reserva) BETWEEN ? AND ?
    ORDER BY r.data_reserva ASC
");
$stmt->execute([$restaurante_id, $primeiro_dia, $ultimo_dia]);
$reservas = $stmt->fetchAll();

// Organizar reservas por dia
$reservas_por_dia = [];
foreach ($reservas as $r) {
    $dia = date('j', strtotime($r['data_reserva']));
    if (!isset($reservas_por_dia[$dia])) {
        $reservas_por_dia[$dia] = [
            'total' => 0,
            'pendentes' => 0,
            'confirmadas' => 0,
            'canceladas' => 0,
            'reservas' => []
        ];
    }
    $reservas_por_dia[$dia]['total']++;
    $reservas_por_dia[$dia][$r['status'] . 's']++;
    $reservas_por_dia[$dia]['reservas'][] = $r;
}

// Calcular dias do calendário
$primeiro_dia_semana = date('N', strtotime($primeiro_dia)); // 1=segunda, 7=domingo
$total_dias = date('t', strtotime($primeiro_dia));

$meses = [
    1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril',
    5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto',
    9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro'
];
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Calendário de Reservas - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.9.1/font/bootstrap-icons.css">
    
    <style>
        :root {
            --primary: #667eea;
            --secondary: #764ba2;
            --success: #28a745;
            --warning: #ffc107;
            --danger: #dc3545;
            --info: #17a2b8;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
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

        .sidebar-menu i { font-size: 18px; width: 24px; }
        .sidebar-divider { height: 1px; background: rgba(255,255,255,0.2); margin: 20px 0; }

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

        .logout-btn:hover { background: rgba(255,255,255,0.3); color: white; }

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

        .header-section h2 {
            color: var(--primary);
            margin: 0;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .calendar-nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 20px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 10px;
        }

        .nav-btn {
            background: white;
            border: 2px solid #e0e0e0;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 600;
            text-decoration: none;
            color: #333;
        }

        .nav-btn:hover {
            border-color: var(--primary);
            color: var(--primary);
        }

        .calendar-title {
            font-size: 24px;
            font-weight: 700;
            color: var(--primary);
        }

        .calendar-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 10px;
            margin-top: 20px;
        }

        .calendar-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            padding: 15px;
            text-align: center;
            font-weight: 700;
            border-radius: 8px;
            font-size: 14px;
        }

        .calendar-day {
            background: white;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            min-height: 100px;
            padding: 10px;
            cursor: pointer;
            transition: all 0.3s;
            position: relative;
        }

        .calendar-day:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            border-color: var(--primary);
        }

        .calendar-day.empty {
            background: #f8f9fa;
            cursor: default;
            border: 1px solid #e9ecef;
        }

        .calendar-day.empty:hover {
            transform: none;
            box-shadow: none;
            border: 1px solid #e9ecef;
        }

        .calendar-day.today {
            border-color: var(--primary);
            border-width: 3px;
        }

        .day-number {
            font-size: 18px;
            font-weight: 700;
            color: #333;
            margin-bottom: 5px;
        }

        .day-badges {
            display: flex;
            flex-wrap: wrap;
            gap: 4px;
            margin-top: 5px;
        }

        .badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 3px;
        }

        .badge.pendente { background: #fff3cd; color: #856404; }
        .badge.confirmada { background: #d4edda; color: #155724; }
        .badge.cancelada { background: #f8d7da; color: #721c24; }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 9999;
            align-items: center;
            justify-content: center;
        }

        .modal.show { display: flex; }

        .modal-content {
            background: white;
            border-radius: 15px;
            max-width: 600px;
            width: 90%;
            max-height: 80vh;
            overflow-y: auto;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
        }

        .modal-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            padding: 25px;
            border-radius: 15px 15px 0 0;
        }

        .modal-header h3 {
            margin: 0;
            font-weight: 700;
        }

        .modal-body {
            padding: 25px;
        }

        .close-modal {
            float: right;
            font-size: 28px;
            cursor: pointer;
            color: white;
            opacity: 0.8;
            transition: opacity 0.3s;
        }

        .close-modal:hover { opacity: 1; }

        .reserva-card {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 15px;
            border-left: 4px solid var(--primary);
        }

        .reserva-card h4 {
            color: var(--primary);
            margin: 0 0 10px 0;
            font-size: 16px;
        }

        .reserva-info {
            display: flex;
            flex-direction: column;
            gap: 8px;
            font-size: 14px;
        }

        .reserva-info div {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .empty-message {
            text-align: center;
            padding: 40px;
            color: #999;
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
                min-height: auto;
            }
            .main-content { margin-left: 0; }
            .calendar-grid { gap: 5px; }
            .calendar-day { min-height: 80px; padding: 5px; }
            .day-number { font-size: 14px; }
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
            <a href="editar_restaurante.php">
                <i class="bi bi-shop"></i> Editar Restaurante
            </a>
            <a href="gestao_capacidade.php">
                <i class="bi bi-door-open"></i> Gestão de Lugares
            </a>
            <a href="gestao_avaliacoes.php">
                <i class="bi bi-star"></i> Avaliações
            </a>
            <a href="calendario.php" class="active">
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
        <div class="header-section">
            <h2>
                <i class="bi bi-calendar-week"></i> Calendário de Reservas
            </h2>

            <div class="calendar-nav">
                <?php
                $mes_anterior = $mes - 1;
                $ano_anterior = $ano;
                if ($mes_anterior < 1) {
                    $mes_anterior = 12;
                    $ano_anterior--;
                }

                $mes_proximo = $mes + 1;
                $ano_proximo = $ano;
                if ($mes_proximo > 12) {
                    $mes_proximo = 1;
                    $ano_proximo++;
                }
                ?>
                <a href="?mes=<?= $mes_anterior ?>&ano=<?= $ano_anterior ?>" class="nav-btn">
                    <i class="bi bi-chevron-left"></i> Anterior
                </a>

                <div class="calendar-title">
                    <?= $meses[$mes] ?> <?= $ano ?>
                </div>

                <a href="?mes=<?= $mes_proximo ?>&ano=<?= $ano_proximo ?>" class="nav-btn">
                    Próximo <i class="bi bi-chevron-right"></i>
                </a>
            </div>

            <div class="calendar-grid">
                <div class="calendar-header">SEG</div>
                <div class="calendar-header">TER</div>
                <div class="calendar-header">QUA</div>
                <div class="calendar-header">QUI</div>
                <div class="calendar-header">SEX</div>
                <div class="calendar-header">SÁB</div>
                <div class="calendar-header">DOM</div>

                <?php
                // Dias vazios antes do primeiro dia
                for ($i = 1; $i < $primeiro_dia_semana; $i++) {
                    echo '<div class="calendar-day empty"></div>';
                }

                // Dias do mês
                $hoje = date('j');
                $mes_hoje = date('n');
                $ano_hoje = date('Y');

                for ($dia = 1; $dia <= $total_dias; $dia++) {
                    $is_today = ($dia == $hoje && $mes == $mes_hoje && $ano == $ano_hoje);
                    $class = 'calendar-day';
                    if ($is_today) $class .= ' today';

                    echo "<div class='$class' onclick='showDay($dia)'>";
                    echo "<div class='day-number'>$dia</div>";

                    if (isset($reservas_por_dia[$dia])) {
                        $dados = $reservas_por_dia[$dia];
                        echo "<div class='day-badges'>";
                        if ($dados['pendentes'] > 0) {
                            echo "<span class='badge pendente'><i class='bi bi-hourglass-split'></i> {$dados['pendentes']}</span>";
                        }
                        if ($dados['confirmadas'] > 0) {
                            echo "<span class='badge confirmada'><i class='bi bi-check-circle'></i> {$dados['confirmadas']}</span>";
                        }
                        if ($dados['canceladas'] > 0) {
                            echo "<span class='badge cancelada'><i class='bi bi-x-circle'></i> {$dados['canceladas']}</span>";
                        }
                        echo "</div>";
                    }

                    echo "</div>";
                }
                ?>
            </div>
        </div>
    </div>

    <!-- Modal -->
    <div id="modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <span class="close-modal" onclick="closeModal()">&times;</span>
                <h3 id="modal-title">Reservas do Dia</h3>
            </div>
            <div class="modal-body" id="modal-body">
                <!-- Conteúdo dinâmico -->
            </div>
        </div>
    </div>

    <script>
        const reservasPorDia = <?= json_encode($reservas_por_dia) ?>;
        const mes = <?= $mes ?>;
        const ano = <?= $ano ?>;

        function showDay(dia) {
            const modal = document.getElementById('modal');
            const title = document.getElementById('modal-title');
            const body = document.getElementById('modal-body');

            title.textContent = `Reservas - ${dia}/${mes}/${ano}`;

            if (!reservasPorDia[dia]) {
                body.innerHTML = '<div class="empty-message"><i class="bi bi-calendar-x" style="font-size: 48px; display: block; margin-bottom: 10px;"></i><p>Nenhuma reserva neste dia</p></div>';
                modal.classList.add('show');
                return;
            }

            const reservas = reservasPorDia[dia].reservas;
            let html = '';

            reservas.forEach(r => {
                const statusColors = {
                    'pendente': 'warning',
                    'confirmada': 'success',
                    'cancelada': 'danger',
                    'concluida': 'info'
                };
                const statusIcons = {
                    'pendente': 'hourglass-split',
                    'confirmada': 'check-circle',
                    'cancelada': 'x-circle',
                    'concluida': 'check2-circle'
                };

                const dataHora = new Date(r.data_reserva);
                const hora = dataHora.toLocaleTimeString('pt-PT', {hour: '2-digit', minute: '2-digit'});

                html += `
                    <div class="reserva-card">
                        <h4><i class="bi bi-person-circle"></i> ${r.cliente_nome || 'N/A'}</h4>
                        <div class="reserva-info">
                            <div><i class="bi bi-clock"></i> <strong>Hora:</strong> ${hora}</div>
                            <div><i class="bi bi-people"></i> <strong>Pessoas:</strong> ${r.numero_pessoas}</div>
                            <div><i class="bi bi-${statusIcons[r.status]}"></i> <strong>Status:</strong> <span class="badge ${r.status}">${r.status}</span></div>
                            ${r.observacoes ? `<div><i class="bi bi-chat-text"></i> <strong>Observações:</strong> ${r.observacoes}</div>` : ''}
                        </div>
                    </div>
                `;
            });

            body.innerHTML = html;
            modal.classList.add('show');
        }

        function closeModal() {
            document.getElementById('modal').classList.remove('show');
        }

        // Fechar modal ao clicar fora
        window.onclick = function(event) {
            const modal = document.getElementById('modal');
            if (event.target == modal) {
                closeModal();
            }
        }
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>