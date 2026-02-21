<?php
class Usuario {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    public function login($email, $senha) {
        $stmt = $this->db->prepare("
            SELECT id, nome, email, senha, tipo, orgao_id, ativo 
            FROM usuarios 
            WHERE email = ? AND ativo = 1
        ");
        $stmt->execute([$email]);
        $usuario = $stmt->fetch();
        
        if ($usuario && password_verify($senha, $usuario['senha'])) {
            unset($usuario['senha']);
            return $usuario;
        }
        return false;
    }
    
    public function criar($dados) {
        $dados['senha'] = password_hash($dados['senha'], PASSWORD_DEFAULT);
        
        $stmt = $this->db->prepare("
            INSERT INTO usuarios (nome, email, senha, tipo, orgao_id, ativo)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        return $stmt->execute([
            $dados['nome'],
            $dados['email'],
            $dados['senha'],
            $dados['tipo'],
            $dados['orgao_id'] ?? null,
            $dados['ativo'] ?? 1
        ]);
    }
    
    public function listarPorTipo($tipo = null) {
        $sql = "SELECT u.*, o.nome as orgao_nome FROM usuarios u LEFT JOIN orgaos o ON u.orgao_id = o.id";
        if ($tipo) {
            $sql .= " WHERE u.tipo = ? AND u.ativo = 1";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$tipo]);
        } else {
            $stmt = $this->db->query($sql);
        }
        return $stmt->fetchAll();
    }
    
    public function atualizar($id, $dados) {
        $campos = [];
        $valores = [];
        
        foreach ($dados as $campo => $valor) {
            if ($campo === 'senha' && !empty($valor)) {
                $valor = password_hash($valor, PASSWORD_DEFAULT);
                $campos[] = "$campo = ?";
                $valores[] = $valor;
            } elseif ($campo !== 'senha') {
                $campos[] = "$campo = ?";
                $valores[] = $valor;
            }
        }
        
        $valores[] = $id;
        $sql = "UPDATE usuarios SET " . implode(', ', $campos) . " WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($valores);
    }
}