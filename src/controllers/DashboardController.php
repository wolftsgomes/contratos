<?php
class DashboardController {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    public function index() {
        // Verificar permissões
        $this->verificarPermissao();
        
        // Buscar dados para o dashboard
        $dados = [
            'total_contratos' => $this->getTotalContratos(),
            'contratos_ativos' => $this->getContratosAtivos(),
            'contratos_prox_vencimento' => $this->getContratosProxVencimento(),
            'valor_total_utilizado' => $this->getValorTotalUtilizado(),
            'notificacoes' => $this->getNotificacoes()
        ];
        
        require_once '../src/views/dashboard.php';
    }
    
    private function verificarPermissao() {
        if (!isset($_SESSION['usuario_id'])) {
            header('Location: /login');
            exit;
        }
    }
    
    private function getTotalContratos() {
        $stmt = $this->db->query("SELECT COUNT(*) as total FROM contratos");
        return $stmt->fetch()['total'];
    }
    
    private function getContratosAtivos() {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) as ativos 
            FROM contratos 
            WHERE status = 'ativo'
        ");
        $stmt->execute();
        return $stmt->fetch()['ativos'];
    }
    
    private function getContratosProxVencimento() {
        $stmt = $this->db->query("
            SELECT COUNT(*) as proximos 
            FROM vw_contratos_proximos_vencimento
        ");
        return $stmt->fetch()['proximos'];
    }
    
    private function getValorTotalUtilizado() {
        $stmt = $this->db->query("
            SELECT COALESCE(SUM(valor_utilizado), 0) as total 
            FROM contratos 
            WHERE status = 'ativo'
        ");
        return $stmt->fetch()['total'];
    }
    
    private function getNotificacoes() {
        $stmt = $this->db->prepare("
            SELECT * FROM notificacoes 
            WHERE usuario_id = ? AND lida = 0 
            ORDER BY data_criacao DESC 
            LIMIT 10
        ");
        $stmt->execute([$_SESSION['usuario_id']]);
        return $stmt->fetchAll();
    }
}