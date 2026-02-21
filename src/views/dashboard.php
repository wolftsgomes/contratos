<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Sistema de Contratos</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <!-- Menu Lateral -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>📋 Contratos</h2>
                <p>Sistema de Gestão</p>
            </div>
            
            <ul class="sidebar-menu">
                <li><a href="/dashboard" class="active"><i class="fas fa-home"></i> <span>Dashboard</span></a></li>
                <li><a href="/contratos"><i class="fas fa-file-contract"></i> <span>Contratos</span></a></li>
                <li><a href="/contratos/novo"><i class="fas fa-plus-circle"></i> <span>Novo Contrato</span></a></li>
                <li><a href="/notificacoes"><i class="fas fa-bell"></i> <span>Notificações</span></a></li>
                <li><a href="/relatorios"><i class="fas fa-chart-bar"></i> <span>Relatórios</span></a></li>
                <?php if ($_SESSION['usuario_tipo'] === 'master' || $_SESSION['usuario_tipo'] === 'administrador'): ?>
                <li><a href="/usuarios"><i class="fas fa-users"></i> <span>Usuários</span></a></li>
                <li><a href="/orgaos"><i class="fas fa-sitemap"></i> <span>Órgãos</span></a></li>
                <li><a href="/configuracoes"><i class="fas fa-cog"></i> <span>Configurações</span></a></li>
                <?php endif; ?>
                <li><a href="/login/logout"><i class="fas fa-sign-out-alt"></i> <span>Sair</span></a></li>
            </ul>
        </aside>

        <!-- Conteúdo Principal -->
        <main class="main-content">
            <!-- Header -->
            <header class="header">
                <h1>Dashboard</h1>
                <div class="user-info">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['usuario_nome'], 0, 2)); ?>
                    </div>
                    <div>
                        <strong><?php echo htmlspecialchars($_SESSION['usuario_nome']); ?></strong>
                        <div class="user-role"><?php echo ucfirst($_SESSION['usuario_tipo']); ?></div>
                    </div>
                </div>
            </header>

            <!-- Cards Resumo -->
            <section class="dashboard-cards">
                <div class="card">
                    <div class="card-header">
                        <div>
                            <div class="card-value"><?php echo $dados['total_contratos']; ?></div>
                            <div class="card-label">Total de Contratos</div>
                        </div>
                        <div class="card-icon blue">
                            <i class="fas fa-file-contract"></i>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <div>
                            <div class="card-value"><?php echo $dados['contratos_ativos']; ?></div>
                            <div class="card-label">Contratos Ativos</div>
                        </div>
                        <div class="card-icon green">
                            <i class="fas fa-check-circle"></i>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <div>
                            <div class="card-value"><?php echo $dados['contratos_prox_vencimento']; ?></div>
                            <div class="card-label">Próximos do Vencimento</div>
                        </div>
                        <div class="card-icon orange">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <div>
                            <div class="card-value">R$ <?php echo number_format($dados['valor_total_utilizado'], 2, ',', '.'); ?></div>
                            <div class="card-label">Valor Total Utilizado</div>
                        </div>
                        <div class="card-icon red">
                            <i class="fas fa-money-bill-wave"></i>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Notificações -->
            <section class="table-container">
                <h2 style="padding: 20px; margin: 0;">Notificações Recentes</h2>
                <?php if (empty($dados['notificacoes'])): ?>
                    <div style="padding: 20px; text-align: center; color: var(--cinza);">
                        Nenhuma notificação pendente.
                    </div>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Tipo</th>
                                <th>Mensagem</th>
                                <th>Data</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($dados['notificacoes'] as $notificacao): ?>
                            <tr>
                                <td>
                                    <span class="badge badge-<?php echo $notificacao['tipo'] === 'vencimento' ? 'warning' : 'info'; ?>">
                                        <?php echo ucfirst($notificacao['tipo']); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($notificacao['mensagem']); ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($notificacao['data_criacao'])); ?></td>
                                <td>
                                    <button class="btn btn-sm btn-primary" onclick="marcarComoLida(<?php echo $notificacao['id']; ?>)">
                                        <i class="fas fa-check"></i> Marcar como lida
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </section>
        </main>
    </div>

    <script src="/assets/js/main.js"></script>
</body>
</html>