-- Remover banco caso exista (opcional para evitar conflitos)
DROP DATABASE IF EXISTS sistema_contratos;

-- Criar banco de dados
CREATE DATABASE sistema_contratos
DEFAULT CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE sistema_contratos;

-- =========================
-- TABELA: orgaos (primeiro por causa das FK)
-- =========================
CREATE TABLE orgaos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nome VARCHAR(100) NOT NULL,
    sigla VARCHAR(20),
    orgao_pai_id INT NULL,
    nivel INT DEFAULT 1,
    codigo_hierarquia VARCHAR(255),
    ativo BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (orgao_pai_id) REFERENCES orgaos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =========================
-- TABELA: usuarios
-- =========================
CREATE TABLE usuarios (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    senha VARCHAR(255) NOT NULL,
    tipo ENUM('master', 'administrador', 'gestor') NOT NULL,
    orgao_id INT NULL,
    data_cadastro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ativo BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (orgao_id) REFERENCES orgaos(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =========================
-- TABELA: contratos
-- =========================
CREATE TABLE contratos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    numero VARCHAR(50) UNIQUE NOT NULL,
    tipo ENUM('licitacao', 'dispensa', 'inexigibilidade', 'convenio', 'termo') NOT NULL,
    objeto TEXT NOT NULL,
    fornecedor_nome VARCHAR(200) NOT NULL,
    fornecedor_cnpj VARCHAR(18),
    valor_total DECIMAL(15,2) NOT NULL,
    valor_utilizado DECIMAL(15,2) DEFAULT 0,
    data_assinatura DATE NOT NULL,
    data_termino DATE NOT NULL,
    dias_notificacao INT DEFAULT 30,
    responsavel_id INT,
    orgao_id INT,
    status ENUM('ativo', 'suspenso', 'encerrado', 'cancelado') DEFAULT 'ativo',
    arquivo_contrato VARCHAR(255),
    data_cadastro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (responsavel_id) REFERENCES usuarios(id),
    FOREIGN KEY (orgao_id) REFERENCES orgaos(id)
) ENGINE=InnoDB;

-- =========================
-- TABELA: itens_contrato
-- =========================
CREATE TABLE itens_contrato (
    id INT PRIMARY KEY AUTO_INCREMENT,
    contrato_id INT NOT NULL,
    descricao VARCHAR(255) NOT NULL,
    quantidade DECIMAL(10,2),
    unidade_medida VARCHAR(20),
    valor_unitario DECIMAL(15,2),
    valor_total DECIMAL(15,2),
    saldo_disponivel DECIMAL(15,2),
    FOREIGN KEY (contrato_id) REFERENCES contratos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =========================
-- TABELA: historico_utilizacao
-- =========================
CREATE TABLE historico_utilizacao (
    id INT PRIMARY KEY AUTO_INCREMENT,
    contrato_id INT NOT NULL,
    item_id INT,
    quantidade_utilizada DECIMAL(10,2),
    valor_utilizado DECIMAL(15,2),
    data_utilizacao DATE NOT NULL,
    solicitante VARCHAR(100),
    destino VARCHAR(255),
    status ENUM('requisitado', 'entregue', 'liquidado', 'cancelado') DEFAULT 'requisitado',
    observacoes TEXT,
    usuario_registro_id INT,
    FOREIGN KEY (contrato_id) REFERENCES contratos(id),
    FOREIGN KEY (item_id) REFERENCES itens_contrato(id),
    FOREIGN KEY (usuario_registro_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

-- =========================
-- TABELA: historico_formalizacao
-- =========================
CREATE TABLE historico_formalizacao (
    id INT PRIMARY KEY AUTO_INCREMENT,
    contrato_id INT NOT NULL,
    tipo_acao ENUM('aditivo', 'prorrogacao', 'rescisao', 'suspensao', 'reajuste') NOT NULL,
    descricao TEXT,
    valor_anterior DECIMAL(15,2),
    valor_novo DECIMAL(15,2),
    data_termino_anterior DATE,
    data_termino_novo DATE,
    data_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    usuario_id INT,
    arquivo_documento VARCHAR(255),
    FOREIGN KEY (contrato_id) REFERENCES contratos(id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

-- =========================
-- TABELA: configuracoes_sistema
-- =========================
CREATE TABLE configuracoes_sistema (
    id INT PRIMARY KEY AUTO_INCREMENT,
    chave VARCHAR(50) UNIQUE NOT NULL,
    valor TEXT,
    tipo VARCHAR(20),
    descricao VARCHAR(255)
) ENGINE=InnoDB;

-- =========================
-- TABELA: notificacoes
-- =========================
CREATE TABLE notificacoes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    usuario_id INT NOT NULL,
    titulo VARCHAR(100) NOT NULL,
    mensagem TEXT NOT NULL,
    tipo ENUM('vencimento', 'alerta', 'sistema') NOT NULL,
    lida BOOLEAN DEFAULT FALSE,
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    data_leitura TIMESTAMP NULL,
    link VARCHAR(255),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

-- =========================
-- TABELA: logs_sistema
-- =========================
CREATE TABLE logs_sistema (
    id INT PRIMARY KEY AUTO_INCREMENT,
    usuario_id INT,
    acao VARCHAR(100) NOT NULL,
    descricao TEXT,
    tabela_afetada VARCHAR(50),
    registro_id INT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    data_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

-- =========================
-- ÍNDICES
-- =========================
CREATE INDEX idx_contratos_data_termino ON contratos(data_termino);
CREATE INDEX idx_contratos_status ON contratos(status);
CREATE INDEX idx_historico_contrato ON historico_utilizacao(contrato_id);
CREATE INDEX idx_orgao_hierarquia ON orgaos(orgao_pai_id, nivel);
CREATE INDEX idx_usuarios_tipo ON usuarios(tipo, ativo);

-- =========================
-- DADOS INICIAIS
-- =========================
INSERT INTO usuarios (nome, email, senha, tipo) 
VALUES ('Administrador Master', 
        'master@siscontratos.com', 
        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 
        'master');

INSERT INTO configuracoes_sistema (chave, valor, tipo, descricao) VALUES
('dias_notificacao_padrao', '30', 'numero', 'Dias para notificar antes do vencimento'),
('limite_itens_por_pagina', '20', 'numero', 'Quantidade de itens por página'),
('moeda_padrao', 'BRL', 'texto', 'Moeda padrão do sistema'),
('formato_data', 'd/m/Y', 'texto', 'Formato de data'),
('email_notificacoes', '1', 'booleano', 'Enviar notificações por email'),
('assinatura_obrigatoria', '1', 'booleano', 'Assinatura obrigatória em documentos'),
('backup_automatico', '1', 'booleano', 'Backup automático habilitado');

-- =========================
-- VIEW
-- =========================
CREATE VIEW vw_contratos_proximos_vencimento AS
SELECT 
    c.*,
    DATEDIFF(c.data_termino, CURDATE()) AS dias_restantes,
    o.nome AS orgao_nome,
    u.nome AS responsavel_nome
FROM contratos c
LEFT JOIN orgaos o ON c.orgao_id = o.id
LEFT JOIN usuarios u ON c.responsavel_id = u.id
WHERE c.status = 'ativo'
AND DATEDIFF(c.data_termino, CURDATE()) 
BETWEEN 0 AND c.dias_notificacao;