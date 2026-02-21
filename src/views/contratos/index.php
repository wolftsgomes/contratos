<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contratos - Sistema de Contratos</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
</head>
<body>
    <div class="container">
        <!-- Menu Lateral -->
        <?php include '../src/views/includes/sidebar.php'; ?>

        <!-- Conteúdo Principal -->
        <main class="main-content">
            <!-- Header -->
            <header class="header">
                <h1>Contratos</h1>
                <div>
                    <a href="/contratos/novo" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Novo Contrato
                    </a>
                </div>
            </header>

            <!-- Filtros -->
            <div class="card" style="margin-bottom: 20px;">
                <div class="card-header">
                    <h3 style="margin: 0;">Filtros</h3>
                </div>
                <div class="card-body">
                    <form method="GET" action="/contratos" class="filter-form">
                        <div class="form-row" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                            <div class="form-group">
                                <label class="form-label">Número</label>
                                <input type="text" name="numero" class="form-control" value="<?php echo $_GET['numero'] ?? ''; ?>">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Fornecedor</label>
                                <input type="text" name="fornecedor" class="form-control" value="<?php echo $_GET['fornecedor'] ?? ''; ?>">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Tipo</label>
                                <select name="tipo" class="form-control">
                                    <option value="">Todos</option>
                                    <option value="licitacao" <?php echo ($_GET['tipo'] ?? '') === 'licitacao' ? 'selected' : ''; ?>>Licitação</option>
                                    <option value="dispensa" <?php echo ($_GET['tipo'] ?? '') === 'dispensa' ? 'selected' : ''; ?>>Dispensa</option>
                                    <option value="inexigibilidade" <?php echo ($_GET['tipo'] ?? '') === 'inexigibilidade' ? 'selected' : ''; ?>>Inexigibilidade</option>
                                    <option value="convenio" <?php echo ($_GET['tipo'] ?? '') === 'convenio' ? 'selected' : ''; ?>>Convênio</option>
                                    <option value="termo" <?php echo ($_GET['tipo'] ?? '') === 'termo' ? 'selected' : ''; ?>>Termo</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-control">
                                    <option value="">Todos</option>
                                    <option value="ativo" <?php echo ($_GET['status'] ?? '') === 'ativo' ? 'selected' : ''; ?>>Ativo</option>
                                    <option value="suspenso" <?php echo ($_GET['status'] ?? '') === 'suspenso' ? 'selected' : ''; ?>>Suspenso</option>
                                    <option value="encerrado" <?php echo ($_GET['status'] ?? '') === 'encerrado' ? 'selected' : ''; ?>>Encerrado</option>
                                    <option value="cancelado" <?php echo ($_GET['status'] ?? '') === 'cancelado' ? 'selected' : ''; ?>>Cancelado</option>
                                </select>
                            </div>
                            
                            <?php if ($_SESSION['usuario_tipo'] !== 'gestor'): ?>
                            <div class="form-group">
                                <label class="form-label">Órgão</label>
                                <select name="orgao_id" class="form-control">
                                    <option value="">Todos os órgãos</option>
                                    <?php 
                                    $orgaoModel = new Orgao();
                                    $orgaos = $orgaoModel->listarTodos();
                                    foreach ($orgaos as $orgao): ?>
                                    <option value="<?php echo $orgao['id']; ?>" <?php echo ($_GET['orgao_id'] ?? '') == $orgao['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($orgao['nome']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <?php endif; ?>
                            
                            <div class="form-group">
                                <label class="form-label">Data Início</label>
                                <input type="date" name="data_inicio" class="form-control" value="<?php echo $_GET['data_inicio'] ?? ''; ?>">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Data Fim</label>
                                <input type="date" name="data_fim" class="form-control" value="<?php echo $_GET['data_fim'] ?? ''; ?>">
                            </div>
                        </div>
                        
                        <div style="margin-top: 20px; display: flex; gap: 10px;">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-filter"></i> Filtrar
                            </button>
                            <a href="/contratos" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Limpar
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Tabela de Contratos -->
            <div class="table-container">
                <table id="tabelaContratos" class="display">
                    <thead>
                        <tr>
                            <th>Número</th>
                            <th>Fornecedor</th>
                            <th>Objeto</th>
                            <th>Valor Total</th>
                            <th>Valor Utilizado</th>
                            <th>Vencimento</th>
                            <th>Status</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($contratos as $contrato): 
                            $diasRestantes = $contrato['dias_restantes'];
                            $statusClass = '';
                            if ($contrato['status'] === 'ativo') {
                                if ($diasRestantes <= 0) {
                                    $statusClass = 'badge-danger';
                                } elseif ($diasRestantes <= 30) {
                                    $statusClass = 'badge-warning';
                                } else {
                                    $statusClass = 'badge-success';
                                }
                            } else {
                                $statusClass = 'badge-secondary';
                            }
                        ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($contrato['numero']); ?></strong></td>
                            <td><?php echo htmlspecialchars($contrato['fornecedor_nome']); ?></td>
                            <td><?php echo substr(htmlspecialchars($contrato['objeto']), 0, 100); ?>...</td>
                            <td class="valor-monetario"><?php echo $contrato['valor_total']; ?></td>
                            <td class="valor-monetario"><?php echo $contrato['valor_utilizado']; ?></td>
                            <td>
                                <?php echo date('d/m/Y', strtotime($contrato['data_termino'])); ?>
                                <?php if ($contrato['status'] === 'ativo'): ?>
                                <br><small><?php echo $diasRestantes; ?> dias restantes</small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge <?php echo $statusClass; ?>">
                                    <?php echo ucfirst($contrato['status']); ?>
                                </span>
                            </td>
                            <td>
                                <div style="display: flex; gap: 5px;">
                                    <a href="/contratos/visualizar/<?php echo $contrato['id']; ?>" 
                                       class="btn btn-sm btn-primary"
                                       title="Visualizar">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <?php if ($_SESSION['usuario_tipo'] !== 'gestor'): ?>
                                    <a href="/contratos/editar/<?php echo $contrato['id']; ?>" 
                                       class="btn btn-sm btn-warning"
                                       title="Editar">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <!-- Paginação -->
                <?php if ($totalPaginas > 1): ?>
                <div style="padding: 15px; display: flex; justify-content: center; gap: 10px;">
                    <?php if ($pagina > 1): ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['pagina' => $pagina - 1])); ?>" 
                       class="btn btn-sm btn-primary">
                        <i class="fas fa-chevron-left"></i> Anterior
                    </a>
                    <?php endif; ?>
                    
                    <span style="padding: 8px 12px; background: var(--cinza-claro); border-radius: 4px;">
                        Página <?php echo $pagina; ?> de <?php echo $totalPaginas; ?>
                    </span>
                    
                    <?php if ($pagina < $totalPaginas): ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['pagina' => $pagina + 1])); ?>" 
                       class="btn btn-sm btn-primary">
                        Próxima <i class="fas fa-chevron-right"></i>
                    </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script src="/assets/js/main.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script>
    $(document).ready(function() {
        $('#tabelaContratos').DataTable({
            pageLength: 20,
            lengthMenu: [[10, 20, 50, 100, -1], [10, 20, 50, 100, "Todos"]],
            language: {
                url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/pt-BR.json'
            },
            dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>rt<"row"<"col-sm-12 col-md-6"i><"col-sm-12 col-md-6"p>>',
            searching: false, // Desativa a busca do DataTables pois já temos filtros personalizados
            ordering: true,
            order: [[5, 'asc']] // Ordena por data de vencimento
        });
    });
    </script>
</body>
</html>