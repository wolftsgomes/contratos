<?php
class ApiController {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    public function notificacoesMarcarLida($id) {
        $this->verificarAutenticacao();
        
        $stmt = $this->db->prepare("
            UPDATE notificacoes 
            SET lida = 1, data_leitura = NOW() 
            WHERE id = ? AND usuario_id = ?
        ");
        
        $stmt->execute([$id, $_SESSION['usuario_id']]);
        
        header('Content-Type: application/json');
        echo json_encode(['success' => $stmt->rowCount() > 0]);
    }
    
    public function notificacoesMarcarTodasLidas() {
        $this->verificarAutenticacao();
        
        $stmt = $this->db->prepare("
            UPDATE notificacoes 
            SET lida = 1, data_leitura = NOW() 
            WHERE usuario_id = ? AND lida = 0
        ");
        
        $stmt->execute([$_SESSION['usuario_id']]);
        
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'atualizadas' => $stmt->rowCount()]);
    }
    
    public function notificacoesContador() {
        $this->verificarAutenticacao();
        
        $stmt = $this->db->prepare("
            SELECT COUNT(*) as total 
            FROM notificacoes 
            WHERE usuario_id = ? AND lida = 0
        ");
        
        $stmt->execute([$_SESSION['usuario_id']]);
        $result = $stmt->fetch();
        
        header('Content-Type: application/json');
        echo json_encode(['total' => $result['total']]);
    }
    
    public function notificacoesNovas() {
        $this->verificarAutenticacao();
        
        $stmt = $this->db->prepare("
            SELECT COUNT(*) as novas 
            FROM notificacoes 
            WHERE usuario_id = ? AND lida = 0 
            AND data_criacao > DATE_SUB(NOW(), INTERVAL 30 SECOND)
        ");
        
        $stmt->execute([$_SESSION['usuario_id']]);
        $result = $stmt->fetch();
        
        header('Content-Type: application/json');
        echo json_encode(['novas' => $result['novas']]);
    }
    
    public function notificacoesExcluir($id) {
        $this->verificarAutenticacao();
        
        $stmt = $this->db->prepare("
            DELETE FROM notificacoes 
            WHERE id = ? AND usuario_id = ?
        ");
        
        $stmt->execute([$id, $_SESSION['usuario_id']]);
        
        header('Content-Type: application/json');
        echo json_encode(['success' => $stmt->rowCount() > 0]);
    }
    
    public function utilizacaoAtualizarStatus($id) {
        $this->verificarAutenticacao();
        
        $data = json_decode(file_get_contents('php://input'), true);
        $novoStatus = $data['status'] ?? null;
        
        if (!$novoStatus) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Status não informado']);
            return;
        }
        
        // Verificar permissões
        $utilizacao = $this->getUtilizacao($id);
        $contrato = $this->getContrato($utilizacao['contrato_id']);
        
        if ($_SESSION['usuario_tipo'] === 'gestor' && 
            $_SESSION['usuario_id'] != $contrato['responsavel_id']) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Sem permissão']);
            return;
        }
        
        $stmt = $this->db->prepare("
            UPDATE historico_utilizacao 
            SET status = ? 
            WHERE id = ?
        ");
        
        $stmt->execute([$novoStatus, $id]);
        
        header('Content-Type: application/json');
        echo json_encode(['success' => $stmt->rowCount() > 0]);
    }
    
    public function utilizacaoExcluir($id) {
        $this->verificarAutenticacao();
        
        $utilizacao = $this->getUtilizacao($id);
        
        // Verificar permissões
        $contrato = $this->getContrato($utilizacao['contrato_id']);
        
        if ($_SESSION['usuario_tipo'] === 'gestor' && 
            $_SESSION['usuario_id'] != $contrato['responsavel_id']) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Sem permissão']);
            return;
        }
        
        try {
            $this->db->beginTransaction();
            
            // Reverter valores
            if (!empty($utilizacao['item_id']) && $utilizacao['item_id'] != 0) {
                $stmtItem = $this->db->prepare("
                    UPDATE itens_contrato 
                    SET saldo_disponivel = saldo_disponivel + ? 
                    WHERE id = ?
                ");
                $stmtItem->execute([$utilizacao['valor_utilizado'], $utilizacao['item_id']]);
            }
            
            $stmtContrato = $this->db->prepare("
                UPDATE contratos 
                SET valor_utilizado = valor_utilizado - ? 
                WHERE id = ?
            ]);
            $stmtContrato->execute([$utilizacao['valor_utilizado'], $utilizacao['contrato_id']]);
            
            $stmt = $this->db->prepare("DELETE FROM historico_utilizacao WHERE id = ?");
            $stmt->execute([$id]);
            
            $this->db->commit();
            
            header('Content-Type: application/json');
            echo json_encode(['success' => true]);
            
        } catch (Exception $e) {
            $this->db->rollBack();
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }
    
    public function itensValorMedio($itemId) {
        $this->verificarAutenticacao();
        
        $stmt = $this->db->prepare("
            SELECT AVG(valor_unitario) as valor_medio 
            FROM historico_utilizacao 
            WHERE item_id = ? 
            AND valor_unitario > 0
        ");
        
        $stmt->execute([$itemId]);
        $result = $stmt->fetch();
        
        header('Content-Type: application/json');
        echo json_encode(['valor_medio' => $result['valor_medio']]);
    }
    
    private function getUtilizacao($id) {
        $stmt = $this->db->prepare("SELECT * FROM historico_utilizacao WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    
    private function getContrato($id) {
        $stmt = $this->db->prepare("SELECT * FROM contratos WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    
    private function verificarAutenticacao() {
        if (!isset($_SESSION['usuario_id'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Não autenticado']);
            exit;
        }
    }
}