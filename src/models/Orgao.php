<?php
class Orgao {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    public function criar($dados) {
        $stmt = $this->db->prepare("
            INSERT INTO orgaos (nome, sigla, orgao_pai_id, nivel)
            VALUES (?, ?, ?, ?)
        ");
        
        $nivel = 1;
        if (!empty($dados['orgao_pai_id'])) {
            $orgaoPai = $this->buscarPorId($dados['orgao_pai_id']);
            $nivel = $orgaoPai['nivel'] + 1;
        }
        
        $stmt->execute([
            $dados['nome'],
            $dados['sigla'] ?? null,
            $dados['orgao_pai_id'] ?? null,
            $nivel
        ]);
        
        $id = $this->db->lastInsertId();
        $this->atualizarCodigoHierarquia($id);
        
        return $id;
    }
    
    private function atualizarCodigoHierarquia($orgaoId) {
        $orgao = $this->buscarPorId($orgaoId);
        
        if ($orgao['orgao_pai_id']) {
            $orgaoPai = $this->buscarPorId($orgao['orgao_pai_id']);
            $codigo = $orgaoPai['codigo_hierarquia'] . '.' . $orgaoId;
        } else {
            $codigo = (string) $orgaoId;
        }
        
        $stmt = $this->db->prepare("
            UPDATE orgaos SET codigo_hierarquia = ? WHERE id = ?
        ");
        $stmt->execute([$codigo, $orgaoId]);
    }
    
    public function buscarPorId($id) {
        $stmt = $this->db->prepare("SELECT * FROM orgaos WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    
    public function listarArvore($orgaoPaiId = null) {
        $sql = "SELECT * FROM orgaos WHERE ativo = 1";
        
        if ($orgaoPaiId === null) {
            $sql .= " AND orgao_pai_id IS NULL";
        } else {
            $sql .= " AND orgao_pai_id = ?";
        }
        
        $sql .= " ORDER BY nome";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($orgaoPaiId === null ? [] : [$orgaoPaiId]);
        $orgaos = $stmt->fetchAll();
        
        foreach ($orgaos as &$orgao) {
            $orgao['filhos'] = $this->listarArvore($orgao['id']);
        }
        
        return $orgaos;
    }
    
    public function listarTodos() {
        $stmt = $this->db->query("SELECT * FROM orgaos WHERE ativo = 1 ORDER BY codigo_hierarquia");
        return $stmt->fetchAll();
    }
}