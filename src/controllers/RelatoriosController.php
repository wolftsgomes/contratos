<?php
class RelatoriosController {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    public function index() {
        $this->verificarPermissao();
        
        // Filtros padrão
        $filtros = [
            'data_inicio' => date('Y-m-01'), // Primeiro dia do mês
            'data_fim' => date('Y-m-t'),     // Último dia do mês
            'tipo' => '',
            'status' => '',
            'orgao_id' => '',
            'ordenacao' => 'data_termino',
            'direcao' => 'ASC'
        ];
        
        // Aplicar filtros da requisição
        $filtros = array_merge($filtros, $_GET);
        
        // Buscar dados
        $relatorio = $this->gerarRelatorio($filtros);
        $orgaos = $this->getOrgaos();
        $resumo = $this->gerarResumo($filtros);
        
        require_once '../src/views/relatorios/index.php';
    }
    
    public function exportar($formato) {
        $this->verificarPermissao();
        
        $filtros = $_GET;
        
        switch ($formato) {
            case 'pdf':
                $this->exportarPDF($filtros);
                break;
            case 'excel':
                $this->exportarExcel($filtros);
                break;
            case 'csv':
                $this->exportarCSV($filtros);
                break;
            default:
                $_SESSION['erro'] = 'Formato de exportação inválido';
                header('Location: /relatorios');
                exit;
        }
    }
    
    public function contrato($id, $formato = null) {
        $this->verificarPermissao();
        
        $contrato = $this->getContratoCompleto($id);
        $itens = $this->getItensContrato($id);
        $historico = $this->getHistoricoUtilizacao($id);
        
        if ($formato === 'pdf') {
            $this->gerarPDFContrato($contrato, $itens, $historico);
        } else {
            require_once '../src/views/relatorios/contrato.php';
        }
    }
    
    public function dashboard() {
        $this->verificarPermissao();
        
        $dados = [
            'estatisticas' => $this->getEstatisticasDashboard(),
            'contratos_vencimento' => $this->getContratosPorVencimento(),
            'top_fornecedores' => $this->getTopFornecedores(),
            'utilizacao_mensal' => $this->getUtilizacaoMensal(),
            'contratos_por_status' => $this->getContratosPorStatus(),
            'contratos_por_tipo' => $this->getContratosPorTipo()
        ];
        
        echo json_encode($dados);
    }
    
    private function gerarRelatorio($filtros) {
        $where = $this->buildWhereClause($filtros);
        $order = $this->buildOrderClause($filtros);
        
        $sql = "
            SELECT 
                c.*,
                o.nome as orgao_nome,
                o.sigla as orgao_sigla,
                u.nome as responsavel_nome,
                DATEDIFF(c.data_termino, CURDATE()) as dias_restantes,
                (c.valor_utilizado / c.valor_total * 100) as percentual_utilizado
            FROM contratos c
            LEFT JOIN orgaos o ON c.orgao_id = o.id
            LEFT JOIN usuarios u ON c.responsavel_id = u.id
            $where
            $order
        ";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($this->getWhereValues($filtros));
        
        return $stmt->fetchAll();
    }
    
    private function gerarResumo($filtros) {
        $where = $this->buildWhereClause($filtros);
        
        $sql = "
            SELECT 
                COUNT(*) as total_contratos,
                SUM(CASE WHEN status = 'ativo' THEN 1 ELSE 0 END) as ativos,
                SUM(CASE WHEN status = 'suspenso' THEN 1 ELSE 0 END) as suspensos,
                SUM(CASE WHEN status = 'encerrado' THEN 1 ELSE 0 END) as encerrados,
                SUM(CASE WHEN status = 'cancelado' THEN 1 ELSE 0 END) as cancelados,
                SUM(valor_total) as valor_total,
                SUM(valor_utilizado) as valor_utilizado,
                AVG(DATEDIFF(data_termino, CURDATE())) as dias_medio_vencimento
            FROM contratos c
            $where
        ";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($this->getWhereValues($filtros));
        
        return $stmt->fetch();
    }
    
    private function buildWhereClause($filtros) {
        $conditions = [];
        $values = [];
        
        if (!empty($filtros['data_inicio'])) {
            $conditions[] = 'c.data_assinatura >= ?';
            $values[] = $filtros['data_inicio'];
        }
        
        if (!empty($filtros['data_fim'])) {
            $conditions[] = 'c.data_assinatura <= ?';
            $values[] = $filtros['data_fim'];
        }
        
        if (!empty($filtros['tipo'])) {
            $conditions[] = 'c.tipo = ?';
            $values[] = $filtros['tipo'];
        }
        
        if (!empty($filtros['status'])) {
            $conditions[] = 'c.status = ?';
            $values[] = $filtros['status'];
        }
        
        if (!empty($filtros['orgao_id'])) {
            $conditions[] = 'c.orgao_id = ?';
            $values[] = $filtros['orgao_id'];
        }
        
        // Filtro por órgão baseado na lotação do usuário
        if ($_SESSION['usuario_tipo'] === 'gestor' && !empty($_SESSION['usuario_orgao'])) {
            $conditions[] = 'c.orgao_id = ?';
            $values[] = $_SESSION['usuario_orgao'];
        }
        
        // Filtro por vencimento
        if (!empty($filtros['vencimento'])) {
            if ($filtros['vencimento'] === 'proximos') {
                $conditions[] = 'c.status = "ativo" AND DATEDIFF(c.data_termino, CURDATE()) BETWEEN 0 AND 30';
            } elseif ($filtros['vencimento'] === 'vencidos') {
                $conditions[] = 'c.status = "ativo" AND c.data_termino < CURDATE()';
            }
        }
        
        return empty($conditions) ? '' : 'WHERE ' . implode(' AND ', $conditions);
    }
    
    private function buildOrderClause($filtros) {
        $ordenacao = $filtros['ordenacao'] ?? 'data_termino';
        $direcao = strtoupper($filtros['direcao'] ?? 'ASC');
        
        $camposValidos = [
            'numero', 'fornecedor_nome', 'valor_total', 
            'valor_utilizado', 'data_assinatura', 'data_termino',
            'status', 'orgao_nome'
        ];
        
        if (!in_array($ordenacao, $camposValidos)) {
            $ordenacao = 'data_termino';
        }
        
        $direcao = $direcao === 'DESC' ? 'DESC' : 'ASC';
        
        return "ORDER BY $ordenacao $direcao";
    }
    
    private function getWhereValues($filtros) {
        $values = [];
        
        if (!empty($filtros['data_inicio'])) $values[] = $filtros['data_inicio'];
        if (!empty($filtros['data_fim'])) $values[] = $filtros['data_fim'];
        if (!empty($filtros['tipo'])) $values[] = $filtros['tipo'];
        if (!empty($filtros['status'])) $values[] = $filtros['status'];
        if (!empty($filtros['orgao_id'])) $values[] = $filtros['orgao_id'];
        
        // Adicionar filtro de órgão para gestores
        if ($_SESSION['usuario_tipo'] === 'gestor' && !empty($_SESSION['usuario_orgao'])) {
            $values[] = $_SESSION['usuario_orgao'];
        }
        
        return $values;
    }
    
    private function exportarPDF($filtros) {
        require_once '../vendor/autoload.php';
        
        $relatorio = $this->gerarRelatorio($filtros);
        $resumo = $this->gerarResumo($filtros);
        
        // Criar PDF
        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_left' => 10,
            'margin_right' => 10,
            'margin_top' => 15,
            'margin_bottom' => 15,
            'margin_header' => 5,
            'margin_footer' => 5
        ]);
        
        // Cabeçalho
        $html = '
        <style>
            body { font-family: DejaVu Sans, sans-serif; font-size: 10pt; }
            .header { text-align: center; margin-bottom: 20px; }
            .header h1 { color: #2C3E50; margin: 0; }
            .header p { color: #7F8C8D; margin: 0; }
            .resumo { background: #f8f9fa; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
            .resumo-item { display: inline-block; margin-right: 30px; }
            .resumo-label { font-size: 9pt; color: #7F8C8D; }
            .resumo-valor { font-size: 11pt; font-weight: bold; }
            table { width: 100%; border-collapse: collapse; margin-top: 10px; }
            th { background: #2C3E50; color: white; padding: 8px; text-align: left; font-size: 9pt; }
            td { padding: 6px; border-bottom: 1px solid #ddd; font-size: 9pt; }
            .numero { text-align: center; width: 30px; }
            .valor { text-align: right; }
            .status-ativo { color: #28a745; }
            .status-suspenso { color: #ffc107; }
            .status-encerrado { color: #6c757d; }
            .status-cancelado { color: #dc3545; }
            .footer { text-align: center; margin-top: 30px; color: #7F8C8D; font-size: 8pt; }
        </style>
        
        <div class="header">
            <h1>Relatório de Contratos</h1>
            <p>Emitido em: ' . date('d/m/Y H:i:s') . '</p>
        </div>
        
        <div class="resumo">
            <div class="resumo-item">
                <div class="resumo-label">Total de Contratos</div>
                <div class="resumo-valor">' . $resumo['total_contratos'] . '</div>
            </div>
            <div class="resumo-item">
                <div class="resumo-label">Valor Total</div>
                <div class="resumo-valor">R$ ' . number_format($resumo['valor_total'], 2, ',', '.') . '</div>
            </div>
            <div class="resumo-item">
                <div class="resumo-label">Valor Utilizado</div>
                <div class="resumo-valor">R$ ' . number_format($resumo['valor_utilizado'], 2, ',', '.') . '</div>
            </div>
            <div class="resumo-item">
                <div class="resumo-label">Dias Médio Vencimento</div>
                <div class="resumo-valor">' . round($resumo['dias_medio_vencimento']) . ' dias</div>
            </div>
        </div>
        
        <table>
            <thead>
                <tr>
                    <th>Nº</th>
                    <th>Contrato</th>
                    <th>Fornecedor</th>
                    <th>Valor Total</th>
                    <th>Utilizado</th>
                    <th>Vencimento</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>';
        
        $contador = 1;
        foreach ($relatorio as $item) {
            $percentual = $item['percentual_utilizado'] ? round($item['percentual_utilizado'], 1) : 0;
            $diasRestantes = $item['dias_restantes'];
            
            $statusClass = 'status-' . $item['status'];
            
            $html .= '
                <tr>
                    <td class="numero">' . $contador++ . '</td>
                    <td><strong>' . htmlspecialchars($item['numero']) . '</strong><br>
                        <small>' . htmlspecialchars($item['orgao_sigla']) . '</small></td>
                    <td>' . htmlspecialchars($item['fornecedor_nome']) . '</td>
                    <td class="valor">R$ ' . number_format($item['valor_total'], 2, ',', '.') . '</td>
                    <td class="valor">' . $percentual . '%<br>
                        <small>R$ ' . number_format($item['valor_utilizado'], 2, ',', '.') . '</small></td>
                    <td>' . date('d/m/Y', strtotime($item['data_termino'])) . '<br>
                        <small>' . $diasRestantes . ' dias</small></td>
                    <td class="' . $statusClass . '">' . ucfirst($item['status']) . '</td>
                </tr>';
        }
        
        $html .= '
            </tbody>
        </table>
        
        <div class="footer">
            <p>Sistema de Controle de Contratos - Página {PAGENO} de {nb}</p>
        </div>';
        
        $mpdf->WriteHTML($html);
        
        // Saída
        $mpdf->Output('relatorio_contratos_' . date('Ymd_His') . '.pdf', 'D');
        exit;
    }
    
    private function exportarExcel($filtros) {
        require_once '../vendor/autoload.php';
        
        $relatorio = $this->gerarRelatorio($filtros);
        $resumo = $this->gerarResumo($filtros);
        
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        // Título
        $sheet->setTitle('Relatório de Contratos');
        
        // Cabeçalho
        $sheet->setCellValue('A1', 'Relatório de Contratos');
        $sheet->mergeCells('A1:G1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal('center');
        
        $sheet->setCellValue('A2', 'Emitido em: ' . date('d/m/Y H:i:s'));
        $sheet->mergeCells('A2:G2');
        $sheet->getStyle('A2')->getAlignment()->setHorizontal('center');
        
        // Resumo
        $sheet->setCellValue('A4', 'Total de Contratos:');
        $sheet->setCellValue('B4', $resumo['total_contratos']);
        
        $sheet->setCellValue('A5', 'Valor Total:');
        $sheet->setCellValue('B5', $resumo['valor_total']);
        $sheet->getStyle('B5')->getNumberFormat()->setFormatCode('R$ #,##0.00');
        
        $sheet->setCellValue('A6', 'Valor Utilizado:');
        $sheet->setCellValue('B6', $resumo['valor_utilizado']);
        $sheet->getStyle('B6')->getNumberFormat()->setFormatCode('R$ #,##0.00');
        
        // Cabeçalho da tabela
        $linha = 8;
        $colunas = [
            'A' => 'Número',
            'B' => 'Fornecedor',
            'C' => 'Órgão/Setor',
            'D' => 'Valor Total',
            'E' => 'Valor Utilizado',
            'F' => '% Utilizado',
            'G' => 'Data Término',
            'H' => 'Dias Restantes',
            'I' => 'Status'
        ];
        
        foreach ($colunas as $coluna => $titulo) {
            $sheet->setCellValue($coluna . $linha, $titulo);
            $sheet->getStyle($coluna . $linha)->getFont()->setBold(true);
            $sheet->getStyle($coluna . $linha)->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FF2C3E50');
            $sheet->getStyle($coluna . $linha)->getFont()->getColor()->setARGB('FFFFFFFF');
        }
        
        // Dados
        $linha++;
        foreach ($relatorio as $item) {
            $percentual = $item['percentual_utilizado'] ? round($item['percentual_utilizado'], 1) : 0;
            $diasRestantes = $item['dias_restantes'];
            
            $sheet->setCellValue('A' . $linha, $item['numero']);
            $sheet->setCellValue('B' . $linha, $item['fornecedor_nome']);
            $sheet->setCellValue('C' . $linha, $item['orgao_nome'] . ' (' . $item['orgao_sigla'] . ')');
            $sheet->setCellValue('D' . $linha, $item['valor_total']);
            $sheet->getStyle('D' . $linha)->getNumberFormat()->setFormatCode('R$ #,##0.00');
            
            $sheet->setCellValue('E' . $linha, $item['valor_utilizado']);
            $sheet->getStyle('E' . $linha)->getNumberFormat()->setFormatCode('R$ #,##0.00');
            
            $sheet->setCellValue('F' . $linha, $percentual / 100);
            $sheet->getStyle('F' . $linha)->getNumberFormat()->setFormatCode('0.0%');
            
            $sheet->setCellValue('G' . $linha, \PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel(strtotime($item['data_termino'])));
            $sheet->getStyle('G' . $linha)->getNumberFormat()->setFormatCode('dd/mm/yyyy');
            
            $sheet->setCellValue('H' . $linha, $diasRestantes);
            
            $sheet->setCellValue('I' . $linha, ucfirst($item['status']));
            
            // Cor baseada no status
            $statusColor = [
                'ativo' => 'FF28a745',
                'suspenso' => 'FFffc107',
                'encerrado' => 'FF6c757d',
                'cancelado' => 'FFdc3545'
            ];
            
            $sheet->getStyle('I' . $linha)->getFont()
                ->getColor()->setARGB($statusColor[$item['status']] ?? 'FF000000');
            
            $linha++;
        }
        
        // Auto dimensionar colunas
        foreach (range('A', 'I') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        
        // Adicionar bordas
        $lastRow = $linha - 1;
        $styleArray = [
            'borders' => [
                'outline' => [
                    'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                    'color' => ['argb' => 'FF000000'],
                ],
                'inside' => [
                    'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                    'color' => ['argb' => 'FF000000'],
                ],
            ],
        ];
        
        $sheet->getStyle('A8:I' . $lastRow)->applyFromArray($styleArray);
        
        // Saída
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="relatorio_contratos_' . date('Ymd_His') . '.xlsx"');
        header('Cache-Control: max-age=0');
        
        $writer = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($spreadsheet, 'Xlsx');
        $writer->save('php://output');
        exit;
    }
    
    private function exportarCSV($filtros) {
        $relatorio = $this->gerarRelatorio($filtros);
        
        // Cabecalho CSV
        $cabecalho = [
            'Número',
            'Fornecedor',
            'Órgão/Setor',
            'Valor Total',
            'Valor Utilizado',
            '% Utilizado',
            'Data Assinatura',
            'Data Término',
            'Dias Restantes',
            'Status'
        ];
        
        // Saída
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment;filename="relatorio_contratos_' . date('Ymd_His') . '.csv"');
        
        $output = fopen('php://output', 'w');
        fputcsv($output, $cabecalho, ';');
        
        foreach ($relatorio as $item) {
            $percentual = $item['percentual_utilizado'] ? round($item['percentual_utilizado'], 1) : 0;
            $diasRestantes = $item['dias_restantes'];
            
            $linha = [
                $item['numero'],
                $item['fornecedor_nome'],
                $item['orgao_nome'] . ' (' . $item['orgao_sigla'] . ')',
                number_format($item['valor_total'], 2, ',', '.'),
                number_format($item['valor_utilizado'], 2, ',', '.'),
                $percentual . '%',
                date('d/m/Y', strtotime($item['data_assinatura'])),
                date('d/m/Y', strtotime($item['data_termino'])),
                $diasRestantes,
                ucfirst($item['status'])
            ];
            
            fputcsv($output, $linha, ';');
        }
        
        fclose($output);
        exit;
    }
    
    private function getEstatisticasDashboard() {
        $sql = "
            SELECT 
                COUNT(*) as total_contratos,
                SUM(CASE WHEN status = 'ativo' THEN 1 ELSE 0 END) as contratos_ativos,
                SUM(CASE WHEN status = 'ativo' AND data_termino < CURDATE() THEN 1 ELSE 0 END) as contratos_vencidos,
                SUM(CASE WHEN status = 'ativo' AND DATEDIFF(data_termino, CURDATE()) BETWEEN 0 AND 30 THEN 1 ELSE 0 END) as contratos_prox_vencimento,
                SUM(valor_total) as valor_total_contratado,
                SUM(valor_utilizado) as valor_total_utilizado,
                ROUND(AVG(DATEDIFF(data_termino, CURDATE())), 0) as dias_medio_vencimento
            FROM contratos
        ";
        
        $stmt = $this->db->query($sql);
        return $stmt->fetch();
    }
    
    private function getContratosPorVencimento() {
        $sql = "
            SELECT 
                CASE 
                    WHEN DATEDIFF(data_termino, CURDATE()) < 0 THEN 'Vencidos'
                    WHEN DATEDIFF(data_termino, CURDATE()) BETWEEN 0 AND 30 THEN 'Próximos (30 dias)'
                    WHEN DATEDIFF(data_termino, CURDATE()) BETWEEN 31 AND 90 THEN 'Próximos (90 dias)'
                    ELSE 'Vigentes (> 90 dias)'
                END as periodo,
                COUNT(*) as quantidade,
                SUM(valor_total) as valor_total,
                SUM(valor_utilizado) as valor_utilizado
            FROM contratos
            WHERE status = 'ativo'
            GROUP BY periodo
            ORDER BY 
                CASE periodo
                    WHEN 'Vencidos' THEN 1
                    WHEN 'Próximos (30 dias)' THEN 2
                    WHEN 'Próximos (90 dias)' THEN 3
                    ELSE 4
                END
        ";
        
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }
    
    private function getTopFornecedores() {
        $sql = "
            SELECT 
                fornecedor_nome,
                COUNT(*) as total_contratos,
                SUM(valor_total) as valor_total,
                SUM(valor_utilizado) as valor_utilizado,
                ROUND(AVG(DATEDIFF(data_termino, data_assinatura)), 0) as duracao_media
            FROM contratos
            WHERE status = 'ativo'
            GROUP BY fornecedor_nome
            ORDER BY valor_total DESC
            LIMIT 10
        ";
        
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }
    
    private function getUtilizacaoMensal() {
        $sql = "
            SELECT 
                DATE_FORMAT(data_utilizacao, '%Y-%m') as mes,
                COUNT(*) as quantidade_utilizacoes,
                SUM(valor_utilizado) as valor_utilizado
            FROM historico_utilizacao
            WHERE data_utilizacao >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
            GROUP BY DATE_FORMAT(data_utilizacao, '%Y-%m')
            ORDER BY mes
        ";
        
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }
    
    private function getContratosPorStatus() {
        $sql = "
            SELECT 
                status,
                COUNT(*) as quantidade,
                SUM(valor_total) as valor_total,
                SUM(valor_utilizado) as valor_utilizado
            FROM contratos
            GROUP BY status
        ";
        
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }
    
    private function getContratosPorTipo() {
        $sql = "
            SELECT 
                tipo,
                COUNT(*) as quantidade,
                SUM(valor_total) as valor_total
            FROM contratos
            WHERE status = 'ativo'
            GROUP BY tipo
        ";
        
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }
    
    private function getOrgaos() {
        $stmt = $this->db->query("SELECT id, nome, sigla FROM orgaos WHERE ativo = 1 ORDER BY nome");
        return $stmt->fetchAll();
    }
    
    private function getContratoCompleto($id) {
        $stmt = $this->db->prepare("
            SELECT 
                c.*,
                o.nome as orgao_nome,
                o.sigla as orgao_sigla,
                u.nome as responsavel_nome,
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
    
    private function gerarPDFContrato($contrato, $itens, $historico) {
        require_once '../vendor/autoload.php';
        
        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_left' => 20,
            'margin_right' => 20,
            'margin_top' => 30,
            'margin_bottom' => 25,
            'margin_header' => 10,
            'margin_footer' => 10
        ]);
        
        // Cabeçalho com hierarquia
        $hierarquia = $this->getHierarquiaOrgao($contrato['orgao_id']);
        
        $html = '
        <style>
            body { font-family: DejaVu Sans, sans-serif; font-size: 10pt; }
            .header { text-align: center; margin-bottom: 25px; padding-bottom: 15px; border-bottom: 2px solid #2C3E50; }
            .hierarquia { font-size: 9pt; color: #7F8C8D; margin-bottom: 5px; }
            .titulo { font-size: 14pt; font-weight: bold; color: #2C3E50; margin: 10px 0; }
            .subtitulo { font-size: 11pt; color: #34495E; margin-bottom: 15px; }
            .info-box { background: #f8f9fa; padding: 15px; border-radius: 5px; margin-bottom: 20px; border: 1px solid #dee2e6; }
            .info-row { display: flex; margin-bottom: 8px; }
            .info-label { width: 150px; font-weight: bold; color: #2C3E50; }
            .info-value { flex: 1; }
            table { width: 100%; border-collapse: collapse; margin: 15px 0; }
            th { background: #2C3E50; color: white; padding: 8px; text-align: left; font-size: 9pt; }
            td { padding: 6px; border-bottom: 1px solid #ddd; font-size: 9pt; }
            .valor { text-align: right; }
            .total { font-weight: bold; background: #e9ecef; }
            .assinatura { margin-top: 50px; padding-top: 20px; border-top: 1px solid #2C3E50; }
            .assinatura-box { display: inline-block; width: 45%; margin: 0 2%; text-align: center; }
            .assinatura-line { border-top: 1px solid #000; width: 80%; margin: 20px auto 5px; }
            .page-break { page-break-before: always; }
            .footer { text-align: center; font-size: 8pt; color: #7F8C8D; margin-top: 20px; }
            .badge { display: inline-block; padding: 3px 8px; border-radius: 12px; font-size: 9pt; font-weight: bold; }
            .badge-ativo { background: #d4edda; color: #155724; }
            .badge-suspenso { background: #fff3cd; color: #856404; }
            .badge-encerrado { background: #e2e3e5; color: #383d41; }
            .badge-cancelado { background: #f8d7da; color: #721c24; }
        </style>
        
        <div class="header">
            <div class="hierarquia">' . implode(' &gt; ', $hierarquia) . '</div>
            <div class="titulo">CONTRATO Nº ' . htmlspecialchars($contrato['numero']) . '</div>
            <div class="subtitulo">' . htmlspecialchars($contrato['objeto']) . '</div>
        </div>';
        
        // Informações do Contrato
        $statusClass = 'badge-' . $contrato['status'];
        $percentual = $contrato['valor_total'] > 0 ? 
            round(($contrato['valor_utilizado'] / $contrato['valor_total']) * 100, 1) : 0;
        
        $html .= '
        <div class="info-box">
            <div class="info-row">
                <div class="info-label">Fornecedor:</div>
                <div class="info-value">' . htmlspecialchars($contrato['fornecedor_nome']) . '</div>
            </div>
            <div class="info-row">
                <div class="info-label">CNPJ:</div>
                <div class="info-value">' . ($contrato['fornecedor_cnpj'] ?: 'Não informado') . '</div>
            </div>
            <div class="info-row">
                <div class="info-label">Tipo:</div>
                <div class="info-value">' . ucfirst($contrato['tipo']) . '</div>
            </div>
            <div class="info-row">
                <div class="info-label">Status:</div>
                <div class="info-value"><span class="badge ' . $statusClass . '">' . ucfirst($contrato['status']) . '</span></div>
            </div>
            <div class="info-row">
                <div class="info-label">Responsável:</div>
                <div class="info-value">' . htmlspecialchars($contrato['responsavel_nome']) . '</div>
            </div>
            <div class="info-row">
                <div class="info-label">Data Assinatura:</div>
                <div class="info-value">' . date('d/m/Y', strtotime($contrato['data_assinatura'])) . '</div>
            </div>
            <div class="info-row">
                <div class="info-label">Data Término:</div>
                <div class="info-value">' . date('d/m/Y', strtotime($contrato['data_termino'])) . ' 
                    (' . $contrato['dias_restantes'] . ' dias restantes)</div>
            </div>
            <div class="info-row">
                <div class="info-label">Valores:</div>
                <div class="info-value">
                    Total: R$ ' . number_format($contrato['valor_total'], 2, ',', '.') . '<br>
                    Utilizado: R$ ' . number_format($contrato['valor_utilizado'], 2, ',', '.') . ' (' . $percentual . '%)<br>
                    Disponível: R$ ' . number_format($contrato['valor_total'] - $contrato['valor_utilizado'], 2, ',', '.') . '
                </div>
            </div>
        </div>';
        
        // Itens do Contrato
        if (!empty($itens)) {
            $html .= '
            <h3>Itens do Contrato</h3>
            <table>
                <thead>
                    <tr>
                        <th>Descrição</th>
                        <th>Quantidade</th>
                        <th>Unidade</th>
                        <th>Valor Unitário</th>
                        <th>Valor Total</th>
                        <th>Saldo Disponível</th>
                    </tr>
                </thead>
                <tbody>';
            
            $totalItens = 0;
            foreach ($itens as $item) {
                $html .= '
                    <tr>
                        <td>' . htmlspecialchars($item['descricao']) . '</td>
                        <td>' . number_format($item['quantidade'], 2, ',', '.') . '</td>
                        <td>' . $item['unidade_medida'] . '</td>
                        <td class="valor">R$ ' . number_format($item['valor_unitario'], 2, ',', '.') . '</td>
                        <td class="valor">R$ ' . number_format($item['valor_total'], 2, ',', '.') . '</td>
                        <td class="valor">R$ ' . number_format($item['saldo_disponivel'], 2, ',', '.') . '</td>
                    </tr>';
                $totalItens += $item['valor_total'];
            }
            
            $html .= '
                </tbody>
            </table>';
        }
        
        // Histórico de Utilização
        if (!empty($historico)) {
            $html .= '<div class="page-break"></div>
            <h3>Histórico de Utilização</h3>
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
                    </tr>
                </thead>
                <tbody>';
            
            foreach ($historico as $registro) {
                $statusClass = 'badge-' . $registro['status'];
                $html .= '
                    <tr>
                        <td>' . date('d/m/Y', strtotime($registro['data_utilizacao'])) . '</td>
                        <td>' . htmlspecialchars($registro['item_descricao'] ?? 'Contrato') . '</td>
                        <td>' . number_format($registro['quantidade_utilizada'], 2, ',', '.') . '</td>
                        <td class="valor">R$ ' . number_format($registro['valor_utilizado'], 2, ',', '.') . '</td>
                        <td>' . htmlspecialchars($registro['solicitante']) . '</td>
                        <td>' . htmlspecialchars($registro['destino']) . '</td>
                        <td><span class="badge ' . $statusClass . '">' . ucfirst($registro['status']) . '</span></td>
                    </tr>';
            }
            
            $html .= '
                </tbody>
            </table>';
        }
        
        // Assinaturas
        $html .= '
        <div class="assinatura">
            <div class="assinatura-box">
                <p><strong>CONTRATANTE</strong></p>
                <p>' . htmlspecialchars($contrato['orgao_nome']) . '</p>
                <div class="assinatura-line"></div>
                <p>Assinatura</p>
            </div>
            
            <div class="assinatura-box">
                <p><strong>CONTRATADO</strong></p>
                <p>' . htmlspecialchars($contrato['fornecedor_nome']) . '</p>
                <div class="assinatura-line"></div>
                <p>Assinatura</p>
            </div>
        </div>
        
        <div class="footer">
            <p>Documento gerado em: ' . date('d/m/Y H:i:s') . ' | Sistema de Controle de Contratos | Página {PAGENO} de {nb}</p>
        </div>';
        
        $mpdf->WriteHTML($html);
        $mpdf->Output('contrato_' . $contrato['numero'] . '_' . date('Ymd_His') . '.pdf', 'D');
        exit;
    }
    
    private function getHierarquiaOrgao($orgaoId) {
        $hierarquia = [];
        
        $stmt = $this->db->prepare("
            WITH RECURSIVE hierarquia AS (
                SELECT id, nome, orgao_pai_id, 1 as nivel
                FROM orgaos 
                WHERE id = ?
                UNION ALL
                SELECT o.id, o.nome, o.orgao_pai_id, h.nivel + 1
                FROM orgaos o
                INNER JOIN hierarquia h ON o.id = h.orgao_pai_id
            )
            SELECT nome FROM hierarquia ORDER BY nivel DESC
        ");
        
        $stmt->execute([$orgaoId]);
        $resultados = $stmt->fetchAll();
        
        foreach ($resultados as $orgao) {
            $hierarquia[] = $orgao['nome'];
        }
        
        return $hierarquia;
    }
    
    private function verificarPermissao() {
        if (!isset($_SESSION['usuario_id'])) {
            header('Location: /login');
            exit;
        }
    }
}