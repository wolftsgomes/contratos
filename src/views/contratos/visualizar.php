<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contrato #<?php echo $contrato['numero']; ?> - Sistema de Contratos</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .contrato-header {
            background: linear-gradient(135deg, var(--azul-principal) 0%, var(--azul-secundario) 100%);
            color: white;
            padding: 30px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .contrato-info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .info-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .info-card h3 {
            margin-top: 0;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--azul-principal);
            color: var(--azul-principal);
        }
        
        .info-item {
            margin-bottom: 10px;
            display: flex;
        }
        
        .info-label {
            font-weight: 600;
            min-width: 150px;
            color: var(--cinza-escuro);
        }
        
        .info-value {
            flex: 1;
        }
        
        .progress-bar-container {
            background: var(--cinza-claro);
            height: 10px;
            border-radius: 5px;
            margin-top: 5px;
            overflow: hidden;
        }
        
        .progress-bar {
            height: 100%;
            background: var(--verde);
            transition: width 0.3s;
        }
        
        .tabs {
            display: flex;
            border-bottom: 1px solid var(--cinza-claro);
            margin-bottom: 20px;
        }
        
        .tab {
            padding: 10px 20px;
            cursor: pointer;
            border-bottom: 3px solid transparent;
        }
        
        .tab.active {
            border-bottom-color: var(--azul-principal);
            font-weight: 600;
            color: var(--azul-principal);
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        .badge-status {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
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
                <div>
                    <h1>Contrato: <?php echo htmlspecialchars($contrato['numero']); ?></h1>
                    <p><?php echo htmlspecialchars($contrato['objeto']); ?></p>
                </div>
                <div>
                    <a href="/contratos" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Voltar
                    </a>
                    <a href="/relatorios/contrato/<?php echo $contrato['id']; ?>" class="btn btn-primary">
                        <i class="fas fa-print"></i> Imprimir
                    </a>
                </div>
            </header>

            <!-- Cabeçalho do Contrato -->
            <div class="contrato-header">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <h2 style="margin: 0 0 10px 0;"><?php echo htmlspecialchars($contrato['fornecedor_nome']); ?></h2>
                        <p style="margin: 0; opacity: 0.9;">CNPJ: <?php echo $contrato['fornecedor_cnpj'] ?? 'Não informado'; ?></p>
                    </div>
                    <div style="text-align: right;">
                        <?php 
                        $percentual = $contrato['valor_total'] > 0 ? ($contrato['valor_utilizado'] / $contrato['valor_total']) * 100 : 0;
                        $percentual = round($percentual, 2);
                        ?>
                        <div style="font-size: 24px; font-weight: bold;">
                            <?php echo $percentual; ?>% utilizado
                        </div>
                        <div style="font-size: 14px; opacity: 0.9;">
                            R$ <?php echo number_format($contrato['valor_utilizado'], 2, ',', '.'); ?> 
                            de R$ <?php echo number_format($contrato['valor_total'], 2, ',', '.'); ?>
                        </div>
                    </div>
                </div>
                
                <div class="progress-bar-container" style="margin-top: 20px;">
                    <div class="progress-bar" style="width: <?php echo min($percentual, 100); ?>%;"></div>
                </div>
            </div>

            <!-- Informações do Contrato -->
            <div class="contrato-info-grid">
                <div class="info-card">
                    <h3>Informações Básicas</h3>
                    <div class="info-item">
                        <span class="info-label">Tipo:</span>
                        <span class="info-value"><?php echo ucfirst($contrato['tipo']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Data Assinatura:</span>
                        <span class="info-value"><?php echo date('d/m/Y', strtotime($contrato['data_assinatura'])); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Data Término:</span>
                        <span class="info-value"><?php echo date('d/m/Y', strtotime($contrato['data_termino'])); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Dias Restantes:</span>
                        <span class="info-value">
                            <?php echo $contrato['dias_restantes']; ?> dias
                            <?php if ($contrato['dias_restantes'] <= 0): ?>
                            <span class="badge badge-danger" style="margin-left: 10px;">VENCIDO</span>
                            <?php elseif ($contrato['dias_restantes'] <= 30): ?>
                            <span class="badge badge-warning" style="margin-left: 10px;">PRÓXIMO</span>
                            <?php endif; ?>
                        </span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Status:</span>
                        <span class="info-value">
                            <span class="badge badge-<?php 
                                echo $contrato['status'] === 'ativo' ? 'success' : 
                                    ($contrato['status'] === 'suspenso' ? 'warning' : 
                                    ($contrato['status'] === 'encerrado' ? 'secondary' : 'danger')); 
                            ?>">
                                <?php echo ucfirst($contrato['status']); ?>
                            </span>
                        </span>
                    </div>
                </div>
                
                <div class="info-card">
                    <h3>Responsáveis</h3>
                    <div class="info-item">
                        <span class="info-label">Responsável:</span>
                        <span class="info-value"><?php echo htmlspecialchars($contrato['responsavel_nome']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Email:</span>
                        <span class="info-value"><?php echo htmlspecialchars($contrato['responsavel_email']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Órgão/Setor:</span>
                        <span class="info-value"><?php echo htmlspecialchars($contrato['orgao_nome']); ?> (<?php echo $contrato['orgao_sigla']; ?>)</span>
                    </div>
                </div>
                
                <div class="info-card">
                    <h3>Valores</h3>
                    <div class="info-item">
                        <span class="info-label">Valor Total:</span>
                        <span class="info-value valor-monetario">R$ <?php echo number_format($contrato['valor_total'], 2, ',', '.'); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Valor Utilizado:</span>
                        <span class="info-value valor-monetario">R$ <?php echo number_format($contrato['valor_utilizado'], 2, ',', '.'); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Saldo Disponível:</span>
                        <span class="info-value valor-monetario">R$ <?php echo number_format($contrato['valor_total'] - $contrato['valor_utilizado'], 2, ',', '.'); ?></span>
                    </div>
                </div>
            </div>

            <!-- Tabs -->
            <div class="tabs">
                <div class="tab active" onclick="abrirTab(event, 'itens')">Itens do Contrato</div>
                <div class="tab" onclick="abrirTab(event, 'historico')">Histórico de Utilização</div>
                <div class="tab" onclick="abrirTab(event, 'formalizacoes')">Formalizações</div>
                <?php if ($_SESSION['usuario_tipo'] !== 'gestor'): ?>
                <div class="tab" onclick="abrirTab(event, 'acoes')">Ações</div>
                <?php endif; ?>
            </div>

            <!-- Tab: Itens do Contrato -->
            <div id="itens" class="tab-content active">
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Quantidade</th>
                                <th>Unidade</th>
                                <th>Valor Unitário</th>
                                <th>Valor Total</th>
                                <th>Saldo Disponível</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($itens)): ?>
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 20px;">
                                    Nenhum item cadastrado para este contrato.
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($itens as $item): 
                                $percentualItem = $item['valor_total'] > 0 ? 
                                    (($item['valor_total'] - $item['saldo_disponivel']) / $item['valor_total']) * 100 : 0;
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['descricao']); ?></td>
                                <td><?php echo number_format($item['quantidade'], 2, ',', '.'); ?></td>
                                <td><?php echo $item['unidade_medida']; ?></td>
                                <td class="valor-monetario">R$ <?php echo number_format($item['valor_unitario'], 2, ',', '.'); ?></td>
                                <td class="valor-monetario">R$ <?php echo number_format($item['valor_total'], 2, ',', '.'); ?></td>
                                <td class="valor-monetario">R$ <?php echo number_format($item['saldo_disponivel'], 2, ',', '.'); ?></td>
                                <td>
                                    <div class="progress-bar-container" style="width: 100px; margin: 0 auto;">
                                        <div class="progress-bar" style="width: <?php echo $percentualItem; ?>%; 
                                            background: <?php echo $percentualItem > 90 ? 'var(--vermelho)' : 
                                                ($percentualItem > 70 ? 'var(--amarelo)' : 'var(--verde)'); ?>;">
                                        </div>
                                    </div>
                                    <small style="text-align: center; display: block;"><?php echo round($percentualItem); ?>%</small>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tab: Histórico de Utilização -->
            <div id="historico" class="tab-content">
                <div class="table-container">
                    <?php if (empty($historico)): ?>
                    <div style="padding: 20px; text-align: center;">
                        Nenhum registro de utilização encontrado.
                    </div>
                    <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Data</th>
                                <th>Item</th>
                                <th>Quantidade</th>
                                <th>Valor</th>
                                <th>Solicitante</th>
                                <th>Destino</th>
                                <th>Status</th>
                                <th>Registrado por</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($historico as $registro): ?>
                            <tr>
                                <td><?php echo date('d/m/Y', strtotime($registro['data_utilizacao'])); ?></td>
                                <td><?php echo htmlspecialchars($registro['item_descricao'] ?? 'Contrato'); ?></td>
                                <td><?php echo number_format($registro['quantidade_utilizada'], 2, ',', '.'); ?></td>
                                <td class="valor-monetario">R$ <?php echo number_format($registro['valor_utilizado'], 2, ',', '.'); ?></td>
                                <td><?php echo htmlspecialchars($registro['solicitante']); ?></td>
                                <td><?php echo htmlspecialchars($registro['destino']); ?></td>
                                <td>
                                    <span class="badge badge-<?php 
                                        echo $registro['status'] === 'liquidado' ? 'success' : 
                                            ($registro['status'] === 'entregue' ? 'info' : 
                                            ($registro['status'] === 'requisitado' ? 'warning' : 'danger')); 
                                    ?>">
                                        <?php echo ucfirst($registro['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($registro['usuario_nome']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Tab: Formalizações -->
            <div id="formalizacoes" class="tab-content">
                <div class="table-container">
                    <?php if (empty($formalizacoes)): ?>
                    <div style="padding: 20px; text-align: center;">
                        Nenhuma formalização registrada.
                    </div>
                    <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Data</th>
                                <th>Tipo</th>
                                <th>Descrição</th>
                                <th>Alterações</th>
                                <th>Registrado por</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($formalizacoes as $formalizacao): ?>
                            <tr>
                                <td><?php echo date('d/m/Y H:i', strtotime($formalizacao['data_registro'])); ?></td>
                                <td>
                                    <span class="badge badge-info">
                                        <?php echo ucfirst($formalizacao['tipo_acao']); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($formalizacao['descricao']); ?></td>
                                <td>
                                    <?php if ($formalizacao['valor_anterior']): ?>
                                    Valor: R$ <?php echo number_format($formalizacao['valor_anterior'], 2, ',', '.'); ?> 
                                    → R$ <?php echo number_format($formalizacao['valor_novo'], 2, ',', '.'); ?><br>
                                    <?php endif; ?>
                                    
                                    <?php if ($formalizacao['data_termino_anterior']): ?>
                                    Término: <?php echo date('d/m/Y', strtotime($formalizacao['data_termino_anterior'])); ?> 
                                    → <?php echo date('d/m/Y', strtotime($formalizacao['data_termino_novo'])); ?>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($formalizacao['usuario_nome']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Tab: Ações -->
            <?php if ($_SESSION['usuario_tipo'] !== 'gestor'): ?>
            <div id="acoes" class="tab-content">
                <div class="card" style="margin-bottom: 20px;">
                    <div class="card-header">
                        <h3 style="margin: 0;">Registrar Utilização</h3>
                    </div>
                    <div class="card-body">
                        <form id="formUtilizacao" method="POST" action="/api/contratos/<?php echo $contrato['id']; ?>/utilizar">
                            <div class="form-row" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                                <div class="form-group">
                                    <label class="form-label">Item</label>
                                    <select name="item_id" class="form-control" required>
                                        <option value="">Selecione um item</option>
                                        <option value="0">Contrato (geral)</option>
                                        <?php foreach ($itens as $item): ?>
                                        <option value="<?php echo $item['id']; ?>">
                                            <?php echo htmlspecialchars($item['descricao']); ?>
                                            (Saldo: R$ <?php echo number_format($item['saldo_disponivel'], 2, ',', '.'); ?>)
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Data</label>
                                    <input type="date" name="data_utilizacao" class="form-control" 
                                           value="<?php echo date('Y-m-d'); ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Quantidade</label>
                                    <input type="number" name="quantidade" class="form-control" step="0.01" 
                                           placeholder="0.00" required>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Valor</label>
                                    <input type="text" name="valor_utilizado" class="form-control" 
                                           placeholder="0,00" required>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Solicitante</label>
                                    <input type="text" name="solicitante" class="form-control" required>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Destino</label>
                                    <input type="text" name="destino" class="form-control" required>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Status</label>
                                    <select name="status" class="form-control" required>
                                        <option value="requisitado">Requisitado</option>
                                        <option value="entregue">Entregue</option>
                                        <option value="liquidado">Liquidado</option>
                                    </select>
                                </div>
                                
                                <div class="form-group" style="grid-column: span 2;">
                                    <label class="form-label">Observações</label>
                                    <textarea name="observacoes" class="form-control" rows="3"></textarea>
                                </div>
                            </div>
                            
                            <div style="margin-top: 20px;">
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-save"></i> Registrar Utilização
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h3 style="margin: 0;">Ações do Contrato</h3>
                    </div>
                    <div class="card-body">
                        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                            <a href="/contratos/editar/<?php echo $contrato['id']; ?>" class="btn btn-warning">
                                <i class="fas fa-edit"></i> Editar Contrato
                            </a>
                            
                            <button class="btn btn-info" onclick="abrirModalAditivo()">
                                <i class="fas fa-file-contract"></i> Registrar Aditivo
                            </button>
                            
                            <button class="btn btn-secondary" onclick="abrirModalProrrogacao()">
                                <i class="fas fa-calendar-plus"></i> Registrar Prorrogação
                            </button>
                            
                            <?php if ($contrato['status'] === 'ativo'): ?>
                            <button class="btn btn-danger" onclick="alterarStatus('suspenso')">
                                <i class="fas fa-pause"></i> Suspender
                            </button>
                            <button class="btn btn-danger" onclick="alterarStatus('cancelado')">
                                <i class="fas fa-times"></i> Cancelar
                            </button>
                            <?php elseif ($contrato['status'] === 'suspenso'): ?>
                            <button class="btn btn-success" onclick="alterarStatus('ativo')">
                                <i class="fas fa-play"></i> Reativar
                            </button>
                            <?php endif; ?>
                            
                            <button class="btn btn-primary" onclick="exportarPDF()">
                                <i class="fas fa-file-pdf"></i> Exportar PDF
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </main>
    </div>

    <script src="/assets/js/main.js"></script>
    <script>
    function abrirTab(evt, tabName) {
        // Esconde todos os conteúdos das tabs
        const tabContents = document.querySelectorAll('.tab-content');
        tabContents.forEach(content => {
            content.classList.remove('active');
        });
        
        // Remove a classe active de todas as tabs
        const tabs = document.querySelectorAll('.tab');
        tabs.forEach(tab => {
            tab.classList.remove('active');
        });
        
        // Mostra a tab atual e adiciona a classe active
        document.getElementById(tabName).classList.add('active');
        evt.currentTarget.classList.add('active');
    }
    
    function alterarStatus(novoStatus) {
        if (confirm(`Tem certeza que deseja alterar o status do contrato para "${novoStatus}"?`)) {
            fetch('/api/contratos/<?php echo $contrato['id']; ?>/status', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ status: novoStatus })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Status atualizado com sucesso!');
                    location.reload();
                } else {
                    alert('Erro ao atualizar status: ' + data.message);
                }
            })
            .catch(error => {
                alert('Erro na requisição: ' + error);
            });
        }
    }
    
    function abrirModalAditivo() {
        // Aqui você pode implementar um modal para aditivo
        alert('Funcionalidade de aditivo será implementada na próxima parte.');
    }
    
    function abrirModalProrrogacao() {
        // Aqui você pode implementar um modal para prorrogação
        alert('Funcionalidade de prorrogação será implementada na próxima parte.');
    }
    
    function exportarPDF() {
        window.open('/relatorios/contrato/<?php echo $contrato['id']; ?>?format=pdf', '_blank');
    }
    
    // Formatar valores monetários no formulário
    document.querySelector('input[name="valor_utilizado"]').addEventListener('input', function(e) {
        let value = e.target.value.replace(/\D/g, '');
        value = (parseInt(value) / 100).toFixed(2);
        e.target.value = value.replace('.', ',');
    });
    
    // Submit do formulário de utilização
    document.getElementById('formUtilizacao').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const data = Object.fromEntries(formData);
        
        // Converter valor para formato decimal
        data.valor_utilizado = data.valor_utilizado.replace(',', '.');
        
        fetch(this.action, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(data)
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                alert('Utilização registrada com sucesso!');
                location.reload();
            } else {
                alert('Erro: ' + result.message);
            }
        })
        .catch(error => {
            alert('Erro na requisição: ' + error);
        });
    });
    </script>
</body>
</html>