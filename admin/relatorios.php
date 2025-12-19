<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Relatórios - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.9.1/font/bootstrap-icons.css">
    <script src="https://unpkg.com/react@18/umd/react.production.min.js"></script>
    <script src="https://unpkg.com/react-dom@18/umd/react-dom.production.min.js"></script>
    <script src="https://unpkg.com/recharts@2.5.0/dist/Recharts.js"></script>
    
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
            z-index: 1000;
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
            margin: 0 0 20px 0;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .filters {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: flex-end;
        }

        .filter-group {
            flex: 1;
            min-width: 200px;
        }

        .filter-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: #333;
        }

        .filter-group input, .filter-group select {
            width: 100%;
            padding: 10px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
        }

        .btn-filter {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            border: none;
            padding: 10px 24px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }

        .btn-filter:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }

        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .kpi-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            border-left: 4px solid var(--primary);
        }

        .kpi-card.success { border-left-color: var(--success); }
        .kpi-card.warning { border-left-color: var(--warning); }
        .kpi-card.danger { border-left-color: var(--danger); }
        .kpi-card.info { border-left-color: var(--info); }

        .kpi-icon {
            font-size: 32px;
            margin-bottom: 10px;
            display: block;
        }

        .kpi-value {
            font-size: 32px;
            font-weight: 700;
            color: #333;
            margin-bottom: 5px;
        }

        .kpi-label {
            color: #666;
            font-size: 14px;
            font-weight: 500;
        }

        .chart-section {
            background: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }

        .chart-section h3 {
            color: var(--primary);
            margin-bottom: 20px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .table-section {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }

        .table-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            padding: 20px;
            font-weight: 700;
            font-size: 18px;
        }

        .table {
            width: 100%;
            margin: 0;
        }

        .table thead th {
            background: #f8f9fa;
            padding: 15px;
            border-bottom: 2px solid #e0e0e0;
            font-weight: 700;
            color: #666;
        }

        .table tbody td {
            padding: 15px;
            border-bottom: 1px solid #e9ecef;
        }

        .table tbody tr:hover {
            background: #f8f9fa;
        }

        .badge {
            padding: 6px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }

        .badge.pendente { background: #fff3cd; color: #856404; }
        .badge.confirmada { background: #d4edda; color: #155724; }
        .badge.cancelada { background: #f8d7da; color: #721c24; }
        .badge.concluida { background: #d1ecf1; color: #0c5460; }

        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
                min-height: auto;
            }
            .main-content { margin-left: 0; padding: 20px; }
            .kpi-grid { grid-template-columns: 1fr; }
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
            <a href="calendario.php">
                <i class="bi bi-calendar-week"></i> Calendário
            </a>
            <div class="sidebar-divider"></div>
            <a href="relatorios.php" class="active">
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
                <i class="bi bi-graph-up"></i> Relatórios & Análises
            </h2>

            <div class="filters">
                <div class="filter-group">
                    <label>Data Início</label>
                    <input type="date" id="data-inicio" value="">
                </div>
                <div class="filter-group">
                    <label>Data Fim</label>
                    <input type="date" id="data-fim" value="">
                </div>
                <div class="filter-group">
                    <label>Status</label>
                    <select id="status-filter">
                        <option value="">Todos</option>
                        <option value="pendente">Pendente</option>
                        <option value="confirmada">Confirmada</option>
                        <option value="cancelada">Cancelada</option>
                        <option value="concluida">Concluída</option>
                    </select>
                </div>
                <button class="btn-filter" onclick="aplicarFiltros()">
                    <i class="bi bi-funnel"></i> Filtrar
                </button>
            </div>
        </div>

        <div class="kpi-grid">
            <div class="kpi-card">
                <i class="bi bi-calendar-check kpi-icon" style="color: var(--primary);"></i>
                <div class="kpi-value" id="kpi-total">0</div>
                <div class="kpi-label">Total de Reservas</div>
            </div>

            <div class="kpi-card success">
                <i class="bi bi-check-circle kpi-icon" style="color: var(--success);"></i>
                <div class="kpi-value" id="kpi-confirmadas">0</div>
                <div class="kpi-label">Confirmadas</div>
            </div>

            <div class="kpi-card warning">
                <i class="bi bi-hourglass-split kpi-icon" style="color: var(--warning);"></i>
                <div class="kpi-value" id="kpi-pendentes">0</div>
                <div class="kpi-label">Pendentes</div>
            </div>

            <div class="kpi-card info">
                <i class="bi bi-percent kpi-icon" style="color: var(--info);"></i>
                <div class="kpi-value" id="kpi-taxa">0%</div>
                <div class="kpi-label">Taxa de Confirmação</div>
            </div>
        </div>

        <div class="chart-section">
            <h3>
                <i class="bi bi-graph-up-arrow"></i> Ocupação ao Longo do Tempo
            </h3>
            <div id="chart-ocupacao"></div>
        </div>

        <div class="chart-section">
            <h3>
                <i class="bi bi-bar-chart-fill"></i> Reservas por Dia da Semana
            </h3>
            <div id="chart-dia-semana"></div>
        </div>

        <div class="table-section">
            <div class="table-header">
                <i class="bi bi-table"></i> Histórico de Reservas
            </div>
            <div style="overflow-x: auto;">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Data</th>
                            <th>Cliente</th>
                            <th>Pessoas</th>
                            <th>Status</th>
                            <th>Criado em</th>
                        </tr>
                    </thead>
                    <tbody id="table-body">
                        <tr>
                            <td colspan="5" style="text-align: center; padding: 40px;">
                                <i class="bi bi-arrow-clockwise" style="font-size: 32px; color: #ccc;"></i>
                                <p style="color: #999; margin-top: 10px;">Carregando dados...</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        const { LineChart, BarChart, Line, Bar, XAxis, YAxis, CartesianGrid, Tooltip, Legend, ResponsiveContainer } = Recharts;

        // Dados de exemplo - você deve buscar do PHP via AJAX ou incluir no HTML
        let reservasData = [];

        // Função para buscar dados
        async function carregarDados() {
            try {
                // Simulando dados - substitua por chamada real ao backend
                const dataInicio = document.getElementById('data-inicio').value || '2024-01-01';
                const dataFim = document.getElementById('data-fim').value || new Date().toISOString().split('T')[0];
                
                // Aqui você faria: const response = await fetch(`get_relatorios.php?inicio=${dataInicio}&fim=${dataFim}`);
                // Por agora, vamos simular dados
                reservasData = gerarDadosSimulados();
                
                atualizarKPIs();
                renderizarGraficos();
                atualizarTabela();
            } catch (error) {
                console.error('Erro ao carregar dados:', error);
            }
        }

        function gerarDadosSimulados() {
            const dados = [];
            const hoje = new Date();
            
            for (let i = 30; i >= 0; i--) {
                const data = new Date(hoje);
                data.setDate(data.getDate() - i);
                
                const numReservas = Math.floor(Math.random() * 15) + 5;
                
                for (let j = 0; j < numReservas; j++) {
                    const statuses = ['pendente', 'confirmada', 'cancelada', 'concluida'];
                    const status = statuses[Math.floor(Math.random() * statuses.length)];
                    
                    dados.push({
                        data_reserva: data.toISOString().split('T')[0],
                        hora: `${Math.floor(Math.random() * 4) + 18}:${Math.random() < 0.5 ? '00' : '30'}`,
                        cliente_nome: `Cliente ${Math.floor(Math.random() * 100)}`,
                        numero_pessoas: Math.floor(Math.random() * 6) + 1,
                        status: status,
                        criado_em: new Date(data.getTime() - Math.random() * 7 * 24 * 60 * 60 * 1000).toISOString()
                    });
                }
            }
            
            return dados;
        }

        function atualizarKPIs() {
            const total = reservasData.length;
            const confirmadas = reservasData.filter(r => r.status === 'confirmada').length;
            const pendentes = reservasData.filter(r => r.status === 'pendente').length;
            const taxa = total > 0 ? Math.round((confirmadas / total) * 100) : 0;

            document.getElementById('kpi-total').textContent = total;
            document.getElementById('kpi-confirmadas').textContent = confirmadas;
            document.getElementById('kpi-pendentes').textContent = pendentes;
            document.getElementById('kpi-taxa').textContent = taxa + '%';
        }

        function renderizarGraficos() {
            // Gráfico de Ocupação
            const ocupacaoPorDia = {};
            reservasData.forEach(r => {
                const data = r.data_reserva;
                if (!ocupacaoPorDia[data]) {
                    ocupacaoPorDia[data] = 0;
                }
                ocupacaoPorDia[data] += r.numero_pessoas;
            });

            const dadosOcupacao = Object.keys(ocupacaoPorDia)
                .sort()
                .slice(-14) // Últimos 14 dias
                .map(data => ({
                    data: new Date(data).toLocaleDateString('pt-PT', {day: '2-digit', month: '2-digit'}),
                    pessoas: ocupacaoPorDia[data]
                }));

            ReactDOM.render(
                React.createElement(ResponsiveContainer, { width: '100%', height: 300 },
                    React.createElement(LineChart, { data: dadosOcupacao },
                        React.createElement(CartesianGrid, { strokeDasharray: '3 3' }),
                        React.createElement(XAxis, { dataKey: 'data' }),
                        React.createElement(YAxis, null),
                        React.createElement(Tooltip, null),
                        React.createElement(Legend, null),
                        React.createElement(Line, { 
                            type: 'monotone', 
                            dataKey: 'pessoas', 
                            stroke: '#667eea', 
                            strokeWidth: 3,
                            name: 'Pessoas'
                        })
                    )
                ),
                document.getElementById('chart-ocupacao')
            );

            // Gráfico por Dia da Semana
            const diasSemana = {
                'Domingo': 0, 'Segunda': 0, 'Terça': 0, 'Quarta': 0,
                'Quinta': 0, 'Sexta': 0, 'Sábado': 0
            };

            reservasData.forEach(r => {
                const data = new Date(r.data_reserva);
                const dia = ['Domingo', 'Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado'][data.getDay()];
                diasSemana[dia]++;
            });

            const dadosDiaSemana = Object.keys(diasSemana).map(dia => ({
                dia: dia,
                reservas: diasSemana[dia]
            }));

            ReactDOM.render(
                React.createElement(ResponsiveContainer, { width: '100%', height: 300 },
                    React.createElement(BarChart, { data: dadosDiaSemana },
                        React.createElement(CartesianGrid, { strokeDasharray: '3 3' }),
                        React.createElement(XAxis, { dataKey: 'dia' }),
                        React.createElement(YAxis, null),
                        React.createElement(Tooltip, null),
                        React.createElement(Legend, null),
                        React.createElement(Bar, { 
                            dataKey: 'reservas', 
                            fill: '#667eea',
                            name: 'Reservas'
                        })
                    )
                ),
                document.getElementById('chart-dia-semana')
            );
        }

        function atualizarTabela() {
            const tbody = document.getElementById('table-body');
            const reservasOrdenadas = [...reservasData].sort((a, b) => 
                new Date(b.data_reserva) - new Date(a.data_reserva)
            ).slice(0, 50); // Últimas 50

            tbody.innerHTML = reservasOrdenadas.map(r => `
                <tr>
                    <td>${new Date(r.data_reserva).toLocaleDateString('pt-PT')} ${r.hora}</td>
                    <td>${r.cliente_nome}</td>
                    <td><i class="bi bi-people"></i> ${r.numero_pessoas}</td>
                    <td><span class="badge ${r.status}">${r.status}</span></td>
                    <td>${new Date(r.criado_em).toLocaleDateString('pt-PT')}</td>
                </tr>
            `).join('');
        }

        function aplicarFiltros() {
            carregarDados();
        }

        // Definir datas padrão (últimos 30 dias)
        window.onload = function() {
            const hoje = new Date();
            const trintaDiasAtras = new Date(hoje);
            trintaDiasAtras.setDate(hoje.getDate() - 30);
            
            document.getElementById('data-inicio').value = trintaDiasAtras.toISOString().split('T')[0];
            document.getElementById('data-fim').value = hoje.toISOString().split('T')[0];
            
            carregarDados();
        };
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>