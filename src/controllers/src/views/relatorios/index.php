<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatórios - Sistema de Contratos</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <style>
        .report-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }
        
        .summary-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .summary-value {
            font-size: 24px;
            font-weight: bold;
            color: var(--azul-principal);
            margin-bottom: 5px;
        }
        
        .summary-label {
            font-size: 12px;
            color: var(--cinza);
            text-transform: uppercase;
        }
        
        .filter-section {
            background: white;
            border-radius: 8px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .export-buttons {
            display: flex;
            gap: 10px;
            margin-top: 20px;
            flex-wrap: wrap;
        }
        
        .date-range {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .date-input {
            flex: 1;
        }
        
        .sortable-header {
            cursor: pointer;
            user-select: none;
        }
        
        .sortable-header:hover {
            background: var(--azul-claro);
        }
        
        .sort-indicator {
            margin-left: 5px;
            color: var(--cinza);
        }
        
        .report-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .chart-container {
            background: white;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            height: 300px;
        }
        
        .chart-title {
            margin-top: 0;
            margin-bottom: 20px;
            color: var(--azul-principal);
            text-align: center;
        }
        
        .progress-cell {
            width: 150px;
        }
        
        .progress-bar {
            height: 10px;
            background: var(--cinza-claro);
            border-radius: 5px;
            overflow: hidden;
            margin-top: 5px;
        }
        
        .progress-fill {
            height: 100%;
            background: var(--verde);
            transition: width 0.3s;
        }
        
        .progress-text {
            font-size: 11px;
            text-align: center;
            margin-top: 2px;
            color: var(--cinza);
        }
        
        .badge-days {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 10px;
            font-size: 10px;
            font-weight: bold;
        }
        
        .days-danger { background: #f8d7da; color: #721c24; }
        .days-warning { background: #fff3cd; color: #856404; }
        .days-success { background: #d4edda; color: #155724; }
        .days-neutral { background: #e2e3e5; color: #383d41; }
    </style>
</head>
<body>
    <div class="container">
        <!-- Menu Lateral -->
        <?php include '../src/views/includes/sidebar.php'; ?>

        <!-- Conteúdo Principal -->
        <main class="main-content">
            <!-- Header -->
            <header class="header">
                <h1>Relatórios</h1>
                <div>
                    <button class="btn btn-primary" onclick="atualizarDashboard()">
                        <i class="fas fa-sync-alt"></i> Atualizar
                    </button>
                </div>
            </header>

            <!-- Resumo Estatístico -->
            <div class="report-summary">
                <div class="summary-card">
                    <div class="summary-value"><?php echo $resumo['total_contratos'] ?? 0; ?></div>
                    <div class="summary-label">Total de Contratos</div>
                </div>
                <div class="summary-card">
                    <div class="summary-value">R$ <?php echo number_format($resumo['valor_total'] ?? 0, 0, ',', '.'); ?></div>
                    <div class="summary-label">Valor Total</div>
                </div>
                <div class="summary-card">
                    <div class="summary-value">R$ <?php echo number_format($resumo['valor_utilizado'] ?? 0, 0, ',', '.'); ?></div>
                    <div class="summary-label">Valor Utilizado</div>
                </div>
                <div class="summary-card">
                    <div class="summary-value"><?php echo round($resumo['dias_medio_vencimento'] ?? 0); ?> dias</div>
                    <div class="summary-label">Dias Médio Vencimento</div>
                </div>
            </div>

            <!-- Filtros -->
            <div class="filter-section">
                <h3 style="margin-top: 0; margin-bottom: 20px;">Filtros do Relatório</h3>
                
                <form method="GET" action="/relatorios" id="filter-form">
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">Período</label>
                            <div class="date-range">
                                <input type="text" name="data_inicio" class="form-control date-input datepicker" 
                                       placeholder="Data Início" value="<?php echo $filtros['data_inicio']; ?>">
                                <span>até</span>
                                <input type="text" name="data_fim" class="form-control date-input datepicker" 
                                       placeholder="Data Fim" value="<?php echo $filtros['data_fim']; ?>">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Tipo de Contrato</label>
                            <select name="tipo" class="form-control">
                                <option value="">Todos os tipos</option>
                                <option value="licitacao" <?php echo $filtros['tipo'] === 'licitacao' ? 'selected' : ''; ?>>Licitação</option>
                                <option value="dispensa" <?php echo $filtros['tipo'] === 'dispensa' ? 'selected' : ''; ?>>Dispensa</option>
                                <option value="inexigibilidade" <?php echo $filtros['tipo'] === 'inexigibilidade' ? 'selected' : ''; ?>>Inexigibilidade</option>
                                <option value="convenio" <?php echo $filtros['tipo'] === 'convenio' ? 'selected' : ''; ?>>Convênio</option>
                                <option value="termo" <?php echo $filtros['tipo'] === 'termo' ? 'selected' : ''; ?>>Termo</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-control">
                                <option value="">Todos os status</option>
                                <option value="ativo" <?php echo $filtros['status'] === 'ativo' ? 'selected' : ''; ?>>Ativo</option>
                                <option value="suspenso" <?php echo $filtros['status'] === 'suspenso' ? 'selected' : ''; ?>>Suspenso</option>
                                <option value="encerrado" <?php echo $filtros['status'] === 'encerrado' ? 'selected' : ''; ?>>Encerrado</option>
                                <option value="cancelado" <?php echo $filtros['status'] === 'cancelado' ? 'selected' : ''; ?>>Cancelado</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Vencimento</label>
                            <select name="vencimento" class="form-control">
                                <option value="">Todos</option>
                                <option value="proximos" <?php echo ($filtros['vencimento'] ?? '') === 'proximos' ? 'selected' : ''; ?>>Próximos (30 dias)</option>
                                <option value="vencidos" <?php echo ($filtros['vencimento'] ?? '') === 'vencidos' ? 'selected' : ''; ?>>Vencidos</option>
                            </select>
                        </div>
                        
                        <?php if ($_SESSION['usuario_tipo'] !== 'gestor'): ?>
                        <div class="form-group">
                            <label class="form-label">Órgão/Setor</label>
                            <select name="orgao_id" class="form-control">
                                <option value="">Todos os órgãos</option>
                                <?php foreach ($orgaos as $orgao): ?>
                                <option value="<?php echo $orgao['id']; ?>" <?php echo ($filtros['orgao_id'] ?? '') == $orgao['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($orgao['nome']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif; ?>
                        
                        <div class="form-group">
                            <label class="form-label">Ordenar por</label>
                            <select name="ordenacao" class="form-control">
                                <option value="data_termino" <?php echo ($filtros['ordenacao'] ?? '') === 'data_termino' ? 'selected' : ''; ?>>Data de Vencimento</option>
                                <option value="valor_total" <?php echo ($filtros['ordenacao'] ?? '') === 'valor_total' ? 'selected' : ''; ?>>Valor Total</option>
                                <option value="valor_utilizado" <?php echo ($filtros['ordenacao'] ?? '') === 'valor_utilizado' ? 'selected' : ''; ?>>Valor Utilizado</option>
                                <option value="fornecedor_nome" <?php echo ($filtros['ordenacao'] ?? '') === 'fornecedor_nome' ? 'selected' : ''; ?>>Fornecedor</option>
                                <option value="numero" <?php echo ($filtros['ordenacao'] ?? '') === 'numero' ? 'selected' : ''; ?>>Número do Contrato</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Direção</label>
                            <select name="direcao" class="form-control">
                                <option value="ASC" <?php echo ($filtros['direcao'] ?? '') === 'ASC' ? 'selected' : ''; ?>>Crescente</option>
                                <option value="DESC" <?php echo ($filtros['direcao'] ?? '') === 'DESC' ? 'selected' : ''; ?>>Decrescente</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="report-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-filter"></i> Aplicar Filtros
                        </button>
                        
                        <div class="export-buttons">
                            <button type="button" class="btn btn-success" onclick="exportar('pdf')">
                                <i class="fas fa-file-pdf"></i> Exportar PDF
                            </button>
                            <button type="button" class="btn btn-success" onclick="exportar('excel')">
                                <i class="fas fa-file-excel"></i> Exportar Excel
                            </button>
                            <button type="button" class="btn btn-success" onclick="exportar('csv')">
                                <i class="fas fa-file-csv"></i> Exportar CSV
                            </button>
                            <button type="button" class="btn btn-secondary" onclick="imprimir()">
                                <i class="fas fa-print"></i> Imprimir
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Tabela de Resultados -->
            <?php if (!empty($relatorio)): ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th class="sortable-header" onclick="ordenar('numero')">
                                Contrato
                                <?php if (($filtros['ordenacao'] ?? '') === 'numero'): ?>
                                <span class="sort-indicator"><?php echo ($filtros['direcao'] ?? '') === 'ASC' ? '↑' : '↓'; ?></span>
                                <?php endif; ?>
                            </th>
                            <th class="sortable-header" onclick="ordenar('fornecedor_nome')">
                                Fornecedor
                                <?php if (($filtros['ordenacao'] ?? '') === 'fornecedor_nome'): ?>
                                <span class="sort-indicator"><?php echo ($filtros['direcao'] ?? '') === 'ASC' ? '↑' : '↓'; ?></span>
                                <?php endif; ?>
                            </th>
                            <th>Órgão/Setor</th>
                            <th class="sortable-header" onclick="ordenar('valor_total')">
                                Valor Total
                                <?php if (($filtros['ordenacao'] ?? '') === 'valor_total'): ?>
                                <span class="sort-indicator"><?php echo ($filtros['direcao'] ?? '') === 'ASC' ? '↑' : '↓'; ?></span>
                                <?php endif; ?>
                            </th>
                            <th>Utilizado</th>
                            <th class="sortable-header" onclick="ordenar('data_termino')">
                                Vencimento
                                <?php if (($filtros['ordenacao'] ?? '') === 'data_termino'): ?>
                                <span class="sort-indicator"><?php echo ($filtros['direcao'] ?? '') === 'ASC' ? '↑' : '↓'; ?></span>
                                <?php endif; ?>
                            </th>
                            <th>Status</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($relatorio as $item): 
                            $percentual = $item['percentual_utilizado'] ? round($item['percentual_utilizado'], 1) : 0;
                            $diasRestantes = $item['dias_restantes'];
                            
                            // Determinar cor dos dias restantes
                            if ($diasRestantes < 0) {
                                $diasClass = 'days-danger';
                                $diasTexto = 'Vencido';
                            } elseif ($diasRestantes <= 30) {
                                $diasClass = 'days-warning';
                                $diasTexto = $diasRestantes . ' dias';
                            } elseif ($diasRestantes <= 90) {
                                $diasClass = 'days-success';
                                $diasTexto = $diasRestantes . ' dias';
                            } else {
                                $diasClass = 'days-neutral';
                                $diasTexto = $diasRestantes . ' dias';
                            }
                        ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($item['numero']); ?></strong><br>
                                <small><?php echo ucfirst($item['tipo']); ?></small>
                            </td>
                            <td><?php echo htmlspecialchars($item['fornecedor_nome']); ?></td>
                            <td><?php echo htmlspecialchars($item['orgao_sigla']); ?></td>
                            <td class="valor-monetario">R$ <?php echo number_format($item['valor_total'], 2, ',', '.'); ?></td>
                            <td class="progress-cell">
                                <div>
                                    <?php echo $percentual; ?>%
                                    <small>R$ <?php echo number_format($item['valor_utilizado'], 2, ',', '.'); ?></small>
                                </div>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?php echo min($percentual, 100); ?>%;"></div>
                                </div>
                                <div class="progress-text">
                                    R$ <?php echo number_format($item['valor_total'] - $item['valor_utilizado'], 2, ',', '.'); ?> disponível
                                </div>
                            </td>
                            <td>
                                <?php echo date('d/m/Y', strtotime($item['data_termino'])); ?><br>
                                <span class="badge-days <?php echo $diasClass; ?>">
                                    <?php echo $diasTexto; ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge badge-<?php 
                                    echo $item['status'] === 'ativo' ? 'success' : 
                                        ($item['status'] === 'suspenso' ? 'warning' : 
                                        ($item['status'] === 'encerrado' ? 'secondary' : 'danger')); 
                                ?>">
                                    <?php echo ucfirst($item['status']); ?>
                                </span>
                            </td>
                            <td>
                                <div style="display: flex; gap: 5px;">
                                    <a href="/contratos/visualizar/<?php echo $item['id']; ?>" 
                                       class="btn btn-sm btn-primary" title="Visualizar">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="/relatorios/contrato/<?php echo $item['id']; ?>" 
                                       class="btn btn-sm btn-secondary" title="Relatório">
                                        <i class="fas fa-file-alt"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <div style="text-align: center; margin-top: 20px; color: var(--cinza);">
                <p>Exibindo <?php echo count($relatorio); ?> contrato(s)</p>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-chart-bar"></i>
                <h3>Nenhum resultado encontrado</h3>
                <p>Modifique os filtros para ver os relatórios.</p>
            </div>
            <?php endif; ?>
        </main>
    </div>

    <!-- Gráficos Dashboard -->
    <div id="dashboard-modal" class="modal" style="display: none;">
        <div class="modal-content" style="max-width: 1200px;">
            <div class="modal-header">
                <h2>Dashboard Analítico</h2>
                <button onclick="fecharDashboard()" class="btn btn-sm btn-secondary">&times;</button>
            </div>
            <div class="modal-body">
                <div class="chart-grid" style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px;">
                    <div class="chart-container">
                        <h3 class="chart-title">Contratos por Status</h3>
                        <canvas id="chartStatus"></canvas>
                    </div>
                    <div class="chart-container">
                        <h3 class="chart-title">Contratos por Tipo</h3>
                        <canvas id="chartTipo"></canvas>
                    </div>
                    <div class="chart-container">
                        <h3 class="chart-title">Utilização Mensal</h3>
                        <canvas id="chartUtilizacao"></canvas>
                    </div>
                    <div class="chart-container">
                        <h3 class="chart-title">Top 10 Fornecedores</h3>
                        <canvas id="chartFornecedores"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="/assets/js/main.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/pt.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
    // Inicializar datepickers
    flatpickr('.datepicker', {
        locale: 'pt',
        dateFormat: 'Y-m-d',
        allowInput: true
    });
    
    // Ordenação
    function ordenar(campo) {
        const form = document.getElementById('filter-form');
        const ordenacaoAtual = form.ordenacao.value;
        const direcaoAtual = form.direcao.value;
        
        form.ordenacao.value = campo;
        
        if (ordenacaoAtual === campo) {
            // Alternar direção se clicar no mesmo campo
            form.direcao.value = direcaoAtual === 'ASC' ? 'DESC' : 'ASC';
        } else {
            // Nova ordenação, começa com ASC
            form.direcao.value = 'ASC';
        }
        
        form.submit();
    }
    
    // Exportação
    function exportar(formato) {
        const form = document.getElementById('filter-form');
        const url = new URL(window.location.href);
        const params = new URLSearchParams(new FormData(form));
        
        window.open(`/relatorios/exportar/${formato}?${params.toString()}`, '_blank');
    }
    
    // Imprimir
    function imprimir() {
        window.print();
    }
    
    // Dashboard
    let dashboardCharts = {};
    
    function atualizarDashboard() {
        // Mostrar modal
        document.getElementById('dashboard-modal').style.display = 'block';
        
        // Buscar dados do dashboard
        fetch('/api/relatorios/dashboard')
            .then(response => response.json())
            .then(data => {
                criarGraficos(data);
            });
    }
    
    function fecharDashboard() {
        document.getElementById('dashboard-modal').style.display = 'none';
        // Destruir gráficos para liberar memória
        Object.values(dashboardCharts).forEach(chart => chart.destroy());
        dashboardCharts = {};
    }
    
    function criarGraficos(data) {
        // Gráfico 1: Contratos por Status
        const ctx1 = document.getElementById('chartStatus').getContext('2d');
        if (dashboardCharts.status) dashboardCharts.status.destroy();
        
        dashboardCharts.status = new Chart(ctx1, {
            type: 'pie',
            data: {
                labels: data.contratos_por_status.map(item => item.status.charAt(0).toUpperCase() + item.status.slice(1)),
                datasets: [{
                    data: data.contratos_por_status.map(item => item.quantidade),
                    backgroundColor: [
                        '#28a745', // Ativo - Verde
                        '#ffc107', // Suspenso - Amarelo
                        '#6c757d', // Encerrado - Cinza
                        '#dc3545'  // Cancelado - Vermelho
                    ]
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const item = data.contratos_por_status[context.dataIndex];
                                return `${context.label}: ${context.parsed} contratos (R$ ${formatarMoeda(item.valor_total)})`;
                            }
                        }
                    }
                }
            }
        });
        
        // Gráfico 2: Contratos por Tipo
        const ctx2 = document.getElementById('chartTipo').getContext('2d');
        if (dashboardCharts.tipo) dashboardCharts.tipo.destroy();
        
        dashboardCharts.tipo = new Chart(ctx2, {
            type: 'bar',
            data: {
                labels: data.contratos_por_tipo.map(item => {
                    const tipos = {
                        'licitacao': 'Licitação',
                        'dispensa': 'Dispensa',
                        'inexigibilidade': 'Inexigibilidade',
                        'convenio': 'Convênio',
                        'termo': 'Termo'
                    };
                    return tipos[item.tipo] || item.tipo;
                }),
                datasets: [{
                    label: 'Quantidade',
                    data: data.contratos_por_tipo.map(item => item.quantidade),
                    backgroundColor: '#3498DB'
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                },
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const item = data.contratos_por_tipo[context.dataIndex];
                                return `${context.dataset.label}: ${context.parsed.y} (R$ ${formatarMoeda(item.valor_total)})`;
                            }
                        }
                    }
                }
            }
        });
        
        // Gráfico 3: Utilização Mensal
        const ctx3 = document.getElementById('chartUtilizacao').getContext('2d');
        if (dashboardCharts.utilizacao) dashboardCharts.utilizacao.destroy();
        
        const meses = data.utilizacao_mensal.map(item => {
            const [ano, mes] = item.mes.split('-');
            return `${mes}/${ano}`;
        });
        
        dashboardCharts.utilizacao = new Chart(ctx3, {
            type: 'line',
            data: {
                labels: meses,
                datasets: [{
                    label: 'Valor Utilizado (R$)',
                    data: data.utilizacao_mensal.map(item => item.valor_utilizado),
                    borderColor: '#2ECC71',
                    backgroundColor: 'rgba(46, 204, 113, 0.1)',
                    fill: true,
                    tension: 0.3
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return 'R$ ' + value.toLocaleString('pt-BR');
                            }
                        }
                    }
                },
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return `R$ ${formatarMoeda(context.parsed.y)}`;
                            }
                        }
                    }
                }
            }
        });
        
        // Gráfico 4: Top Fornecedores
        const ctx4 = document.getElementById('chartFornecedores').getContext('2d');
        if (dashboardCharts.fornecedores) dashboardCharts.fornecedores.destroy();
        
        const fornecedores = data.top_fornecedores.map(item => {
            // Abreviar nomes muito longos
            return item.fornecedor_nome.length > 20 ? 
                   item.fornecedor_nome.substring(0, 20) + '...' : 
                   item.fornecedor_nome;
        });
        
        dashboardCharts.fornecedores = new Chart(ctx4, {
            type: 'horizontalBar',
            data: {
                labels: fornecedores,
                datasets: [{
                    label: 'Valor Total (R$)',
                    data: data.top_fornecedores.map(item => item.valor_total),
                    backgroundColor: '#9B59B6'
                }]
            },
            options: {
                responsive: true,
                indexAxis: 'y',
                scales: {
                    x: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return 'R$ ' + value.toLocaleString('pt-BR');
                            }
                        }
                    }
                },
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const item = data.top_fornecedores[context.dataIndex];
                                return [
                                    `Fornecedor: ${item.fornecedor_nome}`,
                                    `Contratos: ${item.total_contratos}`,
                                    `Valor Total: R$ ${formatarMoeda(item.valor_total)}`,
                                    `Valor Utilizado: R$ ${formatarMoeda(item.valor_utilizado)}`,
                                    `Duração Média: ${item.duracao_media} dias`
                                ];
                            }
                        }
                    }
                }
            }
        });
    }
    
    function formatarMoeda(valor) {
        return new Intl.NumberFormat('pt-BR', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }).format(valor);
    }
    
    // Fechar modal ao clicar fora
    window.onclick = function(event) {
        const modal = document.getElementById('dashboard-modal');
        if (event.target === modal) {
            fecharDashboard();
        }
    };
    
    // Estilos para modal
    const modalStyle = document.createElement('style');
    modalStyle.textContent = `
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            overflow: auto;
        }
        
        .modal-content {
            background: white;
            margin: 50px auto;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.2);
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--cinza-claro);
        }
        
        .modal-body {
            max-height: 70vh;
            overflow-y: auto;
        }
    `;
    document.head.appendChild(modalStyle);
    </script>
</body>
</html>