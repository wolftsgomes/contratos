<?php
class ContratosController {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    public function index() {
        $this->verificarPermissao();

                // No método index() do DashboardController
        $dados = [
            'total_contratos' => $this->getTotalContratos(),
            'contratos_ativos' => $this->getContratosAtivos(),
            'contratos_prox_vencimento' => $this->getContratosProxVencimento(),
            'valor_total_utilizado' => $this->getValorTotalUtilizado(),
            'notificacoes' => $this->getNotificacoes(),
            'chart_data' => [
                'status_contratos' => $this->getChartStatusContratos(),
                'top_contratos' => $this->getChartTopContratos()
            ]
        ];

        // Paginação
        $pagina = $_GET['pagina'] ?? 1;
        $limite = 20;
        $offset = ($pagina - 1) * $limite;
        
        // Filtros
        $filtros = $this->getFiltros();
        $where = $this->buildWhereClause($filtros);
        
        // Consulta principal
        $sql = "
            SELECT 
                c.*,
                o.nome as orgao_nome,
                o.sigla as orgao_sigla,
                u.nome as responsavel_nome,
                DATEDIFF(c.data_termino, CURDATE()) as dias_restantes
            FROM contratos c
            LEFT JOIN orgaos o ON c.orgao_id = o.id
            LEFT JOIN usuarios u ON c.responsavel_id = u.id
            $where
            ORDER BY c.data_termino ASC
            LIMIT $limite OFFSET $offset
        ";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute(array_values($filtros));
        $contratos = $stmt->fetchAll();
        
        // Total para paginação
        $total = $this->getTotalContratos($filtros);
        $totalPaginas = ceil($total / $limite);
        
        require_once '../src/views/contratos/index.php';
    }
    
    public function visualizar($id) {
        $this->verificarPermissao();
        
        $contrato = $this->getContratoCompleto($id);
        $itens = $this->getItensContrato($id);
        $historico = $this->getHistoricoUtilizacao($id);
        $formalizacoes = $this->getHistoricoFormalizacao($id);
        
        require_once '../src/views/contratos/visualizar.php';
    }
    
    public function novo() {
        $this->verificarPermissao();
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->salvarContrato();
        } else {
            $orgaos = $this->getOrgaos();
            $responsaveis = $this->getResponsaveis();
            require_once '../src/views/contratos/novo.php';
        }
    }
    
    private function salvarContrato() {
        try {
            $this->db->beginTransaction();
            
             // Processar upload de arquivo
        if (isset($_FILES['arquivo_contrato']) && $_FILES['arquivo_contrato']['error'] === UPLOAD_ERR_OK) {
            $caminhoArquivo = $this->processarUploadArquivo('arquivo_contrato', $contratoId);
            
            if ($caminhoArquivo) {
                $stmtArquivo = $this->db->prepare("
                    UPDATE contratos SET arquivo_contrato = ? WHERE id = ?
                ");
                $stmtArquivo->execute([$caminhoArquivo, $contratoId]);
            }
        }
        
        $this->db->commit();
        
            // Dados do contrato
            $dadosContrato = [
                'numero' => $_POST['numero'],
                'tipo' => $_POST['tipo'],
                'objeto' => $_POST['objeto'],
                'fornecedor_nome' => $_POST['fornecedor_nome'],
                'fornecedor_cnpj' => $_POST['fornecedor_cnpj'],
                'valor_total' => str_replace(['.', ','], ['', '.'], $_POST['valor_total']),
                'data_assinatura' => $_POST['data_assinatura'],
                'data_termino' => $_POST['data_termino'],
                'dias_notificacao' => $_POST['dias_notificacao'] ?? 30,
                'responsavel_id' => $_POST['responsavel_id'],
                'orgao_id' => $_POST['orgao_id']
            ];
            
            // Inserir contrato
            $campos = implode(', ', array_keys($dadosContrato));
            $placeholders = ':' . implode(', :', array_keys($dadosContrato));
            
            $stmt = $this->db->prepare("INSERT INTO contratos ($campos) VALUES ($placeholders)");
            $stmt->execute($dadosContrato);
            $contratoId = $this->db->lastInsertId();
            
            // Inserir itens do contrato
            if (isset($_POST['itens']) && is_array($_POST['itens'])) {
                foreach ($_POST['itens'] as $item) {
                    $valorUnitario = str_replace(['.', ','], ['', '.'], $item['valor_unitario']);
                    $quantidade = str_replace(',', '.', $item['quantidade']);
                    $valorTotal = $valorUnitario * $quantidade;
                    
                    $stmtItem = $this->db->prepare("
                        INSERT INTO itens_contrato 
                        (contrato_id, descricao, quantidade, unidade_medida, valor_unitario, valor_total, saldo_disponivel)
                        VALUES (?, ?, ?, ?, ?, ?, ?)
                    ");
                    
                    $stmtItem->execute([
                        $contratoId,
                        $item['descricao'],
                        $quantidade,
                        $item['unidade_medida'],
                        $valorUnitario,
                        $valorTotal,
                        $valorTotal
                    ]);
                }
            }
            
            $this->db->commit();
            
            // Registrar log
            $this->registrarLog('CRIAR_CONTRATO', "Novo contrato #$contratoId criado");
            
            $_SESSION['sucesso'] = 'Contrato cadastrado com sucesso!';
            header('Location: /contratos/visualizar/' . $contratoId);
            
        } catch (Exception $e) {
            $this->db->rollBack();
            $_SESSION['erro'] = 'Erro ao salvar contrato: ' . $e->getMessage();
            header('Location: /contratos/novo');
        }
    }
    
    private function getContratoCompleto($id) {
        $stmt = $this->db->prepare("
            SELECT 
                c.*,
                o.nome as orgao_nome,
                o.sigla as orgao_sigla,
                o.codigo_hierarquia,
                u.nome as responsavel_nome,
                u.email as responsavel_email,
                DATEDIFF(c.data_termino, CURDATE()) as dias_restantes
            FROM contratos c
            LEFT JOIN orgaos o ON c.orgao_id = o.id
            LEFT JOIN usuarios u ON c.responsavel_id = u.id
            WHERE c.id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    
    private function getItensContrato($contratoId) {
        $stmt = $this->db->prepare("
            SELECT * FROM itens_contrato 
            WHERE contrato_id = ? 
            ORDER BY id
        ");
        $stmt->execute([$contratoId]);
        return $stmt->fetchAll();
    }
    
    private function getHistoricoUtilizacao($contratoId) {
        $stmt = $this->db->prepare("
            SELECT 
                h.*,
                i.descricao as item_descricao,
                u.nome as usuario_nome
            FROM historico_utilizacao h
            LEFT JOIN itens_contrato i ON h.item_id = i.id
            LEFT JOIN usuarios u ON h.usuario_registro_id = u.id
            WHERE h.contrato_id = ?
            ORDER BY h.data_utilizacao DESC, h.id DESC
        ");
        $stmt->execute([$contratoId]);
        return $stmt->fetchAll();
    }
    
    private function getHistoricoFormalizacao($contratoId) {
        $stmt = $this->db->prepare("
            SELECT 
                f.*,
                u.nome as usuario_nome
            FROM historico_formalizacao f
            LEFT JOIN usuarios u ON f.usuario_id = u.id
            WHERE f.contrato_id = ?
            ORDER BY f.data_registro DESC
        ");
        $stmt->execute([$contratoId]);
        return $stmt->fetchAll();
    }
    
    private function getFiltros() {
        $filtros = [];
        
        if (!empty($_GET['numero'])) {
            $filtros['numero'] = '%' . $_GET['numero'] . '%';
        }
        
        if (!empty($_GET['fornecedor'])) {
            $filtros['fornecedor'] = '%' . $_GET['fornecedor'] . '%';
        }
        
        if (!empty($_GET['tipo'])) {
            $filtros['tipo'] = $_GET['tipo'];
        }
        
        if (!empty($_GET['status'])) {
            $filtros['status'] = $_GET['status'];
        }
        
        if (!empty($_GET['orgao_id'])) {
            $filtros['orgao_id'] = $_GET['orgao_id'];
        }
        
        // Filtro por período
        if (!empty($_GET['data_inicio'])) {
            $filtros['data_inicio'] = $_GET['data_inicio'];
        }
        
        if (!empty($_GET['data_fim'])) {
            $filtros['data_fim'] = $_GET['data_fim'];
        }
        
        return $filtros;
    }
    
    private function buildWhereClause($filtros) {
        $where = [];
        $valores = [];
        
        if (!empty($filtros['numero'])) {
            $where[] = 'c.numero LIKE ?';
            $valores[] = $filtros['numero'];
        }
        
        if (!empty($filtros['fornecedor'])) {
            $where[] = 'c.fornecedor_nome LIKE ?';
            $valores[] = $filtros['fornecedor'];
        }
        
        if (!empty($filtros['tipo'])) {
            $where[] = 'c.tipo = ?';
            $valores[] = $filtros['tipo'];
        }
        
        if (!empty($filtros['status'])) {
            $where[] = 'c.status = ?';
            $valores[] = $filtros['status'];
        }
        
        if (!empty($filtros['orgao_id'])) {
            $where[] = 'c.orgao_id = ?';
            $valores[] = $filtros['orgao_id'];
        }
        
        if (!empty($filtros['data_inicio'])) {
            $where[] = 'c.data_assinatura >= ?';
            $valores[] = $filtros['data_inicio'];
        }
        
        if (!empty($filtros['data_fim'])) {
            $where[] = 'c.data_assinatura <= ?';
            $valores[] = $filtros['data_fim'];
        }
        
        // Aplicar filtro de órgão baseado na lotação do usuário
        if ($_SESSION['usuario_tipo'] === 'gestor' && !empty($_SESSION['usuario_orgao'])) {
            $where[] = 'c.orgao_id = ?';
            $valores[] = $_SESSION['usuario_orgao'];
        }
        
        return empty($where) ? '' : 'WHERE ' . implode(' AND ', $where);
    }
    
    private function getTotalContratos($filtros) {
        $where = $this->buildWhereClause($filtros);
        $sql = "SELECT COUNT(*) as total FROM contratos c $where";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(array_values($filtros));
        return $stmt->fetch()['total'];
    }
    
    private function getOrgaos() {
        $stmt = $this->db->query("SELECT id, nome, sigla FROM orgaos WHERE ativo = 1 ORDER BY nome");
        return $stmt->fetchAll();
    }
    
    private function getResponsaveis() {
        $stmt = $this->db->query("
            SELECT id, nome, email 
            FROM usuarios 
            WHERE tipo IN ('administrador', 'gestor') AND ativo = 1 
            ORDER BY nome
        ");
        return $stmt->fetchAll();
    }
    
    private function verificarPermissao() {
        if (!isset($_SESSION['usuario_id'])) {
            header('Location: /login');
            exit;
        }
    }
    
    private function registrarLog($acao, $descricao) {
        $stmt = $this->db->prepare("
            INSERT INTO logs_sistema 
            (usuario_id, acao, descricao, ip_address, user_agent)
            VALUES (?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $_SESSION['usuario_id'],
            $acao,
            $descricao,
            $_SERVER['REMOTE_ADDR'],
            $_SERVER['HTTP_USER_AGENT']
        ]);
    }
    // Adicionar ao final da classe ContratosController

    public function importarExcel() {
        $this->verificarPermissao();
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['arquivo_excel'])) {
            $this->processarImportacaoExcel();
        } else {
            $this->exibirFormularioImportacao();
        }
    }
    
    private function processarImportacaoExcel() {
        try {
            $arquivo = $_FILES['arquivo_excel'];
            
            // Validar arquivo
            if ($arquivo['error'] !== UPLOAD_ERR_OK) {
                throw new Exception('Erro no upload do arquivo.');
            }
            
            $extensao = strtolower(pathinfo($arquivo['name'], PATHINFO_EXTENSION));
            if (!in_array($extensao, ['xlsx', 'xls'])) {
                throw new Exception('Apenas arquivos Excel (.xlsx, .xls) são permitidos.');
            }
            
            // Carregar biblioteca PHPExcel/PhpSpreadsheet
            require_once '../vendor/autoload.php'; // Se usar Composer
            
            // Mover arquivo para diretório temporário
            $tempFile = tempnam(sys_get_temp_dir(), 'excel_');
            move_uploaded_file($arquivo['tmp_name'], $tempFile);
            
            // Ler arquivo Excel
            $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($tempFile);
            $spreadsheet = $reader->load($tempFile);
            $worksheet = $spreadsheet->getActiveSheet();
            
            // Processar dados
            $dados = $this->extrairDadosExcel($worksheet);
            
            // Validar dados
            $this->validarDadosImportacao($dados);
            
            // Salvar no banco de dados
            $contratoId = $this->salvarContratoImportado($dados);
            
            // Registrar log
            $this->registrarLog('IMPORTAR_EXCEL', "Contrato #$contratoId importado via Excel");
            
            $_SESSION['sucesso'] = 'Contrato importado com sucesso!';
            header('Location: /contratos/visualizar/' . $contratoId);
            
        } catch (Exception $e) {
            $_SESSION['erro'] = 'Erro na importação: ' . $e->getMessage();
            header('Location: /contratos/novo');
        }
    }

        private function processarUploadArquivo($inputName, $contratoId) {
        if (!isset($_FILES[$inputName]) || $_FILES[$inputName]['error'] !== UPLOAD_ERR_OK) {
            return null;
        }
        
        $arquivo = $_FILES[$inputName];
        
        // Validar tipo de arquivo
        $extensoesPermitidas = ['pdf', 'jpg', 'jpeg', 'png'];
        $extensao = strtolower(pathinfo($arquivo['name'], PATHINFO_EXTENSION));
        
        if (!in_array($extensao, $extensoesPermitidas)) {
            throw new Exception('Apenas arquivos PDF, JPG, JPEG e PNG são permitidos.');
        }
        
        // Validar tamanho (máximo 10MB)
        if ($arquivo['size'] > 10 * 1024 * 1024) {
            throw new Exception('Arquivo muito grande. Máximo 10MB.');
        }
        
        // Criar diretório se não existir
        $diretorio = '../assets/uploads/contratos/' . $contratoId . '/';
        if (!file_exists($diretorio)) {
            mkdir($diretorio, 0777, true);
        }
        
        // Gerar nome único para o arquivo
        $nomeArquivo = uniqid() . '_' . preg_replace('/[^A-Za-z0-9\.\-]/', '_', $arquivo['name']);
        $caminhoCompleto = $diretorio . $nomeArquivo;
        
        // Mover arquivo
        if (move_uploaded_file($arquivo['tmp_name'], $caminhoCompleto)) {
            return 'contratos/' . $contratoId . '/' . $nomeArquivo;
        }
        
        return null;
    }
    
    private function extrairDadosExcel($worksheet) {
        $dados = [
            'contrato' => [],
            'itens' => []
        ];
        
        // Mapear colunas (ajuste conforme seu template)
        $colunas = [
            'numero' => 'A',
            'tipo' => 'B',
            'objeto' => 'C',
            'fornecedor_nome' => 'D',
            'fornecedor_cnpj' => 'E',
            'valor_total' => 'F',
            'data_assinatura' => 'G',
            'data_termino' => 'H',
            'descricao' => 'I',
            'quantidade' => 'J',
            'unidade_medida' => 'K',
            'valor_unitario' => 'L'
        ];
        
        // Ler dados do contrato (linha 2)
        foreach ($colunas as $campo => $coluna) {
            if (in_array($campo, ['numero', 'tipo', 'objeto', 'fornecedor_nome', 'fornecedor_cnpj'])) {
                $valor = $worksheet->getCell($coluna . '2')->getValue();
                $dados['contrato'][$campo] = $valor;
            } elseif (in_array($campo, ['valor_total', 'valor_unitario'])) {
                $valor = $worksheet->getCell($coluna . '2')->getValue();
                $dados['contrato'][$campo] = floatval($valor);
            } elseif (in_array($campo, ['data_assinatura', 'data_termino'])) {
                $valor = $worksheet->getCell($coluna . '2')->getValue();
                if ($valor instanceof \DateTime) {
                    $dados['contrato'][$campo] = $valor->format('Y-m-d');
                } elseif (is_numeric($valor)) {
                    // Converter número do Excel para data
                    $data = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($valor);
                    $dados['contrato'][$campo] = $data->format('Y-m-d');
                } else {
                    $dados['contrato'][$campo] = $valor;
                }
            }
        }
        
        // Ler itens (a partir da linha 3)
        $linha = 3;
        while (true) {
            $descricao = $worksheet->getCell('I' . $linha)->getValue();
            if (empty($descricao)) break;
            
            $item = [
                'descricao' => $descricao,
                'quantidade' => floatval($worksheet->getCell('J' . $linha)->getValue()),
                'unidade_medida' => $worksheet->getCell('K' . $linha)->getValue(),
                'valor_unitario' => floatval($worksheet->getCell('L' . $linha)->getValue())
            ];
            
            $dados['itens'][] = $item;
            $linha++;
        }
        
        return $dados;
    }
    
    private function validarDadosImportacao($dados) {
        // Validar campos obrigatórios
        $camposObrigatorios = ['numero', 'tipo', 'objeto', 'fornecedor_nome', 'valor_total'];
        foreach ($camposObrigatorios as $campo) {
            if (empty($dados['contrato'][$campo])) {
                throw new Exception("Campo obrigatório '$campo' não encontrado na importação.");
            }
        }
        
        // Validar CNPJ se informado
        if (!empty($dados['contrato']['fornecedor_cnpj'])) {
            if (!$this->validarCNPJ($dados['contrato']['fornecedor_cnpj'])) {
                throw new Exception('CNPJ do fornecedor inválido.');
            }
        }
        
        // Validar datas
        if (!empty($dados['contrato']['data_assinatura']) && 
            !$this->validarData($dados['contrato']['data_assinatura'])) {
            throw new Exception('Data de assinatura inválida.');
        }
        
        if (!empty($dados['contrato']['data_termino']) && 
            !$this->validarData($dados['contrato']['data_termino'])) {
            throw new Exception('Data de término inválida.');
        }
        
        // Validar itens
        if (empty($dados['itens'])) {
            throw new Exception('Nenhum item encontrado para importação.');
        }
    }
    
    private function salvarContratoImportado($dados) {
        $this->db->beginTransaction();
        
        try {
            // Inserir contrato
            $sqlContrato = "
                INSERT INTO contratos (
                    numero, tipo, objeto, fornecedor_nome, fornecedor_cnpj,
                    valor_total, data_assinatura, data_termino,
                    responsavel_id, orgao_id, status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'ativo')
            ";
            
            $stmtContrato = $this->db->prepare($sqlContrato);
            $stmtContrato->execute([
                $dados['contrato']['numero'],
                $dados['contrato']['tipo'],
                $dados['contrato']['objeto'],
                $dados['contrato']['fornecedor_nome'],
                $dados['contrato']['fornecedor_cnpj'] ?? null,
                $dados['contrato']['valor_total'],
                $dados['contrato']['data_assinatura'] ?? date('Y-m-d'),
                $dados['contrato']['data_termino'] ?? date('Y-m-d', strtotime('+1 year')),
                $_SESSION['usuario_id'], // Responsável é o usuário que importou
                $_SESSION['usuario_orgao'] ?? null // Órgão do usuário
            ]);
            
            $contratoId = $this->db->lastInsertId();
            
            // Inserir itens
            foreach ($dados['itens'] as $item) {
                $valorTotal = $item['quantidade'] * $item['valor_unitario'];
                
                $sqlItem = "
                    INSERT INTO itens_contrato (
                        contrato_id, descricao, quantidade, unidade_medida,
                        valor_unitario, valor_total, saldo_disponivel
                    ) VALUES (?, ?, ?, ?, ?, ?, ?)
                ";
                
                $stmtItem = $this->db->prepare($sqlItem);
                $stmtItem->execute([
                    $contratoId,
                    $item['descricao'],
                    $item['quantidade'],
                    $item['unidade_medida'] ?? 'UN',
                    $item['valor_unitario'],
                    $valorTotal,
                    $valorTotal
                ]);
            }
            
            $this->db->commit();
            return $contratoId;
            
        } catch (Exception $e) {
            $this->db->rollBack();
            throw new Exception('Erro ao salvar contrato importado: ' . $e->getMessage());
        }
    }
    
    private function validarCNPJ($cnpj) {
        $cnpj = preg_replace('/[^0-9]/', '', $cnpj);
        
        if (strlen($cnpj) != 14) {
            return false;
        }
        
        // Verifica se todos os dígitos são iguais
        if (preg_match('/(\d)\1{13}/', $cnpj)) {
            return false;
        }
        
        // Valida primeiro dígito verificador
        for ($i = 0, $j = 5, $soma = 0; $i < 12; $i++) {
            $soma += $cnpj[$i] * $j;
            $j = ($j == 2) ? 9 : $j - 1;
        }
        
        $resto = $soma % 11;
        if ($cnpj[12] != ($resto < 2 ? 0 : 11 - $resto)) {
            return false;
        }
        
        // Valida segundo dígito verificador
        for ($i = 0, $j = 6, $soma = 0; $i < 13; $i++) {
            $soma += $cnpj[$i] * $j;
            $j = ($j == 2) ? 9 : $j - 1;
        }
        
        $resto = $soma % 11;
        return $cnpj[13] == ($resto < 2 ? 0 : 11 - $resto);
    }
    
    private function validarData($data) {
        $d = DateTime::createFromFormat('Y-m-d', $data);
        return $d && $d->format('Y-m-d') === $data;
    }
    
    private function exibirFormularioImportacao() {
        require_once '../src/views/contratos/importar.php';
    }
    
    // Adicionar este método para gerar template Excel
    public function gerarTemplateExcel() {
        require_once '../vendor/autoload.php';
        
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        // Cabeçalhos
        $sheet->setCellValue('A1', 'Número do Contrato');
        $sheet->setCellValue('B1', 'Tipo');
        $sheet->setCellValue('C1', 'Objeto');
        $sheet->setCellValue('D1', 'Fornecedor');
        $sheet->setCellValue('E1', 'CNPJ');
        $sheet->setCellValue('F1', 'Valor Total');
        $sheet->setCellValue('G1', 'Data Assinatura');
        $sheet->setCellValue('H1', 'Data Término');
        $sheet->setCellValue('I1', 'Descrição do Item');
        $sheet->setCellValue('J1', 'Quantidade');
        $sheet->setCellValue('K1', 'Unidade');
        $sheet->setCellValue('L1', 'Valor Unitário');
        
        // Dados de exemplo
        $sheet->setCellValue('A2', '001/2023');
        $sheet->setCellValue('B2', 'licitacao');
        $sheet->setCellValue('C2', 'Contratação de serviços de manutenção');
        $sheet->setCellValue('D2', 'Empresa Exemplo Ltda');
        $sheet->setCellValue('E2', '12.345.678/0001-90');
        $sheet->setCellValue('F2', 50000);
        $sheet->setCellValue('G2', '2023-01-15');
        $sheet->setCellValue('H2', '2023-12-31');
        
        // Itens de exemplo
        $sheet->setCellValue('I2', 'Manutenção preventiva mensal');
        $sheet->setCellValue('J2', 12);
        $sheet->setCellValue('K2', 'MES');
        $sheet->setCellValue('L2', 3000);
        
        $sheet->setCellValue('I3', 'Troca de peças sobressalentes');
        $sheet->setCellValue('J3', 1);
        $sheet->setCellValue('K3', 'SERV');
        $sheet->setCellValue('L3', 14000);
        
        // Formatação
        $sheet->getStyle('A1:L1')->getFont()->setBold(true);
        foreach(range('A','L') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        
        // Enviar arquivo
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="template_importacao_contratos.xlsx"');
        header('Cache-Control: max-age=0');
        
        $writer = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($spreadsheet, 'Xlsx');
        $writer->save('php://output');
        exit;
    }
    
}