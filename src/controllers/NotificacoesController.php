<?php
class NotificacoesController {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    public function index() {
        $this->verificarPermissao();
        
        $pagina = $_GET['pagina'] ?? 1;
        $limite = 20;
        $offset = ($pagina - 1) * $limite;
        
        // Buscar notificações
        $sql = "
            SELECT n.*, c.numero as contrato_numero, c.fornecedor_nome
            FROM notificacoes n
            LEFT JOIN contratos c ON n.link LIKE CONCAT('%contratos/visualizar/', c.id)
            WHERE n.usuario_id = ?
            ORDER BY n.lida ASC, n.data_criacao DESC
            LIMIT $limite OFFSET $offset
        ";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$_SESSION['usuario_id']]);
        $notificacoes = $stmt->fetchAll();
        
        // Total para paginação
        $total = $this->getTotalNotificacoes();
        $totalPaginas = ceil($total / $limite);
        
        require_once '../src/views/notificacoes/index.php';
    }
    
    public function marcarLida($id) {
        $this->verificarPermissao();
        
        $stmt = $this->db->prepare("
            UPDATE notificacoes 
            SET lida = 1, data_leitura = NOW() 
            WHERE id = ? AND usuario_id = ?
        ");
        
        $stmt->execute([$id, $_SESSION['usuario_id']]);
        
        if ($stmt->rowCount() > 0) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Notificação não encontrada']);
        }
    }
    
    public function marcarTodasLidas() {
        $this->verificarPermissao();
        
        $stmt = $this->db->prepare("
            UPDATE notificacoes 
            SET lida = 1, data_leitura = NOW() 
            WHERE usuario_id = ? AND lida = 0
        ");
        
        $stmt->execute([$_SESSION['usuario_id']]);
        
        $_SESSION['sucesso'] = 'Todas as notificações foram marcadas como lidas.';
        header('Location: /notificacoes');
    }
    
    public function contador() {
        $this->verificarPermissao();
        
        $stmt = $this->db->prepare("
            SELECT COUNT(*) as total 
            FROM notificacoes 
            WHERE usuario_id = ? AND lida = 0
        ");
        
        $stmt->execute([$_SESSION['usuario_id']]);
        $result = $stmt->fetch();
        
        echo json_encode(['total' => $result['total']]);
    }
    
    public function criar($dados) {
        $stmt = $this->db->prepare("
            INSERT INTO notificacoes 
            (usuario_id, titulo, mensagem, tipo, link)
            VALUES (?, ?, ?, ?, ?)
        ");
        
        return $stmt->execute([
            $dados['usuario_id'],
            $dados['titulo'],
            $dados['mensagem'],
            $dados['tipo'],
            $dados['link'] ?? null
        ]);
    }
    
    public function verificarVencimentos() {
        // Buscar contratos próximos do vencimento
        $sql = "
            SELECT 
                c.*,
                u.id as usuario_id,
                u.email,
                u.nome as usuario_nome,
                DATEDIFF(c.data_termino, CURDATE()) as dias_restantes
            FROM vw_contratos_proximos_vencimento c
            INNER JOIN usuarios u ON c.responsavel_id = u.id
            WHERE u.ativo = 1
            AND c.dias_restantes BETWEEN 1 AND c.dias_notificacao
        ";
        
        $stmt = $this->db->query($sql);
        $contratos = $stmt->fetchAll();
        
        foreach ($contratos as $contrato) {
            $dias = $contrato['dias_restantes'];
            $titulo = "Contrato próximo do vencimento";
            $mensagem = "O contrato {$contrato['numero']} vence em {$dias} dia" . ($dias > 1 ? 's' : '') . ".";
            
            // Verificar se já existe notificação recente para este contrato
            $stmtCheck = $this->db->prepare("
                SELECT COUNT(*) as existe 
                FROM notificacoes 
                WHERE usuario_id = ? 
                AND link LIKE CONCAT('%contratos/visualizar/', ?)
                AND data_criacao > DATE_SUB(NOW(), INTERVAL 1 DAY)
            ");
            
            $stmtCheck->execute([$contrato['usuario_id'], $contrato['id']]);
            $result = $stmtCheck->fetch();
            
            if (!$result['existe']) {
                $this->criar([
                    'usuario_id' => $contrato['usuario_id'],
                    'titulo' => $titulo,
                    'mensagem' => $mensagem,
                    'tipo' => 'vencimento',
                    'link' => "/contratos/visualizar/{$contrato['id']}"
                ]);
                
                // Opcional: enviar email
                $this->enviarEmailNotificacao($contrato, $titulo, $mensagem);
            }
        }
    }
    
    private function enviarEmailNotificacao($contrato, $titulo, $mensagem) {
        // Configuração básica de email
        $para = $contrato['email'];
        $assunto = "[Sistema de Contratos] $titulo";
        
        $corpo = "
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #2C3E50; color: white; padding: 20px; text-align: center; }
                .content { padding: 20px; background: #f9f9f9; }
                .footer { text-align: center; padding: 10px; color: #777; font-size: 12px; }
                .btn { display: inline-block; padding: 10px 20px; background: #3498DB; color: white; text-decoration: none; border-radius: 5px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h2>Sistema de Controle de Contratos</h2>
                </div>
                <div class='content'>
                    <h3>Olá, {$contrato['usuario_nome']}!</h3>
                    <p>{$mensagem}</p>
                    
                    <h4>Detalhes do Contrato:</h4>
                    <ul>
                        <li><strong>Número:</strong> {$contrato['numero']}</li>
                        <li><strong>Fornecedor:</strong> {$contrato['fornecedor_nome']}</li>
                        <li><strong>Objeto:</strong> " . substr($contrato['objeto'], 0, 100) . "...</li>
                        <li><strong>Data de Término:</strong> " . date('d/m/Y', strtotime($contrato['data_termino'])) . "</li>
                        <li><strong>Dias Restantes:</strong> {$contrato['dias_restantes']} dias</li>
                    </ul>
                    
                    <p style='text-align: center; margin-top: 30px;'>
                        <a href='http://" . $_SERVER['HTTP_HOST'] . "/contratos/visualizar/{$contrato['id']}' class='btn'>
                            Ver Detalhes do Contrato
                        </a>
                    </p>
                </div>
                <div class='footer'>
                    <p>Esta é uma notificação automática do Sistema de Controle de Contratos.</p>
                    <p>Por favor, não responda este email.</p>
                </div>
            </div>
        </body>
        </html>
        ";
        
        // Headers para email HTML
        $headers = "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        $headers .= "From: sistema@controlecontratos.com\r\n";
        $headers .= "Reply-To: nao-responder@controlecontratos.com\r\n";
        
        // Enviar email (em produção, use uma biblioteca como PHPMailer)
        // mail($para, $assunto, $corpo, $headers);
    }
    
    private function getTotalNotificacoes() {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) as total 
            FROM notificacoes 
            WHERE usuario_id = ?
        ");
        
        $stmt->execute([$_SESSION['usuario_id']]);
        return $stmt->fetch()['total'];
    }
    
    private function verificarPermissao() {
        if (!isset($_SESSION['usuario_id'])) {
            header('Location: /login');
            exit;
        }
    }
}