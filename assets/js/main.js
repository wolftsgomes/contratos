// Funções gerais do sistema
document.addEventListener('DOMContentLoaded', function() {
    // Inicializar tooltips
    const tooltips = document.querySelectorAll('[data-toggle="tooltip"]');
    tooltips.forEach(el => {
        new bootstrap.Tooltip(el);
    });
    
    // Formatar valores monetários
    formatarValores();
    
    // Atualizar notificações em tempo real
    if (window.location.pathname.includes('dashboard')) {
        setInterval(atualizarNotificacoes, 60000); // Atualiza a cada 1 minuto
    }
});

// Função para marcar notificação como lida
function marcarComoLida(notificacaoId) {
    fetch('/api/notificacoes/marcar-lida', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ id: notificacaoId })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Remover a linha da tabela
            const linha = document.querySelector(`tr[data-notificacao-id="${notificacaoId}"]`);
            if (linha) {
                linha.remove();
            }
            
            // Atualizar contador no menu
            atualizarContadorNotificacoes();
        }
    });
}

// Atualizar contador de notificações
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

// Atualizar notificações
function atualizarNotificacoes() {
    fetch('/api/notificacoes/atualizar')
    .then(response => response.json())
    .then(data => {
        // Aqui você pode implementar a lógica para atualizar a lista de notificações
        // sem recarregar a página completa
    });
}

// Formatar valores monetários
function formatarValores() {
    document.querySelectorAll('.valor-monetario').forEach(el => {
        const valor = parseFloat(el.textContent.replace(/[^\d.-]/g, ''));
        if (!isNaN(valor)) {
            el.textContent = new Intl.NumberFormat('pt-BR', {
                style: 'currency',
                currency: 'BRL'
            }).format(valor);
        }
    });
}

// Confirmar ações importantes
function confirmarAcao(mensagem, url) {
    if (confirm(mensagem)) {
        window.location.href = url;
    }
}

// Alternar visibilidade de senha
function togglePassword(inputId) {
    const input = document.getElementById(inputId);
    const icon = document.querySelector(`[data-toggle="${inputId}"] i`);
    
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

// Inicializar gráficos do dashboard
function initDashboardCharts() {
    // Verificar se Chart.js está disponível
    if (typeof Chart === 'undefined') return;
    
    // Gráfico de Pizza - Status dos Contratos
    const ctxPizza = document.getElementById('chartStatusContratos');
    if (ctxPizza) {
        new Chart(ctxPizza, {
            type: 'doughnut',
            data: {
                labels: ['Ativos', 'Suspensos', 'Encerrados', 'Cancelados'],
                datasets: [{
                    data: window.chartData.statusContratos,
                    backgroundColor: [
                        '#2ECC71', // Verde
                        '#F1C40F', // Amarelo
                        '#E74C3C', // Vermelho
                        '#95A5A6'  // Cinza
                    ]
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
    }
    
    // Gráfico de Barras - Top 5 Contratos Mais Utilizados
    const ctxBarras = document.getElementById('chartTopContratos');
    if (ctxBarras) {
        new Chart(ctxBarras, {
            type: 'bar',
            data: {
                labels: window.chartData.topContratos.labels,
                datasets: [{
                    label: 'Valor Utilizado',
                    data: window.chartData.topContratos.valores,
                    backgroundColor: '#3498DB'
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
                                return 'Valor: R$ ' + context.parsed.y.toLocaleString('pt-BR');
                            }
                        }
                    }
                }
            }
        });
    }
}