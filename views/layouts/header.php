<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'Dashboard' ?> - <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="<?= SITE_URL ?>/public/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="dashboard">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>🏪 <?= SITE_NAME ?></h2>
                <p><?= $_SESSION['full_name'] ?? 'Utilisateur' ?></p>
            </div>

            <ul class="sidebar-menu">
                <li>
                    <a href="<?= SITE_URL ?>/public/index.php?page=dashboard" 
                       class="<?= ($page ?? '') == 'dashboard' ? 'active' : '' ?>">
                        <i class="fas fa-home"></i>
                        Tableau de bord
                    </a>
                </li>
                
                <li>
                    <a href="<?= SITE_URL ?>/public/index.php?page=sales-create" 
                       class="<?= ($page ?? '') == 'sales-create' ? 'active' : '' ?>">
                        <i class="fas fa-cash-register"></i>
                        Point de Vente
                    </a>
                </li>

                <li>
                    <a href="<?= SITE_URL ?>/public/index.php?page=sales" 
                       class="<?= ($page ?? '') == 'sales' ? 'active' : '' ?>">
                        <i class="fas fa-shopping-cart"></i>
                        Ventes
                    </a>
                </li>

                <li>
                    <a href="<?= SITE_URL ?>/public/index.php?page=products" 
                       class="<?= ($page ?? '') == 'products' ? 'active' : '' ?>">
                        <i class="fas fa-box"></i>
                        Produits
                    </a>
                </li>

                <li>
                    <a href="<?= SITE_URL ?>/public/index.php?page=stock" 
                       class="<?= ($page ?? '') == 'stock' ? 'active' : '' ?>">
                        <i class="fas fa-warehouse"></i>
                        Stock
                    </a>
                </li>

                <li>
                    <a href="<?= SITE_URL ?>/public/index.php?page=purchases" 
                       class="<?= ($page ?? '') == 'purchases' ? 'active' : '' ?>">
                        <i class="fas fa-truck"></i>
                        Achats
                    </a>
                </li>

                <li>
                    <a href="<?= SITE_URL ?>/public/index.php?page=customers" 
                       class="<?= ($page ?? '') == 'customers' ? 'active' : '' ?>">
                        <i class="fas fa-users"></i>
                        Clients
                    </a>
                </li>

                <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                <li>
                    <a href="<?= SITE_URL ?>/public/index.php?page=reports" 
                       class="<?= ($page ?? '') == 'reports' ? 'active' : '' ?>">
                        <i class="fas fa-chart-line"></i>
                        Rapports
                    </a>
                </li>

                <li>
                    <a href="<?= SITE_URL ?>/public/index.php?page=users" 
                       class="<?= ($page ?? '') == 'users' ? 'active' : '' ?>">
                        <i class="fas fa-user-shield"></i>
                        Utilisateurs
                    </a>
                </li>

                <li>
                    <a href="<?= SITE_URL ?>/public/index.php?page=settings" 
                       class="<?= ($page ?? '') == 'settings' ? 'active' : '' ?>">
                        <i class="fas fa-cog"></i>
                        Paramètres
                    </a>
                </li>
                <?php endif; ?>

                <li style="margin-top: 20px;">
                    <a href="<?= SITE_URL ?>/public/index.php?page=logout">
                        <i class="fas fa-sign-out-alt"></i>
                        Déconnexion
                    </a>
                </li>
            </ul>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Top Bar -->
            <div class="top-bar">
                <div class="top-bar-left">
                    <button id="menuToggle" class="btn btn-sm" style="display: none;">
                        <i class="fas fa-bars"></i>
                    </button>
                    <h1><?= $pageTitle ?? 'Dashboard' ?></h1>
                </div>

                <div class="top-bar-right">
                    <div id="clock" style="font-size: 14px; color: var(--text-light);"></div>
                    
                    <button id="themeToggle" class="theme-toggle" title="Changer de thème">
                        🌙
                    </button>

                    <div class="user-info">
                        <div class="user-avatar">
                            <?= strtoupper(substr($_SESSION['full_name'] ?? 'U', 0, 1)) ?>
                        </div>
                        <div>
                            <div style="font-weight: 600; font-size: 14px;">
                                <?= htmlspecialchars($_SESSION['full_name'] ?? 'Utilisateur') ?>
                            </div>
                            <div style="font-size: 12px; color: var(--text-light);">
                                <?= ucfirst($_SESSION['role'] ?? 'user') ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Content Area -->
            <div class="content-area">
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger">
                        <?= htmlspecialchars($_SESSION['error']) ?>
                    </div>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>

                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success">
                        <?= htmlspecialchars($_SESSION['success']) ?>
                    </div>
                    <?php unset($_SESSION['success']); ?>
                <?php endif; ?>