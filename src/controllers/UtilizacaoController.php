<?php
class UtilizacaoController {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    public function registrar($contratoId) {
        $this->verificarPermissao();
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->processarRegistro($contratoId);
        } else {
            $this->exibirFormulario($contratoId);
        }
    }
    
    private function processarRegistro($contratoId) {
        try {
            $this->db->beginTransaction();
            
            $dados = [
                'contrato_id' => $contratoId,
                'item_id' => $_POST['item_id'] ?? null,
                'quantidade_utilizada' => str_replace(',', '.', $_POST['quantidade']),
                'valor_utilizado' => str_replace(',', '.', $_POST['valor_utilizado']),
                'data_utilizacao' => $_POST['data_utilizacao'],
                'solicitante' => $_POST['solicitante'],
                'destino' => $_POST['destino'],
                'status' => $_POST['status'],
                'observacoes' => $_POST['observacoes'] ?? null,
                'usuario_registro_id' => $_SESSION['usuario_id']
            ];
            
            // Inserir registro de utilização
            $stmt = $this->db->prepare("
                INSERT INTO historico_utilizacao 
                (contrato_id, item_id, quantidade_utilizada, valor_utilizado, 
                 data_utilizacao, solicitante, destino, status, observacoes, usuario_registro_id)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute(array_values($dados));
            $utilizacaoId = $this->db->lastInsertId();
            
            // Atualizar saldo do item se for específico
            if (!empty($dados['item_id']) && $dados['item_id'] != 0) {
                $this->atualizarSaldoItem($dados['item_id'], $dados['valor_utilizado']);
            }
            
            // Atualizar valor utilizado do contrato
            $this->atualizarValorContrato($contratoId, $dados['valor_utilizado']);
            
            // Criar notificação para o responsável
            $this->criarNotificacaoUtilizacao($contratoId, $dados);
            
            $this->db->commit();
            
            // Registrar log
            $this->registrarLog('REGISTRAR_UTILIZACAO', "Utilização #$utilizacaoId registrada para contrato #$contratoId");
            
            $_SESSION['sucesso'] = 'Utilização registrada com sucesso!';
            header('Location: /contratos/visualizar/' . $contratoId . '#historico');
            
        } catch (Exception $e) {
            $this->db->rollBack();
            $_SESSION['erro'] = 'Erro ao registrar utilização: ' . $e->getMessage();
            header('Location: /utilizacao/registrar/' . $contratoId);
        }
    }
    
    private function atualizarSaldoItem($itemId, $valorUtilizado) {
        $stmt = $this->db->prepare("
            UPDATE itens_contrato 
            SET saldo_disponivel = saldo_disponivel - ? 
            WHERE id = ? AND saldo_disponivel >= ?
        ");
        
        $stmt->execute([$valorUtilizado, $itemId, $valorUtilizado]);
        
        if ($stmt->rowCount() === 0) {
            throw new Exception('Saldo insuficiente para este item.');
        }
    }
    
    private function atualizarValorContrato($contratoId, $valorUtilizado) {
        $stmt = $this->db->prepare("
            UPDATE contratos 
            SET valor_utilizado = valor_utilizado + ? 
            WHERE id = ?
        ");
        
        $stmt->execute([$valorUtilizado, $contratoId]);
    }
    
    private function criarNotificacaoUtilizacao($contratoId, $dados) {
        $contrato = $this->getContrato($contratoId);
        $responsavelId = $contrato['responsavel_id'];
        
        if ($responsavelId != $_SESSION['usuario_id']) {
            $titulo = "Nova utilização registrada";
            $mensagem = "Uma nova utilização foi registrada no contrato {$contrato['numero']}.";
            
            $notificacaoController = new NotificacoesController();
            $notificacaoController->criar([
                'usuario_id' => $responsavelId,
                'titulo' => $titulo,
                'mensagem' => $mensagem,
                'tipo' => 'alerta',
                'link' => "/contratos/visualizar/$contratoId#historico"
            ]);
        }
    }
    
    public function atualizarStatus($id) {
        $this->verificarPermissao();
        
        $novoStatus = $_POST['status'];
        
        // Buscar utilização para verificar permissões
        $utilizacao = $this->getUtilizacao($id);
        $contrato = $this->getContrato($utilizacao['contrato_id']);
        
        // Verificar se usuário tem permissão
        if ($_SESSION['usuario_tipo'] === 'gestor' && 
            $_SESSION['usuario_id'] != $contrato['responsavel_id']) {
            echo json_encode(['success' => false, 'message' => 'Sem permissão']);
            return;
        }
        
        $stmt = $this->db->prepare("
            UPDATE historico_utilizacao 
            SET status = ? 
            WHERE id = ?
        ");
        
        $stmt->execute([$novoStatus, $id]);
        
        if ($stmt->rowCount() > 0) {
            $this->registrarLog('ATUALIZAR_STATUS_UTILIZACAO', "Status da utilização #$id alterado para $novoStatus");
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Erro ao atualizar status']);
        }
    }
    
    public function excluir($id) {
        $this->verificarPermissao();
        
        // Buscar utilização para reverter valores
        $utilizacao = $this->getUtilizacao($id);
        
        try {
            $this->db->beginTransaction();
            
            // Reverter saldo do item se for específico
            if (!empty($utilizacao['item_id']) && $utilizacao['item_id'] != 0) {
                $stmtItem = $this->db->prepare("
                    UPDATE itens_contrato 
                    SET saldo_disponivel = saldo_disponivel + ? 
                    WHERE id = ?
                ");
                
                $stmtItem->execute([$utilizacao['valor_utilizado'], $utilizacao['item_id']]);
            }
            
            // Reverter valor do contrato
            $stmtContrato = $this->db->prepare("
                UPDATE contratos 
                SET valor_utilizado = valor_utilizado - ? 
                WHERE id = ?
            ");
            
            $stmtContrato->execute([$utilizacao['valor_utilizado'], $utilizacao['contrato_id']]);
            
            // Excluir registro
            $stmt = $this->db->prepare("DELETE FROM historico_utilizacao WHERE id = ?");
            $stmt->execute([$id]);
            
            $this->db->commit();
            
            $this->registrarLog('EXCLUIR_UTILIZACAO', "Utilização #$id excluída");
            echo json_encode(['success' => true]);
            
        } catch (Exception $e) {
            $this->db->rollBack();
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }
    
    private function getContrato($id) {
        $stmt = $this->db->prepare("SELECT * FROM contratos WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    
    private function getUtilizacao($id) {
        $stmt = $this->db->prepare("SELECT * FROM historico_utilizacao WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    
    private function exibirFormulario($contratoId) {
        $contrato = $this->getContrato($contratoId);
        $itens = $this->getItensContrato($contratoId);
        
        require_once '../src/views/utilizacao/registrar.php';
    }
    
    private function getItensContrato($contratoId) {
        $stmt = $this->db->prepare("
            SELECT * FROM itens_contrato 
            WHERE contrato_id = ? 
            AND saldo_disponivel > 0
            ORDER BY descricao
        ");
        
        $stmt->execute([$contratoId]);
        return $stmt->fetchAll();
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
    
    private function verificarPermissao() {
        if (!isset($_SESSION['usuario_id'])) {
            header('Location: /login');
            exit;
        }
    }
}