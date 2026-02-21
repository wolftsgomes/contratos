<?php
class LoginController {
    private $usuarioModel;
    
    public function __construct() {
        $this->usuarioModel = new Usuario();
    }
    
    public function index() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->autenticar();
        } else {
            $this->exibirFormulario();
        }
    }
    
    private function autenticar() {
        $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
        $senha = $_POST['senha'] ?? '';
        
        if (empty($email) || empty($senha)) {
            $_SESSION['erro'] = 'Preencha todos os campos';
            header('Location: /login');
            exit;
        }
        
        $usuario = $this->usuarioModel->login($email, $senha);
        
        if ($usuario) {
            $_SESSION['usuario_id'] = $usuario['id'];
            $_SESSION['usuario_nome'] = $usuario['nome'];
            $_SESSION['usuario_tipo'] = $usuario['tipo'];
            $_SESSION['usuario_orgao'] = $usuario['orgao_id'];
            
            // Registrar log
            $this->registrarLog($usuario['id'], 'LOGIN', 'Usuário fez login no sistema');
            
            header('Location: /dashboard');
            exit;
        } else {
            $_SESSION['erro'] = 'Credenciais inválidas';
            header('Location: /login');
            exit;
        }
    }
    
    private function exibirFormulario() {
        require_once '../src/views/login.php';
    }
    
    public function logout() {
        if (isset($_SESSION['usuario_id'])) {
            $this->registrarLog($_SESSION['usuario_id'], 'LOGOUT', 'Usuário saiu do sistema');
        }
        
        session_destroy();
        header('Location: /login');
        exit;
    }
    
    private function registrarLog($usuarioId, $acao, $descricao) {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            INSERT INTO logs_sistema 
            (usuario_id, acao, descricao, ip_address, user_agent)
            VALUES (?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $usuarioId,
            $acao,
            $descricao,
            $_SERVER['REMOTE_ADDR'],
            $_SERVER['HTTP_USER_AGENT']
        ]);
    }
}