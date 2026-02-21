<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar Utilização - Sistema de Contratos</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .saldo-info {
            background: var(--branco);
            border: 1px solid var(--cinza-claro);
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
        }
        
        .saldo-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid var(--cinza-claro);
        }
        
        .saldo-item:last-child {
            border-bottom: none;
        }
        
        .saldo-disponivel {
            font-weight: bold;
            color: var(--verde);
        }
        
        .saldo-indisponivel {
            font-weight: bold;
            color: var(--vermelho);
        }
        
        .valor-maximo {
            font-size: 12px;
            color: var(--cinza);
        }
        
        .status-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .status-requisitado { background: #fff3cd; color: #856404; }
        .status-entregue { background: #d1ecf1; color: #0c5460; }
        .status-liquidado { background: #d4edda; color: #155724; }
        .status-cancelado { background: #f8d7da; color: #721c24; }
        
        .info-contrato {
            background: linear-gradient(135deg, var(--azul-principal) 0%, var(--azul-secundario) 100%);
            color: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .info-contrato h2 {
            margin: 0 0 10px 0;
        }
        
        .info-contrato p {
            margin: 0;
            opacity: 0.9;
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
                <h1>Registrar Utilização</h1>
                <div>
                    <a href="/contratos/visualizar/<?php echo $contrato['id']; ?>" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Voltar ao Contrato
                    </a>
                </div>
            </header>

            <!-- Informações do Contrato -->
            <div class="info-contrato">
                <h2><?php echo htmlspecialchars($contrato['numero']); ?></h2>
                <p><?php echo htmlspecialchars($contrato['objeto']); ?></p>
                <p><strong>Fornecedor:</strong> <?php echo htmlspecialchars($contrato['fornecedor_nome']); ?></p>
                <p>
                    <strong>Saldo Disponível:</strong> 
                    R$ <?php echo number_format($contrato['valor_total'] - $contrato['valor_utilizado'], 2, ',', '.'); ?>
                </p>
            </div>

            <!-- Saldos dos Itens -->
            <div class="saldo-info">
                <h3 style="margin-top: 0; margin-bottom: 15px;">Saldos Disponíveis</h3>
                
                <div class="saldo-item">
                    <div>
                        <strong>Contrato (geral)</strong>
                        <div class="valor-maximo">
                            Valor máximo: R$ <?php echo number_format($contrato['valor_total'] - $contrato['valor_utilizado'], 2, ',', '.'); ?>
                        </div>
                    </div>
                    <div class="saldo-disponivel">
                        R$ <?php echo number_format($contrato['valor_total'] - $contrato['valor_utilizado'], 2, ',', '.'); ?>
                    </div>
                </div>
                
                <?php foreach ($itens as $item): 
                    $percentual = $item['valor_total'] > 0 ? 
                        (($item['valor_total'] - $item['saldo_disponivel']) / $item['valor_total']) * 100 : 0;
                ?>
                <div class="saldo-item">
                    <div>
                        <strong><?php echo htmlspecialchars($item['descricao']); ?></strong>
                        <div class="valor-maximo">
                            Total: R$ <?php echo number_format($item['valor_total'], 2, ',', '.'); ?> | 
                            Utilizado: <?php echo number_format($percentual, 1); ?>%
                        </div>
                    </div>
                    <div class="<?php echo $item['saldo_disponivel'] > 0 ? 'saldo-disponivel' : 'saldo-indisponivel'; ?>">
                        R$ <?php echo number_format($item['saldo_disponivel'], 2, ',', '.'); ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Formulário de Utilização -->
            <div class="form-section">
                <h3>Registrar Nova Utilização</h3>
                
                <form method="POST" action="/utilizacao/registrar/<?php echo $contrato['id']; ?>">
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label requerido">Item Utilizado</label>
                            <select name="item_id" id="item_id" class="form-control" required 
                                    onchange="atualizarSaldoMaximo()">
                                <option value="0">Contrato (geral)</option>
                                <?php foreach ($itens as $item): ?>
                                <option value="<?php echo $item['id']; ?>" data-saldo="<?php echo $item['saldo_disponivel']; ?>">
                                    <?php echo htmlspecialchars($item['descricao']); ?>
                                    (Saldo: R$ <?php echo number_format($item['saldo_disponivel'], 2, ',', '.'); ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label requerido">Data da Utilização</label>
                            <input type="date" name="data_utilizacao" class="form-control" required 
                                   value="<?php echo date('Y-m-d'); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label requerido">Quantidade</label>
                            <input type="number" name="quantidade" id="quantidade" class="form-control" 
                                   step="0.01" placeholder="0.00" required 
                                   onchange="calcularValorTotal()" oninput="calcularValorTotal()">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label requerido">Valor Unitário</label>
                            <input type="text" name="valor_unitario" id="valor_unitario" class="form-control" 
                                   placeholder="0,00" onchange="calcularValorTotal()" 
                                   oninput="formatarValor(this)">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label requerido">Valor Total</label>
                            <input type="text" name="valor_utilizado" id="valor_utilizado" class="form-control" 
                                   placeholder="0,00" required readonly>
                            <small id="saldo-maximo" class="valor-maximo" style="display: none;"></small>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label requerido">Solicitante</label>
                            <input type="text" name="solicitante" class="form-control" required 
                                   placeholder="Nome do solicitante">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label requerido">Destino/Setor</label>
                            <input type="text" name="destino" class="form-control" required 
                                   placeholder="Setor destino da utilização">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label requerido">Status</label>
                            <select name="status" class="form-control" required>
                                <option value="requisitado">Requisitado</option>
                                <option value="entregue">Entregue</option>
                                <option value="liquidado">Liquidado</option>
                            </select>
                        </div>
                        
                        <div class="form-group full-width">
                            <label class="form-label">Observações</label>
                            <textarea name="observacoes" class="form-control" rows="3" 
                                      placeholder="Detalhes adicionais sobre a utilização..."></textarea>
                        </div>
                    </div>
                    
                    <div style="margin-top: 30px; display: flex; justify-content: flex-end; gap: 10px;">
                        <a href="/contratos/visualizar/<?php echo $contrato['id']; ?>" class="btn btn-secondary">
                            Cancelar
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Registrar Utilização
                        </button>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <script src="/assets/js/main.js"></script>
    <script>
    // Formatar valores monetários
    function formatarValor(input) {
        let value = input.value.replace(/\D/g, '');
        value = (parseInt(value) / 100).toFixed(2);
        input.value = value.replace('.', ',');
        calcularValorTotal();
    }
    
    // Calcular valor total
    function calcularValorTotal() {
        const quantidade = parseFloat(document.getElementById('quantidade').value.replace(',', '.')) || 0;
        const valorUnitario = parseFloat(document.getElementById('valor_unitario').value.replace(/[^\d,]/g, '').replace(',', '.')) || 0;
        const valorTotal = quantidade * valorUnitario;
        
        const valorTotalInput = document.getElementById('valor_utilizado');
        valorTotalInput.value = valorTotal.toLocaleString('pt-BR', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
        
        // Verificar se excede o saldo máximo
        const itemSelect = document.getElementById('item_id');
        const saldoMaximo = parseFloat(itemSelect.selectedOptions[0].getAttribute('data-saldo') || '0');
        
        if (valorTotal > saldoMaximo && itemSelect.value !== '0') {
            valorTotalInput.style.borderColor = 'var(--vermelho)';
            document.getElementById('saldo-maximo').style.color = 'var(--vermelho)';
            document.getElementById('saldo-maximo').textContent = `Saldo máximo: R$ ${saldoMaximo.toLocaleString('pt-BR', {minimumFractionDigits: 2})}`;
        } else {
            valorTotalInput.style.borderColor = '';
            document.getElementById('saldo-maximo').style.color = 'var(--cinza)';
        }
    }
    
    // Atualizar saldo máximo quando mudar o item
    function atualizarSaldoMaximo() {
        const itemSelect = document.getElementById('item_id');
        const selectedOption = itemSelect.selectedOptions[0];
        const saldoMaximo = parseFloat(selectedOption.getAttribute('data-saldo') || '0');
        
        const saldoMaximoElement = document.getElementById('saldo-maximo');
        
        if (itemSelect.value === '0') {
            // Usar saldo geral do contrato
            saldoMaximoElement.textContent = 'Usando saldo geral do contrato';
            saldoMaximoElement.style.display = 'block';
        } else if (saldoMaximo > 0) {
            saldoMaximoElement.textContent = `Saldo máximo para este item: R$ ${saldoMaximo.toLocaleString('pt-BR', {minimumFractionDigits: 2})}`;
            saldoMaximoElement.style.display = 'block';
        } else {
            saldoMaximoElement.textContent = 'Saldo esgotado para este item';
            saldoMaximoElement.style.display = 'block';
        }
        
        calcularValorTotal();
    }
    
    // Auto-calcular valor unitário baseado em histórico
    document.getElementById('item_id').addEventListener('change', function() {
        const itemId = this.value;
        
        if (itemId && itemId !== '0') {
            // Buscar valor unitário médio do item
            fetch(`/api/itens/${itemId}/valor-medio`)
                .then(response => response.json())
                .then(data => {
                    if (data.valor_medio) {
                        const valorUnitarioInput = document.getElementById('valor_unitario');
                        valorUnitarioInput.value = data.valor_medio.toLocaleString('pt-BR', {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2
                        });
                        calcularValorTotal();
                    }
                });
        }
    });
    
    // Inicializar
    window.onload = function() {
        atualizarSaldoMaximo();
    };
    </script>
</body>
</html>