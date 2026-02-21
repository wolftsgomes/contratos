<?php
session_start();

require_once '../src/config/Database.php';

// Configurações iniciais
date_default_timezone_set('America/Sao_Paulo');
setlocale(LC_MONETARY, 'pt_BR');

// Autoload simples
spl_autoload_register(function ($class) {
    $file = '../src/models/' . $class . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

// Adicionar antes do roteamento principal

// Rotas API
if (strpos($url, 'api/') === 0) {
    $apiParts = explode('/', substr($url, 4));
    $apiController = $apiParts[0] ?? '';
    $apiAction = $apiParts[1] ?? '';
    $apiId = $apiParts[2] ?? null;
    
    require_once '../src/controllers/ApiController.php';
    $api = new ApiController();
    
    switch ($apiController) {
        case 'notificacoes':
            switch ($apiAction) {
                case 'marcar-lida':
                    $api->notificacoesMarcarLida($apiId);
                    break;
                case 'marcar-todas-lidas':
                    $api->notificacoesMarcarTodasLidas();
                    break;
                case 'contador':
                    $api->notificacoesContador();
                    break;
                case 'novas':
                    $api->notificacoesNovas();
                    break;
                case 'excluir':
                    $api->notificacoesExcluir($apiId);
                    break;
            }
            break;
            
        case 'utilizacao':
            switch ($apiAction) {
                case 'atualizar-status':
                    $api->utilizacaoAtualizarStatus($apiId);
                    break;
                case 'excluir':
                    $api->utilizacaoExcluir($apiId);
                    break;
            }
            break;
            
        case 'itens':
            if ($apiAction === 'valor-medio') {
                $api->itensValorMedio($apiId);
            }
            break;
    }
    
    exit;
}

// Adicionar após as rotas API existentes

// Rotas para relatórios
if ($controller === 'relatorios') {
    $relatoriosController = new RelatoriosController();
    
    if ($action === 'dashboard') {
        $relatoriosController->dashboard();
        exit;
    } elseif ($action === 'exportar') {
        $relatoriosController->exportar($id);
        exit;
    } elseif ($action === 'contrato') {
        $formato = $_GET['format'] ?? null;
        $relatoriosController->contrato($id, $formato);
        exit;
    }
}

// Roteamento básico
$url = $_GET['url'] ?? 'login';
$parts = explode('/', $url);
$controller = $parts[0] ?? 'login';
$action = $parts[1] ?? 'index';
$id = $parts[2] ?? null;

// Rotas específicas para contratos
if ($controller === 'contratos') {
    if ($action === 'importar') {
        $controller_instance = new ContratosController();
        $controller_instance->importarExcel();
        exit;
    } elseif ($action === 'template-excel') {
        $controller_instance = new ContratosController();
        $controller_instance->gerarTemplateExcel();
        exit;
    }
}

// Controle de acesso
$public_pages = ['login', 'logout'];
$is_authenticated = isset($_SESSION['usuario_id']);

if (!$is_authenticated && !in_array($controller, $public_pages)) {
    header('Location: /login');
    exit;
}

// Inclui o controller apropriado
$controller_file = '../src/controllers/' . ucfirst($controller) . 'Controller.php';
if (file_exists($controller_file)) {
    require_once $controller_file;
    $controller_class = ucfirst($controller) . 'Controller';
    if (class_exists($controller_class)) {
        $instance = new $controller_class();
        if (method_exists($instance, $action)) {
            $instance->$action($id);
        } else {
            require_once '../src/views/404.php';
        }
    }
} else {
    require_once '../src/views/404.php';
}