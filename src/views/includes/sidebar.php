<aside class="sidebar">
    <div class="sidebar-header">
        <h2>📋 Contratos</h2>
        <p>Sistema de Gestão</p>
    </div>
    
    <ul class="sidebar-menu">
        <li><a href="/dashboard" <?php echo basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'class="active"' : ''; ?>>
            <i class="fas fa-home"></i> <span>Dashboard</span>
        </a></li>
        
        <li><a href="/contratos" <?php echo strpos($_SERVER['REQUEST_URI'], '/contratos') !== false && !strpos($_SERVER['REQUEST_URI'], '/novo') ? 'class="active"' : ''; ?>>
            <i class="fas fa-file-contract"></i> <span>Contratos</span>
            <?php if (!empty($dados['notificacoes']) && count($dados['notificacoes']) > 0): ?>
            <span class="notification-badge"><?php echo count($dados['notificacoes']); ?></span>
            <?php endif; ?>
        </a></li>
        
        <li><a href="/contratos/novo" <?php echo strpos($_SERVER['REQUEST_URI'], '/novo') !== false ? 'class="active"' : ''; ?>>
            <i class="fas fa-plus-circle"></i> <span>Novo Contrato</span>
        </a></li>
        
        <li><a href="/notificacoes" <?php echo strpos($_SERVER['REQUEST_URI'], '/notificacoes') !== false ? 'class="active"' : ''; ?>>
            <i class="fas fa-bell"></i> <span>Notificações</span>
        </a></li>
        
        <li><a href="/relatorios" <?php echo strpos($_SERVER['REQUEST_URI'], '/relatorios') !== false ? 'class="active"' : ''; ?>>
            <i class="fas fa-chart-bar"></i> <span>Relatórios</span>
        </a></li>
        
        <?php if ($_SESSION['usuario_tipo'] === 'master' || $_SESSION['usuario_tipo'] === 'administrador'): ?>
        <li><a href="/usuarios" <?php echo strpos($_SERVER['REQUEST_URI'], '/usuarios') !== false ? 'class="active"' : ''; ?>>
            <i class="fas fa-users"></i> <span>Usuários</span>
        </a></li>
        
        <li><a href="/orgaos" <?php echo strpos($_SERVER['REQUEST_URI'], '/orgaos') !== false ? 'class="active"' : ''; ?>>
            <i class="fas fa-sitemap"></i> <span>Órgãos</span>
        </a></li>
        
        <li><a href="/configuracoes" <?php echo strpos($_SERVER['REQUEST_URI'], '/configuracoes') !== false ? 'class="active"' : ''; ?>>
            <i class="fas fa-cog"></i> <span>Configurações</span>
        </a></li>
        <?php endif; ?>
        
        <li><a href="/login/logout">
            <i class="fas fa-sign-out-alt"></i> <span>Sair</span>
        </a></li>
    </ul>
</aside>