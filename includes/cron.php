<?php
// Arquivo para executar via cron job
// Configurar no servidor: * * * * * php /caminho/para/projeto/includes/cron.php

require_once '../src/config/Database.php';

// Executar apenas se for chamado via linha de comando
if (php_sapi_name() !== 'cli') {
    die('Acesso negado.');
}

// Registrar início
file_put_contents('../logs/cron.log', date('Y-m-d H:i:s') . " - Iniciando execução\n", FILE_APPEND);

try {
    $db = Database::getInstance();
    
    // 1. Verificar vencimentos de contratos
    verificarVencimentosContratos($db);
    
    // 2. Criar notificações pendentes
    criarNotificacoesPendentes($db);
    
    // 3. Atualizar status automáticos
    atualizarStatusAutomaticos($db);
    
    // 4. Backup automático (se configurado)
    executarBackupAutomatico($db);
    
    // Registrar sucesso
    file_put_contents('../logs/cron.log', date('Y-m-d H:i:s') . " - Execução concluída\n", FILE_APPEND);
    
} catch (Exception $e) {
    file_put_contents('../logs/cron.log', date('Y-m-d H:i:s') . " - ERRO: " . $e->getMessage() . "\n", FILE_APPEND);
}

function verificarVencimentosContratos($db) {
    // Buscar contratos que vencem hoje
    $stmt = $db->prepare("
        SELECT c.*, u.id as usuario_id, u.email, u.nome
        FROM contratos c
        INNER JOIN usuarios u ON c.responsavel_id = u.id
        WHERE c.status = 'ativo'
        AND c.data_termino = CURDATE()
        AND u.ativo = 1
    ");
    
    $stmt->execute();
    $contratos = $stmt->fetchAll();
    
    foreach ($contratos as $contrato) {
        // Criar notificação
        $stmtNotificacao = $db->prepare("
            INSERT INTO notificacoes 
            (usuario_id, titulo, mensagem, tipo, link)
            VALUES (?, ?, ?, ?, ?)
        ");
        
        $stmtNotificacao->execute([
            $contrato['usuario_id'],
            'Contrato vencido hoje',
            "O contrato {$contrato['numero']} vence hoje.",
            'vencimento',
            "/contratos/visualizar/{$contrato['id']}"
        ]);
        
        // Atualizar status para "encerrado" se não houver saldo
        if ($contrato['valor_utilizado'] >= $contrato['valor_total']) {
            $stmtUpdate = $db->prepare("
                UPDATE contratos 
                SET status = 'encerrado' 
                WHERE id = ?
            ]);
            
            $stmtUpdate->execute([$contrato['id']]);
        }
    }
    
    // Função para gerar relatórios automáticos
function gerarRelatoriosAutomaticos($db) {
    // Verificar se é primeiro dia do mês
    if (date('j') === '1') {
        // Gerar relatório mensal
        gerarRelatorioMensal($db);
    }
    
    // Verificar se é segunda-feira (início da semana)
    if (date('N') === '1') {
        // Gerar relatório semanal
        gerarRelatorioSemanal($db);
    }
}

function gerarRelatorioMensal($db) {
    $mesAnterior = date('Y-m', strtotime('-1 month'));
    $dataInicio = date('Y-m-01', strtotime('-1 month'));
    $dataFim = date('Y-m-t', strtotime('-1 month'));
    
    // Buscar administradores
    $stmt = $db->query("
        SELECT id, email, nome 
        FROM usuarios 
        WHERE tipo IN ('master', 'administrador') AND ativo = 1
    ");
    
    $administradores = $stmt->fetchAll();
    
    foreach ($administradores as $admin) {
        // Criar notificação com relatório mensal
        $stmtNotificacao = $db->prepare("
            INSERT INTO notificacoes 
            (usuario_id, titulo, mensagem, tipo, link)
            VALUES (?, ?, ?, ?, ?)
        ");
        
        $stmtNotificacao->execute([
            $admin['id'],
            'Relatório Mensal Disponível',
            "O relatório do mês $mesAnterior está disponível para consulta.",
            'sistema',
            "/relatorios?data_inicio=$dataInicio&data_fim=$dataFim"
        ]);
    }
}
    
    // Buscar contratos próximos do vencimento (configurável)
    $stmtProximos = $db->prepare("
        SELECT c.*, u.id as usuario_id, u.email, u.nome,
               DATEDIFF(c.data_termino, CURDATE()) as dias_restantes
        FROM contratos c
        INNER JOIN usuarios u ON c.responsavel_id = u.id
        WHERE c.status = 'ativo'
        AND DATEDIFF(c.data_termino, CURDATE()) BETWEEN 1 AND c.dias_notificacao
        AND u.ativo = 1
    ");
    
    $stmtProximos->execute();
    $proximos = $stmtProximos->fetchAll();
    
    foreach ($proximos as $contrato) {
        // Verificar se já existe notificação recente
        $stmtCheck = $db->prepare("
            SELECT COUNT(*) as existe 
            FROM notificacoes 
            WHERE usuario_id = ? 
            AND link LIKE CONCAT('%contratos/visualizar/', ?)
            AND data_criacao > DATE_SUB(NOW(), INTERVAL 1 DAY)
        ]);
        
        $stmtCheck->execute([$contrato['usuario_id'], $contrato['id']]);
        $result = $stmtCheck->fetch();
        
        if (!$result['existe']) {
            $stmtNotificacao = $db->prepare("
                INSERT INTO notificacoes 
                (usuario_id, titulo, mensagem, tipo, link)
                VALUES (?, ?, ?, ?, ?)
            ");
            
            $dias = $contrato['dias_restantes'];
            $stmtNotificacao->execute([
                $contrato['usuario_id'],
                'Contrato próximo do vencimento',
                "O contrato {$contrato['numero']} vence em {$dias} dia" . ($dias > 1 ? 's' : '') . ".",
                'vencimento',
                "/contratos/visualizar/{$contrato['id']}"
            ]);
        }
    }
}

function criarNotificacoesPendentes($db) {
    // Notificações para itens com saldo baixo (< 10%)
    $stmtSaldoBaixo = $db->prepare("
        SELECT i.*, c.numero, c.responsavel_id, u.email, u.nome,
               (i.saldo_disponivel / i.valor_total * 100) as percentual
        FROM itens_contrato i
        INNER JOIN contratos c ON i.contrato_id = c.id
        INNER JOIN usuarios u ON c.responsavel_id = u.id
        WHERE i.saldo_disponivel > 0
        AND (i.saldo_disponivel / i.valor_total * 100) < 10
        AND c.status = 'ativo'
        AND u.ativo = 1
    ");
    
    $stmtSaldoBaixo->execute();
    $itens = $stmtSaldoBaixo->fetchAll();
    
    foreach ($itens as $item) {
        $percentual = round($item['percentual'], 1);
        
        $stmtCheck = $db->prepare("
            SELECT COUNT(*) as existe 
            FROM notificacoes 
            WHERE usuario_id = ? 
            AND mensagem LIKE CONCAT('%Item: ', ?, '%')
            AND data_criacao > DATE_SUB(NOW(), INTERVAL 7 DAY)
        ]);
        
        $stmtCheck->execute([$item['responsavel_id'], $item['descricao']]);
        $result = $stmtCheck->fetch();
        
        if (!$result['existe']) {
            $stmtNotificacao = $db->prepare("
                INSERT INTO notificacoes 
                (usuario_id, titulo, mensagem, tipo, link)
                VALUES (?, ?, ?, ?, ?)
            ]);
            
            $stmtNotificacao->execute([
                $item['responsavel_id'],
                'Saldo baixo no item',
                "Item: {$item['descricao']} ({$percentual}% disponível) no contrato {$item['numero']}",
                'alerta',
                "/contratos/visualizar/{$item['contrato_id']}#itens"
            ]);
        }
    }
}

function atualizarStatusAutomaticos($db) {
    // Atualizar status de utilizações antigas "requisitado" para "entregue" (após 7 dias)
    $stmt = $db->prepare("
        UPDATE historico_utilizacao 
        SET status = 'entregue' 
        WHERE status = 'requisitado' 
        AND data_utilizacao < DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    ]);
    
    $stmt->execute();
    
    // Atualizar status de utilizações "entregue" para "liquidado" (após 30 dias)
    $stmt = $db->prepare("
        UPDATE historico_utilizacao 
        SET status = 'liquidado' 
        WHERE status = 'entregue' 
        AND data_utilizacao < DATE_SUB(CURDATE(), INTERVAL 30 DAY)
    ]);
    
    $stmt->execute();
}

function executarBackupAutomatico($db) {
    // Verificar se backup automático está habilitado
    $stmt = $db->prepare("SELECT valor FROM configuracoes_sistema WHERE chave = 'backup_automatico'");
    $stmt->execute();
    $config = $stmt->fetch();
    
    if ($config && $config['valor'] == '1') {
        // Executar backup uma vez por dia (verificar última execução)
        $backupFile = '../backups/backup_' . date('Y-m-d') . '.sql';
        
        if (!file_exists($backupFile)) {
            // Executar backup do banco de dados
            $command = "mysqldump -u usuario -psenha sistema_contratos > $backupFile";
            exec($command);
            
            // Compactar backup antigo (mais de 7 dias)
            $backupDir = '../backups/';
            $files = glob($backupDir . '*.sql');
            
            foreach ($files as $file) {
                if (filemtime($file) < time() - (7 * 24 * 60 * 60)) {
                    $zipFile = $file . '.zip';
                    $zip = new ZipArchive();
                    
                    if ($zip->open($zipFile, ZipArchive::CREATE) === TRUE) {
                        $zip->addFile($file, basename($file));
                        $zip->close();
                        unlink($file);
                    }
                }
            }
        }
    }
}