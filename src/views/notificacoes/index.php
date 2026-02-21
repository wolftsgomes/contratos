<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notificações - Sistema de Contratos</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .notification-card {
            background: white;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 15px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            border-left: 4px solid transparent;
            transition: all 0.3s;
        }
        
        .notification-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(0,0,0,0.15);
        }
        
        .notification-card.nao-lida {
            border-left-color: var(--azul-principal);
            background: #f8f9fa;
        }
        
        .notification-card.vencimento {
            border-left-color: var(--amarelo);
        }
        
        .notification-card.alerta {
            border-left-color: var(--vermelho);
        }
        
        .notification-card.sistema {
            border-left-color: var(--verde);
        }
        
        .notification-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 10px;
        }
        
        .notification-title {
            font-weight: 600;
            font-size: 16px;
            color: var(--azul-principal);
        }
        
        .notification-time {
            font-size: 12px;
            color: var(--cinza);
        }
        
        .notification-body {
            margin-bottom: 15px;
            color: var(--azul-secundario);
        }
        
        .notification-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
        }
        
        .notification-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            margin-left: 10px;
        }
        
        .badge-vencimento { background: #fff3cd; color: #856404; }
        .badge-alerta { background: #f8d7da; color: #721c24; }
        .badge-sistema { background: #d1ecf1; color: #0c5460; }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: var(--cinza);
        }
        
        .empty-state i {
            font-size: 48px;
            margin-bottom: 20px;
            color: var(--cinza-claro);
        }
        
        .notification-filters {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .filter-btn {
            padding: 8px 16px;
            border: 1px solid var(--cinza-claro);
            background: white;
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .filter-btn.active {
            background: var(--azul-principal);
            color: white;
            border-color: var(--azul-principal);
        }
        
        .filter-btn:hover:not(.active) {
            border-color: var(--azul-principal);
        }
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
                <h1>Notificações</h1>
                <div>
                    <?php if (!empty($notificacoes)): ?>
                    <button class="btn btn-primary" onclick="marcarTodasComoLidas()">
                        <i class="fas fa-check-double"></i> Marcar todas como lidas
                    </button>
                    <?php endif; ?>
                </div>
            </header>

            <!-- Filtros -->
            <div class="notification-filters">
                <button class="filter-btn active" onclick="filtrarNotificacoes('todas')">
                    Todas (<?php echo $total; ?>)
                </button>
                <button class="filter-btn" onclick="filtrarNotificacoes('nao-lidas')">
                    Não lidas
                </button>
                <button class="filter-btn" onclick="filtrarNotificacoes('vencimento')">
                    <span class="badge badge-vencimento">Vencimento</span>
                </button>
                <button class="filter-btn" onclick="filtrarNotificacoes('alerta')">
                    <span class="badge badge-alerta">Alerta</span>
                </button>
                <button class="filter-btn" onclick="filtrarNotificacoes('sistema')">
                    <span class="badge badge-sistema">Sistema</span>
                </button>
            </div>

            <!-- Lista de Notificações -->
            <?php if (empty($notificacoes)): ?>
            <div class="empty-state">
                <i class="fas fa-bell-slash"></i>
                <h3>Nenhuma notificação</h3>
                <p>Você não tem notificações no momento.</p>
            </div>
            <?php else: ?>
            <div id="notifications-list">
                <?php foreach ($notificacoes as $notificacao): 
                    $tipoClass = $notificacao['tipo'];
                    $lidaClass = $notificacao['lida'] ? '' : 'nao-lida';
                ?>
                <div class="notification-card <?php echo $lidaClass; ?> <?php echo $tipoClass; ?>" 
                     data-id="<?php echo $notificacao['id']; ?>"
                     data-tipo="<?php echo $notificacao['tipo']; ?>"
                     data-lida="<?php echo $notificacao['lida']; ?>">
                    
                    <div class="notification-header">
                        <div>
                            <span class="notification-title">
                                <?php echo htmlspecialchars($notificacao['titulo']); ?>
                                <span class="notification-badge badge-<?php echo $notificacao['tipo']; ?>">
                                    <?php echo ucfirst($notificacao['tipo']); ?>
                                </span>
                            </span>
                            <?php if (!empty($notificacao['contrato_numero'])): ?>
                            <div style="font-size: 14px; margin-top: 5px; color: var(--cinza-escuro);">
                                <i class="fas fa-file-contract"></i>
                                Contrato: <?php echo htmlspecialchars($notificacao['contrato_numero']); ?>
                            </div>
                            <?php endif; ?>
                        </div>
                        <div class="notification-time">
                            <?php echo $this->formatarTempo($notificacao['data_criacao']); ?>
                        </div>
                    </div>
                    
                    <div class="notification-body">
                        <?php echo htmlspecialchars($notificacao['mensagem']); ?>
                    </div>
                    
                    <div class="notification-actions">
                        <?php if (!$notificacao['lida']): ?>
                        <button class="btn btn-sm btn-primary" onclick="marcarComoLida(<?php echo $notificacao['id']; ?>)">
                            <i class="fas fa-check"></i> Marcar como lida
                        </button>
                        <?php endif; ?>
                        
                        <?php if (!empty($notificacao['link'])): ?>
                        <a href="<?php echo $notificacao['link']; ?>" class="btn btn-sm btn-secondary">
                            <i class="fas fa-external-link-alt"></i> Ver detalhes
                        </a>
                        <?php endif; ?>
                        
                        <button class="btn btn-sm btn-danger" onclick="excluirNotificacao(<?php echo $notificacao['id']; ?>)">
                            <i class="fas fa-trash"></i> Excluir
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Paginação -->
            <?php if ($totalPaginas > 1): ?>
            <div style="margin-top: 30px; display: flex; justify-content: center; gap: 10px;">
                <?php if ($pagina > 1): ?>
                <a href="?pagina=<?php echo $pagina - 1; ?>" class="btn btn-sm btn-primary">
                    <i class="fas fa-chevron-left"></i> Anterior
                </a>
                <?php endif; ?>
                
                <div style="display: flex; gap: 5px;">
                    <?php 
                    $inicio = max(1, $pagina - 2);
                    $fim = min($totalPaginas, $pagina + 2);
                    
                    for ($i = $inicio; $i <= $fim; $i++): 
                    ?>
                    <a href="?pagina=<?php echo $i; ?>" 
                       class="btn btn-sm <?php echo $i == $pagina ? 'btn-primary' : 'btn-secondary'; ?>">
                        <?php echo $i; ?>
                    </a>
                    <?php endfor; ?>
                </div>
                
                <?php if ($pagina < $totalPaginas): ?>
                <a href="?pagina=<?php echo $pagina + 1; ?>" class="btn btn-sm btn-primary">
                    Próxima <i class="fas fa-chevron-right"></i>
                </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            <?php endif; ?>
        </main>
    </div>

    <script src="/assets/js/main.js"></script>
    <script>
    // Formatar tempo relativo (há x minutos, há x horas, etc.)
    function formatarTempoRelativo(dataString) {
        const data = new Date(dataString);
        const agora = new Date();
        const diffMs = agora - data;
        const diffMinutos = Math.floor(diffMs / 60000);
        const diffHoras = Math.floor(diffMinutos / 60);
        const diffDias = Math.floor(diffHoras / 24);
        
        if (diffMinutos < 1) return 'Agora mesmo';
        if (diffMinutos < 60) return `Há ${diffMinutos} minuto${diffMinutos > 1 ? 's' : ''}`;
        if (diffHoras < 24) return `Há ${diffHoras} hora${diffHoras > 1 ? 's' : ''}`;
        if (diffDias < 7) return `Há ${diffDias} dia${diffDias > 1 ? 's' : ''}`;
        
        return data.toLocaleDateString('pt-BR');
    }
    
    // Aplicar formatação de tempo
    document.querySelectorAll('.notification-time').forEach(element => {
        const dataString = element.textContent.trim();
        element.textContent = formatarTempoRelativo(dataString);
    });
    
    // Filtrar notificações
    function filtrarNotificacoes(filtro) {
        const cards = document.querySelectorAll('.notification-card');
        const botoes = document.querySelectorAll('.filter-btn');
        
        // Ativar botão selecionado
        botoes.forEach(btn => btn.classList.remove('active'));
        event.target.classList.add('active');
        
        cards.forEach(card => {
            let mostrar = false;
            
            switch(filtro) {
                case 'todas':
                    mostrar = true;
                    break;
                case 'nao-lidas':
                    mostrar = card.getAttribute('data-lida') === '0';
                    break;
                case 'vencimento':
                    mostrar = card.getAttribute('data-tipo') === 'vencimento';
                    break;
                case 'alerta':
                    mostrar = card.getAttribute('data-tipo') === 'alerta';
                    break;
                case 'sistema':
                    mostrar = card.getAttribute('data-tipo') === 'sistema';
                    break;
            }
            
            card.style.display = mostrar ? 'block' : 'none';
        });
    }
    
    // Marcar como lida
    function marcarComoLida(id) {
        fetch('/api/notificacoes/marcar-lida/' + id, {
            method: 'POST'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const card = document.querySelector(`.notification-card[data-id="${id}"]`);
                card.classList.remove('nao-lida');
                card.querySelector('.btn-primary').remove();
                
                // Atualizar contador no menu
                atualizarContadorNotificacoes();
            }
        });
    }
    
    // Marcar todas como lidas
    function marcarTodasComoLidas() {
        if (confirm('Deseja marcar todas as notificações como lidas?')) {
            fetch('/api/notificacoes/marcar-todas-lidas', {
                method: 'POST'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                }
            });
        }
    }
    
    // Excluir notificação
    function excluirNotificacao(id) {
        if (confirm('Deseja excluir esta notificação?')) {
            fetch('/api/notificacoes/excluir/' + id, {
                method: 'DELETE'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const card = document.querySelector(`.notification-card[data-id="${id}"]`);
                    card.style.animation = 'fadeOut 0.3s forwards';
                    
                    setTimeout(() => {
                        card.remove();
                        // Atualizar contador
                        atualizarContadorNotificacoes();
                    }, 300);
                }
            });
        }
    }
    
    // Atualizar contador de notificações no menu
    function atualizarContadorNotificacoes() {
        fetch('/api/notificacoes/contador')
        .then(response => response.json())
        .then(data => {
            const badge = document.querySelector('.notification-badge');
            if (badge) {
                if (data.total > 0) {
                    badge.textContent = data.total;
                    badge.style.display = 'inline-block';
                } else {
                    badge.style.display = 'none';
                }
            }
        });
    }
    
    // Atualizar automaticamente a cada 30 segundos
    setInterval(() => {
        fetch('/api/notificacoes/novas')
        .then(response => response.json())
        .then(data => {
            if (data.novas > 0) {
                // Mostrar notificação de novas mensagens
                mostrarNotificacaoNovas(data.novas);
                atualizarContadorNotificacoes();
            }
        });
    }, 30000);
    
    // Mostrar notificação de novas mensagens
    function mostrarNotificacaoNovas(qtde) {
        const notificacao = document.createElement('div');
        notificacao.className = 'floating-notification';
        notificacao.innerHTML = `
            <i class="fas fa-bell"></i>
            <span>${qtde} nova${qtde > 1 ? 's' : ''} notificação${qtde > 1 ? 'ões' : ''}</span>
            <button onclick="this.parentElement.remove()">&times;</button>
        `;
        
        notificacao.style.cssText = `
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: var(--azul-principal);
            color: white;
            padding: 15px 20px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            display: flex;
            align-items: center;
            gap: 10px;
            z-index: 1000;
            animation: slideIn 0.3s;
        `;
        
        document.body.appendChild(notificacao);
        
        // Remover após 5 segundos
        setTimeout(() => {
            if (notificacao.parentElement) {
                notificacao.style.animation = 'slideOut 0.3s forwards';
                setTimeout(() => notificacao.remove(), 300);
            }
        }, 5000);
    }
    
    // Adicionar animações CSS
    const style = document.createElement('style');
    style.textContent = `
        @keyframes fadeOut {
            from { opacity: 1; transform: translateY(0); }
            to { opacity: 0; transform: translateY(-10px); }
        }
        
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        
        @keyframes slideOut {
            from { transform: translateX(0); opacity: 1; }
            to { transform: translateX(100%); opacity: 0; }
        }
        
        .floating-notification button {
            background: none;
            border: none;
            color: white;
            font-size: 20px;
            cursor: pointer;
            padding: 0;
            margin-left: 10px;
        }
    `;
    document.head.appendChild(style);
    </script>
</body>
</html>