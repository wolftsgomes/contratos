<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Novo Contrato - Sistema de Contratos</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        .form-section {
            background: white;
            border-radius: 8px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .form-section h3 {
            margin-top: 0;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--azul-principal);
            color: var(--azul-principal);
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }
        
        .form-group.full-width {
            grid-column: 1 / -1;
        }
        
        .items-container {
            margin-top: 20px;
        }
        
        .item-card {
            background: var(--branco);
            border: 1px solid var(--cinza-claro);
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            position: relative;
        }
        
        .item-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .item-number {
            background: var(--azul-principal);
            color: white;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }
        
        .remove-item {
            background: var(--vermelho);
            color: white;
            border: none;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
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
        
        .upload-area {
            border: 2px dashed var(--cinza-claro);
            border-radius: 8px;
            padding: 40px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .upload-area:hover {
            border-color: var(--azul-principal);
            background: var(--branco);
        }
        
        .upload-area i {
            font-size: 48px;
            color: var(--cinza);
            margin-bottom: 15px;
        }
        
        .file-list {
            margin-top: 20px;
        }
        
        .file-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px;
            background: var(--branco);
            border-radius: 4px;
            margin-bottom: 5px;
        }
        
        .valor-total-item {
            font-weight: bold;
            color: var(--azul-principal);
        }
        
        .calculo-automatico {
            font-size: 12px;
            color: var(--verde);
            margin-top: 5px;
        }
        
        .requerido::after {
            content: ' *';
            color: var(--vermelho);
        }
        
        .btn-add-item {
            width: 100%;
            padding: 12px;
            background: var(--verde);
            color: white;
            border: none;
            border-radius: 4px;
            font-size: 16px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 10px;
        }
        
        .btn-add-item:hover {
            background: #27ae60;
        }
        
        .alert-info {
            background: #d1ecf1;
            border: 1px solid #bee5eb;
            color: #0c5460;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        
        .import-preview {
            max-height: 400px;
            overflow-y: auto;
            margin-top: 20px;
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
                <h1>Novo Contrato</h1>
                <div>
                    <a href="/contratos" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Voltar
                    </a>
                </div>
            </header>

            <!-- Tabs -->
            <div class="tabs">
                <div class="tab active" onclick="abrirTab(event, 'manual')">Cadastro Manual</div>
                <div class="tab" onclick="abrirTab(event, 'importar')">Importar Excel</div>
            </div>

            <!-- Formulário Manual -->
            <div id="manual" class="tab-content active">
                <form id="formContrato" method="POST" action="/contratos/novo" enctype="multipart/form-data">
                    <!-- Seção: Dados do Contrato -->
                    <div class="form-section">
                        <h3>Dados do Contrato</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label requerido">Número do Contrato</label>
                                <input type="text" name="numero" class="form-control" required 
                                       placeholder="Ex: 001/2023" maxlength="50">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label requerido">Tipo</label>
                                <select name="tipo" class="form-control" required>
                                    <option value="">Selecione...</option>
                                    <option value="licitacao">Licitação</option>
                                    <option value="dispensa">Dispensa</option>
                                    <option value="inexigibilidade">Inexigibilidade</option>
                                    <option value="convenio">Convênio</option>
                                    <option value="termo">Termo</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label requerido">Órgão/Setor</label>
                                <select name="orgao_id" class="form-control select2-orgaos" required>
                                    <option value="">Selecione...</option>
                                    <?php foreach ($orgaos as $orgao): ?>
                                    <option value="<?php echo $orgao['id']; ?>">
                                        <?php echo htmlspecialchars($orgao['nome']); ?> 
                                        <?php echo $orgao['sigla'] ? '(' . $orgao['sigla'] . ')' : ''; ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label requerido">Responsável</label>
                                <select name="responsavel_id" class="form-control select2-responsaveis" required>
                                    <option value="">Selecione...</option>
                                    <?php foreach ($responsaveis as $responsavel): ?>
                                    <option value="<?php echo $responsavel['id']; ?>">
                                        <?php echo htmlspecialchars($responsavel['nome']); ?> 
                                        (<?php echo $responsavel['email']; ?>)
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label requerido">Data de Assinatura</label>
                                <input type="date" name="data_assinatura" class="form-control" required 
                                       value="<?php echo date('Y-m-d'); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label requerido">Data de Término</label>
                                <input type="date" name="data_termino" class="form-control" required 
                                       min="<?php echo date('Y-m-d'); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Dias para Notificação</label>
                                <input type="number" name="dias_notificacao" class="form-control" 
                                       value="30" min="1" max="365">
                                <small style="color: var(--cinza);">Dias antes do vencimento para enviar notificações</small>
                            </div>
                        </div>
                    </div>

                    <!-- Seção: Dados do Fornecedor -->
                    <div class="form-section">
                        <h3>Dados do Fornecedor</h3>
                        <div class="form-grid">
                            <div class="form-group full-width">
                                <label class="form-label requerido">Nome/Razão Social</label>
                                <input type="text" name="fornecedor_nome" class="form-control" required 
                                       placeholder="Nome completo do fornecedor" maxlength="200">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">CNPJ</label>
                                <input type="text" name="fornecedor_cnpj" id="cnpj" class="form-control" 
                                       placeholder="00.000.000/0000-00" maxlength="18">
                                <small id="cnpj-status" style="font-size: 12px;"></small>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Valor Total do Contrato</label>
                                <input type="text" name="valor_total" id="valor_total" class="form-control" 
                                       placeholder="0,00" required>
                                <small class="calculo-automatico" id="soma-itens">Soma dos itens: R$ 0,00</small>
                            </div>
                        </div>
                    </div>

                    <!-- Seção: Objeto do Contrato -->
                    <div class="form-section">
                        <h3>Objeto do Contrato</h3>
                        <div class="form-group full-width">
                            <label class="form-label requerido">Descrição do Objeto</label>
                            <textarea name="objeto" class="form-control" rows="4" required 
                                      placeholder="Descreva detalhadamente o objeto deste contrato..."></textarea>
                        </div>
                    </div>

                    <!-- Seção: Itens do Contrato -->
                    <div class="form-section">
                        <div class="item-header">
                            <h3>Itens do Contrato</h3>
                            <div>
                                <span id="total-itens">0 itens</span>
                                <span id="valor-total-itens" style="margin-left: 20px; color: var(--azul-principal); font-weight: bold;">
                                    Total: R$ 0,00
                                </span>
                            </div>
                        </div>
                        
                        <div class="items-container" id="items-container">
                            <!-- Itens serão adicionados dinamicamente aqui -->
                        </div>
                        
                        <button type="button" class="btn-add-item" onclick="adicionarItem()">
                            <i class="fas fa-plus"></i> Adicionar Item
                        </button>
                    </div>

                    <!-- Seção: Anexos -->
                    <div class="form-section">
                        <h3>Anexos</h3>
                        <div class="form-grid">
                            <div class="form-group full-width">
                                <label class="form-label">Contrato Digitalizado (PDF)</label>
                                <input type="file" name="arquivo_contrato" class="form-control" 
                                       accept=".pdf,.jpg,.jpeg,.png">
                                <small style="color: var(--cinza);">Apenas arquivos PDF ou imagem (máx. 10MB)</small>
                            </div>
                        </div>
                    </div>

                    <!-- Botões de Ação -->
                    <div style="display: flex; justify-content: space-between; margin-top: 30px; padding: 20px; background: white; border-radius: 8px;">
                        <button type="button" class="btn btn-secondary" onclick="window.history.back()">
                            <i class="fas fa-times"></i> Cancelar
                        </button>
                        
                        <div style="display: flex; gap: 10px;">
                            <button type="button" class="btn btn-warning" onclick="salvarRascunho()">
                                <i class="fas fa-save"></i> Salvar Rascunho
                            </button>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-check"></i> Cadastrar Contrato
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Importação Excel -->
            <div id="importar" class="tab-content">
                <div class="form-section">
                    <h3>Importar Contrato via Excel</h3>
                    
                    <div class="alert-info">
                        <h4><i class="fas fa-info-circle"></i> Instruções para Importação</h4>
                        <p>Faça o download do <a href="/templates/importacao_contratos.xlsx" style="color: var(--azul-principal); font-weight: bold;">modelo Excel</a> e preencha os dados conforme o exemplo. Em seguida, faça o upload do arquivo.</p>
                        <p><strong>Formato aceito:</strong> .xlsx (Excel 2007+)</p>
                    </div>

                    <div class="upload-area" id="upload-area" onclick="document.getElementById('file-excel').click()">
                        <i class="fas fa-file-excel"></i>
                        <h3>Arraste e solte seu arquivo Excel aqui</h3>
                        <p>ou clique para selecionar</p>
                        <input type="file" id="file-excel" accept=".xlsx,.xls" style="display: none;" 
                               onchange="processarExcel(this.files[0])">
                    </div>

                    <div id="file-list" class="file-list"></div>

                    <div id="import-preview" class="import-preview" style="display: none;">
                        <!-- Preview da importação será gerado aqui -->
                    </div>

                    <div id="import-actions" style="margin-top: 20px; display: none;">
                        <button type="button" class="btn btn-success" onclick="confirmarImportacao()">
                            <i class="fas fa-check"></i> Confirmar Importação
                        </button>
                        <button type="button" class="btn btn-secondary" onclick="cancelarImportacao()">
                            <i class="fas fa-times"></i> Cancelar
                        </button>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="/assets/js/main.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
    <script>
    // Inicializar Select2
    $(document).ready(function() {
        $('.select2-orgaos').select2({
            placeholder: "Selecione um órgão/setor",
            allowClear: true
        });
        
        $('.select2-responsaveis').select2({
            placeholder: "Selecione um responsável",
            allowClear: true
        });
    });

    // Controle das tabs
    function abrirTab(evt, tabName) {
        const tabContents = document.querySelectorAll('.tab-content');
        tabContents.forEach(content => {
            content.classList.remove('active');
        });
        
        const tabs = document.querySelectorAll('.tab');
        tabs.forEach(tab => {
            tab.classList.remove('active');
        });
        
        document.getElementById(tabName).classList.add('active');
        evt.currentTarget.classList.add('active');
    }

    // Máscaras e formatações
    document.getElementById('cnpj').addEventListener('input', function(e) {
        let value = e.target.value.replace(/\D/g, '');
        
        if (value.length <= 14) {
            value = value.replace(/^(\d{2})(\d)/, '$1.$2');
            value = value.replace(/^(\d{2})\.(\d{3})(\d)/, '$1.$2.$3');
            value = value.replace(/\.(\d{3})(\d)/, '.$1/$2');
            value = value.replace(/(\d{4})(\d)/, '$1-$2');
            e.target.value = value.substring(0, 18);
        }
        
        // Validar CNPJ
        if (value.length === 18) {
            validarCNPJ(value);
        } else {
            document.getElementById('cnpj-status').textContent = '';
        }
    });

    // Formatar valores monetários
    function formatarMoeda(valor) {
        return new Intl.NumberFormat('pt-BR', {
            style: 'currency',
            currency: 'BRL'
        }).format(valor);
    }

    // Gerenciamento de itens do contrato
    let itemCount = 0;
    let items = [];

    function adicionarItem(itemData = null) {
        itemCount++;
        const itemId = 'item-' + itemCount;
        
        const itemCard = document.createElement('div');
        itemCard.className = 'item-card';
        itemCard.id = itemId;
        itemCard.innerHTML = `
            <div class="item-header">
                <div class="item-number">${itemCount}</div>
                <button type="button" class="remove-item" onclick="removerItem('${itemId}')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div class="form-grid">
                <div class="form-group full-width">
                    <label class="form-label requerido">Descrição do Item</label>
                    <input type="text" name="itens[${itemCount}][descricao]" 
                           class="form-control item-descricao" required
                           value="${itemData ? itemData.descricao : ''}">
                </div>
                
                <div class="form-group">
                    <label class="form-label requerido">Quantidade</label>
                    <input type="number" name="itens[${itemCount}][quantidade]" 
                           class="form-control item-quantidade" step="0.01" required
                           value="${itemData ? itemData.quantidade : '1'}"
                           onchange="calcularValorItem('${itemId}')"
                           oninput="calcularValorItem('${itemId}')">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Unidade de Medida</label>
                    <select name="itens[${itemCount}][unidade_medida]" class="form-control">
                        <option value="">Selecione...</option>
                        <option value="UN" ${itemData && itemData.unidade_medida === 'UN' ? 'selected' : ''}>Unidade (UN)</option>
                        <option value="M" ${itemData && itemData.unidade_medida === 'M' ? 'selected' : ''}>Metro (M)</option>
                        <option value="M2" ${itemData && itemData.unidade_medida === 'M2' ? 'selected' : ''}>Metro Quadrado (M²)</option>
                        <option value="M3" ${itemData && itemData.unidade_medida === 'M3' ? 'selected' : ''}>Metro Cúbico (M³)</option>
                        <option value="KG" ${itemData && itemData.unidade_medida === 'KG' ? 'selected' : ''}>Quilograma (KG)</option>
                        <option value="L" ${itemData && itemData.unidade_medida === 'L' ? 'selected' : ''}>Litro (L)</option>
                        <option value="HR" ${itemData && itemData.unidade_medida === 'HR' ? 'selected' : ''}>Hora (HR)</option>
                        <option value="DIA" ${itemData && itemData.unidade_medida === 'DIA' ? 'selected' : ''}>Dia (DIA)</option>
                        <option value="MES" ${itemData && itemData.unidade_medida === 'MES' ? 'selected' : ''}>Mês (MES)</option>
                        <option value="ANO" ${itemData && itemData.unidade_medida === 'ANO' ? 'selected' : ''}>Ano (ANO)</option>
                        <option value="SERV" ${itemData && itemData.unidade_medida === 'SERV' ? 'selected' : ''}>Serviço (SERV)</option>
                        <option value="OUTRO" ${itemData && itemData.unidade_medida === 'OUTRO' ? 'selected' : ''}>Outro</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label requerido">Valor Unitário</label>
                    <input type="text" name="itens[${itemCount}][valor_unitario]" 
                           class="form-control item-valor-unitario" required
                           value="${itemData ? itemData.valor_unitario : '0,00'}"
                           onchange="calcularValorItem('${itemId}')"
                           oninput="formatarValorUnitario(this)">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Valor Total do Item</label>
                    <div class="valor-total-item" id="valor-total-${itemId}">
                        R$ 0,00
                    </div>
                    <input type="hidden" name="itens[${itemCount}][valor_total]" 
                           class="item-valor-total" value="0">
                </div>
            </div>
        `;
        
        document.getElementById('items-container').appendChild(itemCard);
        
        if (itemData) {
            calcularValorItem(itemId);
        }
        
        atualizarResumoItens();
    }

    function removerItem(itemId) {
        const item = document.getElementById(itemId);
        item.remove();
        
        // Reorganizar números dos itens
        const items = document.querySelectorAll('.item-card');
        items.forEach((item, index) => {
            const itemNumber = item.querySelector('.item-number');
            itemNumber.textContent = index + 1;
            
            // Atualizar os nomes dos campos
            const inputs = item.querySelectorAll('[name^="itens["]');
            inputs.forEach(input => {
                const name = input.getAttribute('name');
                const newName = name.replace(/itens\[\d+\]/, `itens[${index + 1}]`);
                input.setAttribute('name', newName);
            });
        });
        
        itemCount = items.length;
        atualizarResumoItens();
    }

    function formatarValorUnitario(input) {
        let value = input.value.replace(/\D/g, '');
        value = (parseInt(value) / 100).toFixed(2);
        input.value = value.replace('.', ',');
        
        // Extrair o ID do item
        const itemCard = input.closest('.item-card');
        if (itemCard) {
            calcularValorItem(itemCard.id);
        }
    }

    function calcularValorItem(itemId) {
        const item = document.getElementById(itemId);
        const quantidade = parseFloat(item.querySelector('.item-quantidade').value.replace(',', '.')) || 0;
        const valorUnitario = parseFloat(item.querySelector('.item-valor-unitario').value.replace(/[^\d,]/g, '').replace(',', '.')) || 0;
        const valorTotal = quantidade * valorUnitario;
        
        // Atualizar display
        item.querySelector(`#valor-total-${itemId}`).textContent = formatarMoeda(valorTotal);
        
        // Atualizar campo hidden
        const valorTotalInput = item.querySelector('.item-valor-total');
        valorTotalInput.value = valorTotal.toFixed(2);
        
        atualizarResumoItens();
    }

    function atualizarResumoItens() {
        const items = document.querySelectorAll('.item-card');
        let totalGeral = 0;
        
        items.forEach(item => {
            const valorTotalInput = item.querySelector('.item-valor-total');
            totalGeral += parseFloat(valorTotalInput.value) || 0;
        });
        
        // Atualizar contadores
        document.getElementById('total-itens').textContent = `${items.length} ${items.length === 1 ? 'item' : 'itens'}`;
        document.getElementById('valor-total-itens').textContent = `Total: ${formatarMoeda(totalGeral)}`;
        document.getElementById('soma-itens').textContent = `Soma dos itens: ${formatarMoeda(totalGeral)}`;
        
        // Atualizar campo de valor total do contrato
        const valorTotalInput = document.getElementById('valor_total');
        if (valorTotalInput.value === '' || valorTotalInput.value === '0,00') {
            valorTotalInput.value = totalGeral.toLocaleString('pt-BR', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }
    }

    // Validação de CNPJ
    function validarCNPJ(cnpj) {
        // Remover caracteres especiais
        cnpj = cnpj.replace(/[^\d]/g, '');
        
        if (cnpj.length !== 14) {
            document.getElementById('cnpj-status').textContent = 'CNPJ inválido';
            document.getElementById('cnpj-status').style.color = 'var(--vermelho)';
            return false;
        }
        
        // Verificar dígitos repetidos
        if (/^(\d)\1+$/.test(cnpj)) {
            document.getElementById('cnpj-status').textContent = 'CNPJ inválido';
            document.getElementById('cnpj-status').style.color = 'var(--vermelho)';
            return false;
        }
        
        // Validar dígitos verificadores
        let tamanho = cnpj.length - 2;
        let numeros = cnpj.substring(0, tamanho);
        let digitos = cnpj.substring(tamanho);
        let soma = 0;
        let pos = tamanho - 7;
        
        for (let i = tamanho; i >= 1; i--) {
            soma += numeros.charAt(tamanho - i) * pos--;
            if (pos < 2) pos = 9;
        }
        
        let resultado = soma % 11 < 2 ? 0 : 11 - soma % 11;
        if (resultado != digitos.charAt(0)) {
            document.getElementById('cnpj-status').textContent = 'CNPJ inválido';
            document.getElementById('cnpj-status').style.color = 'var(--vermelho)';
            return false;
        }
        
        tamanho = tamanho + 1;
        numeros = cnpj.substring(0, tamanho);
        soma = 0;
        pos = tamanho - 7;
        
        for (let i = tamanho; i >= 1; i--) {
            soma += numeros.charAt(tamanho - i) * pos--;
            if (pos < 2) pos = 9;
        }
        
        resultado = soma % 11 < 2 ? 0 : 11 - soma % 11;
        if (resultado != digitos.charAt(1)) {
            document.getElementById('cnpj-status').textContent = 'CNPJ inválido';
            document.getElementById('cnpj-status').style.color = 'var(--vermelho)';
            return false;
        }
        
        document.getElementById('cnpj-status').textContent = 'CNPJ válido';
        document.getElementById('cnpj-status').style.color = 'var(--verde)';
        return true;
    }

    // Importação Excel
    let importData = null;

    function processarExcel(file) {
        if (!file) return;
        
        const reader = new FileReader();
        
        reader.onload = function(e) {
            const data = new Uint8Array(e.target.result);
            const workbook = XLSX.read(data, { type: 'array' });
            
            // Ler primeira planilha
            const firstSheet = workbook.Sheets[workbook.SheetNames[0]];
            const jsonData = XLSX.utils.sheet_to_json(firstSheet, { header: 1 });
            
            // Processar dados
            importData = processarDadosExcel(jsonData);
            
            // Mostrar preview
            mostrarPreviewImportacao(importData);
        };
        
        reader.readAsArrayBuffer(file);
        
        // Mostrar nome do arquivo
        document.getElementById('file-list').innerHTML = `
            <div class="file-item">
                <div>
                    <i class="fas fa-file-excel" style="color: green; margin-right: 10px;"></i>
                    <span>${file.name}</span>
                </div>
                <span style="color: var(--cinza);">${(file.size / 1024 / 1024).toFixed(2)} MB</span>
            </div>
        `;
    }

    function processarDadosExcel(data) {
        // Encontrar cabeçalhos (primeira linha não vazia)
        let headerRow = 0;
        for (let i = 0; i < data.length; i++) {
            if (data[i].length > 0 && data[i][0]) {
                headerRow = i;
                break;
            }
        }
        
        const headers = data[headerRow];
        const rows = data.slice(headerRow + 1).filter(row => row.length > 0);
        
        const processed = {
            contrato: {},
            itens: []
        };
        
        // Mapear colunas
        const columnMap = {
            'numero': 'Número do Contrato',
            'tipo': 'Tipo',
            'objeto': 'Objeto',
            'fornecedor_nome': 'Fornecedor',
            'fornecedor_cnpj': 'CNPJ',
            'valor_total': 'Valor Total',
            'data_assinatura': 'Data Assinatura',
            'data_termino': 'Data Término',
            'descricao': 'Descrição do Item',
            'quantidade': 'Quantidade',
            'unidade_medida': 'Unidade',
            'valor_unitario': 'Valor Unitário'
        };
        
        // Processar dados do contrato
        const contratoRow = rows[0] || [];
        headers.forEach((header, index) => {
            for (const [key, value] of Object.entries(columnMap)) {
                if (header === value && contratoRow[index]) {
                    if (key === 'valor_total' || key === 'valor_unitario') {
                        processed.contrato[key] = parseFloat(contratoRow[index]) || 0;
                    } else if (key === 'data_assinatura' || key === 'data_termino') {
                        // Converter data do Excel para formato ISO
                        if (typeof contratoRow[index] === 'number') {
                            // Data do Excel (número de dias desde 1900-01-00)
                            const date = new Date((contratoRow[index] - 25569) * 86400 * 1000);
                            processed.contrato[key] = date.toISOString().split('T')[0];
                        } else {
                            processed.contrato[key] = contratoRow[index];
                        }
                    } else {
                        processed.contrato[key] = contratoRow[index];
                    }
                }
            }
        });
        
        // Processar itens (linhas seguintes)
        for (let i = 1; i < rows.length; i++) {
            const row = rows[i];
            const item = {};
            
            headers.forEach((header, index) => {
                for (const [key, value] of Object.entries(columnMap)) {
                    if (header === value && row[index] !== undefined && key !== 'numero' && key !== 'tipo' && 
                        key !== 'objeto' && key !== 'fornecedor_nome' && key !== 'fornecedor_cnpj' && 
                        key !== 'valor_total' && key !== 'data_assinatura' && key !== 'data_termino') {
                        
                        if (key === 'quantidade' || key === 'valor_unitario') {
                            item[key] = parseFloat(row[index]) || 0;
                        } else {
                            item[key] = row[index];
                        }
                    }
                }
            });
            
            if (Object.keys(item).length > 0) {
                processed.itens.push(item);
            }
        }
        
        return processed;
    }

    function mostrarPreviewImportacao(data) {
        const preview = document.getElementById('import-preview');
        preview.style.display = 'block';
        
        let html = `
            <div class="alert alert-info">
                <h4><i class="fas fa-check-circle"></i> Dados para Importação</h4>
                <p>Foram encontrados ${data.itens.length} itens para importação.</p>
            </div>
            
            <div class="form-section" style="margin-bottom: 15px;">
                <h4>Dados do Contrato</h4>
                <table class="table-container" style="font-size: 14px;">
                    <tr>
                        <td><strong>Número:</strong></td>
                        <td>${data.contrato.numero || 'Não informado'}</td>
                        <td><strong>Tipo:</strong></td>
                        <td>${data.contrato.tipo || 'Não informado'}</td>
                    </tr>
                    <tr>
                        <td><strong>Fornecedor:</strong></td>
                        <td colspan="3">${data.contrato.fornecedor_nome || 'Não informado'}</td>
                    </tr>
                    <tr>
                        <td><strong>CNPJ:</strong></td>
                        <td>${data.contrato.fornecedor_cnpj || 'Não informado'}</td>
                        <td><strong>Valor Total:</strong></td>
                        <td>${formatarMoeda(data.contrato.valor_total || 0)}</td>
                    </tr>
                </table>
            </div>
            
            <div class="form-section">
                <h4>Itens do Contrato</h4>
        `;
        
        if (data.itens.length === 0) {
            html += '<p>Nenhum item encontrado para importação.</p>';
        } else {
            html += `
                <table class="table-container" style="font-size: 13px;">
                    <thead>
                        <tr>
                            <th>Descrição</th>
                            <th>Quantidade</th>
                            <th>Unidade</th>
                            <th>Valor Unitário</th>
                            <th>Valor Total</th>
                        </tr>
                    </thead>
                    <tbody>
            `;
            
            data.itens.forEach(item => {
                const valorTotal = (item.quantidade || 0) * (item.valor_unitario || 0);
                html += `
                    <tr>
                        <td>${item.descricao || ''}</td>
                        <td>${item.quantidade || 0}</td>
                        <td>${item.unidade_medida || ''}</td>
                        <td>${formatarMoeda(item.valor_unitario || 0)}</td>
                        <td>${formatarMoeda(valorTotal)}</td>
                    </tr>
                `;
            });
            
            html += '</tbody></table>';
        }
        
        html += '</div>';
        preview.innerHTML = html;
        
        document.getElementById('import-actions').style.display = 'block';
    }

    function confirmarImportacao() {
        if (!importData) {
            alert('Nenhum dado para importar.');
            return;
        }
        
        // Preencher formulário com dados importados
        const form = document.getElementById('formContrato');
        
        // Dados do contrato
        for (const [key, value] of Object.entries(importData.contrato)) {
            const input = form.querySelector(`[name="${key}"]`);
            if (input) {
                if (input.type === 'date') {
                    input.value = value;
                } else if (key === 'valor_total') {
                    input.value = value.toLocaleString('pt-BR', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2
                    });
                } else {
                    input.value = value;
                }
            }
        }
        
        // Limpar itens existentes
        document.getElementById('items-container').innerHTML = '';
        itemCount = 0;
        
        // Adicionar itens importados
        importData.itens.forEach(item => {
            const itemData = {
                descricao: item.descricao || '',
                quantidade: item.quantidade || 0,
                unidade_medida: item.unidade_medida || '',
                valor_unitario: item.valor_unitario ? 
                    item.valor_unitario.toLocaleString('pt-BR', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2
                    }) : '0,00'
            };
            adicionarItem(itemData);
        });
        
        // Voltar para tab manual
        abrirTab({ currentTarget: document.querySelector('.tab') }, 'manual');
        
        alert('Dados importados com sucesso! Revise as informações e clique em "Cadastrar Contrato".');
    }

    function cancelarImportacao() {
        document.getElementById('file-excel').value = '';
        document.getElementById('file-list').innerHTML = '';
        document.getElementById('import-preview').style.display = 'none';
        document.getElementById('import-actions').style.display = 'none';
        importData = null;
    }

    function salvarRascunho() {
        // Aqui você pode implementar a lógica para salvar como rascunho
        alert('Funcionalidade de rascunho será implementada na próxima parte.');
    }

    // Validar formulário antes de enviar
    document.getElementById('formContrato').addEventListener('submit', function(e) {
        e.preventDefault();
        
        // Validar CNPJ se preenchido
        const cnpjInput = document.getElementById('cnpj');
        if (cnpjInput.value && !validarCNPJ(cnpjInput.value)) {
            alert('Por favor, corrija o CNPJ informado.');
            cnpjInput.focus();
            return false;
        }
        
        // Validar pelo menos um item
        const items = document.querySelectorAll('.item-card');
        if (items.length === 0) {
            if (!confirm('Nenhum item foi adicionado ao contrato. Deseja continuar?')) {
                return false;
            }
        }
        
        // Converter valores para formato decimal
        const valorTotalInput = document.getElementById('valor_total');
        if (valorTotalInput) {
            valorTotalInput.value = valorTotalInput.value.replace(/[^\d,]/g, '').replace(',', '.');
        }
        
        // Converter valores unitários dos itens
        document.querySelectorAll('.item-valor-unitario').forEach(input => {
            const hiddenInput = input.closest('.item-card').querySelector('.item-valor-total');
            const name = input.getAttribute('name').replace('valor_unitario', 'valor_unitario_decimal');
            
            // Criar input hidden com valor decimal
            const decimalInput = document.createElement('input');
            decimalInput.type = 'hidden';
            decimalInput.name = name;
            decimalInput.value = parseFloat(input.value.replace(/[^\d,]/g, '').replace(',', '.')) || 0;
            this.appendChild(decimalInput);
        });
        
        // Enviar formulário
        this.submit();
    });

    // Adicionar primeiro item ao carregar a página
    window.onload = function() {
        adicionarItem();
    };
    </script>
</body>
</html>